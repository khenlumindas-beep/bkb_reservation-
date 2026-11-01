<?php
require_once '../includes/database.php';
require_once '../includes/security.php';
app_session_start();
send_security_headers();
require_admin($pdo);

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: admin.php");
    exit;
}

// Fetch reservation details
$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ?");
$stmt->execute([$id]);
$reservation = $stmt->fetch();

if (!$reservation) {
    header("Location: admin.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null, 'update.php');
        $message = 'Your session expired. Please try again.';
    } else {
        $name = $_POST['customer_name'];
        $phone = $_POST['phone_number'];
        $date = $_POST['reservation_date'];
        $time = $_POST['time_slot'];
        $court = $_POST['court_type'];
        $status = $_POST['status'];

        try {
            $stmt = $pdo->prepare("UPDATE reservations SET customer_name = ?, phone_number = ?, reservation_date = ?, time_slot = ?, court_type = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $date, $time, $court, $status, $id]);
            header("Location: admin.php?updated=1");
            exit;
        } catch (PDOException $e) {
            error_log('Update reservation failed: ' . $e->getMessage());
            $message = 'Could not update the reservation. Please try again.';
        }
    }
}
?>

$page_title = 'Edit Reservation - ' . APP_NAME;
include '../includes/header.php';
?>

<main class="container">
    <section class="page-hero">
        <h1>Edit Reservation</h1>
        <p>Update the details for booking #<?php echo $id; ?>.</p>
    </section>

    <?php if ($message): ?>
        <div class="card alert-card alert-card-error">
            <p><?php echo esc($message); ?></p>
        </div>
    <?php endif; ?>

    <section class="card">
        <form action="update.php?id=<?php echo (int) $id; ?>" method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="customer_name">Full Name</label>
                    <input type="text" class="form-control" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($reservation['customer_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" class="form-control" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($reservation['phone_number']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="reservation_date">Date</label>
                    <input type="date" class="form-control" id="reservation_date" name="reservation_date" value="<?php echo $reservation['reservation_date']; ?>" required>
                </div>
                <div class="form-group">
                    <label for="time_slot">Time Slot</label>
                    <select class="form-control" id="time_slot" name="time_slot" required>
                        <option value="6:00 AM - 8:00 AM" <?php echo $reservation['time_slot'] == '6:00 AM - 8:00 AM' ? 'selected' : ''; ?>>6:00 AM - 8:00 AM</option>
                        <option value="8:00 AM - 10:00 AM" <?php echo $reservation['time_slot'] == '8:00 AM - 10:00 AM' ? 'selected' : ''; ?>>8:00 AM - 10:00 AM</option>
                        <option value="4:00 PM - 6:00 PM" <?php echo $reservation['time_slot'] == '4:00 PM - 6:00 PM' ? 'selected' : ''; ?>>4:00 PM - 6:00 PM</option>
                        <option value="6:00 PM - 8:00 PM" <?php echo $reservation['time_slot'] == '6:00 PM - 8:00 PM' ? 'selected' : ''; ?>>6:00 PM - 8:00 PM</option>
                        <option value="8:00 PM - 10:00 PM" <?php echo $reservation['time_slot'] == '8:00 PM - 10:00 PM' ? 'selected' : ''; ?>>8:00 PM - 10:00 PM</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="court_type">Court Type</label>
                    <select class="form-control" id="court_type" name="court_type" required>
                        <option value="Full Court" <?php echo $reservation['court_type'] == 'Full Court' ? 'selected' : ''; ?>>Full Court</option>
                        <option value="Half Court (Left)" <?php echo $reservation['court_type'] == 'Half Court (Left)' ? 'selected' : ''; ?>>Half Court (Left Side)</option>
                        <option value="Half Court (Right)" <?php echo $reservation['court_type'] == 'Half Court (Right)' ? 'selected' : ''; ?>>Half Court (Right Side)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status" required>
                        <option value="Pending" <?php echo $reservation['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Confirmed" <?php echo $reservation['status'] == 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="Cancelled" <?php echo $reservation['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
            </div>
            <div class="form-actions-row">
                <button type="submit" class="btn btn-flex">Update Reservation</button>
                <a href="admin.php" class="btn btn-secondary btn-flex">Cancel</a>
            </div>
        </form>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
