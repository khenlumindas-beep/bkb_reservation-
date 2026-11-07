<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
app_session_start();
send_security_headers();

if (($_SESSION['role'] ?? '') !== 'admin') {
    log_event($pdo, 'ADMIN_ACCESS_DENIED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null);
    http_response_code(403);
    $page_css = '';
    $page_title = 'Access denied - ' . APP_NAME;
    include __DIR__ . '/../includes/header.php';
    ?>
    <main class="container">
        <section class="page-hero">
            <h1>Access denied</h1>
            <p>This page is only available to administrators.</p>
        </section>
        <section class="card">
            <a class="btn" href="../index.php">Back to Home</a>
        </section>
    </main>
    <?php
    include __DIR__ . '/../includes/footer.php';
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

// The 60-second refresh asks this same page for the counters, so the numbers
// are not written out twice in a second file.
if (($_GET['data'] ?? '') === 'summary') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($summary);
    exit;
}

log_event($pdo, 'ADMIN_VIEWED_DASHBOARD', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null);

$hourly = $pdo->query(
    "SELECT HOUR(created_at) AS h, COUNT(*) AS c
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL 24 HOUR)
     GROUP BY HOUR(created_at) ORDER BY h"
)->fetchAll();
$max_hourly = 1;
foreach ($hourly as $row) {
    $max_hourly = max($max_hourly, (int) $row['c']);
}

$top_ips = $pdo->query(
    "SELECT ip_address, COUNT(*) AS c
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL 24 HOUR)
     GROUP BY ip_address ORDER BY c DESC LIMIT 5"
)->fetchAll();

$flags = $pdo->query('SELECT * FROM security_flags ORDER BY id DESC LIMIT 20')->fetchAll();

$filters = [
    'date_from'  => trim($_GET['date_from'] ?? ''),
    'date_to'    => trim($_GET['date_to'] ?? ''),
    'event_type' => trim($_GET['event_type'] ?? ''),
    'username'   => trim($_GET['username'] ?? ''),
    'ip'         => trim($_GET['ip'] ?? ''),
];
$where = [];
$params = [];
if ($filters['date_from'] !== '') {
    $where[] = 'created_at >= ?';
    $params[] = $filters['date_from'] . ' 00:00:00';
}
if ($filters['date_to'] !== '') {
    $where[] = 'created_at <= ?';
    $params[] = $filters['date_to'] . ' 23:59:59';
}
if ($filters['event_type'] !== '') {
    $where[] = 'event_type = ?';
    $params[] = $filters['event_type'];
}
if ($filters['username'] !== '') {
    $where[] = 'username_typed LIKE ?';
    $params[] = '%' . $filters['username'] . '%';
}
if ($filters['ip'] !== '') {
    $where[] = 'ip_address LIKE ?';
    $params[] = '%' . $filters['ip'] . '%';
}
$sql = 'SELECT * FROM activity_log' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 50';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$event_types = [
    'REGISTERED', 'ACCOUNT_VERIFIED', 'LOGIN_SUCCESS', 'LOGIN_FAILED', 'OTP_SENT', 'OTP_FAILED',
    'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3', 'IP_BLOCKED', 'ALERT_EMAIL_SENT',
    'RESET_REQUESTED', 'PASSWORD_CHANGED', 'CAPTCHA_FAILED', 'CSRF_REJECTED',
    'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED',
];

