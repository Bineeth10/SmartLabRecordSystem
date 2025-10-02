<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login_form.php?role=student");
    exit();
}

$student_id = $_SESSION['user_id'];
$assignment_id = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : null;

if (!$assignment_id) die("Assignment not specified.");

// Fetch assignment info
$stmt = $pdo->prepare("SELECT assignment_name, course_id FROM assignment WHERE assignment_id=?");
$stmt->execute([$assignment_id]);
$assignment = $stmt->fetch();
if (!$assignment) die("Assignment not found.");
$course_id = $assignment['course_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['answer'] as $question_id => $answer_text) {

        $output_text = $_POST['output_text'][$question_id] ?? null;

        // Handle multiple file uploads
        $uploadedFiles = [];
        if (!empty($_FILES['output_file']['name'][$question_id][0])) {
            foreach ($_FILES['output_file']['tmp_name'][$question_id] as $index => $tmpName) {
                if ($_FILES['output_file']['error'][$question_id][$index] === 0) {
                    $fileName = time().'_'.$index.'_'.basename($_FILES['output_file']['name'][$question_id][$index]);
                    $uploadDir = __DIR__ . '/../uploads/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $filePath = $uploadDir . $fileName;
                    if (move_uploaded_file($tmpName, $filePath)) {
                        $uploadedFiles[] = 'uploads/' . $fileName;
                    }
                }
            }
        }
        $output_file_json = json_encode($uploadedFiles);

        // Check existing answer
        $checkStmt = $pdo->prepare("SELECT answer_id, output_file, status FROM student_answers WHERE student_user_id=? AND assignment_id=? AND assignment_question_id=?");
        $checkStmt->execute([$student_id, $assignment_id, $question_id]);
        $existing = $checkStmt->fetch();

        if ($existing) {
            $newStatus = $existing['status'];
                if ($existing['status'] === 'rejected') {
                    $newStatus = 'pending';
            }

            $updateStmt = $pdo->prepare("
                UPDATE student_answers
                SET answer_text=?, output_text=?, output_file=?, status=?, submitted_at=NOW()
                WHERE answer_id=?
            ");
            $updateStmt->execute([
                $answer_text, 
                $output_text, 
                $output_file_json ?: $existing['output_file'], 
                $newStatus, 
                $existing['answer_id']
            ]);
        } else {
            $insertStmt = $pdo->prepare("
                INSERT INTO student_answers 
                (student_user_id, assignment_id, assignment_question_id, answer_text, output_text, output_file, status, submitted_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $insertStmt->execute([$student_id, $assignment_id, $question_id, $answer_text, $output_text, $output_file_json]);
        }
    }

    // Update or insert submission record
    $subCheckStmt = $pdo->prepare("SELECT assignment_id, status FROM submission WHERE student_user_id=? AND assignment_id=? LIMIT 1");
    $subCheckStmt->execute([$student_id, $assignment_id]);
    $existingSub = $subCheckStmt->fetch();

    if ($existingSub) {
        $newSubStatus = ($existingSub['status'] === 'rejected') ? 'pending' : 'pending';
        $updateSub = $pdo->prepare("
            UPDATE submission 
            SET status=?, submitted_at=NOW()
            WHERE student_user_id=? AND assignment_id=?
        ");
        $updateSub->execute([$newSubStatus, $student_id, $assignment_id]);
    } else {
        $insertSub = $pdo->prepare("
            INSERT INTO submission (student_user_id, assignment_id, status, submitted_at)
            VALUES (?, ?, 'pending', NOW())
        ");
        $insertSub->execute([$student_id, $assignment_id]);
    }

    header("Location: student_assignments.php?course_id=$course_id&tab=assignments");
    exit();
}

// Fetch questions and student's answers
$answersStmt = $pdo->prepare("
    SELECT q.assignment_question_id, q.question_description,
           a.answer_text, a.status, a.output_text, a.output_file,
           a.review_comment
    FROM assignment_questions q
    LEFT JOIN student_answers a 
        ON q.assignment_question_id = a.assignment_question_id
        AND a.student_user_id=? AND a.assignment_id=?
    WHERE q.assignment_id=?
    ORDER BY q.assignment_question_id
");
$answersStmt->execute([$student_id, $assignment_id, $assignment_id]);
$questions = $answersStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch course name
$courseStmt = $pdo->prepare("SELECT course_name FROM course WHERE course_id=?");
$courseStmt->execute([$course_id]);
$course = $courseStmt->fetch();
$course_name = $course['course_name'] ?? 'Course';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Submit Assignment - <?= htmlspecialchars($assignment['assignment_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f0f4f8; font-family: 'Segoe UI', sans-serif; }
.container { margin-top: 50px; max-width: 1000px; }
h3 { font-weight: 600; margin-bottom: 30px; }

.question-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    border-left: 8px solid transparent;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.question-card:hover { transform: translateY(-4px); box-shadow: 0 12px 25px rgba(0,0,0,0.12); }
.verified { border-color: #28a745; background-color: #e6f4ea; }
.rejected { border-color: #dc3545; background-color: #f8d7da; }
.pending { border-color: #0dcaf0; background-color: #e7f1ff; }
.resubmitted { border-color: #ff8c00; background-color: #fff4e0; }
.not-submitted { border-color: #6c757d; background-color: #f8f9fa; }

textarea { width: 100%; border-radius: 8px; padding: 12px; font-size: 15px; resize: vertical; border: 1px solid #ced4da; transition: border-color 0.2s; }
textarea:focus { border-color: #0d6efd; outline: none; box-shadow: 0 0 8px rgba(13,110,253,0.2); }
textarea[readonly] { background-color: #e6f4ea; color: #155724; cursor: not-allowed; }

.status-badge { font-size: 0.95rem; font-weight: 500; padding: 6px 12px; border-radius: 12px; }
.output-img { max-width: 120px; margin-top: 10px; margin-right: 8px; border-radius: 8px; }
.output-preview { display: flex; flex-wrap: wrap; margin-top: 10px; gap: 8px; }

.feedback-box {
    background: #fff3cd;
    border-left: 4px solid #ffeeba;
    padding: 12px;
    margin-top: 10px;
    border-radius: 8px;
    font-size: 0.95rem;
    color: #856404;
}

.btn-primary, .btn-success, .btn-secondary { border-radius: 8px; padding: 10px 20px; font-size: 15px; }
</style>
</head>
<body>

<div class="container">
    <h3 class="text-primary"><?= htmlspecialchars($assignment['assignment_name']) ?> 
        <small class="text-muted">– <?= htmlspecialchars($course_name) ?></small>
    </h3>

    <form method="post" enctype="multipart/form-data">
        <?php foreach ($questions as $q):
            $status = $q['status'] ?? 'not-submitted';
            $class = '';
            $readonly = '';
            switch ($status) {
                case 'verified': $class='verified'; $readonly='readonly'; break;
                case 'rejected': $class='rejected'; break;
                case 'resubmitted': $class='resubmitted'; break;
                case 'pending': $class='pending'; break;
                default: $class='not-submitted';
            }
        ?>
        <div class="question-card <?= $class ?>">
            <p><strong>Question:</strong> <?= htmlspecialchars($q['question_description']) ?></p>

            <textarea name="answer[<?= $q['assignment_question_id'] ?>]" rows="4" <?= $readonly ?>><?= htmlspecialchars($q['answer_text'] ?? '') ?></textarea>

            <label class="mt-2">Output Text:</label>
            <textarea name="output_text[<?= $q['assignment_question_id'] ?>]" rows="2" <?= $readonly ?>><?= htmlspecialchars($q['output_text'] ?? '') ?></textarea>

            <?php if (!$readonly): ?>
                <label class="mt-2">Upload Files:</label>
                <input type="file" name="output_file[<?= $q['assignment_question_id'] ?>][]" class="form-control" multiple>
            <?php endif; ?>

            <?php if (!empty($q['output_file'])):
                $files = json_decode($q['output_file'], true);
                if ($files && count($files) > 0) echo "<div class='output-preview'>";
                foreach ($files as $file):
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg','jpeg','png','gif'])):
            ?>
                    <img src="<?= htmlspecialchars($file) ?>" class="output-img" alt="Uploaded Image">
            <?php else: ?>
                    <a href="<?= htmlspecialchars($file) ?>" target="_blank"><?= basename($file) ?></a>
            <?php
                    endif;
                endforeach;
                if ($files && count($files) > 0) echo "</div>";
            endif; ?>

            <?php if (!empty($q['review_comment'])): ?>
                <div class="feedback-box">
                    <strong>Faculty Feedback:</strong> <?= htmlspecialchars($q['review_comment']) ?>
                </div>
            <?php endif; ?>

            <div class="mt-2">
                <span class="badge bg-<?= $status==='verified'?'success':($status==='rejected'?'danger':($status==='resubmitted'?'warning':($status==='pending'?'info':'secondary'))) ?> status-badge">
                    <?= ucfirst(str_replace('-', ' ', $status)) ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-success">Submit / Resubmit Answers</button>
            <a href="student_assignments.php?course_id=<?= $course_id ?>&tab=assignments" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
