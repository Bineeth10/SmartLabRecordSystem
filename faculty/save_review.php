<?php
session_start();
include '../db.php';

// Only faculty can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$action         = $_POST['action'] ?? null;      
$assignment_id  = $_POST['assignment_id'] ?? null;
$student_id     = $_POST['student_id'] ?? null;
$temp_status    = $_POST['temp_status'] ?? [];   
$review_comment = $_POST['review_comment'] ?? []; 
$course_id      = $_POST['course_id'] ?? null;  

if (!$assignment_id || !$student_id) {
    die("Missing data.");
}

// Helpers
function ensure_submission_row($pdo, $assignment_id, $student_id) {
    $sel = $pdo->prepare("SELECT submission_id FROM submission WHERE assignment_id=? AND student_user_id=? LIMIT 1");
    $sel->execute([$assignment_id, $student_id]);
    return $sel->fetch(PDO::FETCH_ASSOC);
}

function set_submission_status($pdo, $assignment_id, $student_id, $status) {
    $sub = ensure_submission_row($pdo, $assignment_id, $student_id);
    if ($sub) {
        $upd = $pdo->prepare("UPDATE submission SET status=?, submitted_at=IFNULL(submitted_at,NOW()) WHERE submission_id=?");
        $upd->execute([$status, $sub['submission_id']]);
    } else {
        $ins = $pdo->prepare("INSERT INTO submission (assignment_id, student_user_id, status, submitted_at) VALUES (?, ?, ?, NOW())");
        $ins->execute([$assignment_id, $student_id, $status]);
    }
}

function increment_rejection($pdo, $assignment_id, $student_id) {
    $sql = "INSERT INTO assignment_reviews (assignment_id, student_user_id, rejection_count, last_status, updated_at)
            VALUES (?, ?, 1, 'rejected', NOW())
            ON DUPLICATE KEY UPDATE rejection_count = assignment_reviews.rejection_count + 1, last_status='rejected', updated_at=NOW()";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$assignment_id, $student_id]);
}

function set_assignment_last_status($pdo, $assignment_id, $student_id, $last_status) {
    $sql = "INSERT INTO assignment_reviews (assignment_id, student_user_id, rejection_count, last_status, updated_at)
            VALUES (?, ?, 0, ?, NOW())
            ON DUPLICATE KEY UPDATE last_status=VALUES(last_status), updated_at=NOW()";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$assignment_id, $student_id, $last_status]);
}

function recalc_overall_status($pdo, $assignment_id, $student_id) {
    $s = $pdo->prepare("
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN status='verified' THEN 1 ELSE 0 END) AS verified_count,
            SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN status='rejected' THEN 1 ELSE 0 END) AS rejected_count
        FROM student_answers
        WHERE assignment_id=? AND student_user_id=?
    ");
    $s->execute([$assignment_id, $student_id]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    $total = (int)($r['total'] ?? 0);
    $v = (int)($r['verified_count'] ?? 0);
    $p = (int)($r['pending_count'] ?? 0);
    $rej = (int)($r['rejected_count'] ?? 0);

    if ($total === 0) return 'not_submitted';
    if ($rej > 0) return 'rejected';
    if ($p > 0) return 'pending';
    if ($v === $total) return 'verified';
    return 'pending';
}

// =================== Handle Actions =====================
if ($action === 'verify_all') {
    $u = $pdo->prepare("UPDATE student_answers SET status='verified', reviewed_at=NOW() WHERE assignment_id=? AND student_user_id=? AND status!='verified'");
    $u->execute([$assignment_id, $student_id]);

    $overall = recalc_overall_status($pdo, $assignment_id, $student_id);
    set_assignment_last_status($pdo, $assignment_id, $student_id, $overall);
    set_submission_status($pdo, $assignment_id, $student_id, $overall);

} elseif ($action === 'save') {
    foreach ($temp_status as $aid => $status) {
        $comment = $review_comment[$aid] ?? null;

        // Fetch current status
        $current = $pdo->prepare("SELECT status FROM student_answers WHERE answer_id=? LIMIT 1");
        $current->execute([$aid]);
        $cur_status = $current->fetchColumn();

        if ($status === 'verified') {
            $upd = $pdo->prepare("UPDATE student_answers SET status='verified', review_comment=NULL, reviewed_at=NOW() WHERE answer_id=?");
            $upd->execute([$aid]);
        } elseif ($status === 'rejected') {
            $upd = $pdo->prepare("UPDATE student_answers SET status='rejected', review_comment=?, reviewed_at=NOW() WHERE answer_id=?");
            $upd->execute([$comment, $aid]);
            if ($cur_status !== 'rejected') {
                increment_rejection($pdo, $assignment_id, $student_id);
            }
        }
    }

    $overall = recalc_overall_status($pdo, $assignment_id, $student_id);
    set_assignment_last_status($pdo, $assignment_id, $student_id, $overall);
    set_submission_status($pdo, $assignment_id, $student_id, $overall);
}

// Redirect to review_assignment.php after saving
header("Location: review_assignment.php?course_id=".urlencode($course_id)."&assignment_id=".urlencode($assignment_id));
exit;

?>
