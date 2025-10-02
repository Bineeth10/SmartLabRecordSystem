<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$assignment_id = $_POST['assignment_id'] ?? 0;
$course_id = $_POST['course_id'] ?? 0;
$action = $_POST['action'] ?? '';

if (!$assignment_id || !$course_id) {
    die("Missing assignment or course ID.");
}

if ($action === 'republish') {
    // Redirect to edit form for republishing
    header("Location: edit_assignment.php?assignment_id=$assignment_id&course_id=$course_id&republish=1");
    exit;
} elseif ($action === 'publish' || $action === 'hold') {
    // Forward to publish_assignment.php with POST (use cURL-style POST redirect)
    $_POST['assignment_id'] = $assignment_id;
    $_POST['course_id'] = $course_id;
    $_POST['action'] = $action;

    require 'publish_assignment.php'; // Directly include the publish script
    exit;
} else {
    die("Unknown action.");
}
?>
