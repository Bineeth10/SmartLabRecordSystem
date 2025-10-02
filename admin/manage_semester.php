<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : 1;

// Fetch students in this semester
$stmt = $pdo->prepare("SELECT * FROM user WHERE role='student' AND semester_id=? ORDER BY user_id DESC");
$stmt = $pdo->prepare("SELECT * FROM user WHERE role='student' AND semester_id=? ORDER BY admission_number ASC");
$stmt->execute([$semester]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Semester <?= $semester ?> Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-5">
    <h2 class="mb-4">Students in Semester <?= $semester ?></h2>
    <table class="table table-bordered table-dark table-hover">
        <thead>
            <tr>
                <th>User ID</th>
                <th>Username</th>
                <th>Admission No</th>
                <th>Semester</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($students as $s): ?>
            <tr>
                <td><?= $s['user_id'] ?></td>
                <td><?= htmlspecialchars($s['username']) ?></td>
                <td><?= htmlspecialchars($s['admission_number']) ?></td>
                <td><?= $s['semester_id'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <a href="admin_dashboard.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
</div>
</body>
</html>
