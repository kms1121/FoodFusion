<?php
// admin/recipes.php
// All-in-one admin page for Recipes + Comments moderation
// Place this file in admin/ folder.
// IMPORTANT: If your db.php isn't at ../backend/db.php adjust the require path.

require_once __DIR__ . '/../backend/db.php';
ini_set('display_errors',1);
error_reporting(E_ALL);

session_start();

// -------------------- helpers --------------------
function json_resp($arr){ header('Content-Type: application/json; charset=utf-8'); echo json_encode($arr); exit; }

function require_admin_or_die(){
    global $mysqli;
    if(!isset($_SESSION['user_id'])) json_resp(['status'=>'error','message'=>'Not authenticated']);
    $uid = (int)$_SESSION['user_id'];
    $stm = $mysqli->prepare("SELECT role, first_name FROM users WHERE id = ?");
    $stm->bind_param('i',$uid);
    $stm->execute();
    $r = $stm->get_result()->fetch_assoc();
    if(!$r || $r['role']!=='admin') json_resp(['status'=>'error','message'=>'Admins only']);
    return $r;
}

function log_activity($actor_id, $action, $meta = null){
    global $mysqli;
    $stm = $mysqli->prepare("INSERT INTO activity_log (user_id, action, meta) VALUES (?, ?, ?)");
    $stm->bind_param('iss', $actor_id, $action, $meta);
    @$stm->execute();
}

/**
 * Safely bind dynamic params to a mysqli_stmt.
 * $types is a string like 'ssi' and $params is an indexed array of param values.
 */
function stmt_bind_params($stmt, $types, $params = []){
    if (!$types) return true; // nothing to bind
    // build array of references
    $bind_names = [];
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++){
        // must pass variables by reference
        $bind_names[] = &$params[$i];
    }
    return @call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

