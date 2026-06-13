<?php
session_start();
include "config.php";

if(!isset($_SESSION['user_id'])){
header("Location: login.php");
exit;
}

$user_id=$_SESSION['user_id'];

$query="
SELECT 
i.id issue_id,
i.status,
i.priority,
i.complaint_count,
d.dept_name,
it.issue_name,
MIN(c.created_at) created_at,
MIN(c.image) image,
MIN(c.description) description
FROM issues i
JOIN complaints c ON c.issue_id=i.id
JOIN departments d ON c.department_id=d.dept_id
JOIN issue_types it ON c.issue_type_id=it.type_id
WHERE c.user_id=$user_id
GROUP BY i.id
ORDER BY created_at DESC
";

$result=$conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>

<title>Track Complaints</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<style>

body{
background:#f5f7fb;
font-family:Inter;
}

/* CARD */
.card{
border:none;
border-radius:16px;
box-shadow:0 10px 25px rgba(0,0,0,0.06);
margin-bottom:25px;
padding:20px;
}

/* STATUS */
.status{
padding:6px 12px;
border-radius:20px;
font-size:13px;
font-weight:500;
}

.open{background:#e5e7eb;}
.progress{background:#fde68a;}
.resolved{background:#bbf7d0;}

/* PROGRESS TRACKER */
.progress-tracker{
display:flex;
align-items:center;
justify-content:space-between;
margin-top:15px;
}

.step{
text-align:center;
}

.circle{
width:32px;
height:32px;
border-radius:50%;
background:#e5e7eb;
display:flex;
align-items:center;
justify-content:center;
font-weight:600;
}

.step.active .circle{
background:#2563eb;
color:#fff;
}

.label{
font-size:12px;
margin-top:5px;
color:#6b7280;
}

.line{
flex:1;
height:3px;
background:#e5e7eb;
margin:0 5px;
}

.line.active{
background:#2563eb;
}

/* TIMELINE */
.timeline{
margin-top:15px;
border-left:2px solid #2563eb;
padding-left:15px;
}

.timeline-item{
margin-bottom:10px;
font-size:14px;
}

.issue-img{
margin-top:10px;
border-radius:10px;
max-width:160px;
}
.btn-back{
background:#f1f5f9;
color:#111827;
border-radius:8px;
padding:6px 12px;
font-size:14px;
text-decoration:none;
font-weight:500;
transition:0.2s;
display:inline-flex;
align-items:center;
gap:6px;
}

.btn-back:hover{
background:#e5e7eb;
color:#000;
transform:translateX(-2px);
}

</style>

</head>

<body>

<div class="container mt-5">
<div class="d-flex justify-content-between align-items-center mb-4">

<a href="home.php" class="btn-back">
    <i class="bi bi-arrow-left"></i> Back
</a>

<h3 class="m-0">📍 Track Your Complaints</h3>

</div>


<?php while($row=$result->fetch_assoc()): ?>

<?php
$status=$row['status'] ?? "Open";

$step=1;
if($status=="Open") $step=1;
elseif($status=="In Progress") $step=3;
elseif($status=="Resolved") $step=4;
?>

<div class="card">

<div class="d-flex justify-content-between">

<h5>
<i class="bi bi-exclamation-circle text-primary"></i>
<?php echo $row['issue_name']; ?>
</h5>

<?php
if($status=="Resolved")
echo "<span class='status resolved'>Resolved</span>";
elseif($status=="In Progress")
echo "<span class='status progress'>In Progress</span>";
else
echo "<span class='status open'>Open</span>";
?>

</div>

<p class="text-muted mb-1">
Department: <?php echo $row['dept_name']; ?>
</p>

<p><?php echo $row['description']; ?></p>

<?php if($row['image']): ?>
<img src="<?php echo $row['image']; ?>" class="issue-img">
<?php endif; ?>

<!-- INFO -->
<div class="d-flex gap-4 mt-3">

<div>
<strong>Priority</strong><br>
<?php
if($row['priority']=="HIGH")
echo "<span class='badge bg-danger'>HIGH</span>";
elseif($row['priority']=="MEDIUM")
echo "<span class='badge bg-warning text-dark'>MEDIUM</span>";
else
echo "<span class='badge bg-success'>LOW</span>";
?>
</div>

<div>
<strong>Date</strong><br>
<?php echo $row['created_at']; ?>
</div>

</div>

<!-- PROGRESS TRACKER -->
<div class="progress-tracker">

<div class="step <?php if($step>=1) echo 'active'; ?>">
<div class="circle">1</div>
<div class="label">Submitted</div>
</div>

<div class="line <?php if($step>=2) echo 'active'; ?>"></div>

<div class="step <?php if($step>=2) echo 'active'; ?>">
<div class="circle">2</div>
<div class="label">Assigned</div>
</div>

<div class="line <?php if($step>=3) echo 'active'; ?>"></div>

<div class="step <?php if($step>=3) echo 'active'; ?>">
<div class="circle">3</div>
<div class="label">In Progress</div>
</div>

<div class="line <?php if($step>=4) echo 'active'; ?>"></div>

<div class="step <?php if($step>=4) echo 'active'; ?>">
<div class="circle">4</div>
<div class="label">Resolved</div>
</div>

</div>

<!-- TIMELINE -->
<div class="timeline">

<div class="timeline-item">
📝 Complaint submitted<br>
<small><?php echo $row['created_at']; ?></small>
</div>

<?php
$updates=$conn->query("
SELECT * FROM issue_updates
WHERE issue_id=".$row['issue_id']."
ORDER BY created_at ASC
");

while($u=$updates->fetch_assoc()){
echo "<div class='timeline-item'>
🔄 ".$u['update_message']."<br>
<small>".$u['created_at']."</small>
</div>";
}
?>

<?php if($status=="Resolved"): ?>
<div class="timeline-item text-success">
✅ Issue resolved successfully
</div>
<?php endif; ?>

</div>

</div>

<?php endwhile; ?>

</div>

</body>
</html>