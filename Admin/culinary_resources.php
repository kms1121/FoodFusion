<?php
// admin/culinary_resources.php
// Responsive-ready admin page + original AJAX endpoints
// (keeps backend logic intact — only front-end / CSS / JS adjusted for responsiveness)

require_once __DIR__ . '/../backend/db.php';
ini_set('display_errors',1);
error_reporting(E_ALL);
session_start();

// ---------------- helpers ----------------
function json_resp($arr){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr);
    exit;
}

function require_admin_or_die(){
    global $mysqli;
    if(!isset($_SESSION['user_id'])) json_resp(['status'=>'error','message'=>'Not authenticated']);
    $uid = (int)$_SESSION['user_id'];
    $stm = $mysqli->prepare("SELECT role, first_name FROM users WHERE id = ? LIMIT 1");
    $stm->bind_param('i',$uid);
    $stm->execute();
    $r = $stm->get_result()->fetch_assoc();
    if(!$r || ($r['role'] ?? '') !== 'admin') json_resp(['status'=>'error','message'=>'Admins only']);
    return $r;
}

function log_activity($actor_id, $action, $meta = null){
    global $mysqli;
    $stm = $mysqli->prepare("INSERT INTO activity_log (user_id, action, meta) VALUES (?, ?, ?)");
    $stm->bind_param('iss', $actor_id, $action, $meta);
    @$stm->execute(); // don't break UI if logging fails
}

// ---------------- AJAX/API ----------------
$action = $_REQUEST['action'] ?? null;
if($action){
    // admin-only everything under /?action=...
    $me = require_admin_or_die();
    $adminId = (int)$_SESSION['user_id'];

    // --------- LIST (for DataTables) ---------
    if($action === 'list'){
        // return {"data": [ ... ]} for DataTables
        $rows = [];
        $sql = "SELECT id, title, type, file_path, video_url, created_at FROM culinary_resources ORDER BY id DESC";
        $res = $mysqli->query($sql);
        if($res){
            while($r = $res->fetch_assoc()){
                $rows[] = $r;
            }
        }
        json_resp(['data' => $rows]);
    }

    // --------- CREATE (file OR video) ---------
    if($action === 'create'){
        // Accept multipart/form-data -> title + type + file (when type=file) OR video_url (when type=video)
        $title = trim($_POST['title'] ?? '');
        $type  = ($_POST['type'] ?? 'file') === 'video' ? 'video' : 'file';

        if($title === '') json_resp(['status'=>'error','message'=>'Title is required']);

        $filePath = null;
        $videoUrl = null;

        // If file upload
        if($type === 'file'){
            if(!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])){
                json_resp(['status'=>'error','message'=>'No file uploaded']);
            }

            $f = $_FILES['file'];
            // basic validation
            $allowedExt = ['pdf','doc','docx','ppt','pptx','zip','rar','jpg','jpeg','png','webp'];
            $maxSize = 15 * 1024 * 1024; // 15MB
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if(!in_array($ext, $allowedExt)){
                json_resp(['status'=>'error','message'=>'File type not allowed']);
            }
            if($f['size'] > $maxSize){
                json_resp(['status'=>'error','message'=>'File too large (max 15MB)']);
            }

            $targetDir = __DIR__ . '/../uploads/resources/';
            if(!is_dir($targetDir)) mkdir($targetDir, 0755, true);
            $safeName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $target = $targetDir . $safeName;
            if(!move_uploaded_file($f['tmp_name'], $target)){
                json_resp(['status'=>'error','message'=>'Failed to move uploaded file']);
            }
            // store relative path from project root
            $filePath = 'uploads/resources/' . $safeName;
        } else {
            // video
            $videoUrl = trim($_POST['video_url'] ?? '');
            if($videoUrl === '') json_resp(['status'=>'error','message'=>'Video URL required']);
            // (optional) basic URL validation
            if(!filter_var($videoUrl, FILTER_VALIDATE_URL)) json_resp(['status'=>'error','message'=>'Invalid video URL']);
        }

        $stm = $mysqli->prepare("INSERT INTO culinary_resources (title, type, file_path, video_url) VALUES (?, ?, ?, ?)");
        $stm->bind_param('ssss', $title, $type, $filePath, $videoUrl);
        if($stm->execute()){
            $insertId = $mysqli->insert_id;
            log_activity($adminId, 'create_culinary_resource', json_encode(['id'=>$insertId,'title'=>$title]));
            json_resp(['status'=>'success','message'=>'Saved', 'id' => $insertId]);
        } else {
            json_resp(['status'=>'error','message'=>'DB insert failed']);
        }
    }

    // --------- DELETE ---------
    if($action === 'delete'){
        $id = (int)($_POST['id'] ?? 0);
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);

        // fetch file_path to unlink
        $stm = $mysqli->prepare("SELECT file_path FROM culinary_resources WHERE id = ? LIMIT 1");
        $stm->bind_param('i',$id);
        $stm->execute();
        $r = $stm->get_result()->fetch_assoc();
        if($r){
            $path = $r['file_path'];
            if($path){
                $full = __DIR__ . '/../' . $path;
                if(file_exists($full)){
                    @unlink($full);
                }
            }
        }
        $del = $mysqli->prepare("DELETE FROM culinary_resources WHERE id = ?");
        $del->bind_param('i',$id);
        if($del->execute()){
            log_activity($adminId, 'delete_culinary_resource', json_encode(['id'=>$id]));
            json_resp(['status'=>'success','message'=>'Deleted']);
        } else {
            json_resp(['status'=>'error','message'=>'Delete failed']);
        }
    }

    // unknown action
    json_resp(['status'=>'error','message'=>'Unknown action']);
}

