<?php
// login_role.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Select Role - RecordX</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

  <style>
    body {
      background: linear-gradient(135deg, #0f172a, #1e293b);
      color: #f1f5f9;
      font-family: 'Segoe UI', sans-serif;
    }
    .role-card {
      background: #111827;
      border-radius: 1rem;
      padding: 2rem;
      transition: 0.3s;
      text-align: center;
      cursor: pointer;
    }
    .role-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 0 20px rgba(56,189,248,0.6);
    }
    a.role-btn {
      text-decoration: none;
      color: inherit;
    }

    /* Glassy Back Button */
    .btn-back {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(255, 255, 255, 0.08);
      color: #e2e8f0;
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 50px;
      font-weight: 600;
      padding: 0.6rem 1.4rem;
      transition: 0.3s;
      text-decoration: none;
      backdrop-filter: blur(8px);
      box-shadow: 0 4px 10px rgba(0,0,0,0.4);
    }
    .btn-back:hover {
      background: rgba(56, 189, 248, 0.2);
      color: #38bdf8;
      transform: translateY(-2px) scale(1.05);
      box-shadow: 0 8px 20px rgba(56,189,248,0.4);
    }
  </style>
</head>
<body class="d-flex flex-column justify-content-center align-items-center vh-100">

  <!-- Back button -->
  <div class="mb-4">
    <a href="index.php" class="btn-back">
      <i class="bi bi-arrow-left-circle"></i> Back to Home
    </a>
  </div>

  <div class="container text-center">
    <h2 class="mb-5">Select Your Role</h2>
    <div class="row g-4 justify-content-center">
      
      <div class="col-md-3">
        <a href="login_form.php?role=student" class="role-btn">
          <div class="role-card animate__animated animate__fadeInUp">
            <i class="bi bi-mortarboard fs-1 text-info mb-3"></i>
            <h5>Student</h5>
          </div>
        </a>
      </div>
      
      <div class="col-md-3">
        <a href="login_form.php?role=faculty" class="role-btn">
          <div class="role-card animate__animated animate__fadeInUp animate__delay-1s">
            <i class="bi bi-person-badge fs-1 text-warning mb-3"></i>
            <h5>Faculty</h5>
          </div>
        </a>
      </div>
      
      <div class="col-md-3">
        <a href="login_form.php?role=admin" class="role-btn">
          <div class="role-card animate__animated animate__fadeInUp animate__delay-2s">
            <i class="bi bi-shield-lock fs-1 text-success mb-3"></i>
            <h5>Admin</h5>
          </div>
        </a>
      </div>

    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
