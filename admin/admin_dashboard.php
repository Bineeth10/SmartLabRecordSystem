<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

// Fetch totals
$totalStudents = $pdo->query("SELECT COUNT(*) FROM user WHERE role='student'")->fetchColumn();
$totalFaculty  = $pdo->query("SELECT COUNT(*) FROM user WHERE role='faculty'")->fetchColumn();
$totalCourses  = $pdo->query("SELECT COUNT(*) FROM course")->fetchColumn();
$totalAssignments = $pdo->query("SELECT COUNT(*) FROM assignment")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background: #0d0b1a;
    font-family: 'Segoe UI', sans-serif;
    color: #e0e0ff;
    padding: 40px;
    min-height: 100vh;
}
h1 {text-align: center; margin-bottom: 50px; font-weight: 700; color: #8b5cf6;}
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
}
.card-neon {
    background: #141427;
    border-radius: 15px;
    padding: 30px 20px;
    text-align: center;
    cursor: pointer;
    border: 1px solid #2a2a4a;
    transition: transform 0.3s, border 0.3s, box-shadow 0.3s;
    box-shadow: 0 2px 6px rgba(0,0,0,0.5);
}
.card-neon:hover {
    transform: translateY(-6px);
    border: 1px solid #00c3ff;
    box-shadow: 0 6px 15px rgba(0,195,255,0.2);
}
.card-neon i {font-size: 2.5rem; margin-bottom: 15px; color: #8b5cf6;}
.card-neon:hover i {color: #00c3ff;}
.card-neon h2 {font-size: 2rem; margin-bottom: 8px; color: #8b5cf6;}
.card-neon p {font-size: 1rem; color: #c8d0ff;}
.semester-box {background: #141427; border-radius: 12px; text-align: center; padding: 20px; cursor: pointer; border: 1px solid #2a2a4a; transition: transform 0.25s, border 0.25s, box-shadow 0.25s; box-shadow: 0 2px 6px rgba(0,0,0,0.4);}
.semester-box:hover {transform: translateY(-5px); border: 1px solid #00c3ff; box-shadow: 0 6px 12px rgba(0,195,255,0.25);}
.semester-box h4 {font-size: 1.3rem; font-weight: 600; margin-bottom: 5px; color: #8b5cf6;}
.semester-box p {font-size: 0.95rem; color: #c8d0ff;}
</style>
</head>
<body>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Admin Dashboard</h1>
    <a href="../index.php" class="btn btn-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<div class="dashboard-grid">
    <!-- Students -->
    <a href="manage_users.php?role=student" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-mortarboard-fill"></i>
            <h2><?= $totalStudents ?></h2>
            <p>Total Students</p>
        </div>
    </a>

    <!-- Faculty -->
    <a href="manage_users.php?role=faculty" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-person-badge-fill"></i>
            <h2><?= $totalFaculty ?></h2>
            <p>Total Faculty</p>
        </div>
    </a>

    <!-- Courses -->
    <a href="manage_courses.php" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-book-fill"></i>
            <h2><?= $totalCourses ?></h2>
            <p>Total Courses</p>
        </div>
    </a>

    <!-- Assignments -->
    <a href="manage_assignments.php" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-journal-text"></i>
            <h2><?= $totalAssignments ?></h2>
            <p>Total Assignments</p>
        </div>
    </a>

    <!-- Assign Courses to Faculty -->
    <a href="assign_courses.php" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-diagram-3-fill"></i>
            <h2>Assign</h2>
            <p>Courses to Faculty</p>
        </div>
    </a>
</div>

<h3 class="mt-5 mb-4 text-center" style="color:#8b5cf6;">Semester Management</h3>
<div class="row justify-content-center g-3">
    <?php for($i=1;$i<=8;$i++): ?>
        <div class="col-md-2 col-sm-4">
            <a href="manage_semester.php?semester=<?= $i ?>" class="text-decoration-none">
                <div class="semester-box">
                    <h4>Semester <?= $i ?></h4>
                    <p>View / Change Students</p>
                </div>
            </a>
        </div>
    <?php endfor; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
