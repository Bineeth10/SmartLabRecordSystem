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

// Delete all assignments of a specific course
if(isset($_GET['delete_course_assignments'])){
    $courseId = (int)$_GET['delete_course_assignments'];
    $del = $pdo->prepare("DELETE FROM assignment WHERE course_id=?");
    $del->execute([$courseId]);
    header("Location: manage_assignments.php");
    exit();
}

// Delete all assignments (wipe out)
if(isset($_GET['wipe_all'])){
    $pdo->query("DELETE FROM assignment");
    header("Location: manage_assignments.php");
    exit();
}

// Fetch courses with assignments
$stmt = $pdo->prepare("SELECT c.course_id, c.course_name, s.semester_name, COUNT(a.assignment_id) AS assignment_count
                       FROM course c
                       LEFT JOIN semester s ON c.semester_id = s.semester_id
                       LEFT JOIN assignment a ON c.course_id = a.course_id
                       WHERE c.course_name LIKE ?
                       GROUP BY c.course_id, c.course_name, s.semester_name
                       ORDER BY c.course_name");
$stmt->execute([$searchQuery]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Assignments</title>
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
.btn-danger {
    background: #ff4d4d;
    color: #fff;
    border: none;
}
.btn-danger:hover {
    background: #cc0000;
}
.btn-secondary {
    background: #555;
    color: #fff;
    border: none;
}
.btn-secondary:hover {
    background: #333;
}
.back-btn {
    margin-bottom: 20px;
}
</style>
</head>
<body>

<a href="admin_dashboard.php" class="btn btn-neon back-btn"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>

<h1>Manage Assignments</h1>

<!-- Search Box -->
<form method="get" class="mb-3 d-flex justify-content-center">
    <input type="text" name="search" class="form-control w-50 me-2" placeholder="Search by Course Name" value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn btn-neon me-2">Search</button>
    <a href="manage_assignments.php" class="btn btn-secondary">Clear Search</a>
</form>

<!-- Wipe All Assignments Button -->
<div class="mb-4 text-center">
    <a href="manage_assignments.php?wipe_all=1" onclick="return confirm('Are you sure you want to delete ALL assignments?')" class="btn btn-danger">Wipe All Assignments</a>
</div>

<!-- Courses & Assignment Count Table -->
<table class="table table-striped table-hover">
    <thead>
        <tr>
            <th>Course Name</th>
            <th>Semester</th>
            <th>Total Assignments</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if($courses): ?>
            <?php foreach($courses as $course): ?>
                <tr>
                    <td><?= htmlspecialchars($course['course_name']) ?></td>
                    <td><?= htmlspecialchars($course['semester_name'] ?? 'N/A') ?></td>
                    <td><?= $course['assignment_count'] ?></td>
                    <td>
                        <?php if($course['assignment_count'] > 0): ?>
                            <a href="manage_assignments.php?delete_course_assignments=<?= $course['course_id'] ?>" onclick="return confirm('Delete all assignments for this course?')" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Delete All</a>
                        <?php else: ?>
                            <span class="text-muted">No Assignments</span>
                        <?php endif; ?>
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
