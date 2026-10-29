<?php
require_once '../includes/database.php';
require_once '../includes/security.php';
app_session_start();
send_security_headers();

// If user is not logged in, redirect to login page
if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php?msg=login_required');
    exit;
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null, 'book.php');
        $message = "Your session expired. Please try again.";
        $messageType = "error";
    } else {
        $name = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $date = $_POST['reservation_date'] ?? '';
        $time = $_POST['time_slot'] ?? '';
        $court = $_POST['court_type'] ?? '';

        if (!empty($name) && !empty($phone) && !empty($date) && !empty($time) && !empty($court)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO reservations (customer_name, phone_number, reservation_date, time_slot, court_type) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $phone, $date, $time, $court]);
                $message = "Reservation successful! We will confirm your booking soon.";
                $messageType = "success";
            } catch (PDOException $e) {
                error_log('Booking failed: ' . $e->getMessage());
                $message = "Could not save the reservation. Please try again.";
                $messageType = "error";
            }
        } else {
            $message = "Please fill in all fields.";
            $messageType = "error";
        }
    }
}

$page_title = 'Book a Court - ' . APP_NAME;
include '../includes/header.php';
?>

<main class="container booking-page">
    <section class="booking-hero">
        <h1>Book Your Game</h1>
        <p>Premium basketball court reservation for residents & players</p>
    </section>

    <?php if ($message): ?>
        <div class="card alert-card <?php echo $messageType == 'success' ? 'alert-card-success' : 'alert-card-error'; ?>">
            <p>
                <?php echo esc($message); ?>
            </p>
        </div>
    <?php endif; ?>

    <section class="booking-form card">
        <form action="book.php" method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="customer_name">Full Name</label>
                    <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" id="phone_number" name="phone_number" class="form-control" placeholder="0912 345 6789" required>
                </div>
                <div class="form-group">
                    <label for="reservation_date">Date</label>
                    <input type="date" id="reservation_date" name="reservation_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="time_slot">Time Slot</label>
                    <select id="time_slot" name="time_slot" class="form-control" required>
                        <option value="" disabled selected>Select a time</option>
                        <option value="6:00 AM - 8:00 AM">6:00 AM - 8:00 AM</option>
                        <option value="8:00 AM - 10:00 AM">8:00 AM - 10:00 AM</option>
                        <option value="4:00 PM - 6:00 PM">4:00 PM - 6:00 PM</option>
                        <option value="6:00 PM - 8:00 PM">6:00 PM - 8:00 PM</option>
                        <option value="8:00 PM - 10:00 PM">8:00 PM - 10:00 PM</option>
                    </select>
                </div>
                <div class="form-group form-group-full">
                    <label for="court_type">Court Type</label>
                    <select id="court_type" name="court_type" class="form-control" required>
                        <option value="" disabled selected>Select court</option>
                        <option value="Full Court">Full Court</option>
                        <option value="Half Court (Left)">Half Court (Left Side)</option>
                        <option value="Half Court (Right)">Half Court (Right Side)</option>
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
