<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

// Get role from URL (student/faculty)
$role = $_GET['role'] ?? 'student';

// Handle search
$search = $_GET['search'] ?? '';
$searchQuery = "%" . $search . "%";

if($role === 'student'){
    $stmt = $pdo->prepare("SELECT * FROM user WHERE role='student' AND (username LIKE ? OR admission_number LIKE ?)");
} else {
    $stmt = $pdo->prepare("SELECT * FROM user WHERE role='faculty' AND (username LIKE ? OR faculty_id LIKE ?)");
}
$stmt->execute([$searchQuery, $searchQuery]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle Add User
if(isset($_POST['add_user'])){
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $admission_number = $role === 'student' ? trim($_POST['admission_number']) : null;
    $semester_id = $role === 'student' ? (int)$_POST['semester_id'] : null;
    $faculty_id = $role === 'faculty' ? trim($_POST['faculty_id']) : null;

    $insert = $pdo->prepare("INSERT INTO user (username,password,admission_number,semester_id,faculty_id,role) VALUES (?,?,?,?,?,?)");
    $insert->execute([$username,$password,$admission_number,$semester_id,$faculty_id,$role]);

    header("Location: manage_users.php?role=$role");
    exit();
}

// Handle Delete
if(isset($_GET['delete'])){
    $deleteId = (int)$_GET['delete'];
    $del = $pdo->prepare("DELETE FROM user WHERE user_id=? AND role=?");
    $del->execute([$deleteId, $role]);
    header("Location: manage_users.php?role=$role");
    exit();
}

// Function to highlight search term (case-insensitive)
function highlight($text, $search){
    if(!$search) return htmlspecialchars($text);
    return preg_replace("/(" . preg_quote($search,'/') . ")/i", "<span class='highlight'>$1</span>", htmlspecialchars($text));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage <?= ucfirst($role) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background: #0d0b1a;
    color: #000;
    font-family: 'Segoe UI', sans-serif;
    padding: 40px;
}
h1 {
    text-align: center;
    color: #8b5cf6;
    margin-bottom: 20px;
}
.table thead {
    background: #141427;
}
.table th, .table td {
    color: #000 !important;
}
.table tbody tr:hover {
    background: rgba(139,92,246,0.3);
}
.btn-neon {
    background: #8b5cf6;
    color: #fff;
    border: none;
    box-shadow: 0 2px 6px rgba(139,92,246,0.6);
    transition: 0.3s;
}
.btn-neon:hover {
    background: #00c3ff;
    box-shadow: 0 2px 12px rgba(0,195,255,0.7);
}
form input, form select {
    background: #fff;
    border: 1px solid #ccc;
    color: #000;
}
form input::placeholder {
    color: #555;
}
.back-btn {
    margin-bottom: 20px;
}
.highlight {
    background-color: yellow;
    font-weight: bold;
}
</style>
</head>
<body>

<a href="admin_dashboard.php" class="btn btn-neon back-btn"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>

<h1>Manage <?= ucfirst($role) ?></h1>


<!-- Search Box -->
<form method="get" class="mb-3 d-flex justify-content-center">
    <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
    <input type="text" name="search" class="form-control w-50 me-2" placeholder="Search by Name or ID" value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn btn-neon me-2">Search</button>
    <a href="manage_users.php?role=<?= htmlspecialchars($role) ?>" class="btn btn-secondary">Clear Search</a>
</form>


<!-- Add User Form -->
<div class="mb-4 p-3 border rounded" style="border-color:#2a2a4a;">
    <h4>Add New <?= ucfirst($role) ?></h4>
    <form method="post" class="row g-2">
        <div class="col-md-3">
            <input type="text" name="username" placeholder="Name" class="form-control" required>
        </div>
        <?php if($role === 'faculty'): ?>
            <div class="col-md-3">
                <input type="text" name="faculty_id" placeholder="Faculty ID" class="form-control" required>
            </div>
        <?php endif; ?>
        <?php if($role === 'student'): ?>
            <div class="col-md-2">
                <input type="text" name="admission_number" placeholder="Admission No" class="form-control" required>
            </div>
            <div class="col-md-2">
                <select name="semester_id" class="form-control" required>
                    <?php for($i=1;$i<=8;$i++): ?>
                        <option value="<?= $i ?>">Semester <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-md-2">
            <input type="password" name="password" placeholder="Password" class="form-control" required>
        </div>
        <div class="col-md-1">
            <button type="submit" name="add_user" class="btn btn-neon w-100">Add</button>
        </div>
    </form>
</div>

<!-- Users Table -->
<table class="table table-striped table-hover">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <?php if($role === 'student'): ?><th>Admission No</th><th>Semester</th><?php endif; ?>
            <?php if($role === 'faculty'): ?><th>Faculty ID</th><?php endif; ?>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if($users): ?>
            <?php foreach($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['user_id']) ?></td>
                    <td><?= highlight($user['username'], $search) ?></td>
                    <?php if($role === 'student'): ?>
                        <td><?= highlight($user['admission_number'], $search) ?></td>
                        <td><?= htmlspecialchars($user['semester_id']) ?></td>
                    <?php endif; ?>
                    <?php if($role === 'faculty'): ?>
                        <td><?= highlight($user['faculty_id'], $search) ?></td>
                    <?php endif; ?>
                    <td>
                        <a href="edit_user.php?id=<?= $user['user_id'] ?>" class="btn btn-neon btn-sm"><i class="bi bi-pencil-square"></i></a>
                        <a href="manage_users.php?role=<?= $role ?>&delete=<?= $user['user_id'] ?>" onclick="return confirm('Are you sure?')" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="5" class="text-center">No <?= $role ?> found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
