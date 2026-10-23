<?php
/**
 * Live username availability check (section 4.9 of the handout).
 * Answers with JSON so the register form can warn the user while typing.
 */
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/database.php';

app_session_start();
send_security_headers();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$username = trim($_GET['username'] ?? '');

// Only answer once the format is valid - the format rules are the field's job.
$error = validate_username($username);
if ($error !== null) {
    echo json_encode(['available' => null, 'message' => $error]);
    exit;
}

$stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$taken = (bool) $stmt->fetchColumn();

echo json_encode([
    'available' => !$taken,
    'message'   => $taken ? 'That username is already taken.' : 'Username is available.',
]);
