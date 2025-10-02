<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login_form.php?role=faculty");
    exit();
}

$faculty_user_id        = $_SESSION['user_id'];
$assignment_question_id = $_POST['assignment_question_id'] ?? null;
$assignment_id          = $_POST['assignment_id'] ?? null;
$course_id              = $_POST['course_id'] ?? null;

if (!$assignment_question_id || !$assignment_id || !$course_id) {
    die("Missing required data.");
}

try {
    $stmt = $pdo->prepare("
        DELETE aq FROM assignment_questions aq
        JOIN assignment a ON aq.assignment_id = a.assignment_id
        WHERE aq.assignment_question_id=? AND a.assignment_id=? AND a.faculty_user_id=?
    ");
    $stmt->execute([$assignment_question_id, $assignment_id, $faculty_user_id]);

    header("Location: edit_assignment.php?assignment_id=$assignment_id&course_id=$course_id");
    exit();

} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
