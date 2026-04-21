<?php
session_start();
include_once __DIR__ . "/config/db.php";

//  CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";

//  FETCH USER
$stmt = $conn->prepare("SELECT name, dob, photo FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$name = $user['name'] ?? "";
$dob = $user['dob'] ?? "";
$photo = $user['photo'] ?? "";

// UPDATE PROFILE
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name']);
    $dob = $_POST['dob'];
    $newPhoto = $photo;

    // IMAGE UPLOAD
    if (!empty($_FILES['photo']['name'])) {

        $allowed = ['jpg','jpeg','png'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

        if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
            $msg = " Max 2MB only!";
        }
        elseif (!in_array($ext, $allowed)) {
            $msg = " Only JPG/PNG allowed!";
        }
        else {

            // CREATE FOLDER IF NOT EXISTS
            if (!is_dir(__DIR__ . "/uploads")) {
                mkdir(__DIR__ . "/uploads", 0777, true);
            }

            $filename = time() . "_" . basename($_FILES['photo']['name']);
            $target = __DIR__ . "/uploads/" . $filename;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                $newPhoto = $filename;
            } else {
                $msg = " Upload failed!";
            }
        }
    }

    // UPDATE DB
    $stmt = $conn->prepare("UPDATE users SET name=?, dob=?, photo=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $dob, $newPhoto, $user_id);
    $stmt->execute();
    $stmt->close();

    $photo = $newPhoto;

    if (!$msg) {
        $msg = " Profile updated successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Profile | TrackWise</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background:#f4f6f9;
    font-family:Arial;
}
.card {
    border-radius:15px;
}
.profile-img {
    width:120px;
    height:120px;
    border-radius:50%;
    object-fit:cover;
    border:3px solid #0d6efd;
}
</style>

</head>
<body>

<div class="container py-5">
<div class="card p-4 shadow text-center">

<h3>👤 User Profile</h3>

<?php if($msg){ ?>
<div class="alert alert-info"><?php echo $msg; ?></div>
<?php } ?>

<!--  PROFILE IMAGE -->
<?php
$imagePath = !empty($photo) 
    ? "uploads/" . $photo 
    : "https://cdn-icons-png.flaticon.com/512/149/149071.png";
?>

<img src="<?php echo $imagePath; ?>" class="profile-img mb-3">

<!--  IMPORTANT FIX HERE -->
<form method="POST" action="" enctype="multipart/form-data">

<div class="mb-3">
<input type="text" name="name" class="form-control" 
value="<?php echo htmlspecialchars($name); ?>" required>
</div>

<div class="mb-3">
<input type="date" name="dob" class="form-control" 
value="<?php echo htmlspecialchars($dob); ?>">
</div>

<div class="mb-3">
<input type="file" name="photo" class="form-control">
</div>

<button type="submit" class="btn btn-primary w-100">Update Profile</button>

</form>

<a href="dashboard.php" class="btn btn-dark mt-3">← Back</a>
