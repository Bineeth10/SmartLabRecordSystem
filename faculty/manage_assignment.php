<?php
// ---- DEBUG (remove on production) ----
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// --------------------------------------

session_start();
include '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login_form.php?role=faculty");
    exit();
}

$faculty_user_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : null;

/* Fetch all courses assigned to this faculty */
$courseStmt = $pdo->prepare("
    SELECT c.course_id, c.course_name 
    FROM course_faculty cf 
    JOIN course c ON cf.course_id = c.course_id 
    WHERE cf.faculty_user_id = ?
    ORDER BY c.course_name
");
$courseStmt->execute([$faculty_user_id]);
$courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$course_id && !empty($courses)) {
    $course_id = (int)$courses[0]['course_id']; // default to first assigned course
}
if (!$course_id) {
    die("⚠️ No course assigned to you. Contact admin.");
}

/* Verify faculty access to this course */
$checkStmt = $pdo->prepare("SELECT COUNT(*) FROM course_faculty WHERE faculty_user_id = ? AND course_id = ?");
$checkStmt->execute([$faculty_user_id, $course_id]);
if ($checkStmt->fetchColumn() == 0) {
    die("Unauthorized access to course.");
}

/* Fetch course info */
$courseStmt = $pdo->prepare("SELECT course_name, semester_id FROM course WHERE course_id = ?");
$courseStmt->execute([$course_id]);
$course = $courseStmt->fetch(PDO::FETCH_ASSOC);
if (!$course) die("Course not found.");
$course_name = $course['course_name'];
$semester_id = $course['semester_id'];

/* Fetch students in same semester */
$studentStmt = $pdo->prepare("SELECT user_id, username FROM user WHERE semester_id = ? AND role = 'student' ORDER BY username");
$studentStmt->execute([$semester_id]);
$students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

/* Fetch assignments for this course */
$assignmentStmt = $pdo->prepare("SELECT * FROM assignment WHERE course_id = ? ORDER BY created_at DESC, assignment_id DESC");
$assignmentStmt->execute([$course_id]);
$assignments = $assignmentStmt->fetchAll(PDO::FETCH_ASSOC);

/* Republish mode */
$republish_id = isset($_GET['republish_id']) ? (int)$_GET['republish_id'] : null;
$republish_assignment = null;
$republish_questions = [];
if ($republish_id) {
    $stmt = $pdo->prepare("SELECT * FROM assignment WHERE assignment_id = ? AND course_id = ?");
    $stmt->execute([$republish_id, $course_id]);
    $republish_assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    $qstmt = $pdo->prepare("SELECT COALESCE(question_description,'') AS question_description FROM assignment_questions WHERE assignment_id = ? ORDER BY assignment_question_id");
    $qstmt->execute([$republish_id]);
    $republish_questions = $qstmt->fetchAll(PDO::FETCH_COLUMN);
}

/* Active tab */
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'create';

