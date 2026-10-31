<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
app_session_start();
send_security_headers();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$summary = [
    'success'    => (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_SUCCESS' AND DATE(created_at) = CURDATE()")->fetchColumn(),
    'failed'     => (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND DATE(created_at) = CURDATE()")->fetchColumn(),
    'locked'     => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE lockout_until > NOW()')->fetchColumn(),
    'blocked'    => (int) $pdo->query('SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()')->fetchColumn(),
    'otp_sent'   => (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'OTP_SENT' AND DATE(created_at) = CURDATE()")->fetchColumn(),
    'otp_failed' => (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'OTP_FAILED' AND DATE(created_at) = CURDATE()")->fetchColumn(),
    'alerts'     => (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'ALERT_EMAIL_SENT' AND DATE(created_at) = CURDATE()")->fetchColumn(),
];

echo json_encode($summary);
