<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
app_session_start();
send_security_headers();

// Owner-only page: no session, no data.
require_login();

$stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$me = $stmt->fetch();

if (!$me) {
    unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $_SESSION['full_name']);
    header('Location: ../auth/login.php');
    exit;
}

// Handout 12.13: the Government ID is stored encrypted and is decrypted
// here only, for the owner of the account that is signed in.
$gov_id = decrypt_field($me['gov_id_enc']);

// A reservation belongs to the account that booked it. Matching on the typed
// customer name would leak bookings between players who share a surname.
$res_stmt = $pdo->prepare(
    'SELECT * FROM reservations WHERE user_id = ? ORDER BY reservation_date DESC, id DESC'
);
$res_stmt->execute([$me['registration_id']]);
$user_reservations = $res_stmt->fetchAll();

$stat_total = count($user_reservations);
$stat_upcoming = 0;
$stat_completed = 0;
$next_upcoming = null;
$today = date('Y-m-d');

foreach ($user_reservations as $r) {
    if ($r['reservation_date'] >= $today && $r['status'] !== 'Cancelled') {
        $stat_upcoming++;
        if ($next_upcoming === null || $r['reservation_date'] < $next_upcoming['reservation_date']) {
            $next_upcoming = $r;
        }
    } else {
        $stat_completed++;
    }
}

// Real data only: an empty account shows zeroes and a clear empty state.
$next_res = null;
if ($next_upcoming !== null) {
    $next_res = [
        'court_type' => $next_upcoming['court_type'],
        'datetime'   => date('M j, Y', strtotime($next_upcoming['reservation_date'])) . ' • ' . $next_upcoming['time_slot'],
        'status'     => $next_upcoming['status'],
    ];
}

$page_title = 'User Dashboard - ' . APP_NAME;
$body_class = 'dashboard-page-theme';
$show_sidebar = true;
include __DIR__ . '/../includes/header.php';
?>

