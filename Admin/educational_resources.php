<?php
// admin/educational_resources.php
require_once __DIR__ . '/../backend/db.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

function json_resp($arr) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr);
    exit;
}

function require_admin_or_die() {
    global $mysqli;
    if (!isset($_SESSION['user_id'])) json_resp(['status' => 'error', 'message' => 'Not authenticated']);
    $uid = (int)$_SESSION['user_id'];
    $stm = $mysqli->prepare("SELECT role, first_name FROM users WHERE id = ? LIMIT 1");
    $stm->bind_param('i', $uid);
    $stm->execute();
    $r = $stm->get_result()->fetch_assoc();
    if (!$r || ($r['role'] ?? '') !== 'admin') json_resp(['status' => 'error', 'message' => 'Admins only']);
    return $r;
}

function log_activity($actor_id, $action, $meta = null) {
    global $mysqli;
    $stm = $mysqli->prepare("INSERT INTO activity_log (user_id, action, meta) VALUES (?, ?, ?)");
    $stm->bind_param('iss', $actor_id, $action, $meta);
    @$stm->execute();
}

// ---------- AJAX ----------
$action = $_REQUEST['action'] ?? null;
if ($action) {
    $me = require_admin_or_die();
    $adminId = (int)$_SESSION['user_id'];

    if ($action === 'list') {
        $rows = [];
        $sql = "SELECT id, title, type, file_path, video_url, created_at FROM education_resources ORDER BY id DESC";
        $res = $mysqli->query($sql);
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        json_resp(['data' => $rows]);
    }

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $type = ($_POST['type'] ?? 'file') === 'video' ? 'video' : 'file';

        if ($title === '') json_resp(['status' => 'error', 'message' => 'Title required']);

        $filePath = null;
        $videoUrl = null;

        if ($type === 'file') {
            if (!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
                json_resp(['status' => 'error', 'message' => 'No file uploaded']);
            }

            $f = $_FILES['file'];
            $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'webp'];
            $maxSize = 15 * 1024 * 1024;
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                json_resp(['status' => 'error', 'message' => 'File type not allowed']);
            }
            if ($f['size'] > $maxSize) {
                json_resp(['status' => 'error', 'message' => 'File too large']);
            }

            $targetDir = __DIR__ . '/../uploads/education/';
            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
            $safeName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $target = $targetDir . $safeName;
            if (!move_uploaded_file($f['tmp_name'], $target)) {
                json_resp(['status' => 'error', 'message' => 'Failed to move uploaded file']);
            }
            $filePath = 'uploads/education/' . $safeName;
        } else {
            $videoUrl = trim($_POST['video_url'] ?? '');
            if ($videoUrl === '') json_resp(['status' => 'error', 'message' => 'Video URL required']);
            if (!filter_var($videoUrl, FILTER_VALIDATE_URL)) json_resp(['status' => 'error', 'message' => 'Invalid video URL']);
        }

        $stm = $mysqli->prepare("INSERT INTO education_resources (title, type, file_path, video_url) VALUES (?, ?, ?, ?)");
        $stm->bind_param('ssss', $title, $type, $filePath, $videoUrl);
        if ($stm->execute()) {
            $insertId = $mysqli->insert_id;
            log_activity($adminId, 'create_education_resource', json_encode(['id' => $insertId, 'title' => $title]));
            json_resp(['status' => 'success', 'message' => 'Saved']);
        } else {
            json_resp(['status' => 'error', 'message' => 'DB insert failed']);
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) json_resp(['status' => 'error', 'message' => 'Invalid id']);

        $stm = $mysqli->prepare("SELECT file_path FROM education_resources WHERE id = ? LIMIT 1");
        $stm->bind_param('i', $id);
        $stm->execute();
        $r = $stm->get_result()->fetch_assoc();
        if ($r) {
            $path = $r['file_path'];
            if ($path) {
                $full = __DIR__ . '/../' . $path;
                if (file_exists($full)) @unlink($full);
            }
        }
        $del = $mysqli->prepare("DELETE FROM education_resources WHERE id=?");
        $del->bind_param('i', $id);
        if ($del->execute()) {
            log_activity($adminId, 'delete_education_resource', json_encode(['id' => $id]));
            json_resp(['status' => 'success', 'message' => 'Deleted']);
        } else {
            json_resp(['status' => 'error', 'message' => 'Delete failed']);
        }
    }

    if ($action === 'recent_activity') {
        $sql = "SELECT a.created_at, a.action, u.first_name FROM activity_log a
                LEFT JOIN users u ON a.user_id = u.id
                WHERE a.action LIKE 'create_education_resource%' OR a.action LIKE 'delete_education_resource%'
                ORDER BY a.created_at DESC LIMIT 10";
        $res = $mysqli->query($sql);
        $rows = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        json_resp(['rows' => $rows]);
    }

    json_resp(['status' => 'error', 'message' => 'Unknown action']);
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../frontend/index.php');
    exit;
}
$me = require_admin_or_die();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin — Educational Resources | FoodFusion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.css"/>

  <style>
    :root { --sidebar: #0e2433; --card: #f7fafc; --accent: #2a9d8f; }
    body {
      font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, Arial;
      background: linear-gradient(180deg, #e8f1f6, #f7fbfc);
    }
    .admin-wrap { display: flex; min-height: 100vh; }
    .sidebar {
      width: 260px;
      background: var(--sidebar);
      color: #fff;
      padding: 2rem 1.4rem;
      position: fixed;
      inset: 0 auto 0 0;
      box-shadow: 6px 0 30px rgba(2, 6, 23, 0.2);
      transition: transform 0.3s ease-in-out;
      z-index: 1000;
    }
    .sidebar.hide {
      transform: translateX(-100%);
    }
    .brand { font-weight: 700; font-size: 1.25rem; margin-bottom: 1rem; color: #e6fffa; }
    .navlink {
      color: #cfeff1;
      display: block;
      padding: 0.6rem 0.25rem;
      border-radius: 8px;
      text-decoration: none;
    }
    .navlink:hover, .navlink.active { background: rgba(255, 255, 255, 0.05); color: #fff; }
    .main {
      margin-left: 260px;
      padding: 2rem;
      width: 100%;
      transition: margin-left 0.3s ease-in-out;
    }
    .card { border-radius: 12px; }

    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .sidebar.show {
        transform: translateX(0);
      }
      .main {
        margin-left: 0 !important;
        padding: 1rem;
      }
      .card-body {
        overflow-x: auto;
      }
      #resTable {
        width: 100% !important;
        min-width: 600px;
        display: block;
      }
      #resTable thead, #resTable tbody, #resTable th, #resTable td, #resTable tr {
        white-space: nowrap;
      }
      .d-flex.justify-content-between {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 0.5rem;
      }
      #btnAdd {
        width: 100%;
      }
      .modal-dialog {
        max-width: 95%;
        margin: 1.5rem auto;
      }
    }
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
      <a class="navlink" href="culinary_resources.php">Culinary Resources</a>
      <a class="navlink active" href="educational_resources.php">Education Resources</a>
      <a class="navlink" href="../frontend/index.php" target="_blank">View Site</a>
      <hr style="border-color: rgba(255,255,255,0.05)">
      <div class="mt-3 text-white-50"><small>Signed in as</small><div><strong><?php echo htmlspecialchars($me['first_name']); ?></strong></div></div>
    </nav>
  </aside>

  <main class="main">
    <button class="btn btn-outline-secondary d-md-none mb-3" id="sidebarToggle">☰ Menu</button>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h3>Educational Resources</h3>
        <p class="text-muted">Upload training PDFs, guides, or video resources.</p>
      </div>
      <button class="btn btn-success" id="btnAdd">+ Add Resource</button>
    </div>

    <div class="card">
      <div class="card-body">
        <table id="resTable" class="table table-hover table-striped" style="width:100%">
          <thead>
            <tr><th>ID</th><th>Title</th><th>Type</th><th>Preview</th><th>Created</th><th>Actions</th></tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>

    <div class="mt-4">
      <h5>Recent admin activity</h5>
      <div id="activityFeed" class="list-group mt-2"></div>
    </div>
  </main>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="uploadForm" class="modal-content" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title">Add Resource</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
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

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.js"></script>
<script>
$(function(){
  const table = $('#resTable').DataTable({
    ajax:{ url:'educational_resources.php', data:d=>{d.action='list'}, type:'GET', dataSrc:'data' },
    columns:[
      {data:'id'},
      {data:'title'},
      {data:'type'},
      {data:null,render:r=>{
        if(r.type==='file' && r.file_path) return `<a href="../${r.file_path}" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>`;
        if(r.type==='video' && r.video_url) return `<a href="${r.video_url}" target="_blank" class="btn btn-sm btn-outline-success">Open Video</a>`;
        return '-';
      }},
      {data:'created_at',render:d=>d?new Date(d).toLocaleString():'-'},
      {data:null,orderable:false,searchable:false,render:r=>{
        return `<button class="btn btn-sm btn-outline-danger btn-del" data-id="${r.id}">Delete</button>`;
      }}
    ],
    order:[[0,'desc']]
  });

  $('#btnAdd').on('click',()=>{ $('#uploadForm')[0].reset(); $('#resType').trigger('change'); $('#uploadModal').modal('show'); });

  $('#resType').on('change',function(){
    if(this.value==='file'){ $('.file-field').show(); $('.video-field').hide(); }
    else { $('.file-field').hide(); $('.video-field').show(); }
  }).trigger('change');

  $('#uploadForm').on('submit',function(e){
    e.preventDefault();
    const fd=new FormData(this); fd.append('action','create');
    $.ajax({ url:'educational_resources.php', method:'POST', data:fd, processData:false, contentType:false, dataType:'json'})
    .done(resp=>{
      if(resp.status==='success'){ $('#uploadModal').modal('hide'); table.ajax.reload(null,false); loadActivity(); }
      else alert(resp.message||'Error');
    }).fail(x=>alert('Upload failed: '+x.responseText));
  });

  $('#resTable').on('click','.btn-del',function(){
    if(!confirm('Delete resource?')) return;
    const id=$(this).data('id');
    $.post('educational_resources.php',{action:'delete',id},resp=>{
      if(resp.status==='success'){ table.ajax.reload(null,false); loadActivity(); }
      else alert(resp.message||'Failed');
    },'json');
  });

  function loadActivity(){
    $.get('educational_resources.php',{action:'recent_activity'},function(resp){
      if(resp && resp.rows) renderActivity(resp.rows);
    },'json');
  }
  function renderActivity(rows){
    const el=$('#activityFeed').empty();
    rows.forEach(r=>{
      el.append(`<div class="list-group-item"><small>${new Date(r.created_at).toLocaleString()}</small>
      <div>${r.action} by <strong>${r.first_name||'Admin'}</strong></div></div>`);
    });
  }

  loadActivity();

  // Sidebar toggle for mobile
  $('#sidebarToggle').on('click', function(){
    $('#sidebar').toggleClass('show');
  });
});
</script>
</body>
</html>
