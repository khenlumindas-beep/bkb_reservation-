<?php
require_once '../includes/database.php';
require_once '../includes/security.php';
app_session_start();
send_security_headers();
require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

if (!csrf_check()) {
    log_event($pdo, 'CSRF_REJECTED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null, 'delete.php');
    header('Location: admin.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM reservations WHERE id = ?');
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log('Delete reservation failed: ' . $e->getMessage());
    }
}

header('Location: admin.php');
exit;
