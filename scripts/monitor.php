<?php
/**
 * IT 107 monitoring script.
 * Run from the command line:  php scripts/monitor.php
 * It must never be reachable from the browser.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found.');
}

require_once __DIR__ . '/../includes/database.php';

function write_flag(PDO $pdo, string $type, string $target, string $severity, string $details): string
{
    $today = date('Y-m-d');
    $check = $pdo->prepare('SELECT id FROM security_flags WHERE flag_type = ? AND target = ? AND flag_date = ?');
    $check->execute([$type, $target, $today]);

    if ($check->fetchColumn()) {
        $pdo->prepare('UPDATE security_flags SET severity = ?, details = ? WHERE flag_type = ? AND target = ? AND flag_date = ?')
            ->execute([$severity, $details, $type, $target, $today]);
        return 'existing';
    }

    $pdo->prepare('INSERT INTO security_flags (flag_type, target, severity, details, flag_date) VALUES (?, ?, ?, ?, ?)')
        ->execute([$type, $target, $severity, $details, $today]);
    return 'new';
}

$scanned = (int) $pdo->query('SELECT COUNT(*) FROM activity_log WHERE created_at >= (NOW() - INTERVAL 24 HOUR)')->fetchColumn();

$report = [];
$new_flags = 0;
$existing_flags = 0;

// 1. One IP with failures at or above the seeded threshold, any usernames.
$stmt = $pdo->prepare(
    "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL 24 HOUR)
     GROUP BY ip_address HAVING failures >= ?"
);
$stmt->execute([IP_BLOCK_THRESHOLD]);
foreach ($stmt->fetchAll() as $row) {
    $details = $row['failures'] . ' failures, ' . $row['usernames'] . ' usernames';
    $status = write_flag($pdo, 'IP_OVER_THRESHOLD', $row['ip_address'], 'HIGH', $details);
    $status === 'new' ? $new_flags++ : $existing_flags++;
    $report[] = '[HIGH] IP over threshold   ' . str_pad($row['ip_address'], 16) . $details;
}

// 2. One username with failures from 3 or more different IPs.
$stmt = $pdo->prepare(
    "SELECT username_typed, COUNT(DISTINCT ip_address) AS ips, COUNT(*) AS failures
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND username_typed <> '' AND created_at >= (NOW() - INTERVAL 24 HOUR)
     GROUP BY username_typed HAVING ips >= 3"
);
$stmt->execute();
foreach ($stmt->fetchAll() as $row) {
    $details = 'failures from ' . $row['ips'] . ' IPs';
    $status = write_flag($pdo, 'ACCOUNT_TARGETED', $row['username_typed'], 'MEDIUM', $details);
    $status === 'new' ? $new_flags++ : $existing_flags++;
    $report[] = '[MED ] Account targeted    ' . str_pad($row['username_typed'], 16) . $details;
}

// 3. Five or more OTP_FAILED for one account within 10 minutes.
$stmt = $pdo->prepare(
    "SELECT username_typed, COUNT(*) AS failures
     FROM activity_log
     WHERE event_type = 'OTP_FAILED' AND username_typed <> '' AND created_at >= (NOW() - INTERVAL 10 MINUTE)
     GROUP BY username_typed HAVING failures >= 5"
);
$stmt->execute();
foreach ($stmt->fetchAll() as $row) {
    $details = $row['failures'] . ' wrong OTPs in 10 min';
    $status = write_flag($pdo, 'OTP_GUESSING', $row['username_typed'], 'MEDIUM', $details);
    $status === 'new' ? $new_flags++ : $existing_flags++;
    $report[] = '[MED ] OTP guessing        ' . str_pad($row['username_typed'], 16) . $details;
}

// 4. A successful log-in between 12:00 AM and 5:00 AM.
$stmt = $pdo->prepare(
    "SELECT username_typed, COUNT(*) AS successes, MAX(created_at) AS last_seen
     FROM activity_log
     WHERE event_type = 'LOGIN_SUCCESS' AND HOUR(created_at) < 5 AND created_at >= (NOW() - INTERVAL 24 HOUR)
     GROUP BY username_typed"
);
$stmt->execute();
foreach ($stmt->fetchAll() as $row) {
    $details = $row['successes'] . ' off-hours log-in(s), last ' . $row['last_seen'];
    $target = $row['username_typed'] !== '' ? $row['username_typed'] : 'unknown';
    $status = write_flag($pdo, 'OFF_HOURS_LOGIN', $target, 'LOW', $details);
    $status === 'new' ? $new_flags++ : $existing_flags++;
    $report[] = '[LOW ] Off-hours log-in    ' . str_pad($target, 16) . $details;
}

echo "IT 107 Monitoring Report  -  " . date('Y-m-d H:i') . " PHT\n\n";
echo "Scanned: {$scanned} events (last 24 hours)\n\n";
if ($report) {
    foreach ($report as $line) {
        echo $line . "\n";
    }
} else {
    echo "No attack patterns detected.\n";
}
echo "\nNew flags written: {$new_flags}      Already flagged today: {$existing_flags}\n";
