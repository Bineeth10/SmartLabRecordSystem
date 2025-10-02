<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

// Handle search
$search = $_GET['search'] ?? '';
$searchQuery = "%" . $search . "%";

// Fetch courses
$stmt = $pdo->prepare("SELECT c.course_id, c.course_name, s.semester_name 
                       FROM course c 
                       LEFT JOIN semester s ON c.semester_id = s.semester_id
                       WHERE c.course_name LIKE ?");
$stmt->execute([$searchQuery]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch semesters for dropdown
$semesters = $pdo->query("SELECT * FROM semester ORDER BY semester_id")->fetchAll(PDO::FETCH_ASSOC);

// Handle Add Course
if(isset($_POST['add_course'])){
    $course_name = trim($_POST['course_name']);
    $semester_id = (int)$_POST['semester_id']; 

    $insert = $pdo->prepare("INSERT INTO course (course_name, semester_id) VALUES (?, ?)");
    $insert->execute([$course_name, $semester_id]);
    header("Location: manage_courses.php");
    exit();
}

// Handle Delete Course
if(isset($_GET['delete'])){
    $deleteId = (int)$_GET['delete'];
    $del = $pdo->prepare("DELETE FROM course WHERE course_id=?");
    $del->execute([$deleteId]);
    header("Location: manage_courses.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Courses</title>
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
.btn-secondary {
    background: #555;
    color: #fff;
    border: none;
}
.btn-secondary:hover {
    background: #333;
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
</style>
</head>
<body>

<a href="admin_dashboard.php" class="btn btn-neon back-btn"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>

<h1>Manage Courses</h1>

<!-- Search Box -->
<form method="get" class="mb-3 d-flex justify-content-center">
    <input type="text" name="search" class="form-control w-50 me-2" placeholder="Search by Course Name" value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn btn-neon me-2">Search</button>
    <a href="manage_courses.php" class="btn btn-secondary">Clear Search</a>
</form>

<!-- Add Course Form -->
<div class="mb-4 p-3 border rounded" style="border-color:#2a2a4a;">
    <h4>Add New Course</h4>
    <form method="post" class="row g-2">
        <div class="col-md-5">
            <input type="text" name="course_name" placeholder="Course Name" class="form-control" required>
        </div>
        <div class="col-md-5">
            <select name="semester_id" class="form-control" required>
                <option value="">Select Semester</option>
                <?php foreach($semesters as $sem): ?>
                    <option value="<?= $sem['semester_id'] ?>"><?= htmlspecialchars($sem['semester_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" name="add_course" class="btn btn-neon w-100">Add</button>
        </div>
    </form>
</div>

<!-- Courses Table -->
<table class="table table-striped table-hover">
    <thead>
        <tr>
            <th>ID</th>
            <th>Course Name</th>
            <th>Semester</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if($courses): ?>
            <?php foreach($courses as $course): ?>
                <tr>
                    <td><?= htmlspecialchars($course['course_id']) ?></td>
                    <td><?= htmlspecialchars($course['course_name']) ?></td>
                    <td><?= htmlspecialchars($course['semester_name'] ?? 'N/A') ?></td>
                    <td>
                        <a href="edit_course.php?id=<?= $course['course_id'] ?>" class="btn btn-neon btn-sm"><i class="bi bi-pencil-square"></i></a>
                        <a href="manage_courses.php?delete=<?= $course['course_id'] ?>" onclick="return confirm('Are you sure?')" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="4" class="text-center">No courses found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
