<?php
session_start();
include '../db.php';

// Check faculty login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

$assignment_id = $_GET['assignment_id'] ?? null;
$student_id    = $_GET['student_id'] ?? null;
$course_id     = $_GET['course_id'] ?? null;

if (!$assignment_id || !$student_id || !$course_id) die("Missing parameters.");

// Fetch assignment info
$stmt = $pdo->prepare("
    SELECT a.assignment_name, c.course_name 
    FROM assignment a
    JOIN course c ON a.course_id = c.course_id
    WHERE a.assignment_id = ? AND a.faculty_user_id = ?
");
$stmt->execute([$assignment_id, $_SESSION['user_id']]);
$assignment = $stmt->fetch();
if (!$assignment) die("Assignment not found.");

// Fetch student answers (with history)
$stmt = $pdo->prepare("
    SELECT q.assignment_question_id, q.question_title, q.question_description,
           sa.answer_id, sa.answer_text, sa.output_text, sa.output_file, sa.output_image,
           sa.status, sa.review_comment, sa.submitted_at, sa.reviewed_at,
           ar.rejection_count
    FROM assignment_questions q
    LEFT JOIN student_answers sa
        ON q.assignment_question_id = sa.assignment_question_id
       AND sa.assignment_id = ?
       AND sa.student_user_id = ?
    LEFT JOIN assignment_reviews ar
        ON ar.assignment_id = ?
       AND ar.student_user_id = ?
    WHERE q.assignment_id = ?
    ORDER BY q.assignment_question_id ASC, sa.submitted_at DESC
");
$stmt->execute([$assignment_id, $student_id, $assignment_id, $student_id, $assignment_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group answers by question
$answersByQuestion = [];
foreach ($rows as $ans) {
    $qid = $ans['assignment_question_id'];
    if (!isset($answersByQuestion[$qid])) {
        $answersByQuestion[$qid] = [
            'latest' => $ans,
            'previous' => null
        ];
    } elseif (!$answersByQuestion[$qid]['previous']) {
        $answersByQuestion[$qid]['previous'] = $ans;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Review – <?= htmlspecialchars($assignment['assignment_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<style>
.border-verified { border-left: 6px solid #28a745 !important; background-color: #e6f8ed; }
.border-rejected { border-left: 6px solid #dc3545 !important; background-color: #f8e6e6; }
.border-pending { border-left: 6px solid #fd7e14 !important; background-color: #fff4e6; }
.border-resubmitted { border-left: 6px solid #ff9800 !important; background-color: #fff7e6; }
.border-none { border-left: 6px solid #ffffff !important; }
.img-thumb { max-width: 150px; cursor: pointer; }
</style>
</head>
<body class="bg-light p-4">
<div class="container">
<a href="review_assignment.php?course_id=<?= $course_id ?>&assignment_id=<?= $assignment_id ?>&student_id=<?= $student_id ?>&tab=review" class="btn btn-secondary mb-3">⬅ Back</a>

<h3 class="mb-1">Review – <?= htmlspecialchars($assignment['assignment_name']); ?></h3>
<p class="text-muted mb-3">Course: <?= htmlspecialchars($assignment['course_name']); ?></p>

<?php if (empty($answersByQuestion)): ?>
<div class="alert alert-warning">No answers submitted yet.</div>
<?php else: ?>
<form method="post" action="save_review.php" id="reviewForm">
<input type="hidden" name="assignment_id" value="<?= $assignment_id; ?>">
<input type="hidden" name="student_id" value="<?= $student_id; ?>">
<input type="hidden" name="course_id" value="<?= htmlspecialchars($course_id); ?>">
<input type="hidden" name="action" value="save">

<?php foreach ($answersByQuestion as $qid => $data): 
    $ans = $data['latest'];
    $previous = $data['previous'];
    $answer_id = $ans['answer_id'] ?? 0;
    $status = $ans['status'] ?? 'pending';
    $rejections = (int)($ans['rejection_count'] ?? 0);

    // Determine card class
    if ($status === 'verified') {
        $card_class = 'border-verified';
    } elseif ($status === 'rejected') {
        $card_class = 'border-rejected';
    } elseif ($status === 'pending' && $previous) {
        $card_class = 'border-resubmitted';
    } elseif ($status === 'pending') {
        $card_class = 'border-pending';
    } else {
        $card_class = 'border-none';
    }
?>
<div class="card mb-3 shadow-sm <?= $card_class ?>" id="card_<?= $answer_id ?>">
<div class="card-body">
<h5><?= htmlspecialchars($ans['question_title'] ?? 'Untitled'); ?>:
<small class="text-muted"><?= htmlspecialchars($ans['question_description'] ?? ''); ?></small>
</h5>

<?php if ($answer_id): ?>
<div class="mb-2">
<strong>Answer:</strong>
<p><?= nl2br(htmlspecialchars($ans['answer_text'] ?? '')); ?></p>
</div>

<?php if (!empty($ans['output_text'])): ?>
<pre class="bg-light p-2"><?= htmlspecialchars($ans['output_text']); ?></pre>
<?php endif; ?>

<?php if (!empty($ans['output_file'])): 
$files = json_decode($ans['output_file'], true) ?: [];
$files = array_filter($files);
if (!empty($files)):
$modalId = "filesModal" . $answer_id;
?>
<button type="button" class="btn btn-primary btn-sm mb-2" data-bs-toggle="modal" data-bs-target="#<?= $modalId ?>">📂 View Output File(s)</button>
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1">
<div class="modal-dialog modal-xl modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title">Output Files</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body d-flex flex-wrap gap-3">
<?php foreach ($files as $file):
$file = trim($file);
$filePath = "../" . $file;
$fileUrl = "../" . str_replace(' ', '%20', $file);
if (!file_exists($filePath)):
echo "<p class='text-danger'>⚠ File missing: " . htmlspecialchars($file) . "</p>";
continue;
endif;
$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
?>
<?php if (in_array($ext,['jpg','jpeg','png','gif','webp'])): ?>
<img src="<?= $fileUrl ?>" class="img-thumbnail file-thumb" data-bs-toggle="modal" data-bs-target="#zoomModal" data-src="<?= $fileUrl ?>" data-parent="#<?= $modalId ?>">
<?php elseif ($ext === 'pdf'): ?>
<div class="w-100 mb-3">
<embed src="<?= $fileUrl ?>" type="application/pdf" width="100%" height="500px" class="border rounded">
</div>
<?php else: ?>
<div class="w-100 mb-3">
<a href="<?= $fileUrl ?>" target="_blank" class="btn btn-outline-primary btn-sm mb-1">📄 <?= htmlspecialchars(basename($file)) ?></a>
<a href="<?= $fileUrl ?>" download class="btn btn-outline-success btn-sm mb-1">⬇ Download</a>
</div>
<?php endif; ?>
<?php endforeach; ?>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
</div>
</div>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- Previous review info -->
<?php if ($previous): ?>
<p class="text-muted small">Previous review: <strong><?= ucfirst($previous['status'] ?? '-') ?></strong></p>
<?php endif; ?>

<input type="hidden" name="temp_status[<?= $answer_id ?>]" id="temp_status_<?= $answer_id ?>" value="<?= $status ?>">
<textarea name="review_comment[<?= $answer_id ?>]" class="d-none"><?= htmlspecialchars($ans['review_comment'] ?? '') ?></textarea>

<button type="button" class="btn btn-success btn-sm" onclick="markVerify(<?= $answer_id ?>)">✅ Verify</button>
<button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $answer_id ?>">❌ Reject</button>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal<?= $answer_id ?>" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-danger text-white">
<h5 class="modal-title">Reject Answer</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
<textarea id="reject_comment_<?= $answer_id ?>" class="form-control mt-2" rows="3" placeholder="Optional feedback"><?= htmlspecialchars($ans['review_comment'] ?? '') ?></textarea>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="button" class="btn btn-danger" onclick="applyReject(<?= $answer_id ?>)">Reject</button>
</div>
</div>
</div>
</div>

<?php else: ?>
<p class="text-muted">No answer submitted for this question.</p>
<?php endif; ?>
</div>
</div>
<?php endforeach; ?>

<button type="submit" class="btn btn-primary mt-2">💾 Save Review</button>
</form>
<?php endif; ?>
</div>

<script>
function markVerify(id){
    document.getElementById('temp_status_' + id).value='verified';
    let card=document.getElementById('card_' + id);
    card.classList.remove('border-rejected','border-pending','border-resubmitted','border-none');
    card.classList.add('border-verified');
}
function applyReject(id){
    let comment = document.getElementById('reject_comment_' + id).value;
    document.querySelector('textarea[name="review_comment[' + id + ']"]').value = comment;
    document.getElementById('temp_status_' + id).value='rejected';
    let card=document.getElementById('card_' + id);
    card.classList.remove('border-verified','border-pending','border-resubmitted','border-none');
    card.classList.add('border-rejected');
    let modal = bootstrap.Modal.getInstance(document.getElementById('rejectModal' + id));
    modal.hide();
}
</script>
</body>
</html>
