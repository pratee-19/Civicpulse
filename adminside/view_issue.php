<?php
session_start();
include "config.php";

if(!isset($_SESSION['admin_id'])){
header("Location: adminlogin.php");
exit;
}

$admin_id = $_SESSION['admin_id'];

/* ISSUE ID VALIDATION */
if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
die("Invalid issue ID");
}

$issue_id = $_GET['id'];

/* ============================= */
/* DISTANCE FUNCTION             */
/* ============================= */
function distance($lat1,$lon1,$lat2,$lon2){
    $earth = 6371;

    $dLat = deg2rad($lat2-$lat1);
    $dLon = deg2rad($lon2-$lon1);

    $a = sin($dLat/2)*sin($dLat/2) +
         cos(deg2rad($lat1))*cos(deg2rad($lat2)) *
         sin($dLon/2)*sin($dLon/2);

    $c = 2 * atan2(sqrt($a),sqrt(1-$a));
    return $earth*$c;
}

/* GET ISSUE DETAILS */
$stmt = $conn->prepare("
SELECT i.*, d.dept_name
FROM issues i
JOIN departments d ON i.department_id=d.dept_id
WHERE i.id=?
");

$stmt->bind_param("i",$issue_id);
$stmt->execute();
$issue = $stmt->get_result()->fetch_assoc();

if(!$issue){
die("Issue not found");
}

/* ============================= */
/* AUTO ASSIGN (FIXED VERSION)   */
/* ============================= */

if(strtolower($issue['status']) == "open" && empty($issue['assigned_worker_id'])){

    if($issue['latitude'] === null || $issue['longitude'] === null){
        die("Issue location missing");
    }

    $issue_lat = (float)$issue['latitude'];
    $issue_lon = (float)$issue['longitude'];
    $dept_id = (int)$issue['department_id'];

    $workers = $conn->query("
        SELECT * FROM workers 
        WHERE department_id=$dept_id AND status='Available'
    ");

    if(!$workers || $workers->num_rows == 0){
        die("No available workers found");
    }

    $nearest_worker = null;
    $min_distance = PHP_FLOAT_MAX;

    while($w = $workers->fetch_assoc()){

        if($w['latitude'] === null || $w['longitude'] === null) continue;

        $worker_lat = (float)$w['latitude'];
        $worker_lon = (float)$w['longitude'];

        $dist = distance(
            $issue_lat,
            $issue_lon,
            $worker_lat,
            $worker_lon
        );

        if($dist < $min_distance){
            $min_distance = $dist;
            $nearest_worker = $w;
        }
    }

    if($nearest_worker){

        $wid = (int)$nearest_worker['worker_id'];

        $check = $conn->query("
            SELECT 1 FROM work_assignments 
            WHERE issue_id=$issue_id 
            LIMIT 1
        ");

        if($check->num_rows == 0){

            $conn->query("
                INSERT INTO work_assignments(issue_id,worker_id,assigned_by,status)
                VALUES($issue_id,$wid,$admin_id,'Assigned')
            ");

            $conn->query("
                UPDATE issues 
                SET status='In Progress',
                    assigned_worker_id=$wid
                WHERE id=$issue_id
            ");

            $conn->query("
                UPDATE workers 
                SET status='Busy'
                WHERE worker_id=$wid
            ");
        }

        header("Location: view_issue.php?id=".$issue_id);
        exit;
    }
}

/* GET ASSIGNMENT HISTORY */
$stmt = $conn->prepare("
SELECT wa.*, w.name AS worker_name, w.phone
FROM work_assignments wa
JOIN workers w ON wa.worker_id = w.worker_id
WHERE wa.issue_id=?
ORDER BY wa.assigned_at DESC
");

$stmt->bind_param("i",$issue_id);
$stmt->execute();
$assignments = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>

<title>Issue Details</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<style>
body{background:#eef2f7;font-family:Segoe UI;}
.container-box{max-width:1200px;margin:auto;margin-top:40px;}
.card{border:none;border-radius:14px;}

.priority-high{background:#dc2626;color:white;padding:4px 10px;border-radius:6px}
.priority-medium{background:#f59e0b;color:white;padding:4px 10px;border-radius:6px}
.priority-low{background:#16a34a;color:white;padding:4px 10px;border-radius:6px}

.status-open{color:#dc2626;font-weight:600}
.status-progress{color:#f59e0b;font-weight:600}
.status-resolved{color:#16a34a;font-weight:600}

#map{height:420px;border-radius:12px;}
</style>

</head>

<body>

<div class="container container-box">

<div class="card shadow p-4 mb-4">

<div class="d-flex justify-content-between align-items-center">

<h4>
<i class="bi bi-exclamation-triangle"></i>
Issue Details
</h4>

<div>
<a href="dashboard.php" class="btn btn-secondary">
<i class="bi bi-arrow-left"></i> Back
</a>
</div>

</div>

<hr>

<div class="row">

<div class="col-md-6">

<p><strong>Issue Title</strong><br>
<?= htmlspecialchars($issue['issue_title']) ?>
</p>

<p><strong>Department</strong><br>
<?= htmlspecialchars($issue['dept_name']) ?>
</p>

<p><strong>Reports</strong><br>
<?= $issue['complaint_count'] ?>
</p>

<p><strong>Created At</strong><br>
<?= $issue['created_at'] ?>
</p>

</div>

<div class="col-md-6">

<p><strong>Priority</strong><br>
<?php
if($issue['priority']=="HIGH")
echo "<span class='priority-high'>HIGH</span>";
elseif($issue['priority']=="MEDIUM")
echo "<span class='priority-medium'>MEDIUM</span>";
else
echo "<span class='priority-low'>LOW</span>";
?>
</p>

<p><strong>Status</strong><br>
<?php
if($issue['status']=="Open")
echo "<span class='status-open'>Open</span>";
elseif($issue['status']=="In Progress")
echo "<span class='status-progress'>In Progress</span>";
else
echo "<span class='status-resolved'>Resolved</span>";
?>
</p>

</div>

</div>

</div>

<!-- MAP -->
<div class="card shadow p-4 mb-4">
<h5>📍 Issue Location</h5>

<div id="map"></div>

</div>

<!-- ASSIGNMENT HISTORY -->
<div class="card shadow p-4">

<h5>Assignment History</h5>

<table class="table table-hover">
<thead class="table-dark">
<tr>
<th>Worker</th>
<th>Phone</th>
<th>Assigned At</th>
<th>Status</th>
</tr>
</thead>

<tbody>

<?php if($assignments && $assignments->num_rows > 0){ ?>
<?php while($a=$assignments->fetch_assoc()){ ?>

<tr>
<td><?= htmlspecialchars($a['worker_name']) ?></td>
<td><?= htmlspecialchars($a['phone']) ?></td>
<td><?= $a['assigned_at'] ?></td>
<td><?= $a['status'] ?></td>
</tr>

<?php } ?>
<?php } else { ?>

<tr>
<td colspan="4" class="text-center">No worker assigned yet</td>
</tr>

<?php } ?>

</tbody>
</table>

</div>

</div>

<script>
var lat = <?= (float)($issue['latitude'] ?? 0) ?>;
var lng = <?= (float)($issue['longitude'] ?? 0) ?>;

if(lat && lng){
var map = L.map('map').setView([lat,lng],16);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{
attribution:'© OpenStreetMap'
}).addTo(map);

L.marker([lat,lng]).addTo(map);
}
</script>

</body>
</html>