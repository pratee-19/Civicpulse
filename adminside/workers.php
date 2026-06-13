<?php
session_start();
include "config.php";

if(!isset($_SESSION['admin_id'])){
header("Location: adminlogin.php");
exit;
}

$admin_id = $_SESSION['admin_id'];

/* GET ADMIN INFO */
$stmt = $conn->prepare("SELECT * FROM admin WHERE admin_id=?");
$stmt->bind_param("i",$admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

$dept_id = $admin['dept_id'];

/* ADD WORKER */
if(isset($_POST['add_worker'])){

$name = $_POST['name'];
$phone = $_POST['phone'];

/* FIX: SAFE NULL HANDLING */
$lat = ($_POST['latitude'] !== '' && isset($_POST['latitude']))
        ? floatval($_POST['latitude'])
        : NULL;

$lng = ($_POST['longitude'] !== '' && isset($_POST['longitude']))
        ? floatval($_POST['longitude'])
        : NULL;

/* INSERT */
$stmt = $conn->prepare("
INSERT INTO workers(name,phone,department_id,status,latitude,longitude)
VALUES(?,?,?,'Available',?,?)
");

if(!$stmt){
    die("Prepare failed: " . $conn->error);
}

/* FIX: safer binding (IMPORTANT CHANGE) */
$stmt->bind_param("ssidd", $name, $phone, $dept_id, $lat, $lng);

if(!$stmt->execute()){
    die("Execute failed: " . $stmt->error);
}

header("Location: workers.php");
exit;
}

/* TOGGLE STATUS */
if(isset($_GET['toggle'])){
$id = intval($_GET['toggle']);

$conn->query("
UPDATE workers
SET status = IF(status='Available','Busy','Available')
WHERE worker_id=$id
");

header("Location: workers.php");
exit;
}

/* DELETE WORKER */
if(isset($_GET['delete'])){
$id = intval($_GET['delete']);
$conn->query("DELETE FROM workers WHERE worker_id=$id");
header("Location: workers.php");
exit;
}

/* FETCH WORKERS */
$stmt = $conn->prepare("
SELECT * FROM workers
WHERE department_id=?
ORDER BY name
");

$stmt->bind_param("i",$dept_id);
$stmt->execute();
$workers = $stmt->get_result();

?>

<!DOCTYPE html>
<html>
<head>

<title>Workers Management</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<style>
body{background:#eef2f7;font-family:Segoe UI;}
.sidebar{width:250px;height:100vh;background:#0f172a;position:fixed;padding:25px;color:white;}
.sidebar a{display:block;color:#cbd5f5;padding:10px;text-decoration:none;border-radius:6px;margin-bottom:5px;}
.sidebar a:hover{background:#1e293b;color:white;}
.main{margin-left:270px;padding:30px;}
.card{border:none;border-radius:14px;}
.status-available{background:#16a34a;color:white;padding:4px 10px;border-radius:6px;}
.status-busy{background:#dc2626;color:white;padding:4px 10px;border-radius:6px;}
.badge-loc{background:#2563eb;color:white;padding:3px 8px;border-radius:6px;font-size:12px;}
.badge-noloc{background:#6b7280;color:white;padding:3px 8px;border-radius:6px;font-size:12px;}
</style>

</head>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<body>

<div class="sidebar">
<h4>CivicPulse</h4>
<p><strong><?php echo $admin['name']; ?></strong></p>
<hr>
<a href="dashboard.php">Dashboard</a>
<a href="workers.php">Workers</a>
<a href="reports.php">Reports</a>
<a href="logout.php">Logout</a>
</div>

<div class="main">

<div class="d-flex justify-content-between mb-4">
<h3>Department Workers</h3>

<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWorker">
Add Worker
</button>
</div>

<div class="card shadow p-4">

<table class="table table-hover">

<thead class="table-dark">
<tr>
<th>ID</th>
<th>Name</th>
<th>Phone</th>
<th>Location</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>

<tbody>

<?php while($w = $workers->fetch_assoc()){ ?>

<tr>
<td><?= $w['worker_id'] ?></td>
<td><?= htmlspecialchars($w['name']) ?></td>
<td><?= htmlspecialchars($w['phone']) ?></td>

<td>
<?php if($w['latitude'] && $w['longitude']){ ?>
<span class="badge-loc">Set</span>
<?php } else { ?>
<span class="badge-noloc">Not Set</span>
<?php } ?>
</td>

<td>
<?php
echo $w['status']=="Available"
? "<span class='status-available'>Available</span>"
: "<span class='status-busy'>Busy</span>";
?>
</td>

<td>
<a href="?toggle=<?= $w['worker_id'] ?>" class="btn btn-warning btn-sm">↻</a>
<a href="?delete=<?= $w['worker_id'] ?>" class="btn btn-danger btn-sm">🗑</a>
</td>

</tr>

<?php } ?>

</tbody>

</table>

</div>
</div>

<!-- ADD WORKER MODAL -->
<div class="modal fade" id="addWorker">
<div class="modal-dialog">
<div class="modal-content">

<form method="POST">

<div class="modal-header">
<h5>Add Worker</h5>
<button class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">

<input type="text" name="name" class="form-control mb-2" placeholder="Name" required>
<input type="text" name="phone" class="form-control mb-2" placeholder="Phone" required>

<button type="button" class="btn btn-outline-primary w-100 mb-2" onclick="getLocation()">
📍 Get Current Location
</button>

<input type="text" id="lat" name="latitude" class="form-control mb-2" placeholder="Latitude" readonly>
<input type="text" id="lng" name="longitude" class="form-control mb-2" placeholder="Longitude" readonly>

</div>

<div class="modal-footer">
<button class="btn btn-primary" name="add_worker">Save</button>
</div>

</form>

</div>
</div>
</div>

<script>
function getLocation(){
    if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(pos=>{
            document.getElementById('lat').value = pos.coords.latitude;
            document.getElementById('lng').value = pos.coords.longitude;
        });
    } else {
        alert("Location not supported");
    }
}
</script>

</body>
</html>