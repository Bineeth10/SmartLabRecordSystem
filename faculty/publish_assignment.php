<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$faculty_user_id = $_SESSION['user_id'];
$course_id       = $_POST['course_id'] ?? 0;
$assignment_id   = $_POST['assignment_id'] ?? 0;
$archive_id      = $_POST['archive_id'] ?? 0;
$assignment_name = trim($_POST['assignment_name'] ?? '');
$questions       = $_POST['questions'] ?? [];
$student_ids     = $_POST['student_ids'] ?? [];
$action          = $_POST['action'] ?? 'hold';
$status          = ($action === 'publish') ? 'Published' : 'Held';
$republishFlag   = isset($_POST['republish']) && $_POST['republish'] == 1;

// Fetch assignment_name & questions if publishing a hold and they are missing
if ($status === 'Published' && (!$assignment_name || empty($questions)) && $assignment_id) {
    $stmt = $pdo->prepare("SELECT assignment_name FROM assignment WHERE assignment_id=? AND course_id=?");
    $stmt->execute([$assignment_id, $course_id]);
    $assignment_name = $stmt->fetchColumn();

    $qstmt = $pdo->prepare("SELECT question_description FROM assignment_questions WHERE assignment_id=?");
    $qstmt->execute([$assignment_id]);
    $questions = $qstmt->fetchAll(PDO::FETCH_COLUMN);
}

if (!$course_id || !$assignment_name || empty($questions)) {
    die("Missing required data.");
}

try {
    $pdo->beginTransaction();

    // 🔹 Determine assignment_id
    if ($republishFlag && $archive_id) {
        // Republishing from archive
        $arcStmt = $pdo->prepare("SELECT assignment_id FROM assignment_archive WHERE archive_id=? AND course_id=?");
        $arcStmt->execute([$archive_id, $course_id]);
        $linked_assignment_id = $arcStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT assignment_id FROM assignment WHERE assignment_id=? AND course_id=?");
        $stmt->execute([$linked_assignment_id, $course_id]);
        $assignment_id = $stmt->fetchColumn();

        if (!$assignment_id) {
            $stmt = $pdo->prepare("INSERT INTO assignment (course_id, faculty_user_id, assignment_name, status, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$course_id, $faculty_user_id, $assignment_name, $status]);
            $assignment_id = $pdo->lastInsertId();
        } else {
            $stmt = $pdo->prepare("UPDATE assignment SET assignment_name=?, status=? WHERE assignment_id=? AND course_id=?");
            $stmt->execute([$assignment_name, $status, $assignment_id, $course_id]);
        }

    } elseif ($assignment_id) {
        $stmt = $pdo->prepare("UPDATE assignment SET assignment_name=?, status=? WHERE assignment_id=? AND course_id=?");
        $stmt->execute([$assignment_name, $status, $assignment_id, $course_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO assignment (course_id, faculty_user_id, assignment_name, status, created_at) VALUES (?, ?, ?, ?, NOW())");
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

    // 🔹 Insert into archive if not republish OR if Held
    if (!$republishFlag || $status === 'Held') {
        $chk = $pdo->prepare("SELECT archive_id FROM assignment_archive WHERE assignment_id=? AND course_id=? LIMIT 1");
        $chk->execute([$assignment_id, $course_id]);
        $archive_id_new = $chk->fetchColumn();

        if (!$archive_id_new) {
            $stmt = $pdo->prepare("INSERT INTO assignment_archive (assignment_id, course_id, assignment_name, status, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$assignment_id, $course_id, $assignment_name, $status]);
            $archive_id_new = $pdo->lastInsertId();

            $qstmt = $pdo->prepare("INSERT INTO archived_questions (archive_id, question_description) VALUES (?, ?)");
            foreach ($questions as $desc) {
                $qstmt->execute([$archive_id_new, $desc]);
            }
        }
    }
    // 🔹 Get course name
$courseNameStmt = $pdo->prepare("SELECT course_name FROM course WHERE course_id=?");
$courseNameStmt->execute([$course_id]);
$course_name = $courseNameStmt->fetchColumn();

// 🔹 Fetch all students in the course’s semester
$studStmt = $pdo->prepare("
    SELECT user_id 
    FROM user 
    WHERE semester_id = (SELECT semester_id FROM course WHERE course_id=?)
      AND role='student'
");
$studStmt->execute([$course_id]);
$students = $studStmt->fetchAll(PDO::FETCH_COLUMN);

// 🔹 Insert notification for each student
$notifMsg = " New Assignment '{$assignment_name}' in {$course_name}";
$notifStmt = $pdo->prepare("
    INSERT INTO notifications (user_id, message, is_read, created_at) 
    VALUES (?, ?, 0, NOW())
");

foreach ($students as $sid) {
    $notifStmt->execute([$sid, $notifMsg]);
}


    $pdo->commit();
    header("Location: manage_assignment.php?course_id=$course_id&tab=assignments&status=$status");
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Database Error: ".$e->getMessage());
}
?>
