<?php
require_once __DIR__ . '/security.php';
app_session_start();
send_security_headers();

// App base URL - works whether the page is at the root or inside a subfolder
$doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$app_root = str_replace('\\', '/', realpath(dirname(__DIR__)));
$base     = rtrim(str_replace($doc_root, '', $app_root), '/');
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = $page_title ?? APP_NAME;
$body_class = $body_class ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc($page_title); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?php echo $base; ?>/assets/style.css">
<?php if (!empty($page_css)): ?>
    <link rel="stylesheet" href="<?php echo $base; ?>/assets/<?php echo esc($page_css); ?>">
<?php endif; ?>
    <link rel="icon" href="https://img.icons8.com/ios-filled/50/ff6b00/basketball.png" type="image/x-icon">
    <script src="<?php echo $base; ?>/assets/security.js" defer></script>
</head>
<?php
// Handout 8.4: warn one minute before the idle timeout, then log out.
$idle_attrs = '';
if (!empty($_SESSION['user_id'])) {
    $idle_attrs = ' data-idle-minutes="' . (int) IDLE_TIMEOUT_MINUTES . '"'
        . ' data-idle-logout="' . $base . '/auth/logout.php"';
}
?>
<body<?php echo $body_class !== '' ? ' class="' . esc($body_class) . '"' : ''; ?><?php echo $idle_attrs; ?>>
<div class="page-shell">
    <?php /* Section 3.1: the approved system name sits above the header. */ ?>
    <div class="system-strip">
        <span class="system-strip-name"><?php echo esc(APP_NAME); ?></span>
    </div>
    <header class="site-header">
        <div class="header-inner">
            <a href="<?php echo $base; ?>/index.php" class="logo-link">
                <span class="logo-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M3 12h18M12 3v18M5.6 5.6c3.5 3.5 3.5 9.3 0 12.8M18.4 5.6c-3.5 3.5-3.5 9.3 0 12.8"/>
                    </svg>
                </span>
                <span class="logo-text">
                    <strong>Basketball Court</strong>
                    <span>Reservation</span>
                </span>
            </a>

            <nav class="site-nav">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <span class="nav-welcome">Hi, <?php echo esc($_SESSION['username'] ?? ''); ?></span>
                    <a href="<?php echo $base; ?>/index.php">Home</a>
                    <a href="<?php echo $base; ?>/booking/book.php">Book</a>
                    <a href="<?php echo $base; ?>/user/account.php">My account</a>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a href="<?php echo $base; ?>/admin/dashboard.php">Dashboard</a>
                        <a href="<?php echo $base; ?>/admin/admin.php">Reservations</a>
                    <?php endif; ?>
                    <a href="<?php echo $base; ?>/auth/logout.php" class="nav-ghost">Log out</a>
                <?php else: ?>
                    <a href="<?php echo $base; ?>/index.php">Home</a>
                    <?php if ($current_page !== 'register.php'): ?>
                        <a href="<?php echo $base; ?>/auth/register.php">Register</a>
                    <?php endif; ?>
                    <?php if ($current_page !== 'login.php'): ?>
                        <a href="<?php echo $base; ?>/auth/login.php" class="nav-login">Log in</a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
        </div>
    </header>
