<?php
// admin/users.php
// (server-side API + admin page)

require_once __DIR__ . '/../backend/db.php';
ini_set('display_errors',1);
error_reporting(E_ALL);
session_start();

// ---------------------- helpers ----------------------
function json_resp($arr){ header('Content-Type: application/json'); echo json_encode($arr); exit; }
function require_admin_or_die(){
    if(!isset($_SESSION['user_id'])) json_resp(['status'=>'error','message'=>'Not authenticated']);
    global $mysqli;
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
    $stm->execute();
}

// ---------------------- AJAX / API ----------------------
$action = $_REQUEST['action'] ?? null;
if($action){
    // All actions are admin-only
    $me = require_admin_or_die();
    $adminId = (int)$_SESSION['user_id'];

    // ... (All your API handlers unchanged) ...
    // For brevity of this message I include the same handlers you provided earlier.
    // Server-side DataTables list
    if($action === 'server_list'){
        $draw = intval($_GET['draw'] ?? 1);
        $start = intval($_GET['start'] ?? 0);
        $length = intval($_GET['length'] ?? 10);
        $search = trim($_GET['search']['value'] ?? '');
        $orderColIdx = intval($_GET['order'][0]['column'] ?? 0);
        $orderDir = ($_GET['order'][0]['dir'] ?? 'asc') === 'asc' ? 'ASC' : 'DESC';

        $columns = ['id','first_name','email','role','status','created_at'];
        $orderCol = $columns[$orderColIdx] ?? 'created_at';

        $where = "WHERE 1=1";
        $params = [];
        $types = '';

        if($search !== ''){
            $where .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR role LIKE ? OR status LIKE ?)";
            $like = "%{$search}%";
            $params = array_merge($params, [$like,$like,$like,$like,$like]);
            $types .= 'sssss';
        }

        $totalRes = $mysqli->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc();
        $recordsTotal = (int)$totalRes['c'];

        if($where === "WHERE 1=1"){
            $recordsFiltered = $recordsTotal;
        } else {
            $sqlCount = "SELECT COUNT(*) AS c FROM users $where";
            $stm = $mysqli->prepare($sqlCount);
            if($types){
                $stm->bind_param($types, ...$params);
            }
            $stm->execute();
            $recordsFiltered = (int)$stm->get_result()->fetch_assoc()['c'];
        }

        $sql = "SELECT id, first_name, last_name, email, role, status, profile_pic, created_at, failed_attempts FROM users $where
                ORDER BY {$orderCol} {$orderDir} LIMIT ?, ?";
        $params[] = $start; $params[] = $length;
        $types .= 'ii';

        $stm = $mysqli->prepare($sql);
        if($types){
            $bind_names[] = $types;
            for ($i=0; $i<count($params); $i++){
                $bind_name = 'bind' . $i;
                $$bind_name = $params[$i];
                $bind_names[] = &$$bind_name;
            }
            call_user_func_array([$stm, 'bind_param'], $bind_names);
        }
        $stm->execute();
        $res = $stm->get_result();
        $data = [];
        while($r = $res->fetch_assoc()){
            $r['name'] = trim($r['first_name'].' '.$r['last_name']);
            $data[] = $r;
        }

        json_resp([
            'draw'=>$draw,
            'recordsTotal'=>$recordsTotal,
            'recordsFiltered'=>$recordsFiltered,
            'data'=>$data
        ]);
    }

    // Get single user
    if($action === 'get'){
        $id = (int)($_GET['id'] ?? 0);
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
        $stm = $mysqli->prepare("SELECT id, first_name, last_name, email, role, status, profile_pic FROM users WHERE id = ?");
        $stm->bind_param('i',$id);
        $stm->execute();
        $user = $stm->get_result()->fetch_assoc();
        if(!$user) json_resp(['status'=>'error','message'=>'Not found']);
        json_resp(['status'=>'success','user'=>$user]);
    }

    // Create
    if($action === 'create'){
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? 'user',['user','admin'])?$_POST['role']:'user';
        $status = in_array($_POST['status'] ?? 'active',['active','inactive'])?$_POST['status']:'active';

        if(!$first || !$email || !$password) json_resp(['status'=>'error','message'=>'Missing required fields']);

        $stm = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
        $stm->bind_param('s',$email);
        $stm->execute();
        if($stm->get_result()->num_rows) json_resp(['status'=>'error','message'=>'Email already taken']);

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stm = $mysqli->prepare("INSERT INTO users (first_name,last_name,email,password,role,status,created_at) VALUES (?,?,?,?,?,?,NOW())");
        $stm->bind_param('ssssss', $first,$last,$email,$hash,$role,$status);
        if($stm->execute()){
            log_activity($adminId, "create_user", json_encode(['created_user_id'=>$mysqli->insert_id,'email'=>$email]));
            json_resp(['status'=>'success','message'=>'User created']);
        } else {
            json_resp(['status'=>'error','message'=>'Insert failed']);
        }
    }

    // Update
    if($action === 'update'){
        $id = (int)($_POST['id'] ?? 0);
        $first = trim($_POST['first_name'] ?? '');
        $last = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = in_array($_POST['role'] ?? 'user',['user','admin'])?$_POST['role']:'user';
        $status = in_array($_POST['status'] ?? 'active',['active','inactive'])?$_POST['status']:'active';
        if(!$id || !$first || !$email) json_resp(['status'=>'error','message'=>'Missing data']);

        $stm = $mysqli->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $stm->bind_param('si',$email,$id);
        $stm->execute();
        if($stm->get_result()->num_rows) json_resp(['status'=>'error','message'=>'Email used by another']);

        $stm = $mysqli->prepare("UPDATE users SET first_name=?, last_name=?, email=?, role=?, status=? WHERE id = ?");
        $stm->bind_param('sssssi', $first,$last,$email,$role,$status,$id);
        if($stm->execute()){
            log_activity($adminId, "update_user", json_encode(['id'=>$id,'email'=>$email]));
            json_resp(['status'=>'success','message'=>'Updated']);
        } else json_resp(['status'=>'error','message'=>'Update failed']);
    }

    // Toggle status
    if($action === 'toggle_status'){
        $id = (int)($_POST['id'] ?? 0);
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
        $stm = $mysqli->prepare("SELECT status FROM users WHERE id = ?");
        $stm->bind_param('i',$id);
        $stm->execute();
        $row = $stm->get_result()->fetch_assoc();
        if(!$row) json_resp(['status'=>'error','message'=>'Not found']);
        $new = ($row['status']==='active') ? 'inactive' : 'active';
        $stm = $mysqli->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stm->bind_param('si', $new, $id);
        if($stm->execute()){
            log_activity($adminId, "toggle_status", json_encode(['id'=>$id,'new'=>$new]));
            json_resp(['status'=>'success','new_status'=>$new]);
        } else json_resp(['status'=>'error','message'=>'Failed to update']);
    }

    // Change role
    if($action === 'change_role'){
        $id = (int)($_POST['id'] ?? 0);
        $role = in_array($_POST['role'] ?? 'user',['user','admin'])?$_POST['role']:'user';
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
        $stm = $mysqli->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stm->bind_param('si',$role,$id);
        if($stm->execute()){
            log_activity($adminId, "change_role", json_encode(['id'=>$id,'role'=>$role]));
            json_resp(['status'=>'success','role'=>$role]);
        } else json_resp(['status'=>'error','message'=>'Failed']);
    }

    // Delete
    if($action === 'delete'){
        $id = (int)($_POST['id'] ?? 0);
        if(!$id) json_resp(['status'=>'error','message'=>'Invalid id']);
        if($id === $adminId) json_resp(['status'=>'error','message'=>'Cannot delete your own admin account']);
        $stm = $mysqli->prepare("DELETE FROM users WHERE id = ?");
        $stm->bind_param('i',$id);
        if($stm->execute()){
            log_activity($adminId, "delete_user", json_encode(['id'=>$id]));
            json_resp(['status'=>'success','message'=>'Deleted']);
        } else json_resp(['status'=>'error','message'=>'Delete failed']);
    }

    // Bulk delete
    if($action === 'bulk_delete'){
        $ids = $_POST['ids'] ?? [];
        if(!is_array($ids) || count($ids)===0) json_resp(['status'=>'error','message'=>'No ids']);
        $ids = array_filter(array_map('intval',$ids));
        $ids = array_values(array_diff($ids, [$adminId]));
        if(count($ids)===0) json_resp(['status'=>'error','message'=>'No deletable ids (you cannot delete yourself)']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $stmStr = "DELETE FROM users WHERE id IN ($placeholders)";
        $stm = $mysqli->prepare($stmStr);
        $bind_names[] = $types;
        for($i=0;$i<count($ids);$i++){ $bind_name = "b".$i; $$bind_name = $ids[$i]; $bind_names[] = &$$bind_name; }
        call_user_func_array([$stm,'bind_param'], $bind_names);
        if($stm->execute()){
            log_activity($adminId, "bulk_delete", json_encode(['ids'=>$ids]));
            json_resp(['status'=>'success','deleted'=>count($ids)]);
        } else json_resp(['status'=>'error','message'=>'Bulk delete failed']);
    }

    // Bulk role
    if($action === 'bulk_role'){
        $ids = $_POST['ids'] ?? [];
        $newRole = in_array($_POST['role'] ?? 'user',['user','admin'])?$_POST['role']:'user';
        if(!is_array($ids) || count($ids)===0) json_resp(['status'=>'error','message'=>'No ids']);
        $ids = array_filter(array_map('intval',$ids));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = 's' . str_repeat('i', count($ids));
        $stmStr = "UPDATE users SET role = ? WHERE id IN ($placeholders)";
        $stm = $mysqli->prepare($stmStr);
        $bind_names = [];
        $bind_names[] = $types;
        $a0 = $newRole; $bind_names[] = &$a0;
        for($i=0;$i<count($ids);$i++){ $bind_name = "c".$i; $$bind_name = $ids[$i]; $bind_names[] = &$$bind_name; }
        call_user_func_array([$stm,'bind_param'], $bind_names);
        if($stm->execute()){
            log_activity($adminId, "bulk_role_change", json_encode(['ids'=>$ids,'role'=>$newRole]));
            json_resp(['status'=>'success','message'=>'Roles updated']);
        } else json_resp(['status'=>'error','message'=>'Failed updating roles']);
    }

    // Stats
    if($action === 'stats'){
        $rTotal = $mysqli->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];
        $rActive = $mysqli->query("SELECT COUNT(*) c FROM users WHERE status='active'")->fetch_assoc()['c'];
        $rInactive = $mysqli->query("SELECT COUNT(*) c FROM users WHERE status='inactive'")->fetch_assoc()['c'];
        $rAdmins = $mysqli->query("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch_assoc()['c'];
        json_resp([
            'status'=>'success',
            'total'=>$rTotal,
            'active'=>$rActive,
            'inactive'=>$rInactive,
            'admins'=>$rAdmins
        ]);
    }

    // Recent activity
    if($action === 'recent_activity'){
        $limit = intval($_GET['limit'] ?? 10);
        $res = $mysqli->query("SELECT action, meta, created_at FROM activity_log ORDER BY id DESC LIMIT $limit");
        $rows = [];
        while($r=$res->fetch_assoc()){ $rows[]=$r; }
        json_resp(['status'=>'success','rows'=>$rows]);
    }

    json_resp(['status'=>'error','message'=>'Unknown action']);
}

