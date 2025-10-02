<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    die("Unauthorized");
}

$user_id = $_POST['user_id'] ?? 0;
$action  = $_POST['action'] ?? '';

if ($user_id && $action) {
    if ($action === 'mark_read') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
        $stmt->execute([$user_id]);
    } elseif ($action === 'clear_all') {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id=?");
        $stmt->execute([$user_id]);
    }
}

header("Location: notifications.php");
exit;
