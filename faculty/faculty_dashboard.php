<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login_form.php?role=faculty");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch faculty name
$stmt = $pdo->prepare("SELECT username FROM user WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$username = $user['username'] ?? 'Faculty';

// Fetch assigned courses + semester
$courseStmt = $pdo->prepare("
    SELECT c.course_id, c.course_name, s.semester_name
    FROM course_faculty cf
    JOIN course c ON cf.course_id = c.course_id
    LEFT JOIN semester s ON c.semester_id = s.semester_id
    WHERE cf.faculty_user_id = ?
");
$courseStmt->execute([$user_id]);
$courses = $courseStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Faculty Portal</title>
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
    .navbar .faculty-badge {
      background: #38bdf8;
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
      color: #38bdf8;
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
      border-color: #38bdf8;
      box-shadow: 0 0 10px rgba(56,189,248,0.6);
    }
    .btn-manage {
      background: #38bdf8;
      color: #0f172a;
      border: none;
      border-radius: 0.6rem;
      font-weight: 600;
      transition: 0.3s;
    }
    .btn-manage:hover {
      background: #0ea5e9;
      transform: scale(1.05);
    }
    small.sem-info {
      color: #38bdf8;
      font-weight: 500;
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar navbar-dark px-4 mb-4 d-flex justify-content-between align-items-center">
    <span class="navbar-brand mb-0 h4"><i class="bi bi-person-badge"></i> Faculty Portal</span>
    <span class="faculty-badge"><i class="bi bi-person-check-fill"></i> Faculty</span>
    <a href="../logout.php" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </nav>

  <!-- Main -->
  <div class="dashboard-container">
    <div class="welcome-box">
      <h2>Welcome, <?php echo htmlspecialchars($username); ?></h2>
      <p>Here are your assigned courses:</p>
    </div>

    <?php if ($courses): ?>
      <?php foreach ($courses as $course): ?>
        <div class="course-card d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1"><i class="bi bi-journal-bookmark"></i> 
              <?php echo htmlspecialchars($course['course_name']); ?>
            </h5>
            <small class="sem-info">📘 <?php echo htmlspecialchars($course['semester_name']); ?></small>
          </div>
          <form action="manage_assignment.php" method="get" class="mb-0">
            <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
            <button type="submit" class="btn btn-manage">Manage</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="alert alert-warning text-center">No courses assigned to you yet.</div>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
