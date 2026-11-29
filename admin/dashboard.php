<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
app_session_start();
send_security_headers();

if (($_SESSION['role'] ?? '') !== 'admin') {
    log_event($pdo, 'ADMIN_ACCESS_DENIED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null);
    http_response_code(403);
    // The 60-second refresh endpoint answers with nothing when there is no
    // admin session, not with a page the fetch client would try to parse.
    if (($_GET['data'] ?? '') === 'summary') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo '{}';
        exit;
    }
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

// A true last-24-hours series: one bucket for each hour, including hours with
// no failures, so duplicate clock hours from two calendar days never merge.
$hourly_counts = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS bucket, COUNT(*) AS c
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL 24 HOUR)
     GROUP BY bucket"
)->fetchAll();
$counts_by_bucket = [];
foreach ($hourly_counts as $row) {
    $counts_by_bucket[$row['bucket']] = (int) $row['c'];
}

$hourly = [];
$hourly_total = 0;
for ($i = 23; $i >= 0; $i--) {
    $stamp = time() - ($i * 3600);
    $count = $counts_by_bucket[date('Y-m-d H:00:00', $stamp)] ?? 0;
    $hourly[] = ['label' => date('ga', $stamp), 'c' => $count];
    $hourly_total += $count;
}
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
    'RESET_REQUESTED', 'RESET_REFUSED', 'PASSWORD_CHANGED', 'CAPTCHA_FAILED', 'CSRF_REJECTED',
    'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED',
    'ADMIN_UNLOCKED_USER', 'ADMIN_VERIFIED_USER', 'ADMIN_ROLE_CHANGED',
];

/**
 * Human-readable label for every activity-log event. The database keeps the
 * machine code (LOGIN_FAILED, LOCKOUT_TIER_2, ...); the dashboard shows what
 * actually happened to the account or session.
 */
function event_label(string $type): string
{
    $labels = [
        'REGISTERED' => 'Registration submitted',
        'ACCOUNT_VERIFIED' => 'Account verified by OTP',
        'LOGIN_SUCCESS' => 'Log-in session started',
        'LOGIN_FAILED' => 'Log-in session failed due to incorrect password or security answer',
        'OTP_SENT' => 'OTP code sent',
        'OTP_FAILED' => 'OTP verification failed',
        'LOCKOUT_TIER_1' => 'Lockout session due to incorrect password (15 seconds)',
        'LOCKOUT_TIER_2' => 'Lockout session due to incorrect password (30 seconds)',
        'LOCKOUT_TIER_3' => 'Lockout session due to incorrect password (60 seconds)',
        'IP_BLOCKED' => 'IP address blocked due to repeated failures',
        'ALERT_EMAIL_SENT' => 'Security alert email sent',
        'RESET_REQUESTED' => 'Password reset requested',
        'RESET_REFUSED' => 'Password reset refused due to skipped steps',
        'PASSWORD_CHANGED' => 'Password changed',
        'CAPTCHA_FAILED' => 'CAPTCHA verification failed',
        'CSRF_REJECTED' => 'CSRF token rejected',
        'ADMIN_VIEWED_DASHBOARD' => 'Admin opened the dashboard',
        'ADMIN_ACCESS_DENIED' => 'Admin access denied',
        'ADMIN_UNLOCKED_USER' => 'Admin unlocked a user',
        'ADMIN_VERIFIED_USER' => 'Admin marked a user as verified',
        'ADMIN_ROLE_CHANGED' => 'Admin changed a user role',
    ];

    return $labels[$type] ?? ucfirst(strtolower(str_replace('_', ' ', $type)));
}

$total_courts = 4;
$total_users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$total_bookings = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
$recent_bookings = $pdo->query('SELECT customer_name, court_type, reservation_date, time_slot, status FROM reservations ORDER BY id DESC LIMIT 5')->fetchAll();

