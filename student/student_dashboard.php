<?php
session_start();
include '../db.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login_form.php?role=student");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Fetch student details
$stmt = $pdo->prepare("
    SELECT username, semester_id 
    FROM user 
    WHERE user_id = ? AND role='student'
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
$username = $student['username'] ?? 'Student';
$semester_id = $student['semester_id'] ?? null;

// ✅ Fetch semester name
$semStmt = $pdo->prepare("SELECT semester_name FROM semester WHERE semester_id=?");
$semStmt->execute([$semester_id]);
$semRow = $semStmt->fetch();
$semester_name = $semRow['semester_name'] ?? "Unknown Semester";

// ✅ Fetch courses in student's semester with faculty
$courseStmt = $pdo->prepare("
    SELECT c.course_id, c.course_name, u.username AS faculty_name
    FROM course c
    JOIN course_faculty cf ON c.course_id = cf.course_id
    JOIN user u ON cf.faculty_user_id = u.user_id
    WHERE c.semester_id = ?
");
$courseStmt->execute([$semester_id]);
$courses = $courseStmt->fetchAll();

// ✅ Fetch unread notifications
$notifStmt = $pdo->prepare("
    SELECT notification_id, message, created_at 
    FROM notifications 
    WHERE user_id = ? AND is_read = 0
    ORDER BY created_at DESC LIMIT 5
");
$notifStmt->execute([$user_id]);
$notifications = $notifStmt->fetchAll();

$notifCount = count($notifications);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0f172a, #1e293b);
      color: #f1f5f9;
      min-height: 100vh;
    }
    .navbar {
      background: #1e293b;
      box-shadow: 0 4px 15px rgba(0,0,0,0.5);
    }
    .navbar .student-badge {
      background: #22c55e;
      color: #0f172a;
      font-weight: 600;
      border-radius: 0.5rem;
      padding: 4px 10px;
      font-size: 0.9rem;
    }
    .dashboard-container {
      max-width: 900px;
      margin: auto;
      padding: 40px 20px;
    }
    .welcome-box {
      background: #1e293b;
      border-radius: 1rem;
      padding: 25px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.5);
      margin-bottom: 30px;
      text-align: center;
    }
    .welcome-box h2 {
      font-weight: 600;
      color: #22c55e;
    }
    .welcome-box p {
      color: #94a3b8;
      font-size: 1.05rem;
    }
    .course-card {
      border-radius: 0.8rem;
      background: #0f172a;
      border: 1px solid #334155;
      padding: 20px;
      margin-bottom: 20px;
      transition: 0.3s;
    }
    .course-card:hover {
      transform: translateY(-5px);
      border-color: #22c55e;
      box-shadow: 0 0 10px rgba(34,197,94,0.6);
    }
    .btn-manage {
      background: #22c55e;
      color: #0f172a;
      border: none;
      border-radius: 0.6rem;
      font-weight: 600;
      transition: 0.3s;
    }
    .btn-manage:hover {
      background: #16a34a;
      transform: scale(1.05);
    }
    small.fac-info {
      color: #22c55e;
      font-weight: 500;
    }
    .dropdown-menu {
      background: #1e293b;
      border: 1px solid #334155;
    }
    .dropdown-item {
      color: #f1f5f9;
    }
    .dropdown-item:hover {
      background: #334155;
      color: #22c55e;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
 <nav class="navbar navbar-dark px-4 mb-4 d-flex justify-content-between align-items-center">
    <!-- Left -->
    <span class="navbar-brand mb-0 h4"><i class="bi bi-mortarboard-fill"></i> Student Portal</span>

    <!-- Center (Student Tag) -->
    <div class="position-absolute start-50 translate-middle-x">
      <span class="student-badge">
        <i class="bi bi-person-fill"></i> Student
      </span>
    </div>
    <div class="d-flex align-items-center gap-3">
    
    <!-- Notifications -->
<div class="dropdown">
  <button class="btn btn-dark position-relative" data-bs-toggle="dropdown">
    <i class="bi bi-bell-fill"></i>
    <?php if ($notifCount > 0): ?>
      <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
        <?= $notifCount ?>
      </span>
    <?php endif; ?>
  </button>
  <ul class="dropdown-menu dropdown-menu-end p-2" style="min-width: 250px;">
    <?php if ($notifications): ?>
      <?php foreach ($notifications as $n): ?>
        <li class="dropdown-item small">
           <?= htmlspecialchars($n['message']); ?><br>
          <small class="text-white-50"><?= $n['created_at']; ?></small>
        </li>
      <?php endforeach; ?>
      <li><hr class="dropdown-divider"></li>
    <?php else: ?>
       <li class="dropdown-item text-white fw-semibold">No new notifications</li>
       <li><hr class="dropdown-divider"></li>
    <?php endif; ?>
    <li><a href="notifications.php" class="dropdown-item text-center text-success">View All</a></li>
  </ul>
</div>

    <a href="../logout.php" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </nav>

  <!-- Main -->
  <div class="dashboard-container">
    <div class="welcome-box">
      <h2>Welcome, <?= htmlspecialchars($username); ?></h2>
      <p>📘 Semester: <?= htmlspecialchars($semester_name); ?></p>
    </div>

    <?php if ($courses): ?>
      <?php foreach ($courses as $course): ?>
        <div class="course-card d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1"><i class="bi bi-journal-bookmark"></i> 
              <?= htmlspecialchars($course['course_name']); ?>
            </h5>
            <small class="fac-info"> <i class="bi bi-person-check"></i> <?= htmlspecialchars($course['faculty_name']); ?></small>
          </div>
          <form action="student_assignments.php" method="get" class="mb-0">
            <input type="hidden" name="course_id" value="<?= $course['course_id']; ?>">
            <button type="submit" class="btn btn-manage">View Assignments</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="alert alert-warning text-center">No courses assigned for your semester.</div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
