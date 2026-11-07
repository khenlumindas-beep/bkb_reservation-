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

$page_title = 'My Account - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <section class="section-head">
        <span class="eyebrow">Account</span>
        <h1>My Details</h1>
        <p class="text-muted">
            This page shows only your own record. Your Government ID is stored
            encrypted and is unscrambled here for you alone.
        </p>
    </section>

    <div class="table-container card">
        <table class="data-table">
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
                    <td><?php echo esc((string) $me['email']); ?>
                        <?php if ((int) $me['email_verified'] === 1): ?>
                            <span class="status-badge status-confirmed">Verified</span>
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
                        <details>
                            <summary>Show my Government ID</summary>
                            <p class="text-muted">Decrypted from <code>gov_id_enc</code> with AES-256-CBC.</p>
                            <strong><?php echo esc($gov_id); ?></strong>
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

    <p class="text-muted">
        Need a new password? Log out, then use
        <a class="link-primary" href="../auth/forgot_password.php">Forgot Password</a>
        on the log-in page.
    </p>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
