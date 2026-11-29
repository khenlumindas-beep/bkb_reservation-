<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/notice.php';
app_session_start();
send_security_headers();

// App base URL - works whether the page is at the root or inside a subfolder
$doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$app_root = str_replace('\\', '/', realpath(dirname(__DIR__)));
$base     = rtrim(str_replace($doc_root, '', $app_root), '/');
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = $page_title ?? APP_NAME;
$body_class = $body_class ?? '';
// Signed-in pages get the fixed rail, so the shell needs its own class.
$shell_class = trim($body_class . (!empty($show_sidebar) ? ' app-shell' : ''));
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
    <link rel="stylesheet" href="<?php echo $base; ?>/assets/style.css?v=<?php echo @filemtime(dirname(__DIR__) . '/assets/style.css') ?: 1; ?>">
<?php if (!empty($page_css)): ?>
    <link rel="stylesheet" href="<?php echo $base; ?>/assets/<?php echo esc($page_css); ?>">
<?php endif; ?>
    <link rel="icon" href="https://img.icons8.com/ios-filled/50/d81b24/basketball.png" type="image/x-icon">
    <script src="<?php echo $base; ?>/assets/security.js?v=<?php echo @filemtime(dirname(__DIR__) . '/assets/security.js') ?: 1; ?>" defer></script>
</head>
<?php
// Handout 8.4: the prompt appears after a short silence, counts down, then
// ends the session. The server-side idle timeout still runs on the seeded
// number of minutes, so clearing cookies or turning JavaScript off does not
// keep a forgotten session alive.
$idle_attrs = '';
if (!empty($_SESSION['user_id'])) {
    $idle_attrs = ' data-idle-minutes="' . (int) IDLE_TIMEOUT_MINUTES . '"'
        . ' data-idle-prompt="30"'
        . ' data-idle-logout="' . $base . '/auth/logout.php"';
}
?>
<body<?php echo $shell_class !== '' ? ' class="' . esc($shell_class) . '"' : ''; ?><?php echo $idle_attrs; ?>>
<?php /* The flame that carries a visitor to the next page (assets/security.js).
         It is painted before anything else so the arriving page is revealed
         from inside it instead of flashing white. */ ?>
<div class="page-burn" id="pageBurn" aria-hidden="true"><canvas class="page-burn-canvas"></canvas></div>
<script>
(function () {
    try {
        if (sessionStorage.getItem('pb-flame') !== '1') return;
        sessionStorage.removeItem('pb-flame');
        var burn = document.getElementById('pageBurn');
        if (!burn) return;
        burn.classList.add('is-arriving');
        // A timer, not a frame: a background tab has no frames, and the page
        // must never stay hidden behind the glow.
        setTimeout(function () { burn.classList.remove('is-arriving'); }, 120);
    } catch (e) {}
}());
</script>
<div class="page-shell">
    <?php /* Section 3.1: the approved system name is printed ABOVE the header. */ ?>
    <header class="site-header<?php echo $current_page === 'index.php' ? ' home-header' : ''; ?><?php echo !empty($show_sidebar) ? ' dashboard-header' : ''; ?>">
        <div class="header-inner">
            <?php /* On the signed-in layout the crest and the name are pinned in the
                      sidebar instead; CSS swaps them back into the header when the
                      rail collapses on narrow screens. */ ?>
            <a href="<?php echo $base; ?>/index.php" class="logo-link brand-hd-link">
                <img src="<?php echo $base; ?>/assets/bkb_logo_hd.png"
                     alt="<?php echo esc(APP_NAME); ?>" class="header-hd-logo">
                <span class="brand-name"><?php echo esc(APP_NAME); ?></span>
            </a>

            <nav class="site-nav">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <?php /* Section 3.2: after log-in the header shows Home | Log-out. */ ?>
                    <a href="<?php echo $base; ?>/index.php" class="nav-pill-btn nav-pill-ghost">Home</a>
                    <?php if (empty($show_sidebar)): ?>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                            <a href="<?php echo $base; ?>/admin/dashboard.php" class="nav-pill-btn nav-pill-red">Dashboard</a>
                        <?php else: ?>
                            <a href="<?php echo $base; ?>/user/account.php" class="nav-pill-btn nav-pill-red">Dashboard</a>
                        <?php endif; ?>
                    <?php endif; ?>
                    <a href="<?php echo $base; ?>/auth/logout.php" class="nav-pill-btn nav-pill-ghost">Logout</a>
                <?php else: ?>
                    <?php /* Section 3.2: Home | Register | Log-in, in that order. */ ?>
                    <a href="<?php echo $base; ?>/index.php" class="nav-pill-btn nav-pill-ghost">Home</a>
                    <?php if ($current_page !== 'register.php'): ?>
                        <a href="<?php echo $base; ?>/auth/register.php" class="nav-pill-btn nav-pill-red">
                            <span>Register</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($current_page !== 'login.php'): ?>
                        <a href="<?php echo $base; ?>/auth/login.php" class="nav-pill-btn nav-pill-ghost">Login</a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
        </div>
    </header>
<?php if (!empty($show_sidebar)): ?>
    <div class="app-body">
        <?php include __DIR__ . '/sidebar.php'; ?>
<?php endif; ?>
