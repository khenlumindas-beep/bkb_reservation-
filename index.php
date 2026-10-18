<?php
$page_title = 'Basketball Court Reservation';
include __DIR__ . '/includes/header.php';

$is_member = !empty($_SESSION['user_id']);
$is_admin  = ($_SESSION['role'] ?? '') === 'admin';
?>

<main>
    <!-- ============================================================
         HERO  (index.php)
         ============================================================ -->
    <section class="hero-home">
        <div class="container hero-inner">
            <span class="eyebrow">Community Court &middot; Butuan City</span>
            <h1 class="hero-title">Reserve the court.<br><em>Own the game.</em></h1>
            <p class="hero-lead">
                Book a full or half court in a few minutes. Every account is verified,
                every slot is confirmed, and no two teams ever land on the same floor.
            </p>

            <div class="hero-actions">
                <?php if ($is_member): ?>
                    <a href="<?php echo $base; ?>/booking/book.php" class="btn btn-lg">Book a Court</a>
                    <?php if ($is_admin): ?>
                        <a href="<?php echo $base; ?>/admin/dashboard.php" class="btn btn-secondary btn-lg">Security Dashboard</a>
                    <?php else: ?>
                        <a href="<?php echo $base; ?>/index.php#how" class="btn btn-secondary btn-lg">How It Works</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?php echo $base; ?>/auth/register.php" class="btn btn-lg">Create an Account</a>
                    <a href="<?php echo $base; ?>/auth/login.php" class="btn btn-secondary btn-lg">Log In</a>
                <?php endif; ?>
            </div>

            <dl class="hero-stats">
                <div class="stat">
                    <dt>Open daily</dt>
                    <dd>6 AM &ndash; 10 PM</dd>
                </div>
                <div class="stat">
                    <dt>Court options</dt>
                    <dd>Full &amp; Half</dd>
                </div>
                <div class="stat">
                    <dt>Daily slots</dt>
                    <dd>5 Time Blocks</dd>
                </div>
            </dl>
        </div>
    </section>

    <!-- ============================================================
         FEATURES  (index.php)
         ============================================================ -->
    <section class="section container">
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
         POLICIES & OPERATING HOURS  (index.php)
         ============================================================ -->
    <section class="section container">
        <div class="info-grid">
            <div class="info-content">
                <span class="eyebrow">Community &amp; athletics</span>
                <h2>Run by the community, for the community</h2>
                <p>
                    The court exists to keep residents active and to give local teams a
                    dependable place to play. Booking online keeps the schedule fair for
                    everyone instead of first-come-first-served at the gate.
                </p>

                <div class="policy-box">
                    <strong class="policy-title">Reservation policies</strong>
                    <ul class="policy-list">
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
         CALL TO ACTION  (index.php)
         ============================================================ -->
    <section class="cta-band container">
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
