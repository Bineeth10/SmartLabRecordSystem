<?php
session_start();
include '../db.php';

// Check faculty login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$assignment_id = $_GET['assignment_id'] ?? null;
$course_id     = $_GET['course_id'] ?? null;

if (!$assignment_id || !$course_id) die("Missing parameters.");

// Fetch assignment name
$stmt = $pdo->prepare("SELECT assignment_name FROM assignment WHERE assignment_id=? AND faculty_user_id=?");
$stmt->execute([$assignment_id, $_SESSION['user_id']]);
$assignment_name = $stmt->fetchColumn();
if (!$assignment_name) die("Assignment not found.");

// Fetch students assigned to this assignment
$studentsStmt = $pdo->prepare("
    SELECT u.user_id, u.username
    FROM assignment_students AS asg
    JOIN `user` u ON asg.student_user_id = u.user_id
    WHERE asg.assignment_id = ?
    ORDER BY u.username
");
$studentsStmt->execute([$assignment_id]);
$students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

// Build per-student data
$studentData = [];
foreach ($students as $stu) {
    $student_id = $stu['user_id'];

    // Get all submissions for this student
    $subsStmt = $pdo->prepare("SELECT status, submitted_at FROM submission WHERE assignment_id=? AND student_user_id=? ORDER BY submitted_at ASC");
    $subsStmt->execute([$assignment_id, $student_id]);
    $subs = $subsStmt->fetchAll(PDO::FETCH_ASSOC);

    $status = 'not_submitted';
    $submitted_at = null;

    // Get rejection count
    $revStmt = $pdo->prepare("SELECT rejection_count FROM assignment_reviews WHERE assignment_id=? AND student_user_id=? LIMIT 1");
    $revStmt->execute([$assignment_id, $student_id]);
    $rev = $revStmt->fetch(PDO::FETCH_ASSOC);
    $rejections = $rev ? (int)$rev['rejection_count'] : 0;

    if ($subs) {
        $latest = end($subs);
        $submitted_at = $latest['submitted_at'];

        if ($latest['status'] === 'verified') {
            $status = 'verified';
        } elseif ($latest['status'] === 'rejected' && $rejections === 1) {
            $status = 'rejected';
        } elseif ($latest['status'] === 'pending' && $rejections > 0) {
            $status = 'resubmitted'; // resubmitted after rejection
        } elseif ($latest['status'] === 'pending') {
            $status = 'pending';
        } else {
            $status = $latest['status'];
        }
    }

    $studentData[$student_id] = [
        'username'     => $stu['username'],
        'status'       => $status,
        'rejections'   => $rejections,
        'submitted_at' => $submitted_at
    ];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Review - <?= htmlspecialchars($assignment_name) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f0f4f8; font-family: 'Segoe UI', sans-serif; }
        .list-group-item { border-radius: 10px; margin-bottom: 12px; transition: 0.15s; }
        .list-group-item:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }

        .all-verified { background-color: #d0f0d8 !important; } /* green */
        .has-rejected { background-color: #f5d0d0 !important; } /* red */
        .not-submitted { background-color: #ffffff !important; } /* white */
        .pending-submission { background-color: #fff2cc !important; } /* soft orange */
        .resubmitted { background-color: #ffe599 !important; } /* soft yellow */

        .badge-rejected { background-color: #dc3545; color: white; font-size: 0.85rem; padding: 0.35em 0.6em; margin-left:5px; }
        .badge-submitted { background-color: #0d6efd; color: white; font-size: 0.85rem; padding: 0.35em 0.6em; margin-right:5px; }
    </style>
</head>
<body>
<div class="container mt-4">
    <a href="manage_assignment.php?course_id=<?= $course_id ?>" class="btn btn-secondary mb-3">⬅ Back</a>

    <h3 class="text-primary mb-4"><?= htmlspecialchars($assignment_name) ?> - Review</h3>

    <?php if ($students): ?>
        <ul class="list-group">
            <?php foreach ($studentData as $student_id => $data): 
                $username = htmlspecialchars($data['username']);
                $status = $data['status'];
                $rejections = $data['rejections'];
                $submitted_at = $data['submitted_at'] ? date("d M Y, H:i", strtotime($data['submitted_at'])) : null;

                // Determine row color
                switch ($status) {
                    case 'not_submitted': $liClass = 'not-submitted'; break;
                    case 'pending': $liClass = 'pending-submission'; break;
                    case 'resubmitted': $liClass = 'resubmitted'; break;
                    case 'verified': $liClass = 'all-verified'; break;
                    case 'rejected': $liClass = 'has-rejected'; break;
                    default: $liClass = 'not-submitted';
                }
            ?>
            <li class="list-group-item d-flex justify-content-between align-items-center <?= $liClass ?>">
                <div>
                    <strong><?= $username ?></strong>
                    <div class="text-muted small">Status: <?= ucfirst(str_replace('_',' ',$status)) ?></div>
                </div>
                <div class="text-end">
                    <?php if($submitted_at): ?>
                        <span class="badge badge-submitted">Submitted: <?= $submitted_at ?></span>
                    <?php endif; ?>
                    <span class="badge badge-rejected">Rejected: <?= $rejections ?></span>
                    <a href="review_student_submission.php?assignment_id=<?= $assignment_id ?>&course_id=<?= $course_id ?>&student_id=<?= $student_id ?>" class="btn btn-sm btn-primary">Review</a>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="alert alert-warning">No students assigned yet.</div>
    <?php endif; ?>
</div>
</body>
</html>
