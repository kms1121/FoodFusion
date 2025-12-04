<?php
// admin/contact_messages.php
require_once __DIR__ . '/../backend/db.php';
session_start();
ini_set('display_errors',1);
error_reporting(E_ALL);

// --- helpers ---
function json_resp($arr){ header('Content-Type: application/json'); echo json_encode($arr); exit; }
function require_admin_or_die(){
  global $mysqli;
  if(!isset($_SESSION['user_id'])){ header("Location: ../frontend/index.php"); exit; }
  $uid = (int)$_SESSION['user_id'];
  $stm = $mysqli->prepare("SELECT role, first_name FROM users WHERE id=? LIMIT 1");
  $stm->bind_param('i',$uid); $stm->execute();
  $r = $stm->get_result()->fetch_assoc();
  if(!$r || $r['role']!=='admin'){ header("Location: ../frontend/index.php"); exit; }
  return $r;
}
$me = require_admin_or_die();

// --- AJAX list endpoint ---
if(isset($_GET['action']) && $_GET['action']==='list'){
  $rows = [];
  $res = $mysqli->query("SELECT id, name, email, subject, message, created_at FROM contacts ORDER BY id DESC");
  while($res && $r=$res->fetch_assoc()){ $rows[]=$r; }
  json_resp(['data'=>$rows]);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin — Contact Messages | FoodFusion</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.css"/>
<style>
:root { --sidebar:#0e2433; }
body{ font-family: Inter,system-ui; background:#f7fafc; margin:0; }

/* Layout wrapper */
.admin-wrap{ display:flex; min-height:100vh; }

/* Sidebar */
.sidebar{
  width:260px;
  background:var(--sidebar);
  color:#fff;
  padding:2rem 1.4rem;
  position:fixed;
  inset:0 auto 0 0;
  overflow-y:auto;
  transition:transform .3s ease;
  z-index:1000;
}
.brand{ font-weight:700; margin-bottom:1rem; color:#e6fffa; }
.navlink{ 
  color:#cfeff1; 
  display:block; 
  padding:0.6rem 0.25rem; 
  border-radius:8px; 
  text-decoration:none 
}
.navlink:hover,.navlink.active{ background:rgba(255,255,255,0.05); color:#fff }

/* Main content */
.main{
  margin-left:260px;
  padding:1.5rem;
  width:100%;
  transition:margin-left .3s ease;
}

/* Hamburger button */
.hamburger {
  display:none;
  font-size:24px;
  cursor:pointer;
  background:none;
  border:none;
  color:#333;
}

/* Tables */
.table-responsive{
  overflow-x:auto;
}
#msgTable{
  width:100% !important;
  border-collapse:collapse;
}
#msgTable th, #msgTable td{
  vertical-align:top;
  white-space:normal; /* allow wrapping */
}
#msgTable td.message-cell {
  max-width:300px; /* limit message width */
  word-wrap:break-word;
  white-space:normal;
}

/* 📱 Mobile & Tablet */
@media(max-width:900px){
  .sidebar{
    transform:translateX(-100%);
    position:fixed;
  }
  .sidebar.show{
    transform:translateX(0);
  }
  .main{
    margin-left:0;
    padding:1rem;
  }
  .hamburger {
    display:inline-block;
    margin-bottom:1rem;
  }
}
</style>
</head>
<body>
<div class="admin-wrap">
  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="brand">FoodFusion Admin</div>
    <nav>
      <a class="navlink" href="dashboard.php">Dashboard</a>
      <a class="navlink" href="users.php">Users</a>
      <a class="navlink" href="recipes.php">Recipes</a>
      <a class="navlink active" href="contact_messages.php">Contact</a>
      <a class="navlink" href="culinary_resources.php">Culinary Resources</a>
      <a class="navlink" href="educational_resources.php">Education Resources</a>
      <a class="navlink" href="../frontend/index.php" target="_blank">View Site</a>
      <hr style="border-color:rgba(255,255,255,0.05)">
      <div class="mt-3 text-white-50"><small>Signed in as</small><div><strong><?php echo htmlspecialchars($me['first_name']); ?></strong></div></div>
    </nav>
  </aside>

  <!-- Main content -->
  <main class="main">
    <button class="hamburger" id="toggleSidebar">☰</button>
    <h3>📩 Contact Messages</h3>
    <div class="card mt-3">
      <div class="card-body">
        <div class="table-responsive">
          <table id="msgTable" class="table table-striped" style="width:100%">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Subject</th>
                <th>Message</th>
                <th>Received</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/v/bs5/dt-1.13.6/datatables.min.js"></script>
<script>
$(function(){
  // Init DataTable
  $('#msgTable').DataTable({
    ajax:{ url:'contact_messages.php', data:{action:'list'}, dataSrc:'data' },
    columns:[
      {data:'id'},
      {data:'name'},
      {data:'email'},
      {data:'subject'},
      {data:'message', className:'message-cell', render:d=> $('<div>').text(d).html()},
      {data:'created_at',render:d=> d?new Date(d).toLocaleString():'-'}
    ],
    order:[[0,'desc']]
  });

  // Sidebar toggle
  $('#toggleSidebar').on('click', function(){
    $('#sidebar').toggleClass('show');
  });
});
</script>
</body>
</html>
