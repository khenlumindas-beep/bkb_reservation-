<?php
/**
 * Left sidebar for the signed-in pages (User & Admin).
 * Follows the visual layout of Mockup d7d953de.
 */
$sidebar_is_admin = ($_SESSION['role'] ?? '') === 'admin';

if ($sidebar_is_admin) {
    $sidebar_nav_items = [
        [
            'id'    => 'dash',
            'page'  => 'dashboard.php',
            'label' => 'Dashboard',
            'href'  => $base . '/admin/dashboard.php',
            'icon'  => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        ],
        [
            'id'    => 'courts',
            'page'  => 'admin.php',
            'label' => 'Manage Courts',
            'href'  => $base . '/admin/admin.php',
            'icon'  => '<rect x="3" y="3" width="7" height="7" rx="1.6"/><rect x="14" y="3" width="7" height="7" rx="1.6"/><rect x="3" y="14" width="7" height="7" rx="1.6"/><rect x="14" y="14" width="7" height="7" rx="1.6"/>',
        ],
        [
            'id'    => 'users',
            'page'  => 'users.php',
            'label' => 'Manage Users',
            'href'  => $base . '/admin/users.php',
            'icon'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        ],
        [
            'id'    => 'bookings',
            'page'  => 'bookings',
            'label' => 'Bookings',
            'href'  => $base . '/admin/admin.php',
            'icon'  => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        ],
        [
            'id'    => 'reports',
            'page'  => 'reports',
            'label' => 'Reports',
            'href'  => $base . '/admin/dashboard.php#security-suite',
            'icon'  => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        ],
        [
            'id'    => 'settings',
            'page'  => 'settings',
            'label' => 'Settings',
            'href'  => $base . '/admin/dashboard.php#settings',
            'icon'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        ],
    ];
} else {
    $sidebar_nav_items = [
        [
            'id'    => 'dash',
            'page'  => 'account.php',
            'label' => 'Dashboard',
            'href'  => $base . '/user/account.php',
            'icon'  => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        ],
        [
            'id'    => 'bookings',
            'page'  => 'bookings',
            'label' => 'My Bookings',
            'href'  => $base . '/user/account.php#bookings',
            'icon'  => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        ],
        [
            'id'    => 'book',
            'page'  => 'book.php',
            'label' => 'Book Court',
            'href'  => $base . '/booking/book.php',
            'icon'  => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 12h18"/><path d="M12 3v18"/><circle cx="12" cy="12" r="3"/>',
        ],
        [
            'id'    => 'profile',
            'page'  => 'profile',
            'label' => 'Profile',
            'href'  => $base . '/user/account.php#profile',
            'icon'  => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        ],
    ];
}
?>
<aside class="app-sidebar mockup-sidebar" aria-label="Navigation">
    <?php /* The crest and the approved system name live in the rail, which is
              fixed, so they stay on screen while the page scrolls. */ ?>
    <a class="sidebar-brand" href="<?php echo $base; ?>/index.php">
        <span class="sidebar-brand-mark" aria-hidden="true">
            <img src="<?php echo $base; ?>/assets/bkb_logo_hd.png" alt="" class="sidebar-brand-logo">
        </span>
        <span class="sidebar-brand-name"><?php echo esc(APP_NAME); ?></span>
    </a>

    <div class="sidebar-panel">
        <nav class="sidebar-nav mockup-sidebar-nav">
        <?php foreach ($sidebar_nav_items as $item): ?>
            <?php
            $is_active = false;
            if ($sidebar_is_admin) {
                if ($current_page === 'dashboard.php' && $item['id'] === 'dash') {
                    $is_active = true;
                } elseif ($current_page === 'admin.php' && ($item['id'] === 'courts' || $item['id'] === 'bookings')) {
                    $is_active = ($item['id'] === 'courts');
                } elseif ($current_page === 'users.php' && $item['id'] === 'users') {
                    $is_active = true;
                }
            } else {
                if ($current_page === 'account.php' && $item['id'] === 'dash') {
                    $is_active = true;
                } elseif ($current_page === 'book.php' && $item['id'] === 'book') {
                    $is_active = true;
                }
            }
            ?>
            <a class="mockup-sidebar-link<?php echo $is_active ? ' is-active' : ''; ?>"
               href="<?php echo esc($item['href']); ?>"<?php echo $is_active ? ' aria-current="page"' : ''; ?>>
                <span class="mockup-sidebar-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><?php echo $item['icon']; ?></svg>
                </span>
                <span class="mockup-sidebar-text"><?php echo esc($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
        </nav>

        <!-- Dunking Basketball Player Silhouette Graphic at bottom of sidebar -->
        <div class="sidebar-player-art" aria-hidden="true">
            <img src="<?php echo $base; ?>/assets/bkb_player_silhouette.svg" alt="" class="sidebar-silhouette-img">
        </div>
    </div>
</aside>
