<?php
session_start();
include '../db.php';


$assignment_id = $_POST['assignment_id'] ?? null;
$course_id = $_POST['course_id'] ?? null;
$tab = $_POST['tab'] ?? 'published';

if (!$assignment_id || !$course_id) {
    die("Invalid request.");
}

// 1. Update assignment name
$assignment_name = trim($_POST['assignment_name'] ?? '');
if ($assignment_name !== '') {
    $stmt = $pdo->prepare("UPDATE assignment SET assignment_name = ? WHERE assignment_id = ?");
    $stmt->execute([$assignment_name, $assignment_id]);
}

// 2. Update existing questions
$existing_questions = $_POST['existing_questions'] ?? [];
foreach ($existing_questions as $question_id => $question_text) {
    $question_text = trim($question_text);
    if ($question_text !== '') {
        $stmt = $pdo->prepare("UPDATE assignment_questions SET question_text = ? WHERE assignment_question_id = ?");
        $stmt->execute([$question_text, $question_id]);
    }
}

// 3. Insert new questions
$new_questions = $_POST['new_questions'] ?? [];
foreach ($new_questions as $new_question) {
    $new_question = trim($new_question);
    if ($new_question !== '') {
        $stmt = $pdo->prepare("INSERT INTO assignment_questions (assignment_id, question_text) VALUES (?, ?)");
        $stmt->execute([$assignment_id, $new_question]);
    }
}

// Redirect back to manage assignment page
header("Location: manage_assignment.php?course_id=$course_id&tab=$tab");
exit();
?>
