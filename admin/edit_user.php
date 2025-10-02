<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if(!$user_id) die('User not specified.');

// Fetch user
$stmt = $pdo->prepare("SELECT * FROM user WHERE user_id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$user) die('User not found.');

$role = $user['role'];

// Handle update
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = $_POST['username'] ?? $user['username'];
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : $user['password'];
    $admission_number = $role === 'student' ? $_POST['admission_number'] : null;
    $semester_id = $role === 'student' ? $_POST['semester_id'] : null;
    $faculty_id = $role === 'faculty' ? $_POST['faculty_id'] : null;

    $update = $pdo->prepare("UPDATE user SET username=?, password=?, admission_number=?, semester_id=?, faculty_id=? WHERE user_id=?");
    $update->execute([$username, $password, $admission_number, $semester_id, $faculty_id, $user_id]);
    header("Location: manage_users.php?role=$role");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-5">
    <h2 class="mb-4">Edit <?= ucfirst($role) ?> (ID: <?= $user_id ?>)</h2>
    <form method="post" class="mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>
            <div class="col-md-3">
                <input type="password" name="password" class="form-control" placeholder="New Password (leave blank to keep current)">
            </div>
            <?php if($role==='student'): ?>
            <div class="col-md-2">
                <input type="text" name="admission_number" class="form-control" value="<?= htmlspecialchars($user['admission_number']) ?>" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="semester_id" class="form-control" value="<?= htmlspecialchars($user['semester_id']) ?>" required>
            </div>
            <?php endif; ?>
            <?php if($role==='faculty'): ?>
            <div class="col-md-2">
                <input type="text" name="faculty_id" class="form-control" value="<?= htmlspecialchars($user['faculty_id']) ?>" required>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success">Update</button>
            </div>
        </div>
    </form>
    <a href="manage_users.php?role=<?= $role ?>" class="btn btn-secondary mt-3">Back to Manage Users</a>
</div>
</body>
</html>
