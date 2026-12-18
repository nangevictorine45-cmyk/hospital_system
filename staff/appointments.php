<?php
/**
 * =============================================================================
 * CityCare Hospital - Master Clinic Appointment Roster
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking.php';

// Role Guard: Staff & Admin only
requireLogin(['staff', 'admin']);

$user = currentUser();
$pdo = getDBConnection();

$filterDate   = isset($_GET['date']) ? trim((string)$_GET['date']) : date('Y-m-d');
$filterDoctor = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$filterStatus = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$search       = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

$whereClauses = ['1=1'];
$params = [];

if (!empty($filterDate)) {
    $whereClauses[] = 'a.appointment_date = :app_date';
    $params[':app_date'] = $filterDate;
}

if ($filterDoctor > 0) {
    $whereClauses[] = 'a.doctor_id = :doc_id';
    $params[':doc_id'] = $filterDoctor;
}

if (!empty($filterStatus)) {
    $whereClauses[] = 'a.status = :status';
    $params[':status'] = $filterStatus;
}

if (!empty($search)) {
    $whereClauses[] = '(a.booking_reference LIKE :search OR u.full_name LIKE :search OR u.email LIKE :search)';
    $params[':search'] = "%{$search}%";
}

$whereSql = implode(' AND ', $whereClauses);

$stmt = $pdo->prepare("
    SELECT 
        a.id,
        a.booking_reference,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.created_at,
        u.full_name AS patient_name,
        u.email AS patient_email,
        u.phone AS patient_phone,
        d.full_name AS doctor_name,
        d.specialty AS doctor_specialty,
        d.room_number,
        q.queue_number,
        q.status AS queue_status
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    JOIN doctors d ON a.doctor_id = d.id
    LEFT JOIN queue_entries q ON a.id = q.appointment_id
    WHERE {$whereSql}
    ORDER BY a.appointment_date DESC, a.start_time ASC
");
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$doctors = getDoctors(true);

$pageTitle = 'Master Appointment Roster';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card-header">
    <div>
        <h1 class="card-title">
            <i class="fa-solid fa-clipboard-list"></i> Master Clinic Appointment Roster
        </h1>
        <p style="margin: 4px 0 0 0; color: var(--gray-500); font-size: 14px;">
            Full clinical schedule across all medical specialists, booking references, and queue statuses.
        </p>
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="checkin.php" class="btn btn-secondary" style="font-size: 13px;">
            <i class="fa-solid fa-ticket"></i> Front Desk Check-In
        </a>
        <a href="queue.php" class="btn btn-primary" style="font-size: 13px;">
            <i class="fa-solid fa-bullhorn"></i> Calling Desk
        </a>
    </div>
</div>

<!-- Filters Form -->
<div class="card" style="margin-bottom: 24px; padding: 20px;">
    <form method="GET" action="appointments.php" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
        <div style="flex: 1; min-width: 140px;">
            <label class="form-label">
                <i class="fa-solid fa-calendar-days" style="color: var(--primary);"></i> Consultation Date
            </label>
            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($filterDate, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div style="flex: 1; min-width: 180px;">
            <label class="form-label">
                <i class="fa-solid fa-user-doctor" style="color: var(--primary);"></i> Doctor
            </label>
            <select name="doctor_id" class="form-control">
                <option value="0">All Specialists</option>
                <?php foreach ($doctors as $doc): ?>
                    <option value="<?php echo $doc['id']; ?>" <?php echo ($filterDoctor === (int)$doc['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($doc['full_name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($doc['specialty'], ENT_QUOTES, 'UTF-8'); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="flex: 1; min-width: 140px;">
            <label class="form-label">
                <i class="fa-solid fa-sliders" style="color: var(--primary);"></i> Status
            </label>
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="confirmed" <?php echo ($filterStatus === 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                <option value="checked_in" <?php echo ($filterStatus === 'checked_in') ? 'selected' : ''; ?>>Checked In</option>
                <option value="completed" <?php echo ($filterStatus === 'completed') ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo ($filterStatus === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>

        <div style="flex: 1.5; min-width: 180px;">
            <label class="form-label">
                <i class="fa-solid fa-magnifying-glass" style="color: var(--primary);"></i> Search
            </label>
            <input type="text" name="q" class="form-control" placeholder="Booking Ref or Patient Name" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary" style="height: 42px;">
                <i class="fa-solid fa-filter"></i> Filter Roster
            </button>
            <a href="appointments.php" class="btn btn-secondary" style="height: 42px; display: inline-flex; align-items: center;">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Appointments Table -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
        <h2 style="font-size: 16px; margin: 0; color: var(--gray-900); font-weight: 800;">
            Matching Bookings (<?php echo count($appointments); ?> records)
        </h2>
        <span style="font-size: 13px; color: var(--gray-500);">
            Date: <strong><?php echo !empty($filterDate) ? date('M d, Y', strtotime($filterDate)) : 'All Dates'; ?></strong>
        </span>
    </div>

    <?php if (!empty($appointments)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Booking Ref</th>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Room</th>
                        <th>Status</th>
                        <th>Queue Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td>
                                <strong><code><?php echo htmlspecialchars($a['booking_reference'], ENT_QUOTES, 'UTF-8'); ?></code></strong>
                            </td>
                            <td>
                                <strong><?php echo date('h:i A', strtotime($a['start_time'])); ?></strong>
                                <div style="font-size: 11px; color: var(--gray-500);"><?php echo $a['appointment_date']; ?></div>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($a['patient_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <div style="font-size: 12px; color: var(--gray-500);"><?php echo htmlspecialchars($a['patient_phone'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <div><strong><?php echo htmlspecialchars($a['doctor_name'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                <div style="font-size: 11px; color: var(--gray-500);"><?php echo htmlspecialchars($a['doctor_specialty'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <span class="badge badge-neutral">
                                    <i class="fa-solid fa-door-open"></i> <?php echo htmlspecialchars($a['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($a['status'] === 'confirmed'): ?>
                                    <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Confirmed</span>
                                <?php elseif ($a['status'] === 'checked_in'): ?>
                                    <span class="badge badge-primary"><i class="fa-solid fa-ticket"></i> Checked In</span>
                                <?php elseif ($a['status'] === 'completed'): ?>
                                    <span class="badge badge-neutral"><i class="fa-solid fa-check-double"></i> Completed</span>
                                <?php elseif ($a['status'] === 'cancelled'): ?>
                                    <span class="badge badge-danger"><i class="fa-solid fa-ban"></i> Cancelled</span>
                                <?php else: ?>
                                    <span class="badge badge-warning"><i class="fa-solid fa-clock"></i> <?php echo ucfirst($a['status']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($a['queue_number'])): ?>
                                    <span class="badge badge-primary" style="font-weight: 800;">
                                        <i class="fa-solid fa-ticket"></i> #<?php echo htmlspecialchars($a['queue_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: var(--gray-400); font-style: italic;">Not issued</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p style="text-align: center; color: var(--gray-500); padding: 36px 0; margin: 0; font-size: 14px;">
            <i class="fa-solid fa-magnifying-glass" style="margin-right: 6px;"></i> No appointments found matching the current search criteria.
        </p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
