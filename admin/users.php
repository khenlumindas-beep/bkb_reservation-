<?php
/**
 * Manage Users (admin only).
 *
 *   users.php              the list
 *   users.php?q=...        the list filtered by ID Number, name, username or e-mail
 *   POST action=unlock     clear a lockout so the player can sign in again
 *   POST action=verify     mark an account's e-mail as verified
 *   POST action=role       make an account an admin, or an admin an ordinary user
 *
 * The query reads only the columns an administrator needs. The password hash,
 * the security answers and the encrypted Government ID are never selected, so
 * they cannot leak through this page.
 */
require_once '../includes/database.php';
require_once '../includes/security.php';
app_session_start();
send_security_headers();
require_admin($pdo);

$self_id = (string) ($_SESSION['user_id'] ?? '');

/* --------------------------------------------------------------- actions */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $target = (string) ($_POST['id'] ?? '');

    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', $_SESSION['username'] ?? '', $self_id, 'manage users');
        set_flash('error', 'Your session expired. Please try again.');
        header('Location: users.php');
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT registration_id, username, role, email_verified, lockout_until
         FROM users WHERE registration_id = ? LIMIT 1"
    );
    $stmt->execute([$target]);
    $target_user = $stmt->fetch();

    if (!$target_user) {
        set_flash('error', 'That account no longer exists.');
        header('Location: users.php');
        exit;
    }

    $actor = (string) ($_SESSION['username'] ?? '');

    if ($action === 'unlock') {
        reset_lockout($pdo, $target);
        log_event($pdo, 'ADMIN_UNLOCKED_USER', $target_user['username'], $target, 'by=' . $actor);
        set_flash('success', $target_user['username'] . ' can sign in again.');
    } elseif ($action === 'verify') {
        $pdo->prepare('UPDATE users SET email_verified = 1 WHERE registration_id = ?')->execute([$target]);
        log_event($pdo, 'ADMIN_VERIFIED_USER', $target_user['username'], $target, 'by=' . $actor);
        set_flash('success', $target_user['username'] . ' is now e-mail verified.');
    } elseif ($action === 'role') {
        $new_role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';

        if ($target === $self_id) {
            // Otherwise an administrator can lock themselves out of the area.
            set_flash('error', 'You cannot change your own role.');
        } elseif ($target_user['role'] === $new_role) {
            set_flash('info', $target_user['username'] . ' already has that role.');
        } elseif ($new_role === 'user'
            && (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() <= 1) {
            // The system must never be left without an administrator.
            set_flash('error', 'The last administrator cannot be demoted.');
        } else {
            $pdo->prepare('UPDATE users SET role = ? WHERE registration_id = ?')->execute([$new_role, $target]);
            log_event(
                $pdo,
                'ADMIN_ROLE_CHANGED',
                $target_user['username'],
                $target,
                'from=' . $target_user['role'] . ' to=' . $new_role . ' by=' . $actor
            );
            set_flash('success', $target_user['username'] . ' is now ' . ($new_role === 'admin' ? 'an administrator.' : 'an ordinary user.'));
        }
    } else {
        set_flash('error', 'Unknown action.');
    }

    header('Location: users.php');
    exit;
}

/* ------------------------------------------------------------------ list */

$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT registration_id, username, first_name, middle_name, family_name, extension,
               email, role, email_verified, lockout_until, failed_logins, last_login, created_at
        FROM users";
$params = [];

if ($q !== '') {
    // A username or an ID Number is the common lookup, so both come first.
    $sql .= ' WHERE username LIKE ? OR registration_id LIKE ? OR first_name LIKE ?
              OR family_name LIKE ? OR email LIKE ?';
    $params = array_fill(0, 5, '%' . $q . '%');
}

$sql .= " ORDER BY role ASC, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$counts = [
    'total'      => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'admins'     => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
    'locked'     => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE lockout_until > NOW()')->fetchColumn(),
    'unverified' => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email_verified = 0')->fetchColumn(),
];

$flash_success = take_flash('success');
$flash_error = take_flash('error');
$flash_info = take_flash('info');

$page_title = 'Manage Users - ' . APP_NAME;
$body_class = 'dashboard-page-theme';
$show_sidebar = true;
include '../includes/header.php';
?>

