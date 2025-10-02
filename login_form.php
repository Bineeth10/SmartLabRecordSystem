
<?php
session_start();
$role = $_GET['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $role ? ucfirst($role).' Login' : 'Select Role'; ?> - RecordX</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
  background: linear-gradient(135deg,#0f172a,#1e293b);
  color:#f1f5f9;
}
.login-card {
  background:#1e293b;
  padding:3rem;
  border-radius:1rem;
  box-shadow:0 8px 20px rgba(0,0,0,0.5);
}
.form-control {
  border-radius:0.6rem;
  background:#0f172a;
  border:1px solid #334155;
  color:#f1f5f9;
}
.form-control:focus {
  background:#0f172a;
  border-color:#38bdf8;
  box-shadow:0 0 8px #38bdf8;
  color:#f1f5f9;
}
.btn-login {
  width:100%;
  border-radius:0.6rem;
  background:#38bdf8;
  border:none;
  font-weight:600;
  transition:0.3s;
}
.btn-login:hover {
  background:#0ea5e9;
  transform:scale(1.03);
}
.back-arrow {
  position: absolute;
  left: 2rem;
  top: 2rem;
  font-size: 2rem;
  color: #38bdf8;
  cursor: pointer;
}
</style>
</head>
<body class="d-flex justify-content-center align-items-center vh-100">

<?php if (!$role): ?>
  <div class="login-card text-center" style="width:28rem;">
    <h3 class="mb-4">Select Role</h3>
    <div class="d-grid gap-3">
      <a href="?role=admin" class="btn btn-login">Admin</a>
      <a href="?role=faculty" class="btn btn-login">Faculty</a>
      <a href="?role=student" class="btn btn-login">Student</a>
    </div>
  </div>
<?php else: ?>
  <a href="login_form.php" class="back-arrow"><i class="bi bi-arrow-left-circle"></i></a>
  <div class="login-card" style="width:28rem;">
    <h3 class="text-center mb-4"><?php echo ucfirst($role); ?> Login</h3>
    <form action="login.php" method="post">
      <input type="hidden" name="role" value="<?php echo $role; ?>">
      <div class="mb-3">
        <label class="form-label">
          <?php echo ($role==='student')?'Admission No.':(($role==='faculty')?'Faculty ID':'Admin ID'); ?>
        </label>
        <input type="text" name="username" class="form-control" placeholder="Enter <?php echo ($role==='student')?'Admission No.':(($role==='faculty')?'Faculty ID':'Admin ID'); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <div class="input-group">
          <input type="password" id="password" name="password" class="form-control" placeholder="Enter Password" required>
          <span class="input-group-text" style="cursor:pointer;" onclick="togglePassword()">
            <i class="bi bi-eye" id="toggleIcon"></i>
          </span>
        </div>
      </div>
      <button type="submit" class="btn btn-login">Login</button>
    </form>
  </div>
<?php endif; ?>

<script>
function togglePassword(){
  const passwordField=document.getElementById('password');
  const toggleIcon=document.getElementById('toggleIcon');
  if(passwordField.type==='password'){
    passwordField.type='text';
    toggleIcon.classList.remove('bi-eye');
    toggleIcon.classList.add('bi-eye-slash');
  } else {
    passwordField.type='password';
    toggleIcon.classList.remove('bi-eye-slash');
    toggleIcon.classList.add('bi-eye');
  }
}
</script>
</body>
</html>
