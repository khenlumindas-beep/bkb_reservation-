<?php if (!empty($show_sidebar)): ?>
    </div><!-- /.app-body -->
<?php endif; ?>
    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-brand">
                <span class="logo-mark logo-mark-sm" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M3 12h18M12 3v18M5.6 5.6c3.5 3.5 3.5 9.3 0 12.8M18.4 5.6c-3.5 3.5-3.5 9.3 0 12.8"/>
                    </svg>
                </span>
                <span>Basketball Court Reservation</span>
            </div>
            <p class="footer-meta">
                &copy; <?php echo date('Y'); ?> Khen Lumindas. All rights reserved.
                &middot; Player data handled under RA 10173
                &middot; <a class="link-primary" href="<?php echo $base; ?>/privacy.php">Privacy Notice</a>
            </p>
        </div>
    </footer>
</div>
<script src="<?php echo $base; ?>/assets/main.js?v=<?php echo @filemtime(dirname(__DIR__) . '/assets/main.js') ?: 1; ?>"></script>
</body>
</html>
