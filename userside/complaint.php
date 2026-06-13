<?php
session_start();
include "config.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch departments
$dept_result = $conn->query("SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC");

// Fetch issue types
$type_result = $conn->query("SELECT type_id, issue_name, dept_id FROM issue_types ORDER BY issue_name ASC");
$issue_types = [];
while($row = $type_result->fetch_assoc()){
    $issue_types[] = $row;
}
 
if(isset($_POST['submit_complaint'])){
    $department_id = $_POST['department_id'];
$issue_type_id = $_POST['issue_type_id'];

$other_department = $_POST['other_department'] ?? null;
$other_issue = $_POST['other_issue'] ?? null;

/* HANDLE OTHERS */
if($department_id === "others"){
    $department_id = 0; // or default ID
    $description .= " | Custom Dept: " . $other_department;
}

if($issue_type_id === "others"){
    $issue_type_id = 0;
    $description .= " | Custom Issue: " . $other_issue;
}
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $latitude = isset($_POST['latitude']) ? floatval($_POST['latitude']) : NULL;
    $longitude = isset($_POST['longitude']) ? floatval($_POST['longitude']) : NULL;
    $address = isset($_POST['address']) ? mysqli_real_escape_string($conn, $_POST['address']) : NULL;
    $image_path = NULL;

    // Image upload
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $allowed = ['jpg','jpeg','png','gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if(in_array($ext, $allowed)){
            $new_name = uniqid('complaint_', true) . '.' . $ext;
            $upload_dir = 'uploads/';
            if(!is_dir($upload_dir)){
                mkdir($upload_dir, 0755, true);
            }
            $destination = $upload_dir . $new_name;

            if(move_uploaded_file($_FILES['image']['tmp_name'], $destination)){
                $image_path = $destination;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid image format.";
        }
    }

    if(empty($error) && !empty($department_id) && !empty($issue_type_id) && !empty($description)){
        $stmt = $conn->prepare("INSERT INTO complaints 
        (user_id, department_id, issue_type_id, description, image, latitude, longitude, address) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("iiissdds", $user_id, $department_id, $issue_type_id, $description, $image_path, $latitude, $longitude, $address);

        if($stmt->execute()){
            $success = "Complaint submitted successfully!";
            exec("py \"D:\\MIST\\xampp\\htdocs\\Civicpulse\\process_complaints.py\"");
        } else {
            $error = "Something went wrong.";
        }
    } else {
        $error = "All fields are required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Submit Complaint</title>

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
/* BASE */
body {
    font-family: 'Inter', sans-serif;
    background: #f8fafc;
}

/* CONTAINER */
.container {
    max-width: 720px;
    margin: 50px auto;
}

/* CARD */
.card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
    overflow: hidden;
    background: #fff;
}

/* HEADER */
.card-header {
    background: #fff;
    border-bottom: 1px solid #e5e7eb;
    font-weight: 600;
    font-size: 1.3rem;
    padding: 18px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* BACK BUTTON */
.back-btn {
    background: #f1f5f9;
    color: #111827;
    font-size: 14px;
    padding: 6px 12px;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.2s;
}

.back-btn:hover {
    background: #e5e7eb;
}

/* FORM */
.card-body {
    padding: 25px;
}

.form-label {
    font-weight: 500;
    color: #374151;
}

/* INPUTS */
.form-control,
.form-select {
    border-radius: 10px;
    border: 1px solid #e5e7eb;
    padding: 10px;
    transition: 0.2s;
}

.form-control:focus,
.form-select:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37,99,235,0.1);
}

/* MAP BOX */
#map {
    height: 280px;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    margin-bottom: 15px;
}

/* IMAGE PREVIEW */
#preview {
    max-height: 180px;
    border-radius: 10px;
    margin-top: 10px;
    border: 1px solid #e5e7eb;
}

/* BUTTONS */
.btn-primary {
    background: #2563eb;
    border: none;
    border-radius: 10px;
    font-weight: 500;
    padding: 10px;
    transition: 0.2s;
}

.btn-primary:hover {
    background: #1e40af;
}

/* SECONDARY BUTTON */
.btn-outline-primary {
    border-radius: 10px;
    font-weight: 500;
}

/* ALERT */
.alert {
    border-radius: 10px;
    font-weight: 500;
}
</style>
</head>
<body>

<div class="container">
<div class="card">
<div class="card-header">
    <span><i class="bi bi-pencil-square text-primary"></i> Submit Complaint</span>
    <a href="home.php" class="back-btn">← Back to Dashboard</a>
</div>
<div class="card-body">

<?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>
<?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>

<form method="POST" enctype="multipart/form-data">

<div class="mb-3">
<select class="form-select" name="department_id" id="department" required>
<option value="">Select Department</option>
<?php
while($row = $dept_result->fetch_assoc()){
    echo "<option value='{$row['dept_id']}'>{$row['dept_name']}</option>";
}
?>
<option value="other">Other</option>