$page_css = '';
$page_title = 'Security Monitoring - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>
<main class="container" id="dashRefresh" data-endpoint="dashboard.php?data=summary">
    <section class="page-hero">
        <h1>Security Monitoring</h1>
        <p>Read-only view of the activity log. Refreshes every 60 seconds.</p>
    </section>

    <section class="dash-section">
        <h2 class="section-title">Today</h2>
        <div class="summary-grid">
            <div class="summary-card"><div class="num" data-count="success"><?php echo $summary['success']; ?></div><div>Successful log-ins</div></div>
            <div class="summary-card"><div class="num" data-count="failed"><?php echo $summary['failed']; ?></div><div>Failed log-ins</div></div>
            <div class="summary-card"><div class="num" data-count="locked"><?php echo $summary['locked']; ?></div><div>Accounts locked now</div></div>
            <div class="summary-card"><div class="num" data-count="blocked"><?php echo $summary['blocked']; ?></div><div>IPs blocked now</div></div>
            <div class="summary-card"><div class="num" data-count="otp_sent"><?php echo $summary['otp_sent']; ?></div><div>OTPs sent</div></div>
            <div class="summary-card"><div class="num" data-count="otp_failed"><?php echo $summary['otp_failed']; ?></div><div>OTPs failed</div></div>
            <div class="summary-card"><div class="num" data-count="alerts"><?php echo $summary['alerts']; ?></div><div>Alert emails sent</div></div>
        </div>
    </section>

    <section class="dash-section">
        <h2 class="section-title">Failed log-ins per hour (last 24 hours)</h2>
        <div class="card">
            <?php if (!$hourly): ?>
                <p class="field-hint">No failed log-ins in the last 24 hours.</p>
            <?php else: ?>
                <?php foreach ($hourly as $row): ?>
                    <?php $bucket = (int) (round(((int) $row['c'] / $max_hourly) * 10) * 10); ?>
                    <div class="bar-row">
                        <span class="bar-label"><?php echo str_pad((string) $row['h'], 2, '0', STR_PAD_LEFT); ?>:00</span>
                        <div class="bar bar-w<?php echo max(10, $bucket); ?>"></div>
                        <span class="bar-value"><?php echo (int) $row['c']; ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="dash-section">
        <h2 class="section-title">Top IP addresses (24 hours)</h2>
        <div class="table-container card">
            <table class="data-table">
                <thead><tr><th>IP address</th><th>Failures</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$top_ips): ?>
                    <tr><td colspan="3" class="empty-row">No failed log-ins recorded.</td></tr>
                <?php else: ?>
                    <?php foreach ($top_ips as $row): ?>
                        <?php
                        $check = $pdo->prepare('SELECT 1 FROM ip_blocks WHERE ip_address = ? AND blocked_until > NOW() LIMIT 1');
                        $check->execute([$row['ip_address']]);
                        $is_blocked = (bool) $check->fetchColumn();
                        ?>
                        <tr>
                            <td><?php echo esc($row['ip_address']); ?></td>
                            <td><?php echo (int) $row['c']; ?></td>
                            <td><?php echo $is_blocked ? '<span class="status-badge status-cancelled">Blocked</span>' : '<span class="status-badge status-pending">Not blocked</span>'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="dash-section">
        <h2 class="section-title">Security flags</h2>
        <div class="table-container card">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Pattern</th><th>Target</th><th>Severity</th><th>Details</th></tr></thead>
                <tbody>
                <?php if (!$flags): ?>
                    <tr><td colspan="5" class="empty-row">No flags yet. Run <code>php scripts/monitor.php</code>.</td></tr>
                <?php else: ?>
                    <?php foreach ($flags as $flag): ?>
                        <tr>
                            <td><?php echo esc($flag['flag_date']); ?></td>
                            <td><?php echo esc($flag['flag_type']); ?></td>
                            <td><?php echo esc($flag['target']); ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($flag['severity']) === 'high' ? 'cancelled' : 'pending'; ?>"><?php echo esc($flag['severity']); ?></span></td>
                            <td><?php echo esc($flag['details']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="dash-section">
        <h2 class="section-title">Recent events (latest 50)</h2>
        <form method="get" action="dashboard.php" class="card filter-row">
            <div class="form-group"><label>From</label><input type="date" name="date_from" value="<?php echo esc($filters['date_from']); ?>"></div>
            <div class="form-group"><label>To</label><input type="date" name="date_to" value="<?php echo esc($filters['date_to']); ?>"></div>
            <div class="form-group">
                <label>Event type</label>
                <select name="event_type">
                    <option value="">All events</option>
                    <?php foreach ($event_types as $type): ?>
                        <option value="<?php echo $type; ?>" <?php echo $filters['event_type'] === $type ? 'selected' : ''; ?>><?php echo $type; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Username</label><input type="text" name="username" value="<?php echo esc($filters['username']); ?>"></div>
            <div class="form-group"><label>IP address</label><input type="text" name="ip" value="<?php echo esc($filters['ip']); ?>"></div>
            <div class="form-group filter-actions"><button type="submit" class="btn">Filter</button></div>
        </form>

        <div class="table-container card">
            <table class="data-table">
                <thead>
                    <tr><th>Time</th><th>Event</th><th>Username typed</th><th>IP</th><th>Details</th></tr>
                </thead>
                <tbody>
                <?php if (!$events): ?>
                    <tr><td colspan="5" class="empty-row">No events match the filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?php echo esc($event['created_at']); ?></td>
                            <td><?php echo esc($event['event_type']); ?></td>
                            <td><?php echo esc($event['username_typed']); ?></td>
                            <td><?php echo esc($event['ip_address']); ?></td>
                            <td><?php echo esc($event['details']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