// ---------------------- render HTML page ----------------------
header('Content-Type: text/html; charset=utf-8');
if(!isset($_SESSION['user_id'])){ header('Location: ../frontend/index.php'); exit; }
$me = require_admin_or_die();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin — Users | FoodFusion</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- DataTables -->
  <link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.css"/>
  <style>
    :root{
      --sidebar-width: 260px;
      --sidebar-bg: #0e2433;
      --accent:#2a9d8f;
      --card:#f7fafc;
    }

    html,body{ height:100%; }
    body{ font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; background:#f8fafc; margin:0; }

    /* Container */
    .admin-wrap{ min-height:100vh; }

    /* Sidebar (fixed on desktop; off-canvas on mobile) */
    .sidebar{
      width:var(--sidebar-width);
      background:var(--sidebar-bg);
      color:#fff;
      padding:1.5rem;
      position:fixed;
      top:0; left:0; bottom:0;
      box-shadow: 6px 0 30px rgba(2,6,23,0.12);
      z-index:1000;
      transition: left .28s ease, transform .28s ease;
    }
    .sidebar .brand{ font-weight:700; font-size:1.3rem; margin-bottom:1rem; color:#e6fffa; }
    .sidebar a{ color:#cfeff1; display:block; padding:0.6rem; border-radius:8px; text-decoration:none; }
    .sidebar a:hover,.sidebar a.active{ background:rgba(255,255,255,0.06); color:#fff; }

    /* Main content sits to the right of the sidebar on desktop */
    .main{
      margin-left: var(--sidebar-width);
      padding:2rem;
      transition: margin-left .28s ease, width .28s ease;
      min-height:100vh;
      box-sizing:border-box;
    }

    /* If sidebar should be hidden/collapsed on desktop, add this class to main */
    .main.no-sidebar { margin-left: 0; }

    /* Toggle button for small screens */
    .toggle-btn{
      display:none;
      position:fixed;
      top:14px;
      left:14px;
      z-index:1105;
      font-size:1.15rem;
      background:var(--accent);
      color:#fff;
      border:none;
      padding:8px 10px;
      border-radius:6px;
      box-shadow: 0 6px 18px rgba(42,157,143,0.15);
    }

    /* Off-canvas mobile behavior: push sidebar off-screen unless .open */
    .sidebar.offcanvas{ left: calc(-1 * var(--sidebar-width)); }
    .sidebar.offcanvas.open{ left: 0; z-index:2000; }

    /* Backdrop used for mobile */
    .backdrop { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.36); z-index:1990; }
    .backdrop.show { display:block; }

    /* Slide-over panel (unchanged) */
    .sidepanel{
      position:fixed; right:-500px; top:0; height:100vh; width:450px; background:#fff;
      box-shadow:-20px 0 50px rgba(12,26,40,0.15); transition:right .35s ease; z-index:2100; padding:1.4rem; overflow-y:auto;
    }
    .sidepanel.open{ right:0; }
    .sidepanel .close-btn{ position:absolute; left:12px; top:12px; }

    /* Responsive: on small screens hide sidebar by default and show the toggle button */
    @media (max-width: 991px) {
      /* Sidebar (default = visible on desktop) */
.sidebar {
  width: var(--sidebar-width);
  background: var(--sidebar-bg);
  color: #fff;
  padding: 1.5rem;
  position: fixed;
  top: 0; left: 0; bottom: 0;
  z-index: 1000;
  transition: transform .28s ease;
}

/* Mobile/Tablet (offcanvas hidden by default) */
.sidebar.offcanvas {
  transform: translateX(-100%);
}
.sidebar.offcanvas.open {
  transform: translateX(0);
  z-index: 2050;
}
 /* no transform needed but keep stable */
      .main{ margin-left: 0; padding:1rem; }
      .toggle-btn{ display:block; }
      .backdrop{ display:none; }
    }

    /* Small style tweaks for table container */
    .stat-card{ border-radius:12px; background:var(--card); box-shadow:0 4px 15px rgba(0,0,0,0.06); padding:1rem; }
    .card{ border-radius:14px; overflow:visible; }
    .table-responsive { overflow:auto; }
  </style>
</head>
<body>

<!-- Toggle button (visible on small screens) -->

<div class="admin-wrap">
  <!-- Sidebar: use offcanvas class so it's off-screen on small screens -->
  <aside class="sidebar offcanvas" id="sidebar" role="navigation">
    <div class="brand">FoodFusion Admin</div>
    <nav>
      <a class="navlink" href="dashboard.php">Dashboard</a>
      <a class="navlink active" href="users.php">Users</a>
      <a class="navlink" href="recipes.php">Recipes</a>
      <a class="navlink" href="contact_messages.php">Contact</a>
      <a class="navlink" href="culinary_resources.php">Culinary Resources</a>
      <a class="navlink" href="educational_resources.php">Education Resources</a>
      <a class="navlink" href="../frontend/index.php" target="_blank">View Site</a>
    </nav>

    <hr style="border-color: rgba(255,255,255,0.04); margin-top:1rem;">
    <div class="mt-3 text-white-50"><small>Signed in as</small>
      <div class="mt-1"><strong><?php echo htmlspecialchars($me['first_name']); ?></strong></div>
    </div>
  </aside>

  <!-- Backdrop for mobile drawer -->
  <div id="backdrop" class="backdrop" aria-hidden="true"></div>
  <button class="toggle-btn" id="toggleSidebarBtn" aria-label="Toggle sidebar">☰</button>

  <!-- Main: no static 'full' class — JS will adjust based on viewport -->
  <main class="main" id="main">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h3 class="mb-0">Users Management</h3>
        <p class="text-muted mb-0">Manage site users — search, bulk actions, and audit logs.</p>
      </div>
      <div class="d-flex gap-2">
        <button id="btnNew" class="btn btn-success">+ Create user</button>
        <button id="btnRefresh" class="btn btn-outline-secondary">Refresh</button>
      </div>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
      <div class="col-md-3 col-6"><div class="stat-card"><small class="text-muted">Total</small><h4 id="st_total">—</h4></div></div>
      <div class="col-md-3 col-6"><div class="stat-card"><small class="text-muted">Active</small><h4 id="st_active">—</h4></div></div>
      <div class="col-md-3 col-6"><div class="stat-card"><small class="text-muted">Inactive</small><h4 id="st_inactive">—</h4></div></div>
      <div class="col-md-3 col-6"><div class="stat-card"><small class="text-muted">Admins</small><h4 id="st_admins">—</h4></div></div>
    </div>

    <!-- Table Card -->
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between mb-2">
          <div class="mb-2">
            <select id="bulkAction" class="form-select form-select-sm d-inline-block" style="width:auto;">
              <option value="">Bulk actions</option>
              <option value="bulk_delete">Delete selected</option>
              <option value="bulk_role_user">Set role: user</option>
              <option value="bulk_role_admin">Set role: admin</option>
            </select>
            <button id="applyBulk" class="btn btn-sm btn-primary ms-2">Apply</button>
          </div>
          <div class="mb-2">
            <input id="searchInput" class="form-control form-control-sm d-inline-block" placeholder="Quick search..." style="width:220px;">
          </div>
        </div>

        <div class="table-responsive">
          <table id="usersTable" class="table table-hover table-borderless nowrap" style="width:100%">
            <thead>
              <tr>
                <th><input type="checkbox" id="selectAll"></th>
                <th>ID</th>
                <th>Avatar</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

      </div>
    </div>

    <!-- Activity -->
    <div class="mt-4">
      <h5>Recent admin activity</h5>
      <div id="activityFeed" class="list-group"></div>
    </div>
  </main>
</div>

<!-- Slide-over panel -->
<div id="sidePanel" class="sidepanel">
  <button class="btn btn-light close-btn" id="closePanel" aria-label="Close">&times;</button>
  <h5 id="panelTitle">Edit user</h5>
  <form id="sideForm" class="mt-3">
    <input type="hidden" name="id" id="s_id">
    <div class="mb-2"><label class="form-label">First name</label><input class="form-control" name="first_name" id="s_first" required></div>
    <div class="mb-2"><label class="form-label">Last name</label><input class="form-control" name="last_name" id="s_last"></div>
    <div class="mb-2"><label class="form-label">Email</label><input class="form-control" name="email" id="s_email" type="email" required></div>
    <div class="mb-2" id="passwordRow"><label class="form-label">Password</label><input class="form-control" name="password" id="s_password" placeholder="Only set to change"></div>
    <div class="mb-2"><label class="form-label">Role</label>
      <select name="role" id="s_role" class="form-select">
        <option value="user">User</option>
        <option value="admin">Admin</option>
      </select>
    </div>
    <div class="mb-2"><label class="form-label">Status</label>
      <select name="status" id="s_status" class="form-select">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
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
/*
  Layout behavior summary:
  - On desktop (width > 991px) the sidebar is visible and the main area is pushed using margin-left.
  - On mobile (<= 991px) the sidebar is off-canvas; clicking the toggle shows it with a backdrop.
  - The code below sets the initial layout and responds to resize.
*/

(function(){
  const BREAK = 991;
  const sidebar = document.getElementById('sidebar');
  const main = document.getElementById('main');
  const toggleBtn = document.getElementById('toggleSidebarBtn');
  const backdrop = document.getElementById('backdrop');

  // Utility to detect desktop vs mobile
  function isDesktop(){ return window.innerWidth > BREAK; }

  // Set initial layout depending on viewport size
  function applyLayoutOnLoad(){
    if(isDesktop()){
      // Desktop: ensure sidebar is visible and not off-canvas, main gets margin-left
      sidebar.classList.remove('offcanvas', 'open');
      sidebar.classList.remove('open'); // just in case
      // make sure left is 0 (since offcanvas removed it's already positioned)
      main.classList.remove('no-sidebar');
      backdrop.classList.remove('show');
      document.body.style.overflow = '';
    } else {
      // Mobile: put sidebar off-canvas
      if(!sidebar.classList.contains('offcanvas')) sidebar.classList.add('offcanvas');
      sidebar.classList.remove('open');
      main.classList.add('no-sidebar');
      backdrop.classList.remove('show');
      document.body.style.overflow = '';
    }
  }

  // Toggle for mobile
  function openSidebarMobile(){
    sidebar.classList.add('open');
    backdrop.classList.add('show');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebarMobile(){
    sidebar.classList.remove('open');
    backdrop.classList.remove('show');
    document.body.style.overflow = '';
  }

  // Toggle handler (mobile)
  toggleBtn.addEventListener('click', function(e){
    if(isDesktop()){
      // optional: implement desktop collapse in future. For now, do nothing on desktop toggle.
      // You can implement collapse/expand on desktop by toggling a class that sets .main.no-sidebar
      return;
    }
    if(sidebar.classList.contains('open')) closeSidebarMobile();
    else openSidebarMobile();
  });

  // clicking backdrop closes sidebar
  backdrop.addEventListener('click', function(){ closeSidebarMobile(); });

  // respond to resize: reapply appropriate layout (avoids leftover classes)
  let resizeTimer = null;
  window.addEventListener('resize', function(){
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function(){
      applyLayoutOnLoad();
    }, 120);
  });

  // initial apply
  applyLayoutOnLoad();

  /* ---------- DataTables & page logic (kept from your original script) ---------- */
  const myId = <?php echo (int)$_SESSION['user_id']; ?>;
  const table = $('#usersTable').DataTable({
    serverSide: true,
    processing: true,
    ajax: {
      url: 'users.php',
      data: function(d){ d.action = 'server_list'; },
      type: 'GET'
    },
    columns: [
      { data: 'id', orderable:false, searchable:false, render: function(d){ return `<input type="checkbox" class="row-check" data-id="${d}">`; } },
      { data: 'id' },
      { data: 'profile_pic', orderable:false, searchable:false, render: function(d){ let src = d ? '../uploads/'+d : 'https://via.placeholder.com/48?text=U'; return `<img src="${src}" style="width:40px;height:40px;border-radius:8px;object-fit:cover">`; } },
      { data: null, render: d => `<strong>${escapeHtml(d.first_name || '')} ${escapeHtml(d.last_name || '')}</strong>` },
      { data: 'email' },
      { data: 'role', render: r => `<span class="badge ${r==='admin'?'bg-danger':'bg-primary'}">${escapeHtml(r)}</span>` },
      { data: 'status', render: s => `<span class="badge ${s==='active'?'bg-success':'bg-secondary'}">${escapeHtml(s)}</span>` },
      { data: 'created_at', render: d => d? new Date(d).toLocaleString() : '-' },
      { data: null, orderable:false, searchable:false, render: function(d){
          return `<div class="btn-group btn-group-sm" role="group">
            <button class="btn btn-outline-primary btn-edit" data-id="${d.id}">Edit</button>
            <button class="btn btn-outline-secondary btn-toggle" data-id="${d.id}">${d.status==='active'?'Deactivate':'Activate'}</button>
            <button class="btn btn-outline-danger btn-delete" data-id="${d.id}">Delete</button>
          </div>`;
        }
      }
    ],
    order:[[1,'desc']],
    lengthMenu: [10,25,50,100],
    drawCallback: function(){ updateStats(); }
  });

  function escapeHtml(t){ return $('<div>').text(t).html(); }

  $('#searchInput').on('keyup', function(e){ if(e.key === 'Enter' || this.value.length>2 || this.value.length===0) table.search(this.value).draw(); });
  $('#selectAll').on('change', function(){ $('.row-check').prop('checked', this.checked); });
  $('#btnRefresh').on('click', ()=> table.ajax.reload());

  $('#btnNew').on('click', ()=> {
    $('#panelTitle').text('Create user');
    $('#sideForm')[0].reset();
    $('#s_id').val('');
    $('#passwordRow').show();
    openPanel();
  });

  $('#usersTable').on('click', '.btn-edit', function(){
    const id = $(this).data('id');
    $.get('users.php', { action:'get', id }, function(resp){
      if(resp.status === 'success'){
        const u = resp.user;
        $('#panelTitle').text('Edit user');
        $('#s_id').val(u.id);
        $('#s_first').val(u.first_name);
        $('#s_last').val(u.last_name);
        $('#s_email').val(u.email);
        $('#s_role').val(u.role);
        $('#s_status').val(u.status);
        $('#s_password').val('');
        $('#passwordRow').hide();
        openPanel();
      } else alert(resp.message || 'Failed');
    }, 'json');
  });

  $('#sideForm').on('submit', function(e){
    e.preventDefault();
    const id = $('#s_id').val();
    const formData = $(this).serializeArray();
    let post = {};
    formData.forEach(x => post[x.name] = x.value);
    if(id){ post.action = 'update'; }
    else { post.action = 'create'; if(!post.password) { alert('Password required for new user'); return; } }
    $.post('users.php', post, function(resp){
      if(resp.status === 'success'){
        closePanel();
        table.ajax.reload(null,false);
        loadActivity();
        alert(resp.message || 'Saved');
      } else alert(resp.message);
    }, 'json').fail(()=> alert('Server error'));
  });

  $('#sideCancel, #closePanel').on('click', closePanel);
  function openPanel(){ $('#sidePanel').addClass('open'); document.body.style.overflow='hidden'; }
  function closePanel(){ $('#sidePanel').removeClass('open'); document.body.style.overflow=''; }

  $('#usersTable').on('click', '.btn-toggle', function(){
    const id = $(this).data('id');
    if(!confirm('Change status?')) return;
    $.post('users.php', { action:'toggle_status', id }, function(resp){
      if(resp.status === 'success') table.ajax.reload(null,false), loadActivity();
      else alert(resp.message);
    }, 'json').fail(()=> alert('err'));
  });

  $('#usersTable').on('click', '.btn-delete', function(){
    const id = $(this).data('id');
    if(id === myId){ alert('Cannot delete your own account'); return; }
    if(!confirm('Delete user?')) return;
    $.post('users.php', { action:'delete', id }, function(resp){
      if(resp.status === 'success') table.ajax.reload(null,false), loadActivity(), alert('Deleted');
      else alert(resp.message);
    }, 'json').fail(()=> alert('err'));
  });

  $('#applyBulk').on('click', function(){
    const act = $('#bulkAction').val();
    if(!act){ alert('Choose bulk action'); return; }
    const ids = $('.row-check:checked').map(function(){ return $(this).data('id'); }).get();
    if(ids.length===0) { alert('Select rows'); return; }

    if(act === 'bulk_delete'){
      if(!confirm('Delete selected users?')) return;
      $.post('users.php', { action:'bulk_delete', ids }, function(resp){
        if(resp.status==='success'){ table.ajax.reload(null,false); loadActivity(); alert('Deleted: '+resp.deleted); } else alert(resp.message);
      }, 'json');
    } else if(act === 'bulk_role_user' || act === 'bulk_role_admin'){
      const role = act === 'bulk_role_admin' ? 'admin' : 'user';
      $.post('users.php', { action:'bulk_role', ids, role }, function(resp){
        if(resp.status==='success'){ table.ajax.reload(null,false); loadActivity(); alert(resp.message || 'Roles updated'); } else alert(resp.message);
      }, 'json');
    }
  });

  function updateStats(){
    $.get('users.php', { action:'stats' }, function(r){
      if(r.status==='success'){
        $('#st_total').text(r.total);
        $('#st_active').text(r.active);
        $('#st_inactive').text(r.inactive);
        $('#st_admins').text(r.admins);
      }
    }, 'json');
  }

  function loadActivity(){
    $.get('users.php', { action:'recent_activity', limit:10 }, function(r){
      if(r.status==='success'){
        const el = $('#activityFeed').empty();
        r.rows.forEach(row=>{
          const t = `<div class="list-group-item"><small class="text-muted">${new Date(row.created_at).toLocaleString()}</small><div>${escapeHtml(row.action)} ${row.meta?'- '+escapeHtml(row.meta):''}</div></div>`;
          el.append(t);
        });
      }
    }, 'json');
  }

  updateStats(); loadActivity();
})();
</script>
</body>
</html>
