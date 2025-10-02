<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$faculty_user_id = $_SESSION['user_id'];
$course_id       = $_POST['course_id'] ?? 0;
$archive_id      = $_POST['archive_id'] ?? 0;
$assignment_name = trim($_POST['assignment_name'] ?? '');
$questions       = $_POST['questions'] ?? [];
$student_ids     = $_POST['student_ids'] ?? [];
$action          = $_POST['action'] ?? 'hold';
$status          = ($action === 'publish') ? 'Published' : 'Held';

if (!$course_id || !$archive_id || !$assignment_name || empty($questions)) {
    die("Missing required data.");
}

try {
    $pdo->beginTransaction();

    // 🔹 Find related assignment_id from archive
    $arcStmt = $pdo->prepare("SELECT assignment_id FROM assignment_archive WHERE archive_id=? AND course_id=?");
    $arcStmt->execute([$archive_id, $course_id]);
    $linked_assignment_id = $arcStmt->fetchColumn();

    // 🔹 Check if that assignment still exists in main table
    $stmt = $pdo->prepare("SELECT assignment_id FROM assignment WHERE assignment_id=? AND course_id=?");
    $stmt->execute([$linked_assignment_id, $course_id]);
    $assignment_id = $stmt->fetchColumn();

    if ($assignment_id) {
        // ✅ Update existing assignment
        $stmt = $pdo->prepare("UPDATE assignment SET assignment_name=?, status=? WHERE assignment_id=? AND course_id=?");
        $stmt->execute([$assignment_name, $status, $assignment_id, $course_id]);
    } else {
        // ✅ Create fresh assignment (if original is gone)
        $stmt = $pdo->prepare("
            INSERT INTO assignment (course_id, faculty_user_id, assignment_name, status, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$course_id, $faculty_user_id, $assignment_name, $status]);
        $assignment_id = $pdo->lastInsertId();
    }

    // 🔹 Replace questions
    $pdo->prepare("DELETE FROM assignment_questions WHERE assignment_id=?")->execute([$assignment_id]);
    $qstmt = $pdo->prepare("INSERT INTO assignment_questions (assignment_id, question_title, question_description) VALUES (?, ?, ?)");
    foreach ($questions as $i => $desc) {
        $title = "Q" . ($i + 1);
        $qstmt->execute([$assignment_id, $title, $desc]);
    }

    // 🔹 Replace student assignments
    $pdo->prepare("DELETE FROM assignment_students WHERE assignment_id=?")->execute([$assignment_id]);
    if (!empty($student_ids)) {
        $astmt = $pdo->prepare("INSERT INTO assignment_students (assignment_id, student_user_id) VALUES (?, ?)");
        foreach ($student_ids as $sid) {
            $astmt->execute([$assignment_id, $sid]);
        }
    }

    $pdo->commit();

    header("Location: manage_assignment.php?course_id=$course_id&tab=assignments&status=$status");
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Database Error: ".$e->getMessage());
}
?>