/* Helper: group assignments by status */
$published = [];
$held = [];
foreach ($assignments as $a) {
    if ($a['status'] === 'published') $published[] = $a;
    else $held[] = $a; // treat anything else as hold
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Manage Assignments</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: #f8f9fa; font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial; }
.sidebar { width: 260px; height: 100vh; position: fixed; top: 0; left: 0; background-color: #212529; color: white; padding: 20px 0; }
.sidebar h5 { padding-left: 20px; margin-bottom: 20px; }
.sidebar a { color: #adb5bd; display: block; padding: 12px 25px; text-decoration: none; }
.sidebar a.active, .sidebar a:hover { background-color: #343a40; color: white; }
.main-content { margin-left: 260px; padding: 28px; }
.assignment-box { padding: 16px; border-radius: 10px; margin-bottom: 14px; background: white; border: 1px solid #dee2e6; }
.box-published { background: #e9f7ef; border-color: #19875433; }
.box-held { background: #fff4e6; border-color: #fd7e1433; }
.badge-pill { border-radius: 50rem; }
.section-title { font-weight: 600; margin-bottom: 10px; }
.search-box { margin-bottom: 10px; }
.muted { color: #6c757d; }
.sticky-head { position: sticky; top: 0; background: #f8f9fa; padding-top: 4px; z-index: 5; }
</style>
</head>
<body>

<div class="sidebar">
<h5 class="text-white text-center">Assignments</h5>
<div class="px-3 mb-3">
<form method="get" id="courseForm">
<select name="course_id" class="form-select form-select-sm" onchange="document.getElementById('courseForm').submit();">
<?php foreach ($courses as $c): ?>
<option value="<?php echo (int)$c['course_id']; ?>" <?php echo ((int)$c['course_id']===$course_id)?'selected':''; ?>><?php echo htmlspecialchars($c['course_name']); ?></option>
<?php endforeach; ?>
</select>
<input type="hidden" name="tab" value="<?php echo htmlspecialchars($activeTab); ?>">
</form>
</div>
<a href="?course_id=<?php echo $course_id; ?>&tab=create" class="<?php echo $activeTab==='create'?'active':''; ?>"><i class="bi bi-plus-square"></i> Create Assignment</a>
<a href="?course_id=<?php echo $course_id; ?>&tab=assignments" class="<?php echo $activeTab==='assignments'?'active':''; ?>"><i class="bi bi-list-task"></i> Assignments</a>
<a href="?course_id=<?php echo $course_id; ?>&tab=review" class="<?php echo $activeTab==='review'?'active':''; ?>"><i class="bi bi-check2-circle"></i> Review</a>
<a href="?course_id=<?php echo $course_id; ?>&tab=previous" class="<?php echo $activeTab==='previous'?'active':''; ?>"><i class="bi bi-arrow-repeat"></i> Previous</a>
<a href="faculty_dashboard.php" class="text-info"><i class="bi bi-arrow-left-circle"></i> Back</a>
<a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<div class="main-content">
<div class="d-flex align-items-center justify-content-between sticky-head">
<h3 class="mb-3">Manage Assignments – <span class="text-primary"><?php echo htmlspecialchars($course_name); ?></span></h3>
<div class="muted">Semester: <?php echo (int)$semester_id; ?></div>
</div>

<!-- CREATE TAB -->
  <div id="create" class="<?php echo $activeTab==='create'?'':'d-none'; ?>">
 <form action="publish_assignment.php" method="post">
<input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
<input type="hidden" name="faculty_user_id" value="<?php echo $faculty_user_id; ?>">

<div class="mb-3">
<label class="form-label">Assignment Name</label>
<input type="text" name="assignment_name" class="form-control" value="<?php echo $republish_assignment ? htmlspecialchars($republish_assignment['assignment_name']) : ''; ?>" required>
</div>

<div class="mb-3">
<label class="form-label">Questions (one per box)</label>
<div id="questions-wrapper">
<?php if (!empty($republish_questions)): ?>
<?php foreach ($republish_questions as $q): ?>
<textarea name="questions[]" class="form-control mb-2" rows="2" required><?php echo htmlspecialchars($q); ?></textarea>
<?php endforeach; ?>
<?php else: ?>
<textarea name="questions[]" class="form-control mb-2" rows="2" placeholder="Enter question..." required></textarea>
<?php endif; ?>
</div>
<button type="button" class="btn btn-outline-primary btn-sm" onclick="addQuestionField()">➕ Add Question</button>
</div>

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
<input class="form-check-input student-checkbox" type="checkbox" name="student_ids[]" value="<?php echo (int)$student['user_id']; ?>">
<label class="form-check-label"><?php echo htmlspecialchars($student['username']); ?></label>
</div>
<?php endforeach; ?>
</div>
</div>

<div class="d-flex gap-2 mt-3">
<button type="submit" name="action" value="publish" class="btn btn-success">Publish</button>
<button type="submit" name="action" value="hold" class="btn btn-warning">Hold</button>
</div>
</form>
</div>

<!-- ASSIGNMENTS TAB -->
<div id="assignments" class="<?php echo $activeTab==='assignments'?'':'d-none'; ?>">
<div class="mb-2 section-title">Published</div>
<?php if (!empty($published)): ?>
<?php foreach ($published as $a): ?>
<div class="assignment-box box-published">
<div class="d-flex align-items-center justify-content-between">
<div>
<h5 class="mb-1 text-success"><?php echo htmlspecialchars($a['assignment_name']); ?></h5>
<div class="small muted">ID #<?php echo (int)$a['assignment_id']; ?> · <?php echo htmlspecialchars(strtoupper($a['status'])); ?> · <?php echo htmlspecialchars($a['created_at']); ?></div>
</div>
<div class="d-flex gap-2">
<a href="edit_assignment.php?assignment_id=<?php echo (int)$a['assignment_id']; ?>&course_id=<?php echo $course_id; ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil-square"></i> Edit</a>
<form action="delete_assignment.php" method="post" onsubmit="return confirm('Delete this assignment?');">
<input type="hidden" name="assignment_id" value="<?php echo (int)$a['assignment_id']; ?>">
<input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
<input type="hidden" name="tab" value="assignments">
<button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</button>
</form>
</div>
</div>
</div>
<?php endforeach; else: ?>
<div class="alert alert-light border">No published assignments yet.</div>
<?php endif; ?>

<div class="mt-4 mb-2 section-title">On Hold</div>
<?php if (!empty($held)): ?>
<?php foreach ($held as $a): ?>
<div class="assignment-box box-held">
<div class="d-flex align-items-center justify-content-between">
<div>
<h5 class="mb-1 text-warning"><?php echo htmlspecialchars($a['assignment_name']); ?></h5>
<div class="small muted">ID #<?php echo (int)$a['assignment_id']; ?> · <?php echo htmlspecialchars(strtoupper($a['status'])); ?> · <?php echo htmlspecialchars($a['created_at']); ?></div>
</div>
<div class="d-flex gap-2">
<form action="publish_action.php" method="post">
  <input type="hidden" name="assignment_id" value="<?php echo (int)$a['assignment_id']; ?>">
  <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
  <input type="hidden" name="tab" value="assignments">
  <input type="hidden" name="action" value="publish">
  <button class="btn btn-sm btn-success"><i class="bi bi-cloud-upload"></i> Publish</button>
</form>


<a href="edit_assignment.php?assignment_id=<?php echo (int)$a['assignment_id']; ?>&course_id=<?php echo $course_id; ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil-square"></i> Edit</a>
<form action="delete_assignment.php" method="post" onsubmit="return confirm('Delete this assignment?');">
<input type="hidden" name="assignment_id" value="<?php echo (int)$a['assignment_id']; ?>">
<input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
<input type="hidden" name="tab" value="assignments">
<button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</button>
</form>
</div>
</div>
</div>
<?php endforeach; else: ?>
<div class="alert alert-light border">No held assignments.</div>
<?php endif; ?>
</div>

<!-- REVIEW TAB -->
<div id="review" class="<?php echo $activeTab==='review'?'':'d-none'; ?>">
<h4 class="mb-3">Review Assignments</h4>
<?php
$hasPublished = false;
foreach ($published as $a) {
    $hasPublished = true;
    $countStmt = $pdo->prepare("
        SELECT 
          SUM(CASE WHEN t.status='pending' THEN 1 ELSE 0 END) AS pending,
          SUM(CASE WHEN t.status='verified' THEN 1 ELSE 0 END) AS verified,
          SUM(CASE WHEN t.status='rejected' THEN 1 ELSE 0 END) AS rejected
        FROM (
            SELECT DISTINCT a.student_user_id, a.status
            FROM student_answers a
            JOIN assignment_questions q ON a.assignment_question_id = q.assignment_question_id
            WHERE q.assignment_id = ?
        ) t
    ");
    $countStmt->execute([$a['assignment_id']]);
    $counts = $countStmt->fetch(PDO::FETCH_ASSOC);
    $p = (int)($counts['pending'] ?? 0);
    $v = (int)($counts['verified'] ?? 0);
    $r = (int)($counts['rejected'] ?? 0);

    echo '<div class="assignment-box">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <a class="text-decoration-none" href="review_assignment.php?assignment_id='.(int)$a['assignment_id'].'&course_id='.$course_id.'">
                        <h5 class="mb-1">'.htmlspecialchars($a['assignment_name']).'</h5>
                    </a>
                    <div class="mt-1">
                        <span class="badge bg-secondary me-1">Pending: '.$p.'</span>
                        <span class="badge bg-success me-1">Verified: '.$v.'</span>
                        <span class="badge bg-danger">Rejected: '.$r.'</span>
                    </div>
                </div>
            </div>
          </div>';
}
if (!$hasPublished) echo "<div class='alert alert-info'>No published assignments available for review.</div>";
?>
</div>

<!-- PREVIOUS TAB -->
<div id="previous" class="<?php echo $activeTab==='previous' ? '' : 'd-none'; ?>">
    <h4 class="mb-3">Previous Assignments</h4>

    <?php
    // Fetch latest archived assignment per assignment_id
    $archiveStmt = $pdo->prepare("
        SELECT a.*
        FROM assignment_archive a
        INNER JOIN (
            SELECT assignment_id, MAX(archive_id) AS latest_archive_id
            FROM assignment_archive
            WHERE course_id = ?
            GROUP BY assignment_id
        ) latest
        ON a.archive_id = latest.latest_archive_id
        ORDER BY a.created_at DESC
    ");
    $archiveStmt->execute([$course_id]);
    $previous = $archiveStmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($previous)):
        foreach ($previous as $p): ?>
            <div class="assignment-box p-3 mb-3 rounded" style="background:#f8f9fa; border:1px solid #ddd;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-1">
                            <?php echo htmlspecialchars($p['assignment_name']); ?> 
                            <small class="text-muted">(<?php echo htmlspecialchars(ucfirst($p['status'])); ?>)</small>
                        </h5>
                        <div class="small text-muted">Created on: <?php echo htmlspecialchars($p['created_at']); ?></div>
                    </div>
                    <div class="d-flex gap-2">
                        <!-- Republish -->
                        <form action="edit_assignment.php" method="get" class="d-inline">
                            <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                            <input type="hidden" name="archive_id" value="<?php echo (int)$p['archive_id']; ?>">
                            <button class="btn btn-sm btn-success">
                                <i class="bi bi-arrow-repeat"></i> Republish
                            </button>
                        </form>

                        <!-- Delete archive -->
                        <form action="delete_archive.php" method="post" class="d-inline" 
                              onsubmit="return confirm('Delete this archived assignment permanently?');">
                            <input type="hidden" name="archive_id" value="<?php echo (int)$p['archive_id']; ?>">
                            <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                            <input type="hidden" name="tab" value="previous">
                            <button class="btn btn-sm btn-danger">
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; 
    else: ?>
        <div class="alert alert-warning">No previous assignments found.</div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function addQuestionField() {
    const wrapper = document.getElementById('questions-wrapper');
    const div = document.createElement('div');
    div.innerHTML = '<textarea name="questions[]" class="form-control mb-2" rows="2" placeholder="Enter another question..." required></textarea>';
    wrapper.appendChild(div);
}

document.addEventListener("DOMContentLoaded", function () {
    const toggleBtn = document.getElementById("toggleSelectBtn");
    const selectedCount = document.getElementById("selectedCount");
    const searchBox = document.getElementById("studentSearch");
    if (!toggleBtn || !selectedCount) return;

    let allSelected = false;
    const getCheckboxes = () => document.querySelectorAll(".student-checkbox");

    function updateSelectedCount() {
        const checkboxes = getCheckboxes();
        const total = checkboxes.length;
        let selected = 0;
        checkboxes.forEach(cb => { if (cb.checked) selected++; });
        selectedCount.textContent = selected + " of " + total + " selected";
    }

    toggleBtn.addEventListener("click", function () {
        const checkboxes = getCheckboxes();
        checkboxes.forEach(cb => cb.checked = !allSelected);
        allSelected = !allSelected;
        toggleBtn.textContent = allSelected ? "Deselect All" : "Select All";
        toggleBtn.classList.toggle("btn-danger", allSelected);
        toggleBtn.classList.toggle("btn-outline-primary", !allSelected);
        updateSelectedCount();
    });

    document.querySelectorAll(".student-checkbox").forEach(cb => cb.addEventListener("change", updateSelectedCount));
    if (searchBox) searchBox.addEventListener("keyup", function() {
        const filter = this.value.toLowerCase();
        document.querySelectorAll(".student-checkbox").forEach(cb => {
            const label = cb.nextElementSibling?.innerText.toLowerCase() || "";
            cb.parentElement.style.display = label.includes(filter) ? "" : "none";
        });
    });
    updateSelectedCount();
});
</script>
</body>
</html>
