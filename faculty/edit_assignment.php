<?php
session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login_form.php?role=faculty");
    exit();
}

$faculty_user_id = $_SESSION['user_id'];
$course_id       = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$assignment_id   = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : 0;
$archive_id      = isset($_GET['archive_id']) ? (int)$_GET['archive_id'] : 0;

/* Fetch course info */
$courseStmt = $pdo->prepare("SELECT course_name, semester_id FROM course WHERE course_id=?");
$courseStmt->execute([$course_id]);
$course = $courseStmt->fetch(PDO::FETCH_ASSOC);
if (!$course) die("Invalid course.");
$course_name = $course['course_name'];
$semester_id = $course['semester_id'];

/* Fetch students in same semester */
$studentStmt = $pdo->prepare("SELECT user_id, username FROM user WHERE semester_id=? AND role='student' ORDER BY username");
$studentStmt->execute([$semester_id]);
$students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

/* Initialize variables */
$assignment_name = '';
$questions       = [];
$assignedStudents = [];
$republishFlag = false;

/* Load assignment data */
if ($archive_id) {
    // 🔹 Republish from archive
    $republishFlag = true;

    $stmt = $pdo->prepare("SELECT * FROM assignment_archive WHERE archive_id=? AND course_id=?");
    $stmt->execute([$archive_id, $course_id]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$assignment) die("Archived assignment not found.");

    $assignment_name = $assignment['assignment_name'];

    $qstmt = $pdo->prepare("SELECT question_description FROM archived_questions WHERE archive_id=? ORDER BY id ASC");
    $qstmt->execute([$archive_id]);
    $questions = $qstmt->fetchAll(PDO::FETCH_COLUMN);

} elseif ($assignment_id) {
    // 🔹 Edit existing assignment
    $stmt = $pdo->prepare("SELECT assignment_name FROM assignment WHERE assignment_id=? AND course_id=?");
    $stmt->execute([$assignment_id, $course_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) die("Assignment not found.");

    $assignment_name = $row['assignment_name'];

    // Get latest version of this assignment
    $stmt = $pdo->prepare("SELECT * FROM assignment WHERE course_id=? AND assignment_name=? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$course_id, $assignment_name]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$assignment) die("Assignment not found.");

    $latest_assignment_id = $assignment['assignment_id'];

    $qstmt = $pdo->prepare("SELECT question_description FROM assignment_questions WHERE assignment_id=? ORDER BY assignment_question_id ASC");
    $qstmt->execute([$latest_assignment_id]);
    $questions = $qstmt->fetchAll(PDO::FETCH_COLUMN);

    $aStmt = $pdo->prepare("SELECT student_user_id FROM assignment_students WHERE assignment_id=?");
    $aStmt->execute([$latest_assignment_id]);
    $assignedStudents = $aStmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title><?php echo $republishFlag ? 'Republish Assignment' : ($assignment_id ? 'Edit Assignment' : 'New Assignment'); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: #f8f9fa; font-family: system-ui; }
.main-content { max-width: 800px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 0 12px rgba(0,0,0,0.05); }
</style>
</head>
<body>
<div class="main-content">
<h3 class="mb-4"><?php echo $republishFlag ? 'Republish Assignment' : ($assignment_id ? 'Edit Assignment' : 'New Assignment'); ?> – <span class="text-primary"><?php echo htmlspecialchars($course_name); ?></span></h3>

<form action="publish_assignment.php" method="post">
<input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
<input type="hidden" name="faculty_user_id" value="<?php echo $faculty_user_id; ?>">
<?php if ($assignment_id) : ?>
    <input type="hidden" name="assignment_id" value="<?php echo $assignment_id; ?>">
<?php endif; ?>
<?php if ($republishFlag) : ?>
    <input type="hidden" name="republish" value="1">
    <input type="hidden" name="archive_id" value="<?php echo $archive_id; ?>">
<?php endif; ?>

<!-- Assignment Name -->
<div class="mb-3">
<label class="form-label">Assignment Name</label>
<input type="text" name="assignment_name" class="form-control" value="<?php echo htmlspecialchars($assignment_name); ?>" required>
</div>

<!-- Questions -->
<div class="mb-3">
<label class="form-label">Questions</label>
<div id="questions-wrapper">
<?php
if (!empty($questions)):
    foreach ($questions as $desc):
?>
<div class="d-flex mb-2 question-row">
<textarea name="questions[]" class="form-control me-2" rows="2" required><?php echo htmlspecialchars($desc); ?></textarea>
<button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteQuestion(this)">Delete</button>
</div>
<?php
    endforeach;
else:
?>
<div class="d-flex mb-2 question-row">
<textarea name="questions[]" class="form-control me-2" rows="2" placeholder="Enter question..." required></textarea>
<button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteQuestion(this)">Delete</button>
</div>
<?php endif; ?>
</div>
<button type="button" class="btn btn-outline-primary btn-sm mt-1" onclick="addQuestionField()">➕ Add Question</button>
</div>

<!-- Students -->
<div class="mb-2">
<label class="form-label">Select Students</label>
<input type="text" id="studentSearch" class="form-control form-control-sm search-box" placeholder="Search student...">
<div class="border p-2" style="max-height: 240px; overflow-y: auto;">
<div class="d-flex justify-content-between mb-2">
<button type="button" id="toggleSelectBtn" class="btn btn-sm btn-outline-primary">Select All</button>
<span id="selectedCount" class="small text-muted align-self-center">0 selected</span>
</div>
<?php foreach ($students as $student): ?>
<div class="form-check">
<input class="form-check-input student-checkbox" type="checkbox" name="student_ids[]" value="<?php echo (int)$student['user_id']; ?>" <?php echo in_array($student['user_id'],$assignedStudents)?'checked':''; ?>>
<label class="form-check-label"><?php echo htmlspecialchars($student['username']); ?></label>
</div>
<?php endforeach; ?>
</div>
</div>

<div class="d-flex gap-2 mt-3">
<button type="submit" name="action" value="publish" class="btn btn-success"><?php echo $republishFlag ? 'Republish' : 'Publish'; ?></button>
<button type="submit" name="action" value="hold" class="btn btn-warning">Hold</button>
</div>
</form>
</div>

<script>
function addQuestionField() {
    const wrapper = document.getElementById('questions-wrapper');
    const div = document.createElement('div');
    div.className = 'd-flex mb-2 question-row';
    div.innerHTML = `
        <textarea name="questions[]" class="form-control me-2" rows="2" placeholder="Enter question..." required></textarea>
        <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteQuestion(this)">Delete</button>
    `;
    wrapper.appendChild(div);
}
function deleteQuestion(btn){btn.closest('.question-row').remove();}

document.addEventListener("DOMContentLoaded", function () {
    const toggleBtn = document.getElementById("toggleSelectBtn");
    const selectedCount = document.getElementById("selectedCount");
    const searchBox = document.getElementById("studentSearch");
    const checkboxes = document.querySelectorAll(".student-checkbox");

    let allSelected = Array.from(checkboxes).every(cb => cb.checked);

    function updateSelectedCount() {
        const total = checkboxes.length;
        let selected = 0;
        checkboxes.forEach(cb => { if (cb.checked) selected++; });
        selectedCount.textContent = selected + " of " + total + " selected";
        toggleBtn.textContent = allSelected ? "Deselect All" : "Select All";
        toggleBtn.classList.toggle("btn-danger", allSelected);
        toggleBtn.classList.toggle("btn-outline-primary", !allSelected);
    }

    toggleBtn.addEventListener("click", function () {
        allSelected = !allSelected;
        checkboxes.forEach(cb => cb.checked = allSelected);
        updateSelectedCount();
    });

    checkboxes.forEach(cb => cb.addEventListener("change", updateSelectedCount));

    if (searchBox) searchBox.addEventListener("keyup", function() {
        const filter = this.value.toLowerCase();
        checkboxes.forEach(cb => {
            const label = cb.nextElementSibling?.innerText.toLowerCase() || "";
            cb.parentElement.style.display = label.includes(filter) ? "" : "none";
        });
    });

    updateSelectedCount();
});
</script>
</body>
</html>