// -------------------- AJAX API --------------------
$action = $_REQUEST['action'] ?? null;
if($action){
    $me = require_admin_or_die();
    $adminId = (int)$_SESSION['user_id'];

    // ---------- Recipes DataTables ----------
    if($action === 'recipes_list'){
        $draw = intval($_GET['draw'] ?? 1);
        $start = intval($_GET['start'] ?? 0);
        $length = intval($_GET['length'] ?? 10);
        $search = trim($_GET['search']['value'] ?? '');

        $where = "WHERE 1=1";
        $params = [];
        $types = '';

        if($search !== ''){
            $where .= " AND (r.title LIKE ? OR r.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
            $like = "%{$search}%";
            $params = [$like, $like, $like, $like];
            $types = "ssss";
        }

        // total count
        $totalRow = $mysqli->query("SELECT COUNT(*) c FROM recipes")->fetch_assoc();
        $total = (int)$totalRow['c'];

        // filtered count
        if($search !== ''){
            $stmtC = $mysqli->prepare("SELECT COUNT(*) c FROM recipes r JOIN users u ON r.user_id = u.id $where");
            if($types) stmt_bind_params($stmtC, $types, $params);
            $stmtC->execute();
            $filtered = (int)$stmtC->get_result()->fetch_assoc()['c'];
        } else $filtered = $total;

        // fetch page — add limit params
        $sql = "SELECT r.id, r.title, r.description, r.image, r.approved, r.created_at,
                       CONCAT(u.first_name,' ',u.last_name) AS user_name
                FROM recipes r
                JOIN users u ON r.user_id = u.id
                $where
                ORDER BY r.id DESC
                LIMIT ?, ?";
        // append limits to params
        $params[] = $start;
        $params[] = $length;
        $types .= 'ii';

        $stmt = $mysqli->prepare($sql);
        if(!$stmt) json_resp(['status'=>'error','message'=>'Prepare failed: '.$mysqli->error, 'sql'=>$sql]);
        stmt_bind_params($stmt, $types, $params);
        $stmt->execute();
        $res = $stmt->get_result();

        $data = [];
        while($r = $res->fetch_assoc()){
            $data[] = [
                'id' => (int)$r['id'],
                'title' => $r['title'],
                'description' => mb_substr($r['description'], 0, 80),
                'image' => $r['image'] ? $r['image'] : '',
                'status' => $r['approved'],
                'user_name' => $r['user_name'],
                'created_at' => $r['created_at']
            ];
        }

        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $total,
            "recordsFiltered" => $filtered,
            "data" => $data
        ]);
        exit;
    }

    // ---------- Get single recipe ----------
    if($action === 'get_recipe'){
        $id = (int)($_GET['id'] ?? 0);
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
        $stm = $mysqli->prepare("SELECT id, title, description, image, approved FROM recipes WHERE id = ?");
        $stm->bind_param('i',$id);
        $stm->execute();
        $row = $stm->get_result()->fetch_assoc();
        if(!$row) json_resp(['status'=>'error','message'=>'Not found']);
        json_resp(['status'=>'success','recipe'=>$row]);
    }

    // ---------- Upload image ----------
    function handle_uploaded_image($fileField){
        if(!isset($_FILES[$fileField]) || !$_FILES[$fileField]['tmp_name']) return null;
        $f = $_FILES[$fileField];
        if($f['error'] !== UPLOAD_ERR_OK) return null;
        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        if(!in_array($f['type'],$allowed)) return null;
        $uploadDir = __DIR__ . '/../uploads/recipes/';
        if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
        $fn = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $target = $uploadDir . $fn;
        if(move_uploaded_file($f['tmp_name'],$target)){
            return 'uploads/recipes/' . $fn;
        }
        return null;
    }

    // ---------- Create recipe ----------
    if($action === 'create_recipe'){
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $status = in_array($_POST['status'] ?? 'pending',['pending','approved','rejected']) ? $_POST['status'] : 'pending';
        $user_id = (int)($_POST['user_id'] ?? $adminId);
        if(!$title) json_resp(['status'=>'error','message'=>'Title required']);

        $imgPath = handle_uploaded_image('image');

        $stm = $mysqli->prepare("INSERT INTO recipes (user_id,title,description,image,approved,created_at) VALUES (?,?,?,?,?,NOW())");
        $stm->bind_param('issss',$user_id,$title,$desc,$imgPath,$status);
        if($stm->execute()){
            log_activity($adminId,'create_recipe', json_encode(['id'=>$mysqli->insert_id, 'title'=>$title]));
            json_resp(['status'=>'success','message'=>'Recipe created']);
        } else json_resp(['status'=>'error','message'=>'Insert failed: '.$stm->error]);
    }

    // ---------- Update recipe ----------
    if($action === 'update_recipe'){
        $id = (int)($_POST['id'] ?? 0);
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $status = in_array($_POST['status'] ?? 'pending',['pending','approved','rejected']) ? $_POST['status'] : 'pending';
        if(!$title) json_resp(['status'=>'error','message'=>'Title required']);

        $imgPath = handle_uploaded_image('image');
        if($imgPath){
            $stm = $mysqli->prepare("UPDATE recipes SET title=?, description=?, image=?, approved=? WHERE id = ?");
            $stm->bind_param('ssssi', $title,$desc,$imgPath,$status,$id);
        } else {
            $stm = $mysqli->prepare("UPDATE recipes SET title=?, description=?, approved=? WHERE id = ?");
            $stm->bind_param('sssi', $title,$desc,$status,$id);
        }
        if($stm->execute()){
            log_activity($adminId,'update_recipe', json_encode(['id'=>$id,'title'=>$title]));
            json_resp(['status'=>'success','message'=>'Updated']);
        } else json_resp(['status'=>'error','message'=>'Update failed: '.$stm->error]);
    }

    // ---------- Delete recipe ----------
    if($action === 'delete_recipe'){
        $id = (int)($_POST['id'] ?? 0);
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
        $stm = $mysqli->prepare("DELETE FROM recipes WHERE id = ?");
        $stm->bind_param('i',$id);
        if($stm->execute()){
            log_activity($adminId,'delete_recipe', json_encode(['id'=>$id]));
            json_resp(['status'=>'success','message'=>'Deleted']);
        } else json_resp(['status'=>'error','message'=>'Delete failed: '.$stm->error]);
    }

    // ---------- Bulk actions for recipes ----------
    if($action === 'bulk_recipes'){
        $ids = $_POST['ids'] ?? [];
        $op = $_POST['op'] ?? '';
        if(!is_array($ids) || count($ids)===0) json_resp(['status'=>'error','message'=>'No ids']);
        $ids = array_values(array_map('intval',$ids));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        if($op === 'delete'){
            $sql = "DELETE FROM recipes WHERE id IN ($placeholders)";
            $stmt = $mysqli->prepare($sql);
            $types = str_repeat('i', count($ids));
            if(!stmt_bind_params($stmt, $types, $ids)) json_resp(['status'=>'error','message'=>'Bind failed']);
            if($stmt->execute()){
                log_activity($adminId,'bulk_delete_recipes',json_encode($ids));
                json_resp(['status'=>'success','deleted'=>count($ids)]);
            } else json_resp(['status'=>'error','message'=>'Bulk delete failed: '.$stmt->error]);
        } elseif(in_array($op,['approve','pending','reject'])){
            $new = $op === 'approve' ? 'approved' : ($op === 'reject' ? 'rejected' : 'pending');
            $sql = "UPDATE recipes SET approved = ? WHERE id IN ($placeholders)";
            $stmt = $mysqli->prepare($sql);
            $types = 's' . str_repeat('i', count($ids));
            $params = array_merge([$new], $ids);
            if(!stmt_bind_params($stmt, $types, $params)) json_resp(['status'=>'error','message'=>'Bind failed']);
            if($stmt->execute()){
                log_activity($adminId,'bulk_update_recipes_status', json_encode(['ids'=>$ids,'status'=>$new]));
                json_resp(['status'=>'success','message'=>'Updated']);
            } else json_resp(['status'=>'error','message'=>'Bulk update failed: '.$stmt->error]);
        } else json_resp(['status'=>'error','message'=>'Invalid op']);
    }

    // ---------- Stats ----------
    if($action === 'stats'){
        $rTotal = (int)$mysqli->query("SELECT COUNT(*) c FROM recipes")->fetch_assoc()['c'];
        $rPending = (int)$mysqli->query("SELECT COUNT(*) c FROM recipes WHERE approved='pending'")->fetch_assoc()['c'];
        $rApproved = (int)$mysqli->query("SELECT COUNT(*) c FROM recipes WHERE approved='approved'")->fetch_assoc()['c'];
        $rRejected = (int)$mysqli->query("SELECT COUNT(*) c FROM recipes WHERE approved='rejected'")->fetch_assoc()['c'];
        json_resp(['status'=>'success','total'=>$rTotal,'pending'=>$rPending,'approved'=>$rApproved,'rejected'=>$rRejected]);
    }

    // -------------------- COMMENTS (separate tab) --------------------
    // comments_list - server-side
    if($action === 'comments_list'){
        $draw = intval($_GET['draw'] ?? 1);
        $start = intval($_GET['start'] ?? 0);
        $length = intval($_GET['length'] ?? 10);
        $search = trim($_GET['search']['value'] ?? '');
        $orderColIdx = intval($_GET['order'][0]['column'] ?? 0);
        $orderDir = ($_GET['order'][0]['dir'] ?? 'asc') === 'asc' ? 'ASC' : 'DESC';
        $columns = ['c.id','recipe_title','user_name','c.comment','c.status','c.created_at'];
        $orderCol = $columns[$orderColIdx] ?? 'c.created_at';

        $where = "WHERE 1=1";
        $params = []; $types = '';
        if($search !== ''){
            $where .= " AND (c.comment LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR r.title LIKE ?)";
            $like = "%{$search}%";
            $params = [$like,$like,$like,$like];
            $types = 'ssss';
        }

        $recordsTotal = (int)$mysqli->query("SELECT COUNT(*) c FROM comments")->fetch_assoc()['c'];
        if($where === "WHERE 1=1") $recordsFiltered = $recordsTotal;
        else {
            $sqlCount = "SELECT COUNT(*) c FROM comments c JOIN users u ON c.user_id=u.id JOIN recipes r ON c.recipe_id=r.id $where";
            $stmtC = $mysqli->prepare($sqlCount);
            if($types) stmt_bind_params($stmtC, $types, $params);
            $stmtC->execute();
            $recordsFiltered = (int)$stmtC->get_result()->fetch_assoc()['c'];
        }

        $sql = "SELECT c.id, c.comment, c.status, c.created_at, u.first_name, u.last_name, r.title AS recipe_title
                FROM comments c
                JOIN users u ON c.user_id = u.id
                JOIN recipes r ON c.recipe_id = r.id
                $where ORDER BY {$orderCol} {$orderDir} LIMIT ?, ?";
        $params[] = $start; $params[] = $length; $types .= 'ii';

        $stmt = $mysqli->prepare($sql);
        if(!$stmt) json_resp(['status'=>'error','message'=>'Prepare failed: '.$mysqli->error,'sql'=>$sql]);
        stmt_bind_params($stmt, $types, $params);
        $stmt->execute();
        $res = $stmt->get_result();

        $data = [];
        while($r = $res->fetch_assoc()){
            $data[] = [
                'id' => (int)$r['id'],
                'recipe_title' => $r['recipe_title'],
                'user_name' => trim($r['first_name'].' '.$r['last_name']),
                'comment' => $r['comment'],
                'status' => $r['status'],
                'created_at' => $r['created_at']
            ];
        }

        json_resp(['draw'=>$draw,'recordsTotal'=>$recordsTotal,'recordsFiltered'=>$recordsFiltered,'data'=>$data]);
    }

    // comment actions: approve, pending, reject, delete
    if($action === 'comment_action'){
        $op = $_POST['op'] ?? '';
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if($op === 'delete'){
            if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
            $stm = $mysqli->prepare("DELETE FROM comments WHERE id = ?");
            $stm->bind_param('i',$id);
            if($stm->execute()){ log_activity($adminId,'delete_comment', json_encode(['id'=>$id])); json_resp(['status'=>'success']); }
            else json_resp(['status'=>'error','message'=>'Delete failed: '.$stm->error]);
        } elseif(in_array($op,['approve','pending','reject'])){
            if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
            $new = $op === 'approve' ? 'approved' : ($op === 'reject' ? 'rejected' : 'pending');
            $stm = $mysqli->prepare("UPDATE comments SET status = ? WHERE id = ?");
            $stm->bind_param('si',$new,$id);
            if($stm->execute()){ log_activity($adminId,'change_comment_status', json_encode(['id'=>$id,'status'=>$new])); json_resp(['status'=>'success','status_new'=>$new]); }
            else json_resp(['status'=>'error','message'=>'Failed: '.$stm->error]);
        } else json_resp(['status'=>'error','message'=>'Invalid op']);
    }

    // bulk comments
    if($action === 'bulk_comments'){
        $ids = $_POST['ids'] ?? [];
        $op = $_POST['op'] ?? '';
        if(!is_array($ids) || count($ids)===0) json_resp(['status'=>'error','message'=>'No ids']);
        $ids = array_values(array_map('intval',$ids));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        if($op === 'delete'){
            $sql = "DELETE FROM comments WHERE id IN ($placeholders)";
            $stmt = $mysqli->prepare($sql);
            $types = str_repeat('i', count($ids));
            if(!stmt_bind_params($stmt, $types, $ids)) json_resp(['status'=>'error','message'=>'Bind failed']);
            if($stmt->execute()){ log_activity($adminId,'bulk_delete_comments',json_encode($ids)); json_resp(['status'=>'success','deleted'=>count($ids)]); }
            else json_resp(['status'=>'error','message'=>'Bulk delete failed: '.$stmt->error]);
        } elseif(in_array($op,['approve','pending','reject'])){
            $new = $op === 'approve' ? 'approved' : ($op==='reject'?'rejected':'pending');
            $sql = "UPDATE comments SET status = ? WHERE id IN ($placeholders)";
            $stmt = $mysqli->prepare($sql);
            $types = 's' . str_repeat('i', count($ids));
            $params = array_merge([$new], $ids);
            if(!stmt_bind_params($stmt, $types, $params)) json_resp(['status'=>'error','message'=>'Bind failed']);
            if($stmt->execute()){ log_activity($adminId,'bulk_update_comments', json_encode(['ids'=>$ids,'status'=>$new])); json_resp(['status'=>'success']); }
            else json_resp(['status'=>'error','message'=>'Failed updating: '.$stmt->error]);
        } else json_resp(['status'=>'error','message'=>'Invalid op']);
    }

    // recent activity feed
    if($action === 'recent_activity'){
        $limit = intval($_GET['limit'] ?? 10);
        $res = $mysqli->query("SELECT a.action, a.meta, a.created_at, u.first_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ".intval($limit));
        $rows = [];
        while($r = $res->fetch_assoc()) $rows[] = $r;
        json_resp(['status'=>'success','rows'=>$rows]);
    }

    json_resp(['status'=>'error','message'=>'Unknown action']);
}

