<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$assignment_id = isset($_POST['assignment_id']) ? (int)$_POST['assignment_id'] : 0;
$course_id     = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;

if (!$assignment_id || !$course_id) {
    die("Missing assignment ID or course ID.");
}

try {
    $pdo->beginTransaction();

    // 1) Fetch assignment row
    $stmtA = $pdo->prepare("SELECT * FROM `assignment` WHERE assignment_id = ?");
    $stmtA->execute([$assignment_id]);
    $assignment = $stmtA->fetch(PDO::FETCH_ASSOC);

    if ($assignment) {
        // 2) Only insert archive if it doesn't exist yet
        $chk = $pdo->prepare("SELECT archive_id FROM `assignment_archive` WHERE assignment_id = ? LIMIT 1");
        $chk->execute([$assignment_id]);
        $archive_id = $chk->fetchColumn();

        if (!$archive_id) {
            // Insert archive metadata
            $insArc = $pdo->prepare("
                INSERT INTO `assignment_archive` 
                  (assignment_id, course_id, faculty_user_id, assignment_name, status, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $insArc->execute([
                $assignment['assignment_id'],
                $assignment['course_id'],
                $assignment['faculty_user_id'],
                $assignment['assignment_name'],
                $assignment['status']
            ]);
            $archive_id = $pdo->lastInsertId();

            // Insert questions into archive
            $qstmt = $pdo->prepare("SELECT question_title, question_description FROM assignment_questions WHERE assignment_id = ?");
            $qstmt->execute([$assignment_id]);
            $questions = $qstmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($questions)) {
                $insQ = $pdo->prepare("
                    INSERT INTO `archived_questions` (archive_id, question_title, question_description)
                    VALUES (?, ?, ?)
                ");
                foreach ($questions as $q) {
                    $insQ->execute([$archive_id, $q['question_title'], $q['question_description']]);
                }
            }
        }
    }

    // 3) Delete live questions and assignment
    $pdo->prepare("DELETE FROM assignment_questions WHERE assignment_id = ?")->execute([$assignment_id]);
    $pdo->prepare("DELETE FROM assignment_students WHERE assignment_id = ?")->execute([$assignment_id]);
    $pdo->prepare("DELETE FROM assignment WHERE assignment_id = ?")->execute([$assignment_id]);

    $pdo->commit();

    header("Location: manage_assignment.php?course_id={$course_id}&tab=assignments&msg=deleted");
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Error deleting assignment: " . $e->getMessage());
}
?>