<main class="app-main">
    <section class="page-hero">
        <h1>Manage Users</h1>
        <p>Every registered account. Unlock a locked player, confirm an e-mail, or change a role.</p>
    </section>

    <?php if ($flash_success): ?>
        <?php notice('success', $flash_success); ?>
    <?php endif; ?>
    <?php if ($flash_error): ?>
        <?php notice('error', $flash_error); ?>
    <?php endif; ?>
    <?php if ($flash_info): ?>
        <?php notice('info', $flash_info); ?>
    <?php endif; ?>

    <div class="mockup-stat-grid">
        <div class="mockup-stat-card">
            <div class="mockup-stat-body">
                <div class="mockup-stat-num"><?php echo $counts['total']; ?></div>
                <div class="mockup-stat-label">Total users</div>
            </div>
        </div>
        <div class="mockup-stat-card">
            <div class="mockup-stat-body">
                <div class="mockup-stat-num"><?php echo $counts['admins']; ?></div>
                <div class="mockup-stat-label">Administrators</div>
            </div>
        </div>
        <div class="mockup-stat-card">
            <div class="mockup-stat-body">
                <div class="mockup-stat-num"><?php echo $counts['locked']; ?></div>
                <div class="mockup-stat-label">Locked right now</div>
            </div>
        </div>
        <div class="mockup-stat-card">
            <div class="mockup-stat-body">
                <div class="mockup-stat-num"><?php echo $counts['unverified']; ?></div>
                <div class="mockup-stat-label">Not verified</div>
            </div>
        </div>
    </div>

    <form method="get" action="users.php" class="card filter-row">
        <div class="form-group">
            <label for="q">Search</label>
            <input type="text" id="q" name="q" value="<?php echo esc($q); ?>"
                   placeholder="ID Number, name, username or e-mail">
        </div>
        <div class="form-group filter-actions">
            <button type="submit" class="btn">Search</button>
            <?php if ($q !== ''): ?>
                <a class="btn users-clear" href="users.php">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-container card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID Number</th>
                    <th>Name</th>
                    <th>Username</th>
                    <th>E-mail</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$users): ?>
                <tr><td colspan="8" class="empty-row">No accounts match that search.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $row): ?>
                    <?php
                    $full_name = trim(
                        $row['first_name'] . ' '
                        . ($row['middle_name'] !== null && $row['middle_name'] !== '' ? $row['middle_name'] . ' ' : '')
                        . $row['family_name']
                        . ($row['extension'] !== null && $row['extension'] !== '' ? ' ' . $row['extension'] : '')
                    );
                    $is_locked = !empty($row['lockout_until']) && strtotime($row['lockout_until']) > time();
                    $is_self = $row['registration_id'] === $self_id;
                    ?>
                    <tr>
                        <td><?php echo esc($row['registration_id']); ?></td>
                        <td><strong><?php echo esc($full_name); ?></strong><?php echo $is_self ? ' <span class="field-hint">(you)</span>' : ''; ?></td>
                        <td><?php echo esc($row['username']); ?></td>
                        <td><?php echo esc((string) $row['email']); ?></td>
                        <td>
                            <span class="status-badge <?php echo $row['role'] === 'admin' ? 'status-confirmed' : 'status-pending'; ?>">
                                <?php echo esc($row['role'] === 'admin' ? 'Admin' : 'User'); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $row['email_verified'] ? 'status-confirmed' : 'status-pending'; ?>">
                                <?php echo $row['email_verified'] ? 'Verified' : 'Unverified'; ?>
                            </span>
                            <?php if ($is_locked): ?>
                                <span class="status-badge status-cancelled" title="Locked until <?php echo esc($row['lockout_until']); ?>">Locked</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $row['last_login'] ? esc(date('M j, Y g:i A', strtotime($row['last_login']))) : '<span class="field-hint">Never</span>'; ?></td>
                        <td class="actions users-actions">
                            <?php if ($is_locked): ?>
                                <form method="post" action="users.php" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="unlock">
                                    <input type="hidden" name="id" value="<?php echo esc($row['registration_id']); ?>">
                                    <button type="submit" class="btn">Unlock</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!$row['email_verified']): ?>
                                <form method="post" action="users.php" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="verify">
                                    <input type="hidden" name="id" value="<?php echo esc($row['registration_id']); ?>">
                                    <button type="submit" class="btn">Verify</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!$is_self): ?>
                                <form method="post" action="users.php" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="role">
                                    <input type="hidden" name="id" value="<?php echo esc($row['registration_id']); ?>">
                                    <input type="hidden" name="role" value="<?php echo $row['role'] === 'admin' ? 'user' : 'admin'; ?>">
                                    <button type="submit" class="btn">
                                        <?php echo $row['role'] === 'admin' ? 'Make user' : 'Make admin'; ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
