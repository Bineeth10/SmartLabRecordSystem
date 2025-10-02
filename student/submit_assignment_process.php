<?php
session_start();
include '../db.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login_form.php?role=student");
    exit();
}

$student_id = $_SESSION['user_id'];
$assignment_id = $_POST['assignment_id'] ?? null;
$course_id = $_POST['course_id'] ?? null;

if (!$assignment_id || !$course_id) {
    die("Missing assignment or course ID.");
}

try {
    // Check if submission exists
    $checkStmt = $pdo->prepare("SELECT * FROM submission WHERE student_user_id=? AND assignment_id=?");
    $checkStmt->execute([$student_id, $assignment_id]);
    $existing = $checkStmt->fetch();

    if ($existing) {
        // If previously rejected, set status to pending
        $status = $existing['status'] === 'rejected' ? 'pending' : 'submitted';
        $updateStmt = $pdo->prepare("UPDATE submission SET status=?, submitted_at=NOW() WHERE submission_id=?");
        $updateStmt->execute([$status, $existing['submission_id']]);

        // Also update student_answers status to pending if previously rejected
        $ansStmt = $pdo->prepare("UPDATE student_answers SET status='pending' WHERE assignment_id=? AND student_user_id=? AND status='rejected'");
        $ansStmt->execute([$assignment_id, $student_id]);
    } else {
        // Insert new submission record
        $insertStmt = $pdo->prepare("INSERT INTO submission (student_user_id, assignment_id, status, submitted_at) VALUES (?, ?, 'submitted', NOW())");
        $insertStmt->execute([$student_id, $assignment_id]);
    }

    $_SESSION['success'] = "Assignment submitted successfully!";
    header("Location: student_assignments.php?course_id=$course_id");
    exit();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