// ------------------ Render HTML (admin page) ------------------
if(!isset($_SESSION['user_id'])){
    header('Location: ../frontend/index.php');
    exit;
}
$me = require_admin_or_die();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin — Culinary Resources | FoodFusion</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- Bootstrap + DataTables -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.css"/>

  <style>
    :root { --sidebar:#0e2433; --card:#f7fafc; --accent:#2a9d8f; --muted:#cfeff1; }
    body{ font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, Arial; background:linear-gradient(180deg,#e8f1f6,#f7fbfc); }

    .admin-wrap{ display:flex; min-height:100vh; }
    /* Sidebar */
    .sidebar{
      width:260px;
      background:var(--sidebar);
      color:#fff;
      padding:2rem 1.4rem;
      position:fixed;
      inset:0 auto 0 0;
      box-shadow:6px 0 30px rgba(2,6,23,0.2);
      transition: transform .25s ease, visibility .25s;
      z-index: 1050; /* above content when shown on small screens */
    }
    .sidebar .brand{ font-weight:700; font-size:1.25rem; margin-bottom:1rem; color:#e6fffa; }
    .sidebar .navlink{ color:var(--muted); display:block; padding:0.6rem 0.25rem; border-radius:8px; text-decoration:none }
    .sidebar .navlink:hover{ background:rgba(255,255,255,0.03); color:#fff }

    /* collapsed on small screens: move off-canvas */
    .sidebar.collapsed { transform: translateX(-110%); visibility: visible; }
    /* When hidden for large screens we still keep it visible (not used in defaults) */

    /* Overlay for small screens */
    #sidebarOverlay{
      position:fixed; inset:0; background:rgba(0,0,0,0.4); z-index:1040; display:none;
    }

    .main{ margin-left:260px; padding:2rem; width:100%; transition: margin-left .25s ease; }

    .card{ border-radius:12px; }

    /* responsive adjustments */
    @media (max-width:900px){
      .sidebar{ transform: translateX(-110%); } /* hidden by default on small screens */
      .sidebar.show { transform: translateX(0); } /* class to show it */
      .main{ margin-left:0; padding:1rem; }
      /* topbar with toggle */
      .top-actions { display:flex; gap:.5rem; align-items:center; }
    }

    /* table responsive container */
    .dt-container {
      overflow:auto;
      max-height: calc(100vh - 240px); /* allow vertical scrolling inside table area */
      -webkit-overflow-scrolling: touch;
    }
    /* sticky table header for easier reading when scrolling */
    table thead th {
      position: sticky;
      top: 0;
      z-index: 2;
      background: white;
      background: linear-gradient(180deg,#fff,#fafafa);
    }

    /* make buttons wrap nicely on tiny screens */
    .btn-group { white-space: nowrap; }

    /* small tweaks so modal doesn't overflow on tiny screens */
    .modal-dialog { max-width: 560px; margin: 1.75rem auto; }
  </style>
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar" id="sidebar">
    <div class="brand">FoodFusion Admin</div>
    <nav>
      <a class="navlink" href="dashboard.php">Dashboard</a>
      <a class="navlink" href="users.php">Users</a>
      <a class="navlink" href="recipes.php">Recipes</a>
      <a class="navlink" href="contact_messages.php">Contact</a>
      <a class="navlink active" href="culinary_resources.php">Culinary Resources</a>
      <a class="navlink" href="educational_resources.php">Education Resources</a>
      <a class="navlink" href="../frontend/index.php" target="_blank">View Site</a>
      <hr style="border-color: rgba(255,255,255,0.04)">
      <div class="mt-3 text-white-50"><small>Signed in as</small><div class="mt-1"><strong><?php echo htmlspecialchars($me['first_name']); ?></strong></div></div>
    </nav>
  </aside>

  <main class="main" id="mainContent">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h3 class="mb-0">Culinary Resources</h3>
        <p class="text-muted mb-0">Upload recipe cards, PDFs, videos and manage available resources.</p>
      </div>
      <div class="d-flex align-items-center">
        <!-- Sidebar toggle (visible on small screens) -->
        <button class="btn btn-outline-secondary me-2 d-md-none" id="sidebarToggle" aria-label="Toggle sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
            <path d="M2 12.5h12v-1H2v1zm0-4.5h12V7H2v1zm0-4.5h12V2H2v1z"/>
          </svg>
        </button>

        <div class="top-actions">
          <button class="btn btn-success" id="btnAdd">+ Add Resource</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <!-- table inside scrollable container -->
        <div class="dt-container">
          <table id="resTable" class="table table-hover table-striped" style="width:100%">
            <thead>
              <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Type</th>
                <th>Preview</th>
                <th>Created</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="mt-4">
      <h5>Recent admin activity</h5>
      <div id="activityFeed" class="list-group mt-2"></div>
    </div>
  </main>
</div>

<!-- overlay for sidebar on mobile -->
<div id="sidebarOverlay"></div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="uploadForm" class="modal-content" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title">Add Resource</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
          <label class="form-label">Title</label>
          <input name="title" class="form-control" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Type</label>
          <select name="type" id="resType" class="form-select">
            <option value="file">File</option>
            <option value="video">Video URL</option>
          </select>
        </div>

        <div class="mb-2 file-field">
          <label class="form-label">Choose File</label>
          <input type="file" name="file" class="form-control">
          <small class="text-muted">Allowed: pdf, docx, pptx, zip, jpg, png. Max 15MB.</small>
        </div>

        <div class="mb-2 video-field" style="display:none;">
          <label class="form-label">Video URL</label>
          <input type="url" name="video_url" class="form-control" placeholder="https://...">
        </div>

      </div>
      <div class="modal-footer">
        <button class="btn btn-primary" type="submit">Save</button>
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- libs -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.js"></script>

<script>
$(function(){
  // Sidebar behavior for responsiveness
  const $sidebar = $('#sidebar');
  const $overlay = $('#sidebarOverlay');

  function showSidebar(){
    if(window.matchMedia('(max-width:900px)').matches){
      $sidebar.addClass('show').removeClass('collapsed');
      $overlay.show();
      // prevent body scroll when sidebar is open on mobile
      $('body').css('overflow', 'hidden');
    } else {
      $sidebar.removeClass('show collapsed');
      $overlay.hide();
      $('body').css('overflow','');
    }
  }
  function hideSidebar(){
    if(window.matchMedia('(max-width:900px)').matches){
      $sidebar.removeClass('show').addClass('collapsed');
      $overlay.hide();
      $('body').css('overflow','');
    }
  }

  // initialize sidebar state (hide on small screens)
  if(window.matchMedia('(max-width:900px)').matches){
    $sidebar.addClass('collapsed');
  }

  $('#sidebarToggle').on('click', function(){ showSidebar(); });
  $overlay.on('click', function(){ hideSidebar(); });

  // Close sidebar on ESC
  $(document).on('keydown', function(e){
    if(e.key === 'Escape' && $sidebar.hasClass('show')){
      hideSidebar();
    }
  });

  // handle window resize to reset sidebar state appropriately
  $(window).on('resize', function(){
    if(window.matchMedia('(min-width:901px)').matches){
      $overlay.hide();
      $sidebar.removeClass('collapsed show');
      $('body').css('overflow','');
    } else {
      $sidebar.addClass('collapsed').removeClass('show');
    }
  });

  // DataTable: load from same file
  const table = $('#resTable').DataTable({
    ajax: {
      url: 'culinary_resources.php',
      data: function(d){ d.action = 'list'; },
      type: 'GET',
      dataSrc: 'data'
    },
    columns: [
      { data: 'id' },
      { data: 'title', render: d => $('<div>').text(d).html() },
      { data: 'type' },
      { data: null, render: r => {
          if(r.type === 'file' && r.file_path) return `<a href="../${r.file_path}" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>`;
          if(r.type === 'video' && r.video_url) return `<a href="${r.video_url}" target="_blank" class="btn btn-sm btn-outline-success">Open Video</a>`;
          return '-';
        }
      },
      { data: 'created_at', render: d => d ? new Date(d).toLocaleString() : '-' },
      { data: null, orderable:false, searchable:false, render: r => {
          return `<div class="btn-group btn-group-sm" role="group">
                    <button class="btn btn-outline-danger btn-del" data-id="${r.id}">Delete</button>
                  </div>`;
      } }
    ],
    order: [[0,'desc']],
    pageLength: 10,
    autoWidth: false,
    scrollX: true,       // allow horizontal scrolling when needed
    scrollCollapse: true // collapse when fewer rows
    // Note: we rely on the surrounding .dt-container for vertical scrolling
  });

  // show modal
  $('#btnAdd').on('click', function(){ $('#uploadForm')[0].reset(); $('#resType').trigger('change'); $('#uploadModal').modal('show'); });

  // show/hide file vs video field
  $('#resType').on('change', function(){
    if(this.value === 'file'){ $('.file-field').show(); $('.video-field').hide(); }
    else { $('.file-field').hide(); $('.video-field').show(); }
  }).trigger('change');

  // submit upload
  $('#uploadForm').on('submit', function(e){
    e.preventDefault();
    const fd = new FormData(this);
    fd.append('action','create');
    $.ajax({
      url: 'culinary_resources.php',
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json'
    }).done(function(resp){
      if(resp.status === 'success'){
        $('#uploadModal').modal('hide');
        table.ajax.reload(null,false);
        loadActivity();
        alert(resp.message || 'Saved');
      } else {
        alert(resp.message || 'Error');
      }
    }).fail(function(xhr){
      let text = 'Server error'; try { text = xhr.responseText || text; } catch(e){}
      alert('Upload failed: ' + text);
    });
  });

  // delete
  $('#resTable').on('click', '.btn-del', function(){
    if(!confirm('Delete resource?')) return;
    const id = $(this).data('id');
    $.post('culinary_resources.php', { action:'delete', id }, function(resp){
      if(resp.status === 'success'){
        table.ajax.reload(null,false);
        loadActivity();
      } else alert(resp.message || 'Failed');
    }, 'json');
  });

  // load recent activity
  function loadActivity(){
    $.get('culinary_resources.php', { action: 'recent_activity' }, function(resp){
      // The admin resources page uses activity_log in other admin pages.
      // If that endpoint doesn't exist here, fallback to recipes.php endpoint (optional).
      // We'll handle gracefully: if resp doesn't supply rows, call recipes.php recent_activity.
      if(resp && resp.rows){
        renderActivity(resp.rows);
      } else {
        // fallback call (if you have recipes.php recent_activity)
        $.get('recipes.php', { action:'recent_activity', limit:7 }, function(r2){
          if(r2 && r2.rows) renderActivity(r2.rows);
        }, 'json');
      }
    }, 'json').fail(function(){ /* ignore */ });
  }

  function renderActivity(rows){
    const el = $('#activityFeed').empty();
    rows.forEach(row => {
      const who = row.first_name ? row.first_name : 'System';
      const meta = row.meta ? ' — ' + $('<div>').text(row.meta).html() : '';
      el.append(`<div class="list-group-item"><small class="text-muted">${new Date(row.created_at).toLocaleString()}</small>
                  <div>${$('<div>').text(row.action).html()} by <strong>${$('<div>').text(who).html()}</strong>${meta}</div></div>`);
    });
  }

  // initial
  loadActivity();

  
});
</script>
</body>
</html>