<main class="app-main mockup-main-canvas">
    <!-- Clean White Rounded Dashboard Canvas (Mockup d7d953de) -->
    <div class="mockup-dash-card">
        <!-- Dashboard Header -->
        <header class="mockup-dash-header">
            <div>
                <h1 class="mockup-dash-title">User Dashboard</h1>
                <p class="mockup-dash-subtitle">Your booking overview</p>
            </div>
        </header>

        <!-- 3 Stat Cards in a Row -->
        <div class="mockup-stat-grid">
            <div class="mockup-stat-card">
                <div class="mockup-stat-icon red-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="22" height="22"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <div class="mockup-stat-body">
                    <div class="mockup-stat-num"><?php echo (int) $stat_total; ?></div>
                    <div class="mockup-stat-label">Total Bookings</div>
                </div>
            </div>

            <div class="mockup-stat-card">
                <div class="mockup-stat-icon green-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="22" height="22"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <div class="mockup-stat-body">
                    <div class="mockup-stat-num"><?php echo (int) $stat_upcoming; ?></div>
                    <div class="mockup-stat-label">Upcoming</div>
                </div>
            </div>

            <div class="mockup-stat-card">
                <div class="mockup-stat-icon red-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="22" height="22"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div class="mockup-stat-body">
                    <div class="mockup-stat-num"><?php echo (int) $stat_completed; ?></div>
                    <div class="mockup-stat-label">Completed</div>
                </div>
            </div>
        </div>

        <!-- 2-Column Section: Upcoming Reservation + Quick Actions -->
        <div class="mockup-split-grid">
            <!-- Left: Upcoming Reservation -->
            <div class="mockup-split-main">
                <h2 class="mockup-section-heading">Upcoming Reservation</h2>
                <div class="mockup-upcoming-card">
                    <?php if ($next_res !== null): ?>
                        <div class="upcoming-thumb-wrap">
                            <img src="<?php echo $base; ?>/assets/login_arena.jpg" alt="Court thumbnail" class="upcoming-thumb-img">
                        </div>
                        <div class="upcoming-info-wrap">
                            <h3 class="upcoming-court-name"><?php echo esc($next_res['court_type']); ?></h3>
                            <p class="upcoming-datetime"><?php echo esc($next_res['datetime']); ?></p>
                            <a href="#profile" class="btn-mockup-pill-red">View Details</a>
                        </div>
                    <?php else: ?>
                        <div class="upcoming-empty">
                            <h3 class="upcoming-court-name">No upcoming reservation</h3>
                            <p class="upcoming-datetime">Book a court and your next game will appear here.</p>
                            <a href="<?php echo $base; ?>/booking/book.php" class="btn-mockup-pill-red">Book a Court</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Quick Actions -->
            <div class="mockup-split-side">
                <h2 class="mockup-section-heading">Quick Actions</h2>
                <div class="mockup-actions-stack">
                    <a href="<?php echo $base; ?>/booking/book.php" class="btn-action-candy-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Book a Court</span>
                    </a>
                    <a href="#profile" class="btn-action-pill-white">
                        <span>View My Bookings</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Details Section: Account profile & Security info -->
        <div class="mockup-details-section" id="profile">
            <h2 class="mockup-section-heading">My Account &amp; Player Profile</h2>
            <div class="mockup-table-container">
                <table class="mockup-details-table">
                    <tbody>
                        <tr>
                            <td>ID Number</td>
                            <td><strong><?php echo esc($me['registration_id']); ?></strong></td>
                        </tr>
                        <tr>
                            <td>Username</td>
                            <td><?php echo esc($me['username']); ?></td>
                        </tr>
                        <tr>
                            <td>Full name</td>
                            <td><?php echo esc(trim($me['first_name'] . ' ' . (string) $me['middle_name'] . ' ' . $me['family_name'] . ' ' . (string) $me['extension'])); ?></td>
                        </tr>
                        <tr>
                            <td>Email</td>
                            <td>
                                <?php echo esc((string) $me['email']); ?>
                                <?php if ((int) $me['email_verified'] === 1): ?>
                                    <span class="mockup-badge badge-confirmed">Verified</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td>Birthdate</td>
                            <td><?php echo esc((string) $me['birthdate']); ?> (<?php echo (int) $me['age']; ?> years old)</td>
                        </tr>
                        <tr>
                            <td>Address</td>
                            <td><?php echo esc(trim($me['purok_street'] . ', ' . $me['barangay'] . ', ' . $me['municipal_city'] . ', ' . $me['province'] . ' ' . $me['zip_code'] . ', ' . $me['country'])); ?></td>
                        </tr>
                        <tr>
                            <td>Jersey number</td>
                            <td><?php echo esc((string) $me['jersey_number']); ?></td>
                        </tr>
                        <tr>
                            <td>Skill level</td>
                            <td><?php echo esc($me['skill_level'] !== null && $me['skill_level'] !== '' ? (string) $me['skill_level'] : '—'); ?></td>
                        </tr>
                        <tr>
                            <td>Emergency contact</td>
                            <td><?php echo esc((string) $me['emergency_contact']); ?></td>
                        </tr>
                        <tr>
                            <td>Government ID</td>
                            <td>
                                <details class="mockup-details-expander">
                                    <summary>Show my Government ID</summary>
                                    <p class="text-muted gov-id-note">Decrypted from <code>gov_id_enc</code> with AES-256-CBC.</p>
                                    <strong class="gov-id-value"><?php echo esc($gov_id); ?></strong>
                                </details>
                            </td>
                        </tr>
                        <tr>
                            <td>Last log-in</td>
                            <td><?php echo esc((string) ($me['last_login'] ?? '—')); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mockup-footer-hint">
                Need to change password? Log out, then use
                <a class="link-primary" href="../auth/forgot_password.php">Forgot Password</a>
                on the log-in page.
            </p>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
