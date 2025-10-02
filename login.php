<?php
session_start();
include 'db.php';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $input = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Select column based on role
    if($role==='student'){
        $stmt = $pdo->prepare("SELECT * FROM user WHERE admission_number=? AND role='student'");
    } elseif($role==='faculty'){
        $stmt = $pdo->prepare("SELECT * FROM user WHERE faculty_id=? AND role='faculty'");
    } elseif($role==='admin'){
        $stmt = $pdo->prepare("SELECT * FROM user WHERE admin_id=? AND role='admin'");
    } else{
        echo "<script>alert('Invalid role'); window.location='login_role.php';</script>";
        exit();
    }

    $stmt->execute([$input]);
    $user = $stmt->fetch();

    if($user && $password === $user['password']){
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        if ($role === 'faculty') {
            header("Location: faculty/faculty_dashboard.php");
        } elseif ($role === 'student') {
            header("Location: student/student_dashboard.php");
        } elseif ($role === 'admin') {
            header("Location: admin/admin_dashboard.php");
        }
        exit();
    } else{
        echo "<script>alert('Invalid credentials'); window.location='login_form.php?role=$role';</script>";
    }
}
?>
