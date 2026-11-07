<?php
/**
 * Reservations (admin only) - list, edit and delete in one page.
 *
 *   admin.php                 the schedule
 *   admin.php?edit=12         the edit form for reservation 12
 *   POST action=delete        remove a reservation
 *
 * Keeping the three together means a change to "who may touch a reservation"
 * is made in one place instead of three.
 */
require_once '../includes/database.php';
require_once '../includes/security.php';
app_session_start();
send_security_headers();
require_admin($pdo);

$message = '';

/* ---------------------------------------------------------------- delete */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null, 'delete reservation');
    } else {
        $delete_id = (int) ($_POST['id'] ?? 0);

        if ($delete_id > 0) {
            try {
                $pdo->prepare('DELETE FROM reservations WHERE id = ?')->execute([$delete_id]);
            } catch (PDOException $e) {
                error_log('Delete reservation failed: ' . $e->getMessage());
            }
        }
    }

    header('Location: admin.php');
    exit;
}

/* ------------------------------------------------------------------ edit */

$editing = null;

if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];

    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = ?');
    $stmt->execute([$edit_id]);
    $editing = $stmt->fetch();

    if (!$editing) {
        header('Location: admin.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_check()) {
            log_event($pdo, 'CSRF_REJECTED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null, 'edit reservation');
            $message = 'Your session expired. Please try again.';
        } else {
            try {
                $pdo->prepare(
                    'UPDATE reservations
                     SET customer_name = ?, phone_number = ?, reservation_date = ?,
                         time_slot = ?, court_type = ?, status = ?
                     WHERE id = ?'
                )->execute([
                    $_POST['customer_name'],
                    $_POST['phone_number'],
                    $_POST['reservation_date'],
                    $_POST['time_slot'],
                    $_POST['court_type'],
                    $_POST['status'],
                    $edit_id,
                ]);

                header('Location: admin.php?updated=1');
                exit;
            } catch (PDOException $e) {
                error_log('Update reservation failed: ' . $e->getMessage());
                $message = 'Could not update the reservation. Please try again.';
            }
        }
    }
}

/* ------------------------------------------------------------------ list */

if ($editing === null) {
    $reservations = $pdo->query(
        'SELECT * FROM reservations ORDER BY reservation_date DESC, time_slot ASC'
    )->fetchAll();
}

// The choices the edit form offers. Change a slot or a court here and both the
// booking form and this one keep the same list of options.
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

$statuses = ['Pending', 'Confirmed', 'Cancelled'];

$page_title = ($editing === null ? 'Reservations' : 'Edit Reservation') . ' - ' . APP_NAME;
include '../includes/header.php';
?>

<?php if ($editing === null): ?>

<main class="container">
    <section class="page-hero">
        <h1>Court Reservations</h1>
        <p>Every booking on the schedule. Edit or remove a record as needed.</p>
    </section>

    <div class="card table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Court</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($reservations) > 0): ?>
                    <?php foreach ($reservations as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['customer_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['reservation_date'])); ?></td>
                            <td><?php echo htmlspecialchars($row['time_slot']); ?></td>
                            <td><?php echo htmlspecialchars($row['court_type']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="admin.php?edit=<?php echo (int) $row['id']; ?>" class="action-btn edit-btn" aria-label="Edit reservation">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </a>
                                <form method="post" action="admin.php" class="inline-form" data-confirm="Are you sure you want to delete this reservation?">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                    <button type="submit" class="action-btn delete-btn" aria-label="Delete reservation">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-row">No reservations found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php else: ?>

<main class="container">
    <section class="page-hero">
        <h1>Edit Reservation</h1>
        <p>Update the details for booking #<?php echo (int) $edit_id; ?>.</p>
    </section>

    <?php if ($message !== ''): ?>
        <div class="card alert-card alert-card-error">
            <p><?php echo esc($message); ?></p>
        </div>
    <?php endif; ?>

    <section class="card">
        <form action="admin.php?edit=<?php echo (int) $edit_id; ?>" method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="customer_name">Full Name</label>
                    <input type="text" class="form-control" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($editing['customer_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" class="form-control" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($editing['phone_number']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="reservation_date">Date</label>
                    <input type="date" class="form-control" id="reservation_date" name="reservation_date" value="<?php echo htmlspecialchars($editing['reservation_date']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="time_slot">Time Slot</label>
                    <select class="form-control" id="time_slot" name="time_slot" required>
                        <?php foreach ($time_slots as $slot): ?>
                            <option value="<?php echo esc($slot); ?>" <?php echo $editing['time_slot'] === $slot ? 'selected' : ''; ?>><?php echo esc($slot); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="court_type">Court Type</label>
                    <select class="form-control" id="court_type" name="court_type" required>
                        <?php foreach ($court_types as $value => $label): ?>
                            <option value="<?php echo esc($value); ?>" <?php echo $editing['court_type'] === $value ? 'selected' : ''; ?>><?php echo esc($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status" required>
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?php echo esc($status); ?>" <?php echo $editing['status'] === $status ? 'selected' : ''; ?>><?php echo esc($status); ?></option>
                        <?php endforeach; ?>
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

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
