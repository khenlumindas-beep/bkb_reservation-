<?php
$page_title = 'Basketball Court Reservation - Book. Play. Enjoy.';
$body_class = 'home-page-theme';
include __DIR__ . '/includes/header.php';

$is_member = !empty($_SESSION['user_id']);
$is_admin  = ($_SESSION['role'] ?? '') === 'admin';
?>

<main>
    <!-- ============================================================
         HERO SECTION  (Mockup dd40824f match)
         ============================================================ -->
    <section class="home-hero-stage">
        <?php /* Front banner: the same cross-fade the registration page uses. */ ?>
        <div class="home-hero-slides" aria-hidden="true">
            <div class="register-banner-slide hs-front-1 is-active"></div>
            <div class="register-banner-slide hs-front-2"></div>
            <?php /* Last slide: the clip saved in assets/. The photo behind it
                     stays as the fallback when the clip cannot play. */ ?>
            <div class="register-banner-slide hs-front-3">
                <div class="hero-video-box">
                    <video class="hero-video-frame home-hero-video"
                           src="assets/Gatorade%20_%20The%20Game%20Calls%20ft.%20Jacob%20Cortez.mp4"
                           muted playsinline preload="metadata"
                           tabindex="-1" aria-hidden="true"></video>
                </div>
            </div>
        </div>
        <div class="container home-hero-container">
            <div class="home-hero-content">
                <h1 class="hero-brand-title">
                    <span class="hero-brand-line1">BASKET<span class="text-brand-red">COURT</span></span>
                    <span class="hero-brand-line2">RESERVATION</span>
                </h1>
                <div class="hero-tagline-bar">
                    <span class="hero-slogan">Book. Play. Enjoy.</span>
                </div>
                <p class="hero-subtext">
                    Reserve your court anytime, anywhere. Play your game!
                </p>
                <div class="hero-action-row">
                    <?php if ($is_member): ?>
                        <a href="<?php echo $base; ?>/booking/book.php" class="btn-hero-candy">
                            <span>Book a Court</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                        <?php if ($is_admin): ?>
                            <a href="<?php echo $base; ?>/admin/dashboard.php" class="btn-hero-ghost">Admin Dashboard</a>
                        <?php else: ?>
                            <a href="<?php echo $base; ?>/user/account.php" class="btn-hero-ghost">My Dashboard</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?php echo $base; ?>/auth/register.php" class="btn-hero-candy">
                            <span>Get Started</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php /* Three frosted frames that ride with the first photo once the
                     clip has played; they fade out with the photo. */ ?>
            <div class="hero-glass-trio" aria-hidden="true">
                <figure class="hero-glass-card">
                    <span class="hero-glass-shot" style="background-image:url('assets/banner.jpg')"></span>
                    <figcaption>Full Court</figcaption>
                </figure>
                <figure class="hero-glass-card">
                    <span class="hero-glass-shot" style="background-image:url('assets/banner1.jpg')"></span>
                    <figcaption>Night Play</figcaption>
                </figure>
                <figure class="hero-glass-card">
                    <span class="hero-glass-shot" style="background-image:url('assets/banner2.jpg')"></span>
                    <figcaption>Premium Floor</figcaption>
                </figure>
            </div>
        </div>

        <!-- Floating bottom frosted glass pill bar -->
        <div class="home-bottom-pill-wrap">
            <div class="home-bottom-pill">
                <div class="pill-feature-item">
                    <span class="pill-feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </span>
                    <span class="pill-feature-text">Easy Booking</span>
                </div>
                <div class="pill-feature-divider" aria-hidden="true"></div>
                <div class="pill-feature-item">
                    <span class="pill-feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                    </span>
                    <span class="pill-feature-text">Secure &amp; Reliable</span>
                </div>
                <div class="pill-feature-divider" aria-hidden="true"></div>
                <div class="pill-feature-item">
                    <span class="pill-feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <span class="pill-feature-text">Real-Time Availability</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================================
         FEATURES  (index.php)
         ============================================================ -->
    <section class="section container" id="features">
        <div class="section-head">
            <span class="eyebrow">Why play here</span>
            <h2 class="section-title-lg">A court built for real games</h2>
            <p class="section-sub">
                Everything you need for a clean run &mdash; maintained flooring, proper
                rims, and lighting that holds up after dark.
            </p>
        </div>

        <div class="features-grid">
            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#127936;</div>
                <h3 class="feature-title">Full &amp; Half Court</h3>
                <p class="feature-text">
                    Reserve the entire floor for a full five-on-five, or take one side
                    for shooting drills and smaller runs.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#9201;</div>
                <h3 class="feature-title">Flexible Time Blocks</h3>
                <p class="feature-text">
                    Five two-hour blocks a day, from early morning sessions to the
                    last evening game. Pick the one that fits your team.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#128161;</div>
                <h3 class="feature-title">Night-Game Ready</h3>
                <p class="feature-text">
                    The court is fitted with LED lighting so visibility stays sharp
                    for the 8&nbsp;PM block and beyond.
                </p>
            </article>
        </div>
    </section>

    <!-- ============================================================
         HOW IT WORKS  (index.php)
         ============================================================ -->
    <section class="section container" id="how">
        <div class="section-head">
            <span class="eyebrow">How it works</span>
            <h2 class="section-title-lg">Three steps to the floor</h2>
        </div>

        <ol class="steps">
            <li class="step-card">
                <span class="step-num">1</span>
                <h3 class="step-title">Register and verify</h3>
                <p class="step-text">
                    Create your account with your player details, then enter the
                    six-digit code sent to your email to activate it.
                </p>
            </li>
            <li class="step-card">
                <span class="step-num">2</span>
                <h3 class="step-title">Pick your slot</h3>
                <p class="step-text">
                    Choose the date, the time block, and whether you need the full
                    court or one half. Submit and it is locked in.
                </p>
            </li>
            <li class="step-card">
                <span class="step-num">3</span>
                <h3 class="step-title">Show up and play</h3>
                <p class="step-text">
                    Arrive at your block with your team. Play time is enforced so the
                    next group starts on schedule.
                </p>
            </li>
        </ol>
    </section>

    <!-- ============================================================
         POLICIES & OPERATING HOURS / ABOUT (index.php)
         ============================================================ -->
    <section class="section container" id="about">
        <div class="info-grid">
            <div class="info-content">
                <span class="eyebrow">Community &amp; athletics</span>
                <h2>Run by the community, for the community</h2>
                <p>
                    The court exists to keep residents active and to give local teams a
                    dependable place to play. Booking online keeps the schedule fair for
                    everyone instead of first-come-first-served at the gate.
                </p>

                <div class="policy-inline">
                    <strong class="policy-title">Reservation policies</strong>
                    <ul class="policy-list policy-list-plain">
                        <li>Resident bookings take priority over walk-ins.</li>
                        <li>Reservations must be made at least one day in advance.</li>
                        <li>Play time is enforced against the reserved block.</li>
                        <li>Only verified accounts can hold a slot.</li>
                    </ul>
                </div>
            </div>

            <div class="card schedule-card">
                <h3>Operating hours</h3>
                <ul class="schedule-list">
                    <li class="schedule-item">
                        <span class="schedule-day">Monday &ndash; Friday</span>
                        <span class="schedule-time">6:00 AM &ndash; 10:00 PM</span>
                    </li>
                    <li class="schedule-item">
                        <span class="schedule-day">Saturday</span>
                        <span class="schedule-time">6:00 AM &ndash; 10:00 PM</span>
                    </li>
                    <li class="schedule-item">
                        <span class="schedule-day">Sunday</span>
                        <span class="schedule-time">6:00 AM &ndash; 10:00 PM</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- ============================================================
         CALL TO ACTION / CONTACT (index.php)
         ============================================================ -->
    <section class="cta-band container" id="contact">
        <div class="cta-inner">
            <div>
                <h2 class="cta-title">Ready to run a game?</h2>
                <p class="cta-text">
                    <?php echo $is_member
                        ? 'Pick a date and time block and your court is reserved.'
                        : 'Create an account, verify your email, and book your first slot.'; ?>
                </p>
            </div>
            <div class="cta-actions">
                <?php if ($is_member): ?>
                    <a href="<?php echo $base; ?>/booking/book.php" class="btn btn-lg">Book a Court</a>
                <?php else: ?>
                    <a href="<?php echo $base; ?>/auth/register.php" class="btn btn-lg">Get Started</a>
                    <a href="<?php echo $base; ?>/auth/login.php" class="btn btn-secondary btn-lg">Log In</a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
