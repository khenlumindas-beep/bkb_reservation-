<?php
require_once '../includes/database.php';
require_once '../includes/security.php';
require_once '../includes/validation.php';
app_session_start();
send_security_headers();

// If user is not logged in, redirect to login page
if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php?msg=login_required');
    exit;
}

// A booking is tied to the account that made it, so one player's dashboard
// never shows another player's reservation.
$time_slots = [
    '6:00 AM - 8:00 AM',
    '8:00 AM - 10:00 AM',
    '4:00 PM - 6:00 PM',
    '6:00 PM - 8:00 PM',
    '8:00 PM - 10:00 PM',
];
$court_types = [
    'Full Court'         => 'Full Court',
    'Half Court (Left)'  => 'Half Court (Left Side)',
    'Half Court (Right)' => 'Half Court (Right Side)',
];

$message = take_flash('success') ?? '';
$messageType = $message !== '' ? 'success' : '';
$form = [
    'customer_name'    => $_SESSION['full_name'] ?? '',
    'phone_number'     => '',
    'reservation_date' => '',
    'time_slot'        => '',
    'court_type'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null, 'book.php');
        $message = 'Your session expired. Please try again.';
        $messageType = 'error';
    } else {
        $form['customer_name']    = trim($_POST['customer_name'] ?? '');
        $form['phone_number']     = preg_replace('/\s+/', '', trim($_POST['phone_number'] ?? ''));
        $form['reservation_date'] = trim($_POST['reservation_date'] ?? '');
        $form['time_slot']        = trim($_POST['time_slot'] ?? '');
        $form['court_type']       = trim($_POST['court_type'] ?? '');

        $errors = [];

        $name_error = validate_name($form['customer_name'], 'Full Name');
        if ($name_error !== null) {
            $errors[] = $name_error;
        }
        if (!preg_match('/^09\d{9}$/', $form['phone_number'])) {
            $errors[] = 'Contact number must be 11 digits and start with 09.';
        }

        $date = DateTime::createFromFormat('Y-m-d', $form['reservation_date']);
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        if (!$date || $date->format('Y-m-d') !== $form['reservation_date']) {
            $errors[] = 'Please choose a valid reservation date.';
        } elseif ($form['reservation_date'] < $tomorrow) {
            $errors[] = 'Reservations must be made at least one day in advance.';
        }

        if (!in_array($form['time_slot'], $time_slots, true)) {
            $errors[] = 'Please choose a valid time slot.';
        }
        if (!array_key_exists($form['court_type'], $court_types)) {
            $errors[] = 'Please choose a valid court type.';
        }

        if ($errors) {
            $message = implode(' ', $errors);
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO reservations
                     (user_id, customer_name, phone_number, reservation_date, time_slot, court_type)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $_SESSION['user_id'],
                    $form['customer_name'],
                    $form['phone_number'],
                    $form['reservation_date'],
                    $form['time_slot'],
                    $form['court_type'],
                ]);
                set_flash('success', 'Reservation successful! We will confirm your booking soon.');
                header('Location: book.php');
                exit;
            } catch (PDOException $e) {
                error_log('Booking failed: ' . $e->getMessage());
                $message = 'Could not save the reservation. Please try again.';
                $messageType = 'error';
            }
        }
    }
}

$page_title = 'Book a Court - ' . APP_NAME;
$show_sidebar = true;
include '../includes/header.php';
?>

<main class="app-main booking-page">
    <section class="booking-hero">
        <h1>Book Your Game</h1>
        <p>Premium basketball court reservation for residents & players</p>
    </section>

    <?php if ($message): ?>
        <?php notice($messageType == 'success' ? 'success' : 'error', $message); ?>
    <?php endif; ?>

    <section class="booking-form card">
        <form action="book.php" method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="customer_name">Full Name</label>
                    <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?php echo esc($form['customer_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" id="phone_number" name="phone_number" class="form-control" placeholder="09123456789" value="<?php echo esc($form['phone_number']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="reservation_date">Date</label>
                    <input type="date" id="reservation_date" name="reservation_date" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo esc($form['reservation_date']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="time_slot">Time Slot</label>
                    <select id="time_slot" name="time_slot" class="form-control" required>
                        <option value="" disabled <?php echo $form['time_slot'] === '' ? 'selected' : ''; ?>>Select a time</option>
                        <?php foreach ($time_slots as $slot): ?>
                            <option value="<?php echo esc($slot); ?>" <?php echo $form['time_slot'] === $slot ? 'selected' : ''; ?>><?php echo esc($slot); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group form-group-full">
                    <label for="court_type">Court Type</label>
                    <select id="court_type" name="court_type" class="form-control" required>
                        <option value="" disabled <?php echo $form['court_type'] === '' ? 'selected' : ''; ?>>Select court</option>
                        <?php foreach ($court_types as $value => $label): ?>
                            <option value="<?php echo esc($value); ?>" <?php echo $form['court_type'] === $value ? 'selected' : ''; ?>><?php echo esc($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group form-group-full form-actions">
                    <button type="submit" class="btn btn-block btn-lg btn-uppercase">Reserve Now</button>
                </div>
            </div>
        </form>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