<?php
while($row = $dept_result->fetch_assoc()){
    echo "<option value='{$row['dept_id']}'>{$row['dept_name']}</option>";
}
?>
</select>
</div>

<div class="mb-3">
<select class="form-select" name="issue_type_id" id="issue_type" required>
<option value="">Select Issue Type</option>
</select>
</div>
<!-- CUSTOM DEPARTMENT -->
<div class="mb-3" id="otherDeptBox" style="display:none;">
<input type="text" class="form-control" name="other_department" placeholder="Enter Department Name">
</div>

<!-- CUSTOM ISSUE TYPE -->
<div class="mb-3" id="otherIssueBox" style="display:none;">
<input type="text" class="form-control" name="other_issue" placeholder="Enter Issue Type">
</div>

<div class="mb-3">
<textarea class="form-control" name="description" placeholder="Describe issue" rows="4" required></textarea>
</div>

<div class="mb-3">
<label class="form-label">Upload Image (optional)</label>
<input class="form-control" type="file" name="image" onchange="previewImage(event)">
<img id="preview" style="display:none; width:100%;">
</div>

<div class="mb-3">
<label class="form-label">Search Location</label>
<div class="input-group mb-3">
<input type="text" class="form-control" id="searchAddress" placeholder="Type address (e.g. Anna Nagar, Chennai)">
<button type="button" class="btn btn-primary" onclick="searchLocation()">Search</button>
</div>
</div>

<div class="mb-3">
<button type="button" class="btn btn-outline-primary w-100 mb-3" onclick="getCurrentLocation()">
📍 Use My Current Location
</button>
<div id="map"></div>
</div>

<input type="hidden" name="latitude" id="latitude">
<input type="hidden" name="longitude" id="longitude">

<div class="mb-3">
<input type="text" class="form-control" name="address" id="address" readonly placeholder="Detected address">
</div>

<button name="submit_complaint" class="btn btn-primary w-100">Submit Complaint</button>
</form>

</div>
</div>
</div>

<!-- JS -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
// ===== Issue Type Filter =====
const issueTypes = <?php echo json_encode($issue_types); ?>;
document.getElementById('department').addEventListener('change', function(){
    const deptId = this.value;
    const typeSelect = document.getElementById('issue_type');

    // reset issue dropdown
    typeSelect.innerHTML = '<option value="">Select Issue Type</option>';

    // hide both custom fields first
    document.getElementById('otherDeptBox').style.display = "none";
    document.getElementById('otherIssueBox').style.display = "none";

    // if "Others" selected
    if(deptId === "others"){
        document.getElementById('otherDeptBox').style.display = "block";
        document.getElementById('otherIssueBox').style.display = "block";
        return;
    }

    // normal filtering
    issueTypes.forEach(it => {
        if(it.dept_id == deptId){
            let opt = document.createElement('option');
            opt.value = it.type_id;
            opt.textContent = it.issue_name;
            typeSelect.appendChild(opt);
        }
    });

    // add "Others" inside issue type
    let opt = document.createElement('option');
    opt.value = "others";
    opt.textContent = "Others";
    typeSelect.appendChild(opt);
});

document.getElementById('issue_type').addEventListener('change', function(){
    if(this.value === "others"){
        document.getElementById('otherIssueBox').style.display = "block";
    } else {
        document.getElementById('otherIssueBox').style.display = "none";
    }
});

// ===== Image Preview =====
function previewImage(e){
    const img = document.getElementById('preview');
    img.src = URL.createObjectURL(e.target.files[0]);
    img.style.display = 'block';
}

// ===== Map =====
const map = L.map('map').setView([20.5937,78.9629],5);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

let marker;

// Reverse Geocode
function getAddress(lat, lng){
    fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`)
    .then(res => res.json())
    .then(data => {
        document.getElementById('address').value = data.display_name || "Address not found";
    });
}

// Current location
function getCurrentLocation(){
    if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(pos=>{
            let lat = pos.coords.latitude;
            let lng = pos.coords.longitude;

            map.setView([lat,lng],15);

            if(marker) map.removeLayer(marker);
            marker = L.marker([lat,lng]).addTo(map);

            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;

            getAddress(lat,lng);
        });
    } else alert("Geolocation not supported");
}

// Map click
map.on('click', e=>{
    let lat = e.latlng.lat;
    let lng = e.latlng.lng;

    if(marker) map.removeLayer(marker);
    marker = L.marker([lat,lng]).addTo(map);

    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;

    getAddress(lat,lng);
});

// Search Location
function searchLocation(){
    const query = document.getElementById('searchAddress').value;
    if(!query) return;

    fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json`)
    .then(res => res.json())
    .then(data => {
        if(data.length > 0){
            const lat = parseFloat(data[0].lat);
            const lng = parseFloat(data[0].lon);

            map.setView([lat, lng], 15);

            if(marker) map.removeLayer(marker);
            marker = L.marker([lat, lng]).addTo(map);

            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;

            document.getElementById('address').value = data[0].display_name;
        } else alert("Location not found");
    }).catch(()=>alert("Error finding location"));
}
</script>

</body>
</html>