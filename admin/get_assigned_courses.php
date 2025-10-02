<?php
session_start();
include '../db.php';

header('Content-Type: application/json');

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    http_response_code(403);
    echo json_encode([]);
    exit;
}

$faculty_id = (int)($_GET['faculty_id'] ?? 0);
$semester = (int)($_GET['semester'] ?? 0);

if(!$faculty_id || !$semester) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT course_id FROM course_faculty WHERE faculty_user_id=? AND semester=?");
$stmt->execute([$faculty_id, $semester]);
$courses = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($courses);
