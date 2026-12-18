<?php
/**
 * =============================================================================
 * CityCare Hospital - Administrator Doctor & Schedule Management
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking.php';

// Role Guard: Administrator only
requireLogin(['admin']);

$user = currentUser();
$pdo = getDBConnection();
$errorMessage = '';
$successMessage = '';

// Handle Actions (Add Doctor, Toggle Active, Add Shift)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $errorMessage = 'Security validation failed (Invalid CSRF token).';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add_doctor') {
            $fullName    = trim((string)($_POST['full_name'] ?? ''));
            $specialty   = trim((string)($_POST['specialty'] ?? ''));
            $email       = trim((string)($_POST['email'] ?? ''));
            $phone       = trim((string)($_POST['phone'] ?? ''));
            $roomNumber  = trim((string)($_POST['room_number'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));

            if (empty($fullName) || empty($specialty) || empty($email) || empty($roomNumber)) {
                $errorMessage = 'Full name, specialty, email, and consultation room are required.';
            } else {
                try {
                    $insertStmt = $pdo->prepare("
                        INSERT INTO doctors (full_name, specialty, email, phone, room_number, description, active_status)
                        VALUES (:name, :spec, :email, :phone, :room, :desc, 1)
                    ");
                    $insertStmt->execute([
                        ':name'  => $fullName,
                        ':spec'  => $specialty,
                        ':email' => $email,
                        ':phone' => $phone,
                        ':room'  => $roomNumber,
                        ':desc'  => $description
                    ]);
                    setFlash('success', "Doctor {$fullName} successfully added to hospital directory.");
                    header('Location: doctors.php');
                    exit;
                } catch (PDOException $e) {
                    $errorMessage = 'Database error: ' . $e->getMessage();
                }
            }
        }

        if ($action === 'toggle_status') {
            $doctorId = (int)($_POST['doctor_id'] ?? 0);
            $newStatus = (int)($_POST['new_status'] ?? 0);

            $pdo->prepare("UPDATE doctors SET active_status = :status WHERE id = :id")
                ->execute([':status' => $newStatus, ':id' => $doctorId]);

            setFlash('info', 'Doctor status updated.');
            header('Location: doctors.php');
            exit;
        }
    }
}

// Fetch all doctors
$stmt = $pdo->query("SELECT * FROM doctors ORDER BY id ASC");
$allDoctors = $stmt->fetchAll();

$pageTitle = 'Doctor Directory & Shifts';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card-header">
    <div>
        <h1 class="card-title">
            <i class="fa-solid fa-user-doctor"></i> Doctor &amp; Specialty Faculty Management
        </h1>
        <p style="margin: 4px 0 0 0; color: var(--gray-500); font-size: 14px;">
            Manage medical faculty, consultation rooms, and availability status.
        </p>
    </div>
    <a href="dashboard.php" class="btn btn-secondary" style="font-size: 13px;">
        <i class="fa-solid fa-arrow-left"></i> Return to Admin Dashboard
    </a>
</div>

<?php if (!empty($errorMessage)): ?>
    <div class="alert alert-danger">
        <span class="alert-icon"><i class="fa-solid fa-circle-xmark"></i></span>
        <div><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
<?php endif; ?>

<!-- Doctors Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title" style="font-size: 17px;">
            <i class="fa-solid fa-list-check"></i> Medical Specialists Directory (<?php echo count($allDoctors); ?>)
        </h2>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Doctor Name</th>
                    <th>Specialty</th>
                    <th>Room</th>
                    <th>Contact</th>
                    <th>Weekly Shifts</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allDoctors as $doc): ?>
                    <?php $shifts = getDoctorWeeklySchedules((int)$doc['id']); ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($doc['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        </td>
                        <td>
                            <span class="badge badge-primary">
                                <i class="fa-solid fa-stethoscope"></i> <?php echo htmlspecialchars($doc['specialty'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-neutral">
                                <i class="fa-solid fa-door-open"></i> <?php echo htmlspecialchars($doc['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td style="font-size: 12px; color: var(--gray-600);">
                            <div><i class="fa-solid fa-envelope" style="font-size: 11px;"></i> <?php echo htmlspecialchars($doc['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div><i class="fa-solid fa-phone" style="font-size: 11px;"></i> <?php echo htmlspecialchars($doc['phone'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </td>
                        <td style="font-size: 12px;">
                            <span class="badge badge-neutral">
                                <i class="fa-solid fa-clock"></i> <?php echo count($shifts); ?> shifts
                            </span>
                        </td>
                        <td>
                            <?php if ((int)$doc['active_status'] === 1): ?>
                                <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Active</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><i class="fa-solid fa-circle-xmark"></i> Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="doctors.php" style="display: inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="doctor_id" value="<?php echo $doc['id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo (int)$doc['active_status'] === 1 ? '0' : '1'; ?>">
                                <button type="submit" class="btn btn-secondary btn-sm">
                                    <?php if ((int)$doc['active_status'] === 1): ?>
                                        <i class="fa-solid fa-toggle-on" style="color: var(--success);"></i> Deactivate
                                    <?php else: ?>
                                        <i class="fa-solid fa-toggle-off" style="color: var(--gray-400);"></i> Activate
                                    <?php endif; ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add New Specialist Form -->
<div class="card" style="max-width: 760px;">
    <div class="card-header">
        <h2 class="card-title" style="font-size: 17px;">
            <i class="fa-solid fa-user-plus"></i> Add New Medical Specialist
        </h2>
    </div>
    <form method="POST" action="doctors.php">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="add_doctor">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-user" style="color: var(--primary);"></i> Full Name *
                </label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g. Dr. Arthur Wright" required>
            </div>
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-stethoscope" style="color: var(--primary);"></i> Specialty *
                </label>
                <input type="text" name="specialty" class="form-control" placeholder="e.g. Dermatology / Neurology" required>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-envelope" style="color: var(--primary);"></i> Email Address *
                </label>
                <input type="email" name="email" class="form-control" placeholder="e.g. a.wright@citycare.local" required>
            </div>
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-phone" style="color: var(--primary);"></i> Phone Number
                </label>
                <input type="text" name="phone" class="form-control" placeholder="e.g. +1 (555) 301-0004">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">
                <i class="fa-solid fa-door-open" style="color: var(--primary);"></i> Consultation Room Number *
            </label>
            <input type="text" name="room_number" class="form-control" placeholder="e.g. Room 301" required>
        </div>

        <div class="form-group">
            <label class="form-label">
                <i class="fa-solid fa-notes-medical" style="color: var(--primary);"></i> Professional Bio / Description
            </label>
            <textarea name="description" rows="2" class="form-control" placeholder="Board-certified specialist with expertise in..."></textarea>
        </div>

        <button type="submit" class="btn btn-primary" style="padding: 11px 22px;">
            <i class="fa-solid fa-user-plus"></i> Add Doctor to Directory
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
