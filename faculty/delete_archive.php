<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$archive_id = $_POST['archive_id'] ?? null;
$course_id  = $_POST['course_id'] ?? null;

if (!$archive_id || !$course_id) {
    die("Missing archive ID or course ID.");
}

// Delete from archived_questions first
$stmt1 = $pdo->prepare("DELETE FROM archived_questions WHERE archive_id = ?");
$stmt1->execute([$archive_id]);

// Then delete from assignment_archive
$stmt2 = $pdo->prepare("DELETE FROM assignment_archive WHERE archive_id = ?");
$stmt2->execute([$archive_id]);

header("Location: manage_assignment.php?course_id=$course_id&tab=previous");
exit;
