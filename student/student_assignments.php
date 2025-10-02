<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login_form.php?role=student");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

// Fetch all courses the student is enrolled in
$courseStmt = $pdo->prepare("
    SELECT c.course_id, c.course_name 
    FROM course c 
    JOIN user u ON u.semester_id = c.semester_id 
    WHERE u.user_id = ?");
$courseStmt->execute([$student_id]);
$courses = $courseStmt->fetchAll();

if (!$course_id && !empty($courses)) {
    $course_id = $courses[0]['course_id'];
}

// Get course name
$stmt = $pdo->prepare("SELECT course_name FROM course WHERE course_id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
$course_name = $course['course_name'] ?? 'Course';

// Fetch assignments for this course
$assignmentStmt = $pdo->prepare("SELECT * FROM assignment WHERE course_id = ?");
$assignmentStmt->execute([$course_id]);
$assignments = $assignmentStmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Assignments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 250px; height: 100vh; position: fixed; top: 0; left: 0; background-color: #212529; color: white; padding: 20px 0; }
        .sidebar h5 { padding-left: 20px; margin-bottom: 20px; }
        .sidebar a { color: #adb5bd; display: block; padding: 12px 25px; text-decoration: none; }
        .sidebar a.active, .sidebar a:hover { background-color: #343a40; color: white; }
        .main-content { margin-left: 250px; padding: 30px; }

        /* Assignment card styles */
        .assignment-card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-bottom: 25px; transition: transform 0.2s ease; background-color: #fff; }
        .assignment-card:hover { transform: translateY(-3px); }
        .assignment-header { padding: 12px 15px; border-top-left-radius: 12px; border-top-right-radius: 12px; font-weight: 600; color: white; }
        .assignment-actions { padding: 12px 15px; border-top: 1px solid #e0e0e0; }
        .btn-sm { font-size: 0.85rem; }

        .status-resubmitted { color: #ff8c00; } /* orange title */
        .status-rejected { color: #dc3545; } /* red title */
        .status-verified { color: #28a745; } /* green title */
        .status-pending { color: #0dcaf0; } /* blue title */
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h5 class="text-white text-center">Assignments</h5>
    <div class="px-3 mb-3">
        <form method="get" id="courseForm">
            <select name="course_id" class="form-select form-select-sm" onchange="document.getElementById('courseForm').submit();">
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['course_id'] ?>" <?= $c['course_id']==$course_id?'selected':''; ?>>
                        <?= htmlspecialchars($c['course_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <a href="?course_id=<?= $course_id ?>&tab=assignments" class="active"><i class="bi bi-journal-text"></i> Assignments</a>
    <a href="student_dashboard.php" class="text-info"><i class="bi bi-house-door"></i> Dashboard</a>
    <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<div class="main-content">
    <h3 class="mb-4">Assignments – <span class="text-primary"><?= htmlspecialchars($course_name); ?></span></h3>

    <div id="assignments">
        <?php if (!empty($assignments)): ?>
            <?php foreach ($assignments as $a):
                // Fetch all answers
                $answersStmt = $pdo->prepare("SELECT status FROM student_answers WHERE assignment_id=? AND student_user_id=?");
                $answersStmt->execute([$a['assignment_id'], $student_id]);
                $allAnswers = $answersStmt->fetchAll(PDO::FETCH_COLUMN);

                // Rejection count
                $rejectedCount = count(array_filter($allAnswers, fn($s) => $s === 'rejected'));

                // Last submission timestamp and submission status
                $subStmt = $pdo->prepare("SELECT submitted_at, status FROM submission WHERE student_user_id=? AND assignment_id=? ORDER BY submitted_at DESC LIMIT 1");
                $subStmt->execute([$student_id, $a['assignment_id']]);
                $lastSubmission = $subStmt->fetch(PDO::FETCH_ASSOC);
                $lastSubmittedText = $lastSubmission ? date('d M Y, H:i', strtotime($lastSubmission['submitted_at'])) : 'Not submitted';
                $submissionStatus = $lastSubmission['status'] ?? null;

                // Determine assignment display status and button
                $status = "Not Submitted";
                $badge = "secondary";
                $borderColor = "#6c757d";
                $titleClass = "";
                $actionBtn = "<a href='submit_assignment.php?assignment_id={$a['assignment_id']}' class='btn btn-sm btn-primary me-1'>Submit</a>";

                if (!empty($allAnswers)) {
                    if (in_array('rejected', $allAnswers)) {
                        $status = "Rejected";
                        $badge = "danger";
                        $borderColor = "#dc3545";
                        $titleClass = "status-rejected";
                        $actionBtn = "<a href='submit_assignment.php?assignment_id={$a['assignment_id']}' class='btn btn-sm btn-danger me-1'>Resubmit</a>";
                    } elseif (in_array('pending', $allAnswers) || $submissionStatus === 'pending' || $submissionStatus === 'resubmitted') {
                        $status = "Pending Review";
                        $badge = "info";
                        $borderColor = "#0dcaf0";
                        $titleClass = "status-pending";
                        $actionBtn = "<a href='submit_assignment.php?assignment_id={$a['assignment_id']}' class='btn btn-sm btn-outline-info me-1'>Edit</a>";
                    } elseif (count(array_unique($allAnswers)) === 1 && $allAnswers[0] === 'verified') {
                        $status = "Verified";
                        $badge = "success";
                        $borderColor = "#28a745";
                        $titleClass = "status-verified";
                        $actionBtn = "
                            <a href='view_submission.php?assignment_id={$a['assignment_id']}' class='btn btn-sm btn-info me-1'>View</a>
                            <a href='download_submission.php?assignment_id={$a['assignment_id']}' class='btn btn-sm btn-success'>Download PDF</a>
                        ";
                    }
                }
            ?>
            <div class="assignment-card mb-4 shadow-sm rounded overflow-hidden" style="border-left: 6px solid <?= $borderColor ?>;">
                <div class="d-flex justify-content-between align-items-center p-3 bg-light">
                    <div>
                        <h5 class="fw-bold <?= $titleClass ?>"><?= htmlspecialchars($a['assignment_name']); ?></h5>
                        <small class="text-muted">Last submitted: <?= $lastSubmittedText ?></small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-<?= $badge ?>"><?= $status ?></span>
                        <?php if($rejectedCount > 0): ?>
                            <span class="badge bg-danger">Rejected: <?= $rejectedCount ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="p-3 d-flex flex-wrap gap-2 bg-white">
                    <?= $actionBtn ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info">No published assignments available.</div>
        <?php endif; ?>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