$page_css = '';
$page_title = 'Admin Dashboard - ' . APP_NAME;
$body_class = 'dashboard-page-theme';
$show_sidebar = true;
include __DIR__ . '/../includes/header.php';
?>
<main class="app-main mockup-main-canvas" id="dashRefresh" data-endpoint="dashboard.php?data=summary">
    <!-- Clean White Rounded Dashboard Canvas (Mockup d7d953de match) -->
    <div class="mockup-dash-card">
        <!-- Dashboard Header -->
        <header class="mockup-dash-header">
            <div>
                <h1 class="mockup-dash-title">Admin Dashboard</h1>
                <p class="mockup-dash-subtitle">Manage the system efficiently</p>
            </div>
        </header>

        <!-- 3 Stat Cards in a Row -->
        <div class="mockup-stat-grid">
            <div class="mockup-stat-card">
                <div class="mockup-stat-icon red-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="22" height="22"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <div class="mockup-stat-body">
                    <div class="mockup-stat-num"><?php echo (int) $total_courts; ?></div>
                    <div class="mockup-stat-label">Total Courts</div>
                </div>
            </div>

            <div class="mockup-stat-card">
                <div class="mockup-stat-icon green-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="22" height="22"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div class="mockup-stat-body">
                    <div class="mockup-stat-num"><?php echo (int) $total_users; ?></div>
                    <div class="mockup-stat-label">Total Users</div>
                </div>
            </div>

            <div class="mockup-stat-card">
                <div class="mockup-stat-icon red-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="22" height="22"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <div class="mockup-stat-body">
                    <div class="mockup-stat-num"><?php echo (int) $total_bookings; ?></div>
                    <div class="mockup-stat-label">Total Bookings</div>
                </div>
            </div>
        </div>

        <!-- 2-Column Section: Recent Bookings + Quick Actions -->
        <div class="mockup-split-grid">
            <!-- Left: Recent Bookings Table -->
            <div class="mockup-split-main">
                <h2 class="mockup-section-heading">Recent Bookings</h2>
                <div class="mockup-table-container">
                    <table class="mockup-recent-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Court</th>
                                <th>Date &amp; Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($recent_bookings)): ?>
                            <?php foreach ($recent_bookings as $b): ?>
                                <tr>
                                    <td><strong><?php echo esc($b['customer_name']); ?></strong></td>
                                    <td><?php echo esc($b['court_type']); ?></td>
                                    <td><?php echo esc(date('M j, gA', strtotime($b['reservation_date'] . ' ' . explode('-', $b['time_slot'])[0]))); ?></td>
                                    <td>
                                        <?php
                                        $status_clean = strtolower($b['status']);
                                        $badge_cls = $status_clean === 'confirmed' ? 'badge-confirmed' : ($status_clean === 'pending' ? 'badge-pending' : 'badge-cancelled');
                                        ?>
                                        <span class="mockup-badge <?php echo $badge_cls; ?>"><?php echo esc($b['status']); ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="empty-row">No reservations yet.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                    <div class="mockup-table-footer">
                        <a href="admin.php" class="btn-mockup-pill-red">View All</a>
                    </div>
                </div>
            </div>

            <!-- Right: Quick Actions -->
            <div class="mockup-split-side">
                <h2 class="mockup-section-heading">Quick Actions</h2>
                <div class="mockup-actions-stack">
                    <a href="admin.php" class="btn-action-pill-white">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                        <span>Manage Courts</span>
                    </a>
                    <a href="#security-suite" class="btn-action-pill-white">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>View Reports</span>
                    </a>
                    <a href="users.php" class="btn-action-pill-white">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Manage Users</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Full Existing Security Suite Section (Untouched Functionality) -->
        <div class="mockup-security-suite" id="security-suite">
            <header class="mockup-suite-head">
                <h2 class="mockup-section-heading">Security Monitoring &amp; Live Reports</h2>
                <p class="mockup-dash-subtitle">Read-only view of security events and activity logs. Auto-refreshes every 60 seconds.</p>
            </header>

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
            <?php if ($hourly_total === 0): ?>
                <p class="field-hint">No failed log-ins in the last 24 hours.</p>
            <?php else: ?>
                <?php foreach ($hourly as $row): ?>
                    <?php $bucket = (int) (round(((int) $row['c'] / $max_hourly) * 10) * 10); ?>
                    <div class="bar-row">
                        <span class="bar-label"><?php echo esc($row['label']); ?></span>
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
                    <tr><td colspan="5" class="empty-row">No flags yet.</td></tr>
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

    <section class="dash-section" id="activity-log">
        <h2 class="section-title">Recent events (latest 50)</h2>
        <form method="get" action="dashboard.php" class="card filter-row">
            <div class="form-group"><label>From</label><input type="date" name="date_from" value="<?php echo esc($filters['date_from']); ?>"></div>
            <div class="form-group"><label>To</label><input type="date" name="date_to" value="<?php echo esc($filters['date_to']); ?>"></div>
            <div class="form-group">
                <label>Event type</label>
                <select name="event_type">
                    <option value="">All events</option>
                    <?php foreach ($event_types as $type): ?>
                        <option value="<?php echo $type; ?>" <?php echo $filters['event_type'] === $type ? 'selected' : ''; ?>><?php echo esc(event_label($type)); ?></option>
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
                            <td><?php echo esc(event_label($event['event_type'])); ?></td>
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
        </div><!-- /.mockup-security-suite -->
    </div><!-- /.mockup-dash-card -->
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
