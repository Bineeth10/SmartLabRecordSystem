<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$answer_id     = $_POST['answer_id'] ?? null;
$student_id    = $_POST['student_id'] ?? null;
$assignment_id = $_POST['assignment_id'] ?? null;
$action        = $_POST['action'] ?? null;

if (!$answer_id || !$student_id || !$assignment_id || !$action) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

if ($action === "reject") {
    $stmt = $pdo->prepare("
        UPDATE student_answers 
        SET status='rejected', rejection_count = rejection_count + 1 
        WHERE answer_id=? AND student_user_id=? AND assignment_id=?
    ");
    $stmt->execute([$answer_id, $student_id, $assignment_id]);
} elseif ($action === "verify") {
    $stmt = $pdo->prepare("
        UPDATE student_answers 
        SET status='verified' 
        WHERE answer_id=? AND student_user_id=? AND assignment_id=?
    ");
    $stmt->execute([$answer_id, $student_id, $assignment_id]);
}

// 🔄 Fetch latest stats
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status='verified' THEN 1 ELSE 0 END) AS verified_count,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(rejection_count) AS total_rejections
    FROM student_answers
    WHERE student_user_id=? AND assignment_id=?
");
$statsStmt->execute([$student_id, $assignment_id]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$response = [
    'success' => true,
    'student_id' => $student_id,
    'rejection_count' => (int)($stats['total_rejections'] ?? 0),
    'verified' => (int)($stats['verified_count'] ?? 0),
    'pending'  => (int)($stats['pending_count'] ?? 0),
    'total'    => (int)($stats['total'] ?? 0),
    'row_class' => ''
];

if ($response['rejection_count'] > 0) {
    $response['row_class'] = 'has-rejected';
} elseif ($response['verified'] == $response['total'] && $response['total'] > 0) {
    $response['row_class'] = 'all-verified';
} elseif ($response['pending'] > 0) {
    $response['row_class'] = 'pending-submission';
}

echo json_encode($response);
