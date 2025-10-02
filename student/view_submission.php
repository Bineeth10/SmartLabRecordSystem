<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login_form.php?role=student");
    exit();
}

$student_id = $_SESSION['user_id'];
$assignment_id = $_GET['assignment_id'] ?? null;

if (!$assignment_id) {
    die("Assignment ID is required.");
}

// Fetch assignment details
$assignmentStmt = $pdo->prepare("SELECT assignment_name, course_id FROM assignment WHERE assignment_id=?");
$assignmentStmt->execute([$assignment_id]);
$assignment = $assignmentStmt->fetch();

if (!$assignment) {
    die("Assignment not found.");
}

// Fetch questions and student's answers
$answersStmt = $pdo->prepare("
    SELECT aq.question_title, aq.question_description, sa.answer_text, sa.output_text, sa.output_image, sa.output_file
    FROM assignment_questions aq
    LEFT JOIN student_answers sa 
        ON aq.assignment_question_id = sa.assignment_question_id 
        AND sa.student_user_id = ?
    WHERE aq.assignment_id=?
    ORDER BY aq.assignment_question_id ASC
");
$answersStmt->execute([$student_id, $assignment_id]);
$answers = $answersStmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Submission - <?= htmlspecialchars($assignment['assignment_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .container { margin-top: 40px; }
        .card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-bottom: 25px; transition: transform 0.2s ease; }
        .card:hover { transform: translateY(-3px); }
        .card-header { font-weight: 600; background-color: #0d6efd; color: white; border-top-left-radius: 12px; border-top-right-radius: 12px; }
        .card-body { padding: 15px; }
        .section { margin-bottom: 15px; }
        pre.code-text { font-size: 1.1rem; background: #f8f9fa; padding: 10px; border-radius: 6px; overflow-x: auto; }
        img.preview-img { max-width: 200px; height: auto; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); cursor: pointer; transition: transform 0.2s; margin-right: 10px; margin-bottom: 10px; display: inline-block; vertical-align: middle; }
        img.preview-img:hover { transform: scale(1.05); }
        .file-link { display: inline-block; margin-right: 10px; margin-bottom: 10px; vertical-align: middle; }
        .back-btn { margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="container">
    <a href="student_assignments.php?course_id=<?= htmlspecialchars($assignment['course_id'] ?? '') ?>" class="btn btn-secondary back-btn">
        <i class="bi bi-arrow-left"></i> Back to Assignments
    </a>

    <h3 class="mb-4">Submission - <?= htmlspecialchars($assignment['assignment_name']) ?></h3>

    <?php if(!empty($answers)): ?>
        <?php foreach($answers as $idx => $answer): ?>
            <div class="card">
                <div class="card-header">
                    Question <?= $idx + 1 ?>: <?= htmlspecialchars($answer['question_description'] ?? $answer['question_title'] ?? 'Untitled Question') ?>
                </div>
                <div class="card-body">
                    <?php if(!empty($answer['answer_text'])): ?>
                        <div class="section">
                            <strong>Your Answer:</strong>
                            <pre class="code-text"><?= htmlspecialchars($answer['answer_text']) ?></pre>
                        </div>
                    <?php endif; ?>

                    <?php if(!empty($answer['output_text'])): ?>
                        <div class="section">
                            <strong>Output Text:</strong>
                            <pre class="code-text"><?= htmlspecialchars($answer['output_text']) ?></pre>
                        </div>
                    <?php endif; ?>

                    <?php if(!empty($answer['output_image'])): ?>
                        <div class="section">
                            <strong>Output Image:</strong><br>
                            <img src="<?= htmlspecialchars($answer['output_image']) ?>" class="preview-img" data-bs-toggle="modal" data-bs-target="#zoomModal" data-src="<?= htmlspecialchars($answer['output_image']) ?>">
                        </div>
                    <?php endif; ?>

                    <?php
                    // Show uploaded files inline
                    if (!empty($answer['output_file'])):
                        $files = json_decode($answer['output_file'], true) ?: [];
                        $files = array_filter($files);
                        if (!empty($files)):
                    ?>
                    <div class="section">
                        <strong>Uploaded File(s):</strong><br>
                        <?php foreach($files as $file):
                            $filePath = '../' . $file;
                            if(file_exists($filePath)):
                                $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                                if(in_array($ext,['jpg','jpeg','png','gif','webp'])): ?>
                                    <img src="<?= htmlspecialchars($filePath) ?>" class="preview-img" data-bs-toggle="modal" data-bs-target="#zoomModal" data-src="<?= htmlspecialchars($filePath) ?>">
                                <?php else: ?>
                                    <a href="<?= htmlspecialchars($filePath) ?>" target="_blank" class="file-link">📄 <?= htmlspecialchars(basename($file)) ?></a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-danger">⚠ File missing: <?= htmlspecialchars(basename($file)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info">No submission found for this assignment.</div>
    <?php endif; ?>
</div>

<!-- Image Zoom Modal -->
<div class="modal fade" id="zoomModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-body p-0">
        <img src="" id="zoomedImage" style="width: 100%; height: auto;">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Click to zoom
    const zoomModal = document.getElementById('zoomModal');
    const zoomedImage = document.getElementById('zoomedImage');
    document.querySelectorAll('img.preview-img').forEach(img => {
        img.addEventListener('click', () => {
            zoomedImage.src = img.dataset.src;
        });
    });
</script>
</body>
</html>
