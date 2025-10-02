<?php
session_start();
include 'db.php';


$student_user_id = $_POST['student_user_id'] ?? null;
$assignment_id = $_POST['assignment_id'] ?? null;
$questions = $_POST['questions'] ?? null;

if (!$student_user_id || !$assignment_id || !$questions) {
    exit("❌ Missing required fields.");
}

$uploadDir = 'uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

foreach ($questions as $q_id => $q_data) {
    $assignment_question_id = $q_data['id'];
    $answer_text = trim($q_data['answer_text'] ?? '');
    $output_text = trim($q_data['output_text'] ?? '');
    $output_files_paths = [];

    // Handle multiple file uploads
    if (!empty($_FILES['questions']['name'][$q_id]['output_files'][0])) {
        foreach ($_FILES['questions']['name'][$q_id]['output_files'] as $key => $filename) {
            if ($_FILES['questions']['error'][$q_id]['output_files'][$key] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','gif'];
                if (!in_array($ext, $allowed)) continue;

                $newFileName = uniqid('out_') . '.' . $ext;
                $uploadPath = $uploadDir . $newFileName;

                if (move_uploaded_file($_FILES['questions']['tmp_name'][$q_id]['output_files'][$key], $uploadPath)) {
                    $output_files_paths[] = $uploadPath;
                }
            }
        }
    }

    $output_files_str = !empty($output_files_paths) ? implode(',', $output_files_paths) : null;

    // Check if answer exists
    $stmt = $pdo->prepare("SELECT answer_id, status, output_file FROM student_answers WHERE student_user_id=? AND assignment_id=? AND assignment_question_id=?");
    $stmt->execute([$student_user_id, $assignment_id, $assignment_question_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ($existing['status'] === 'pending' || $existing['status'] === 'rejected') {
            $filesToSave = $existing['output_file'];
            if ($output_files_str) {
                $filesToSave = $filesToSave ? $filesToSave.','.$output_files_str : $output_files_str;
            }
            $updateStmt = $pdo->prepare("UPDATE student_answers SET answer_text=?, output_text=?, output_file=?, status='pending', submitted_at=NOW() WHERE answer_id=?");
            $updateStmt->execute([$answer_text, $output_text, $filesToSave, $existing['answer_id']]);
        }
    } else {
        $insertStmt = $pdo->prepare("INSERT INTO student_answers (assignment_id, assignment_question_id, student_user_id, answer_text, output_text, output_file, status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $insertStmt->execute([$assignment_id, $assignment_question_id, $student_user_id, $answer_text, $output_text, $output_files_str]);
    }
}

// Update submission table
$checkStmt = $pdo->prepare("SELECT * FROM submission WHERE student_user_id=? AND assignment_id=?");
$checkStmt->execute([$student_user_id, $assignment_id]);
$existingSubmission = $checkStmt->fetch();

if ($existingSubmission) {
    $updateStmt = $pdo->prepare("UPDATE submission SET status='submitted', submitted_at=NOW() WHERE submission_id=?");
    $updateStmt->execute([$existingSubmission['submission_id']]);
} else {
    $insertStmt = $pdo->prepare("INSERT INTO submission (student_user_id, assignment_id, status, submitted_at) VALUES (?, ?, 'submitted', NOW())");
    $insertStmt->execute([$student_user_id, $assignment_id]);
}

// Redirect back
header("Location: student_assignments.php?course_id=".$_POST['course_id']);
exit;
?>
