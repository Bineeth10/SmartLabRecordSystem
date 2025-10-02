<?php
session_start();
include '../db.php';


$student_id = $_GET['sid'] ?? null;
$assignment_id = $_GET['assignment_id'] ?? null;

if (!$student_id || !$assignment_id) {
    die("Invalid request.");
}

// Fetch assignment info
$stmt = $pdo->prepare("SELECT assignment_name FROM assignment WHERE assignment_id=?");
$stmt->execute([$assignment_id]);
$assignment = $stmt->fetch();
if (!$assignment) die("Assignment not found.");

// Fetch assignment questions and student answers
$ansStmt = $pdo->prepare("
    SELECT aq.assignment_question_id, aq.question_title, aq.question_description, 
           sa.answer_text, sa.output_text, sa.output_file, sa.status 
    FROM assignment_questions aq
    LEFT JOIN student_answers sa 
      ON aq.assignment_question_id = sa.assignment_question_id 
      AND sa.student_user_id = ?
    WHERE aq.assignment_id = ?
    ORDER BY aq.assignment_question_id
");
$ansStmt->execute([$student_id, $assignment_id]);
$answers = $ansStmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Assignment – <?= htmlspecialchars($assignment['assignment_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; }
        .assignment-card { background: white; border: 1px solid #dee2e6; border-radius: 6px; padding: 20px; margin-bottom: 15px; }
        .q-title { font-size: 0.9rem; color: #6c757d; margin-bottom: 10px; }
        .status-badge { font-size: 0.85rem; }
    </style>
</head>
<body>
<div class="container my-5">
    <h2 class="mb-4"><?= htmlspecialchars($assignment['assignment_name']); ?></h2>

    <?php if ($answers): ?>
        <?php foreach ($answers as $index => $a): ?>
            <div class="assignment-card">
                <h5>Q<?= $index + 1 ?>: <?= htmlspecialchars($a['question_title'] ?: 'Question'); ?></h5>
                <p class="q-title"><?= nl2br(htmlspecialchars($a['question_description'] ?: 'No description')); ?></p>

                <p><strong>Your Answer:</strong> <?= nl2br(htmlspecialchars($a['answer_text'] ?? 'Not answered')); ?></p>
                <p><strong>Output Text:</strong> <?= nl2br(htmlspecialchars($a['output_text'] ?? 'No output')); ?></p>

                <?php if (!empty($a['output_file'])): ?>
                    <p><strong>Output File:</strong> <a href="<?= htmlspecialchars($a['output_file']); ?>" target="_blank">View File</a></p>
                <?php endif; ?>

                <p><strong>Status:</strong>
                    <?php
                    $status = $a['status'] ?? 'Not submitted';
                    $badgeClass = 'bg-warning';
                    if ($status === 'pending') $badgeClass = 'bg-secondary';
                    elseif ($status === 'verified') $badgeClass = 'bg-success';
                    elseif ($status === 'rejected') $badgeClass = 'bg-danger';
                    ?>
                    <span class="badge <?= $badgeClass ?> status-badge"><?= ucfirst($status) ?></span>
                </p>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-warning">No questions or answers found for this assignment.</div>
    <?php endif; ?>

    <a href="student_dashboard.php" class="btn btn-primary mt-3"><i class="bi bi-arrow-left-circle"></i> Back to Dashboard</a>
</div>
</body>
</html>
