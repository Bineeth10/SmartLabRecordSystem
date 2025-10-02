<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

// Fetch faculties
$faculties = $pdo->query("SELECT user_id, username FROM user WHERE role='faculty'")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all courses
$courses = $pdo->query("SELECT course_id, course_name FROM course")->fetchAll(PDO::FETCH_ASSOC);

$msg = '';

// Handle form submission: Assign / Edit Courses
if(isset($_POST['assign_courses'])){
    $faculty_id = (int)$_POST['faculty_id'];
    $selectedCourses = $_POST['courses'] ?? [];

    // Delete previous assignments for this faculty
    $del = $pdo->prepare("DELETE FROM course_faculty WHERE faculty_user_id=?");
    $del->execute([$faculty_id]);

    // Insert new assignments
    $ins = $pdo->prepare("INSERT INTO course_faculty (faculty_user_id, course_id) VALUES (?, ?)");
    foreach($selectedCourses as $course_id){
        $ins->execute([$faculty_id, $course_id]);
    }

    $msg = "Courses updated successfully!";
}

// Handle delete all courses for a faculty
if(isset($_GET['delete_all'])){
    $faculty_id = (int)$_GET['delete_all'];
    $del = $pdo->prepare("DELETE FROM course_faculty WHERE faculty_user_id=?");
    $del->execute([$faculty_id]);
    $msg = "All courses removed for this faculty!";
}

// Fetch assigned courses for all faculties
$assignedCoursesStmt = $pdo->query("SELECT faculty_user_id, course_id FROM course_faculty")->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Assign Courses to Faculty</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {background:#0d0b1a; color:#e0e0ff; font-family:'Segoe UI',sans-serif; padding:40px;}
h1 {text-align:center; margin-bottom:40px; color:#8b5cf6;}
.card-assign {background:#141427; padding:30px; border-radius:12px; max-width:900px; margin:auto; border:1px solid #2a2a4a; color:#fff;}
select.form-select, .form-check-input {cursor:pointer;}
.btn-neon {background:#8b5cf6; color:#fff; border:none; transition:.3s;}
.btn-neon:hover {background:#00c3ff;}
.alert-success {background:#1b411b; color:#c8ffc8;}
.back-btn {margin-bottom:20px;}
.course-checkbox {margin-right: 15px; margin-bottom:10px;}
.course-list {max-height:200px; overflow-y:auto; padding:10px; border:1px solid #2a2a4a; border-radius:8px; background:#0f0e23;}
.faculty-table th, .faculty-table td {color:#fff !important;}
</style>
</head>
<body>

<a href="admin_dashboard.php" class="btn btn-neon back-btn">&larr; Back to Dashboard</a>

<h1>Assign / Edit Courses to Faculty</h1>

<?php if($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
<?php endif; ?>

<div class="card-assign mb-4">
    <form method="post">
        <div class="mb-3">
            <label>Faculty</label>
            <select name="faculty_id" class="form-select" required onchange="showAssignedCourses(this.value)">
                <option value="">Select Faculty</option>
                <?php foreach($faculties as $f): ?>
                    <option value="<?= $f['user_id'] ?>"><?= htmlspecialchars($f['username']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Already Assigned Courses:</label>
            <div id="assignedCourses" class="p-2 border rounded" style="background:#0f0e23; min-height:40px;">
                Select a faculty to see assigned courses
            </div>
        </div>

        <div class="mb-3">
            <label>Assign / Edit Courses:</label>
            <div class="course-list" id="courseCheckboxes">
                <?php foreach($courses as $c): ?>
                    <div class="form-check course-checkbox">
                        <input class="form-check-input" type="checkbox" name="courses[]" value="<?= $c['course_id'] ?>" id="course_<?= $c['course_id'] ?>">
                        <label class="form-check-label" for="course_<?= $c['course_id'] ?>"><?= htmlspecialchars($c['course_name']) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="submit" name="assign_courses" class="btn btn-neon w-100">Assign / Update Courses</button>
    </form>
</div>

<!-- Faculty Table -->
<div class="card-assign">
    <h4>Faculty Course Overview</h4>
    <table class="table table-striped table-hover faculty-table">
        <thead>
            <tr>
                <th>Faculty</th>
                <th>Assigned Courses</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($faculties as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['username']) ?></td>
                <td>
                    <?php 
                        $assigned = $assignedCoursesStmt[$f['user_id']] ?? [];
                        echo $assigned ? implode(', ', array_map(function($id){ global $courses; 
                            foreach($courses as $c){ if($c['course_id']==$id) return $c['course_name']; } return '';
                        }, $assigned)) : 'No courses';
                    ?>
                </td>
                <td>
                    <a href="?delete_all=<?= $f['user_id'] ?>" onclick="return confirm('Delete all courses for this faculty?')" class="btn btn-danger btn-sm">Delete All</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
const assignedCoursesStmt = <?= json_encode($assignedCoursesStmt) ?>;
const coursesMap = {
    <?php foreach($courses as $c): ?>
    "<?= $c['course_id'] ?>": "<?= addslashes($c['course_name']) ?>",
    <?php endforeach; ?>
};

function showAssignedCourses(facultyId){
    const div = document.getElementById('assignedCourses');
    const checkboxes = document.querySelectorAll('#courseCheckboxes input[type="checkbox"]');
    checkboxes.forEach(cb => cb.checked = false);

    if(!facultyId){
        div.innerText = 'Select a faculty to see assigned courses';
        return;
    }

    const assigned = assignedCoursesStmt[facultyId] || [];
    div.innerText = assigned.length ? assigned.map(id => coursesMap[id]).join(', ') : 'No courses assigned';
    assigned.forEach(id => {
        const cb = document.getElementById('course_' + id);
        if(cb) cb.checked = true;
    });
}
</script>

</body>
</html>
