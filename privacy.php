<?php
/**
 * Privacy Notice (section 4.3 of the handout).
 * Linked from the registration consent checkbox.
 */
$page_title = 'Privacy Notice | Basketball Court Reservation';
include __DIR__ . '/includes/header.php';
?>

<main>
    <section class="section container">
        <div class="section-head">
            <span class="eyebrow">Data privacy</span>
            <h1 class="section-title-lg">Privacy Notice</h1>
            <p class="section-sub">
                How the Basketball Court Reservation system collects, uses and protects
                player information, in line with the Data Privacy Act of 2012 (RA 10173).
            </p>
        </div>

        <div class="info-grid">
            <div class="info-content">
                <div class="policy-box">
                    <strong class="policy-title">What we collect</strong>
                    <ul class="policy-list">
                        <li>Your name, birthdate and home address (purok, barangay, city, province, ZIP).</li>
                        <li>Contact details: email address and emergency contact number.</li>
                        <li>Player details: jersey number and government ID number.</li>
                        <li>Account credentials: username, password, and three security-question answers.</li>
                        <li>Activity records: logins, bookings, verification attempts and security events.</li>
                    </ul>
                </div>

                <div class="policy-box">
                    <strong class="policy-title">Why we collect it</strong>
                    <ul class="policy-list">
                        <li>To create and verify your account, and to send one-time codes to your email.</li>
                        <li>To identify who holds a court reservation and to settle booking conflicts.</li>
                        <li>To contact your emergency contact only when an incident happens on the court.</li>
                        <li>To detect and block brute-force attacks, hijacked sessions and abusive accounts.</li>
                    </ul>
                </div>

                <div class="policy-box">
                    <strong class="policy-title">How it is protected</strong>
                    <ul class="policy-list">
                        <li>Passwords are stored as one-way hashes; nobody can read them back.</li>
                        <li>Security-question answers are hashed the same way.</li>
                        <li>Government ID numbers are encrypted with AES-256 before they are stored.</li>
                        <li>Login is protected by CAPTCHA, one-time codes, lockouts and IP blocking.</li>
                        <li>Only an administrator can view the security dashboard; the raw ID is never listed.</li>
                    </ul>
                </div>

                <div class="policy-box">
                    <strong class="policy-title">How long we keep it</strong>
                    <ul class="policy-list">
                        <li>Account details are kept while your account exists.</li>
                        <li>Activity logs are kept for security review of past attacks.</li>
                        <li>One-time codes expire in minutes and are never reused.</li>
                        <li>You may ask the administrator to delete your account and its records.</li>
                    </ul>
                </div>

                <div class="policy-box">
                    <strong class="policy-title">How to contact us</strong>
                    <ul class="policy-list">
                        <li>Court administrator: the village sports office that operates the court.</li>
                        <li>Use the contact details posted at the court office for any data request.</li>
                        <li>You may ask to see, correct, or delete the data linked to your account.</li>
                    </ul>
                </div>
            </div>

            <div class="card schedule-card">
                <h3>Your consent</h3>
                <p class="card-text">
                    Registering means you agree to the collection and processing described
                    on this page. The moment you tick the consent box is recorded with
                    your account.
                </p>
                <a href="<?php echo $base; ?>/auth/register.php" class="btn btn-secondary">Back to registration</a>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