// -------------------- Render HTML admin page --------------------
if(!isset($_SESSION['user_id'])){ header('Location: ../frontend/index.php'); exit; }
$me = require_admin_or_die();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin — Recipes | FoodFusion</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <!-- Bootstrap + DataTables -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.css"/>
  <style>
    :root{ --sidebar:#0e2433; --accent:#2a9d8f; --card:#f7fafc; }
    body{ background:linear-gradient(180deg,#e8f1f6,#f7fbfc); font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, Arial;}
    .admin-wrap{ display:flex; min-height:100vh; }
    .sidebar{ width:260px; background:var(--sidebar); color:#fff; padding:2rem 1.4rem; position:fixed; inset:0 auto 0 0; box-shadow:6px 0 30px rgba(2,6,23,0.2); border-right:1px solid rgba(255,255,255,0.03)}
    .brand{ font-weight:700; font-size:1.25rem; margin-bottom:1rem; color:#e6fffa}
    .navlink{ color:#cfeff1; display:block; padding:0.6rem 0.25rem; border-radius:8px; text-decoration:none}
    .navlink:hover{ background:rgba(255,255,255,0.03); color:#fff }
    .main{ margin-left:260px; padding:2rem; width:100%; }

    .stat-card{ border-radius:12px; background:var(--card); box-shadow:0 8px 30px rgba(12,26,40,0.06); padding:1rem; }
    .card{ border-radius:14px; overflow:visible; }

    .sidepanel { position:fixed; right:-520px; top:0; height:100vh; width:520px; background:#fff; box-shadow:-20px 0 50px rgba(12,26,40,0.15); transition: right .35s cubic-bezier(.2,.9,.2,1); z-index:2000; padding:1.4rem; overflow:auto; }
    .sidepanel.open { right:0; }
    .sidepanel .close-btn{ position:absolute; left:12px; top:12px; }

    @media (max-width:900px){
      .sidebar{ display:none; }
      .main{ margin-left:0; padding:1rem; }
      .sidepanel{ width:100%; right:-100%; }
      .sidepanel.open{ right:0; }
    }

    .recipe-thumb { width:70px; height:50px; object-fit:cover; border-radius:8px; }
    .muted { color:#7b8a93; }

    /* make tables scrollable on smaller screens */
    .table-responsive {
      overflow-x: auto;
    }
    
    @media (max-width: 900px){
      .sidebar{
        transform: translateX(-100%);
        transition: transform .3s ease;
        z-index: 3000;
      }
      .sidebar.open{
        transform: translateX(0);
      }
    }

  </style>
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar">
    <div class="brand">FoodFusion Admin</div>
    <nav>
      <a class="navlink" href="dashboard.php">Dashboard</a>
      <a class="navlink" href="users.php">Users</a>
      <a class="navlink active" href="recipes.php">Recipes</a>
      <a class="navlink" href="contact_messages.php">Contact</a>
      <a class="navlink" href="culinary_resources.php">Culinary Resources</a>
      <a class="navlink" href="educational_resources.php">Education Resources</a>
      <a class="navlink" href="../frontend/index.php" target="_blank">View Site</a>
      <hr style="border-color: rgba(255,255,255,0.04)">
      <div class="mt-3 text-white-50"><small>Signed in as</small><div class="mt-1"><strong><?php echo htmlspecialchars($me['first_name']); ?></strong></div></div>
    </nav>
  </aside>

  <main class="main">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <button class="btn btn-outline-dark d-lg-none me-2" id="toggleSidebar">
        ☰
      </button>
      <div>
        <h3 class="mb-0">Recipes Management</h3>
        <p class="text-muted mb-0">Editor, moderation, and comments moderation.</p>
      </div>
      <div class="d-flex gap-2">
        <button id="btnNew" class="btn btn-success">+ Add Recipe</button>
        <button id="btnRefresh" class="btn btn-outline-secondary">Refresh</button>
      </div>
    </div>

    <!-- stats -->
    <div class="row g-3 mb-4">
      <div class="col-md-3"><div class="stat-card"><small class="text-muted">Total recipes</small><h4 id="st_total">—</h4></div></div>
      <div class="col-md-3"><div class="stat-card"><small class="text-muted">Pending</small><h4 id="st_pending">—</h4></div></div>
      <div class="col-md-3"><div class="stat-card"><small class="text-muted">Approved</small><h4 id="st_approved">—</h4></div></div>
      <div class="col-md-3"><div class="stat-card"><small class="text-muted">Rejected</small><h4 id="st_rejected">—</h4></div></div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" id="adminTabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active" id="recipes-tab" data-bs-toggle="tab" data-bs-target="#tab-recipes" type="button" role="tab">Recipes</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="comments-tab" data-bs-toggle="tab" data-bs-target="#tab-comments" type="button" role="tab">Comments</button>
      </li>
    </ul>

    <div class="tab-content">
      <!-- RECIPES TAB -->
      <div class="tab-pane fade show active" id="tab-recipes" role="tabpanel">
        <div class="card mb-3">
          <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
              <div>
                <select id="bulkAction" class="form-select form-select-sm" style="width:auto; display:inline-block;">
                  <option value="">Bulk actions</option>
                  <option value="bulk_approve">Set: Approved</option>
                  <option value="bulk_pending">Set: Pending</option>
                  <option value="bulk_reject">Set: Rejected</option>
                  <option value="bulk_delete">Delete selected</option>
                </select>
                <button id="applyBulk" class="btn btn-sm btn-primary ms-2">Apply</button>
              </div>
              <div>
                <input id="searchInput" class="form-control form-control-sm" placeholder="Quick search..." style="width:260px; display:inline-block;">
              </div>
            </div>

            <div class="table-responsive">
              <table id="recipesTable" class="table table-hover table-borderless" style="width:100%">
                <thead>
                  <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>ID</th>
                    <th>Thumb</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- COMMENTS TAB -->
      <div class="tab-pane fade" id="tab-comments" role="tabpanel">
        <div class="card mb-3">
          <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
              <div>
                <select id="bulkCommentAction" class="form-select form-select-sm" style="width:auto; display:inline-block;">
                  <option value="">Bulk comment actions</option>
                  <option value="bulk_comment_approve">Approve</option>
                  <option value="bulk_comment_pending">Set pending</option>
                  <option value="bulk_comment_reject">Reject</option>
                  <option value="bulk_comment_delete">Delete selected</option>
                </select>
                <button id="applyBulkComments" class="btn btn-sm btn-primary ms-2">Apply</button>
              </div>
              <div><input id="searchComments" class="form-control form-control-sm" placeholder="Search comments..." style="width:260px; display:inline-block;"></div>
            </div>

            <div class="table-responsive">
              <table id="commentsTable" class="table table-hover table-borderless" style="width:100%">
                <thead>
                  <tr>
                    <th><input type="checkbox" id="selectAllComments"></th>
                    <th>ID</th>
                    <th>Recipe</th>
                    <th>User</th>
                    <th>Comment</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-4">
      <h5>Recent admin activity</h5>
      <div id="activityFeed" class="list-group"></div>
    </div>

  </main>
</div>

<!-- Slide-over panel for create/edit recipe -->
<div id="sidePanel" class="sidepanel" role="dialog" aria-hidden="true">
  <button class="btn btn-light close-btn" id="closePanel">&times;</button>
  <h5 id="panelTitle">Edit recipe</h5>
  <form id="sideForm" enctype="multipart/form-data">
    <input type="hidden" name="id" id="s_id">
    <div class="mb-2"><label class="form-label">Title</label><input class="form-control" name="title" id="s_title" required></div>
    <div class="mb-2"><label class="form-label">Description</label><textarea class="form-control" name="description" id="s_description" rows="6"></textarea></div>
    <div class="mb-2"><label class="form-label">Image (optional)</label><input type="file" accept="image/*" name="image" id="s_image" class="form-control"></div>
    <div class="mb-2"><label class="form-label">Status</label>
      <select name="status" id="s_status" class="form-select">
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
      </select>
    </div>
    <div class="d-flex gap-2">
      <button type="submit" class="btn btn-primary">Save</button>
      <button type="button" id="sideCancel" class="btn btn-light">Cancel</button>
    </div>
  </form>
</div>

<!-- libs -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.js"></script>

<script>
(function(){
  const myId = <?php echo (int)$_SESSION['user_id']; ?>;

  // DataTable: Recipes
  const recipesTable = $('#recipesTable').DataTable({
    serverSide: true,
    processing: true,
    ajax: {
      url: 'recipes.php',
      data: function(d){ d.action = 'recipes_list'; },
      type: 'GET'
    },
    columns: [
      { data: 'id', orderable:false, searchable:false, render: d => `<input type="checkbox" class="row-check" data-id="${d}">` },
      { data: 'id' },
      { data: 'image', orderable:false, searchable:false, render: function(d){
          if(d) return `<img src="../${d}" class="recipe-thumb">`; return `<div class="muted">no image</div>`;
        }
      },
      { data: 'title' },
      { data: 'user_name' },
      { data: 'status', render: s => `<span class="badge ${s==='approved'?'bg-success':(s==='rejected'?'bg-danger':'bg-secondary')}">${s}</span>` },
      { data: 'created_at', render: d => d ? new Date(d).toLocaleString() : '-' },
      { data: null, orderable:false, searchable:false, render: function(d){
          return `<div class="btn-group btn-group-sm" role="group">
            <button class="btn btn-outline-primary btn-edit" data-id="${d.id}">Edit</button>
            <button class="btn btn-outline-secondary btn-status" data-id="${d.id}" data-status="${d.status}">${d.status==='approved'?'Set Pending':'Approve'}</button>
            <button class="btn btn-outline-danger btn-delete" data-id="${d.id}">Delete</button>
          </div>`;
        } }
    ],
    order:[[1,'desc']],
    lengthMenu: [10,25,50,100],
    drawCallback: function(){ loadStats(); }
  });

  // DataTable: Comments
  const commentsTable = $('#commentsTable').DataTable({
    serverSide: true,
    processing: true,
    ajax: {
      url: 'recipes.php',
      data: function(d){ d.action = 'comments_list'; },
      type: 'GET'
    },
    columns: [
      { data: 'id', orderable:false, searchable:false, render: d => `<input type="checkbox" class="c-row-check" data-id="${d}">` },
      { data: 'id' },
      { data: 'recipe_title' },
      { data: 'user_name' },
      { data: 'comment', render: d => (d && d.length>120? d.substr(0,120)+'...': d) },
      { data: 'status', render: s => `<span class="badge ${s==='approved'?'bg-success':(s==='rejected'?'bg-danger':'bg-secondary')}">${s}</span>` },
      { data: 'created_at', render: d => d ? new Date(d).toLocaleString() : '-' },
      { data: null, orderable:false, searchable:false, render: function(d){
          return `<div class="btn-group btn-group-sm" role="group">
            <button class="btn btn-outline-primary btn-c-approve" data-id="${d.id}">Approve</button>
            <button class="btn btn-outline-secondary btn-c-pending" data-id="${d.id}">Pending</button>
            <button class="btn btn-outline-danger btn-c-delete" data-id="${d.id}">Delete</button>
          </div>`;
        } }
    ],
    order:[[1,'desc']],
    lengthMenu: [10,25,50]
  });

  // Quick search handlers
  $('#searchInput').on('keyup', function(e){ if(e.key === 'Enter' || this.value.length>2 || this.value.length===0) recipesTable.search(this.value).draw(); });
  $('#searchComments').on('keyup', function(e){ if(e.key === 'Enter' || this.value.length>2 || this.value.length===0) commentsTable.search(this.value).draw(); });

  // Select all checkboxes
  $('#selectAll').on('change', function(){ $('.row-check').prop('checked', this.checked); });
  $('#selectAllComments').on('change', function(){ $('.c-row-check').prop('checked', this.checked); });

  // New recipe
  $('#btnNew').on('click', ()=> {
    $('#panelTitle').text('Create recipe'); $('#sideForm')[0].reset(); $('#s_id').val('');
    openPanel();
  });

  $('#btnRefresh').on('click', ()=> { recipesTable.ajax.reload(); commentsTable.ajax.reload(); loadActivity(); });

  // open panel
  function openPanel(){ $('#sidePanel').addClass('open'); document.body.style.overflow='hidden'; }
  function closePanel(){ $('#sidePanel').removeClass('open'); document.body.style.overflow=''; }

  $('#closePanel,#sideCancel').on('click', closePanel);

  // Edit recipe -> fetch and open
  $('#recipesTable').on('click', '.btn-edit', function(){
    const id = $(this).data('id');
    $.get('recipes.php', { action:'get_recipe', id }, function(resp){
      if(resp.status === 'success'){
        $('#panelTitle').text('Edit recipe');
        $('#s_id').val(resp.recipe.id);
        $('#s_title').val(resp.recipe.title);
        $('#s_description').val(resp.recipe.description);
        $('#s_status').val(resp.recipe.approved || 'pending');
        $('#s_image').val('');
        openPanel();
      } else alert(resp.message || 'Failed to fetch');
    }, 'json');
  });

  // Save (create/update) recipe via AJAX & FormData
  $('#sideForm').on('submit', function(e){
    e.preventDefault();
    const form = document.getElementById('sideForm');
    const fd = new FormData(form);
    const id = $('#s_id').val();
    fd.append('action', id ? 'update_recipe' : 'create_recipe');
    $.ajax({
      url: 'recipes.php',
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json'
    }).done(function(resp){
      if(resp.status === 'success'){ closePanel(); recipesTable.ajax.reload(null,false); loadActivity(); alert(resp.message || 'Saved'); }
      else alert(resp.message || 'Error');
    }).fail(()=> alert('Server error'));
  });

  // toggle status / set approve quickly
  $('#recipesTable').on('click', '.btn-status', function(){
    const id = $(this).data('id');
    const curr = $(this).data('status');
    const op = curr === 'approved' ? 'pending' : 'approve';
    if(!confirm('Change status?')) return;
    $.post('recipes.php', { action:'bulk_recipes', ids: [id], op: (op==='approve'?'approve':'pending') }, function(resp){
      if(resp.status === 'success'){ recipesTable.ajax.reload(null,false); loadActivity(); } else alert(resp.message || 'Error');
    }, 'json');
  });

  // delete single
  $('#recipesTable').on('click', '.btn-delete', function(){
    const id = $(this).data('id');
    if(!confirm('Delete recipe?')) return;
    $.post('recipes.php', { action:'delete_recipe', id }, function(resp){
      if(resp.status === 'success'){ recipesTable.ajax.reload(null,false); loadActivity(); alert('Deleted'); } else alert(resp.message || 'Error');
    }, 'json');
  });

  // Apply bulk recipes
  $('#applyBulk').on('click', function(){
    const act = $('#bulkAction').val();
    if(!act){ alert('Choose bulk action'); return; }
    const ids = $('.row-check:checked').map(function(){ return $(this).data('id'); }).get();
    if(ids.length===0){ alert('Select rows'); return; }
    if(act === 'bulk_delete' && !confirm('Delete selected recipes?')) return;
    let op;
    if(act === 'bulk_delete') op = 'delete';
    if(act === 'bulk_approve') op = 'approve';
    if(act === 'bulk_pending') op = 'pending';
    if(act === 'bulk_reject') op = 'reject';
    $.post('recipes.php', { action:'bulk_recipes', ids, op }, function(resp){
      if(resp.status === 'success'){ recipesTable.ajax.reload(null,false); loadActivity(); alert(resp.message || 'Done'); } else alert(resp.message || 'Error');
    }, 'json');
  });

  // COMMENTS actions
  $('#commentsTable').on('click', '.btn-c-approve', function(){ handleCommentAction($(this).data('id'),'approve'); });
  $('#commentsTable').on('click', '.btn-c-pending', function(){ handleCommentAction($(this).data('id'),'pending'); });
  $('#commentsTable').on('click', '.btn-c-delete', function(){ if(confirm('Delete comment?')) handleCommentAction($(this).data('id'),'delete'); });

  function handleCommentAction(id, op){
    $.post('recipes.php', { action:'comment_action', id, op }, function(resp){
      if(resp.status === 'success'){ commentsTable.ajax.reload(null,false); loadActivity(); } else alert(resp.message || 'Error');
    }, 'json');
  }

  // bulk comments
  $('#applyBulkComments').on('click', function(){
    const act = $('#bulkCommentAction').val();
    if(!act){ alert('Choose bulk action'); return; }
    const ids = $('.c-row-check:checked').map(function(){ return $(this).data('id'); }).get();
    if(ids.length===0){ alert('Select rows'); return; }
    if(act === 'bulk_comment_delete' && !confirm('Delete selected comments?')) return;
    let op;
    if(act === 'bulk_comment_delete') op = 'delete';
    if(act === 'bulk_comment_approve') op = 'approve';
    if(act === 'bulk_comment_pending') op = 'pending';
    if(act === 'bulk_comment_reject') op = 'reject';
    $.post('recipes.php', { action:'bulk_comments', ids, op }, function(resp){
      if(resp.status === 'success'){ commentsTable.ajax.reload(null,false); loadActivity(); alert(resp.message || 'Done'); } else alert(resp.message || 'Error');
    }, 'json');
  });

  // Stats & activity
  function loadStats(){
    $.get('recipes.php', { action:'stats' }, function(r){
      if(r.status === 'success'){
        $('#st_total').text(r.total);
        $('#st_pending').text(r.pending);
        $('#st_approved').text(r.approved);
        $('#st_rejected').text(r.rejected);
      } else {
        $('#st_total,#st_pending,#st_approved,#st_rejected').text('—');
      }
    }, 'json').fail(()=> $('#st_total,#st_pending,#st_approved,#st_rejected').text('—'));
  }

  function loadActivity(){
    $.get('recipes.php', { action:'recent_activity', limit: 8 }, function(r){
      if(r.status === 'success'){
        const el = $('#activityFeed').empty();
        r.rows.forEach(row => {
          const who = row.first_name ? row.first_name : 'System';
          const t = `<div class="list-group-item"><small class="text-muted">${new Date(row.created_at).toLocaleString()}</small><div>${escapeHtml(row.action)} by <strong>${escapeHtml(who)}</strong> ${row.meta?'- '+escapeHtml(row.meta):''}</div></div>`;
          el.append(t);
        });
      }
    }, 'json');
  }

  function escapeHtml(t){ return $('<div>').text(t||'').html(); }
  // initial load
  loadStats(); loadActivity();

  // Sidebar toggle
    $('#toggleSidebar').on('click', function(){
      $('.sidebar').toggleClass('open');
    });

    // Close sidebar on link click (mobile)
    $('.sidebar .navlink').on('click', function(){
      if(window.innerWidth <= 900){
        $('.sidebar').removeClass('open');
      }
    });


})();
</script>
</body>
</html>
