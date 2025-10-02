<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login_form.php?role=student");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Fetch all notifications with assignment & course info
$stmt = $pdo->prepare("
    SELECT n.notification_id, n.is_read, n.created_at, 
           a.assignment_name, c.course_name
    FROM notifications n
    LEFT JOIN assignment a ON n.message LIKE CONCAT('%', a.assignment_name, '%')
    LEFT JOIN course c ON n.message LIKE CONCAT('%', c.course_name, '%')
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body {
        background: linear-gradient(135deg, #0f172a, #1e293b);
        color: #f1f5f9;
    }
    .notif-card {
        background: #2c3e50;
        border-radius: 0.8rem;
        padding: 15px 20px;
        margin-bottom: 15px;
        transition: 0.3s;
    }
    .notif-card:hover {
        background: #34495e;
    }
    .notif-message {
        font-weight: 500;
        font-size: 1rem;
        color: #f1f5f9;
    }
    .back-btn {
        margin-bottom: 20px;
    }
</style>
</head>
<body>
<div class="container my-5">

    <a href="student_dashboard.php" class="btn btn-secondary back-btn"><i class="bi bi-arrow-left"></i> Back</a>

    <h3 class="mb-4 text-success"><i class="bi bi-bell-fill"></i> Notifications</h3>

    <?php if($notifications): ?>
    <?php foreach($notifications as $n): ?>
        <div class="notif-card d-flex justify-content-between align-items-start">
            <div class="notif-message">
                <strong>Assignment:</strong> <?= htmlspecialchars($n['assignment_name'] ?? 'Unknown'); ?><br>
                <strong>Course:</strong> <?= htmlspecialchars($n['course_name'] ?? 'Unknown'); ?><br>
                <small class="text-white-50"><?= $n['created_at']; ?></small>
            </div>
            <?php if(!$n['is_read']): ?>
                <span class="badge bg-danger rounded-pill align-self-start">New</span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="d-flex gap-2 mt-3">
      <!-- Mark All as Read -->
<form action="notifications_action.php" method="post" class="mb-0">
    <input type="hidden" name="user_id" value="<?= $user_id; ?>">
    <input type="hidden" name="action" value="mark_read">
    <button type="submit" class="btn btn-success flex-fill">
        <i class="bi bi-check-circle"></i> Mark All as Read
    </button>
</form>

<!-- Clear All Notifications -->
<form action="notifications_action.php" method="post" class="mb-0">
    <input type="hidden" name="user_id" value="<?= $user_id; ?>">
    <input type="hidden" name="action" value="clear_all">
    <button type="submit" class="btn btn-danger flex-fill">
        <i class="bi bi-trash"></i> Clear All
    </button>
</form>
<?php else: ?>
    <div class="alert text-center" style="background:#34495e; color:#f1f5f9; border-radius:0.8rem; padding:15px;">
        No notifications yet.
    </div>
<?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
