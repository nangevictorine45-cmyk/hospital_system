<?php
/**
 * =============================================================================
 * CityCare Hospital - Patient Care Portal Dashboard
 * Modern, Icon-driven, High-Performance, Mobile-Responsive
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Role Guard: Patient & Admin Preview
requireLogin(['patient', 'admin']);

$user = currentUser();
$pdo = getDBConnection();

// Fetch patient's full profile
$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, u.phone, u.google_id, u.auth_provider, u.avatar_url,
           p.date_of_birth, p.gender, p.address, p.emergency_contact_name, p.emergency_contact_phone
    FROM users u
    LEFT JOIN patient_profiles p ON u.id = p.user_id
    WHERE u.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch();

// Fetch upcoming appointments count and next upcoming appointment
$appStmt = $pdo->prepare("
    SELECT a.*, d.full_name AS doctor_name, d.specialty, d.room_number, q.queue_number, q.status AS queue_status
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    LEFT JOIN queue_entries q ON a.id = q.appointment_id
    WHERE a.patient_id = :patient_id
      AND a.appointment_date >= CURDATE()
      AND a.status IN ('pending', 'confirmed', 'checked_in')
    ORDER BY a.appointment_date ASC, a.start_time ASC
");
$appStmt->execute([':patient_id' => $user['id']]);
$upcomingAppointments = $appStmt->fetchAll();
$upcomingCount = count($upcomingAppointments);
$nextAppointment = $upcomingAppointments[0] ?? null;

// Total past appointments
$totalPastStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = :pat_id AND status = 'completed'");
$totalPastStmt->execute([':pat_id' => $user['id']]);
$completedVisitsCount = (int)$totalPastStmt->fetchColumn();

// Check for active unresolved missed appointment notifications
$missedMsgStmt = $pdo->prepare("
    SELECT id, title, created_at 
    FROM patient_messages 
    WHERE patient_id = :pat_id AND message_type = 'missed_appointment' AND is_resolved = 0
    ORDER BY id DESC LIMIT 1
");
$missedMsgStmt->execute([':pat_id' => $user['id']]);
$unresolvedMissedMsg = $missedMsgStmt->fetch();

$currentHour = (int)date('H');
if ($currentHour < 12) {
    $timeGreeting = 'Good morning';
} elseif ($currentHour < 17) {
    $timeGreeting = 'Good afternoon';
} else {
    $timeGreeting = 'Good evening';
}

$pageTitle = 'Patient Care Portal';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($user['role'] === 'admin'): ?>
    <div class="alert alert-info" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 22px;">
        <div>
            <i class="fa-solid fa-shield-halved" style="color: var(--primary); margin-right: 6px;"></i> 
            <strong>Administrator Preview</strong>: You are viewing the Patient Portal with administrative privileges.
        </div>
        <a href="<?php echo APP_BASE_URL; ?>/admin/dashboard.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Return to Admin Command Center
        </a>
    </div>
<?php endif; ?>

<!-- =========================================================================
     PATIENT HERO BANNER
     ========================================================================= -->
<div class="dashboard-hero">
    <div class="dashboard-hero-inner">
        <div class="dashboard-hero-user">
            <?php if (!empty($profile['avatar_url'])): ?>
                <img src="<?php echo htmlspecialchars($profile['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" style="width: 58px; height: 58px; border-radius: 16px; object-fit: cover; border: 2px solid var(--primary-border);">
            <?php else: ?>
                <div class="dashboard-hero-avatar">
                    <?php echo strtoupper(substr($profile['full_name'] ?? $user['full_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                    <span class="role-tag role-tag-patient">
                        <i class="fa-solid fa-hospital-user"></i> Verified Patient
                    </span>
                    <span class="badge badge-success">
                        <i class="fa-solid fa-shield-check"></i> Active Health Record
                    </span>
                </div>
                <h1 class="dashboard-hero-title">
                    <?php echo $timeGreeting; ?>, <?php echo htmlspecialchars($profile['full_name'] ?? $user['full_name'], ENT_QUOTES, 'UTF-8'); ?>!
                </h1>
                <p class="dashboard-hero-sub">
                    <span><i class="fa-solid fa-envelope" style="color: var(--primary);"></i> <?php echo htmlspecialchars($profile['email'] ?? $user['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>&bull;</span>
                    <span><i class="fa-solid fa-phone" style="color: var(--primary);"></i> <?php echo htmlspecialchars($profile['phone'] ?? 'No phone recorded', ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
            </div>
        </div>

        <div class="dashboard-hero-actions">
            <a href="book.php" class="btn btn-primary" style="padding: 11px 18px; font-size: 13.5px;">
                <i class="fa-solid fa-calendar-plus"></i> Book Consultation &rarr;
            </a>
            <a href="appointments.php" class="btn btn-secondary" style="padding: 11px 16px; font-size: 13.5px;">
                <i class="fa-solid fa-clock-rotate-left"></i> My Appointments
            </a>
        </div>
    </div>
</div>

<!-- =========================================================================
     MISSED CONSULTATION ALERT (IF UNRESOLVED)
     ========================================================================= -->
<?php if ($unresolvedMissedMsg): ?>
    <div class="card" style="background: var(--warning-soft); border: 1px solid var(--warning-border); margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div style="font-size: 28px; color: var(--warning);">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px; color: #92400e; font-weight: 800;">
                        Missed Consultation: Rescheduling Options Ready
                    </h3>
                    <p style="margin: 0; font-size: 13px; color: #78350f;">
                        You missed a recent consultation. CityCare's scheduling engine has prepared 3 convenient alternate slots for you.
                    </p>
                </div>
            </div>
            <a href="messages.php" class="btn btn-primary" style="padding: 10px 18px; font-size: 13px;">
                <i class="fa-solid fa-comments"></i> Select New Time &rarr;
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- =========================================================================
     NEXT UPCOMING CONSULTATION SPOTLIGHT (UNIQUE HERO WIDGET)
     ========================================================================= -->
<?php if ($nextAppointment): ?>
    <div class="spotlight-card">
        <div class="spotlight-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="badge badge-success" style="font-size: 12px; padding: 5px 12px;">
                    <i class="fa-solid fa-calendar-check"></i> Next Upcoming Consultation
                </span>
                <?php if ($nextAppointment['status'] === 'checked_in'): ?>
                    <span class="badge badge-primary">
                        <i class="fa-solid fa-ticket"></i> Checked In (Ticket: <?php echo htmlspecialchars($nextAppointment['queue_number'], ENT_QUOTES, 'UTF-8'); ?>)
                    </span>
                <?php else: ?>
                    <span class="badge badge-neutral">
                        <i class="fa-solid fa-clock"></i> Scheduled
                    </span>
                <?php endif; ?>
            </div>
            <div style="font-size: 12.5px; color: var(--gray-500);">
                Arrive 10m before scheduled time
            </div>
        </div>

        <div class="spotlight-grid">
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                    <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;">
                        <i class="fa-solid fa-user-doctor"></i>
                    </div>
                    <div>
                        <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: var(--gray-900);">
                            <?php echo htmlspecialchars($nextAppointment['doctor_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </h2>
                        <div style="font-size: 13px; color: var(--primary); font-weight: 600;">
                            <?php echo htmlspecialchars($nextAppointment['specialty'], ENT_QUOTES, 'UTF-8'); ?> &bull; Room <?php echo htmlspecialchars($nextAppointment['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap; margin-top: 14px;">
                    <div style="background: #ffffff; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 8px 14px;">
                        <div style="font-size: 11px; color: var(--gray-400); text-transform: uppercase; font-weight: 700;">Date &amp; Time</div>
                        <div style="font-size: 14px; font-weight: 800; color: var(--gray-900);">
                            <?php echo date('M d, Y (l)', strtotime($nextAppointment['appointment_date'])); ?> @ <?php echo date('h:i A', strtotime($nextAppointment['start_time'])); ?>
                        </div>
                    </div>

                    <div style="background: #ffffff; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 8px 14px;">
                        <div style="font-size: 11px; color: var(--gray-400); text-transform: uppercase; font-weight: 700;">Booking Reference</div>
                        <div style="font-size: 14px; font-weight: 800; color: var(--primary); font-family: monospace;">
                            <?php echo htmlspecialchars($nextAppointment['booking_reference'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px; align-items: flex-end;">
                <a href="appointments.php" class="btn btn-primary" style="padding: 11px 20px; font-size: 13.5px; width: 100%; max-width: 260px;">
                    <i class="fa-solid fa-ticket"></i> View Consultation Ticket &rarr;
                </a>
                <a href="<?php echo APP_BASE_URL; ?>/queue_display.php" target="_blank" class="btn btn-secondary" style="padding: 10px 16px; font-size: 13px; width: 100%; max-width: 260px;">
                    <i class="fa-solid fa-tv"></i> Live Lobby Waiting Monitor
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- =========================================================================
     HEALTH METRICS & OVERVIEW CARDS
     ========================================================================= -->
<div class="stats-grid">
    <div class="stat-card stat-card-primary">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary);">
            <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div class="stat-label">Upcoming Appointments</div>
        <div class="stat-value" style="color: var(--primary);"><?php echo $upcomingCount; ?></div>
        <div class="stat-desc">Scheduled specialist consultations</div>
    </div>

    <div class="stat-card stat-card-teal">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary-dark);">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div class="stat-label">Next Visit</div>
        <div class="stat-value" style="font-size: 18px; color: var(--gray-900);">
            <?php if ($nextAppointment): ?>
                <?php echo date('M d', strtotime($nextAppointment['appointment_date'])); ?> @ <?php echo date('h:i A', strtotime($nextAppointment['start_time'])); ?>
            <?php else: ?>
                None Scheduled
            <?php endif; ?>
        </div>
        <div class="stat-desc">
            <?php echo $nextAppointment ? htmlspecialchars($nextAppointment['doctor_name'], ENT_QUOTES, 'UTF-8') : 'No pending consultations'; ?>
        </div>
    </div>

    <div class="stat-card stat-card-success">
        <div class="stat-icon-badge" style="background: var(--success-soft); color: var(--success);">
            <i class="fa-solid fa-check-double"></i>
        </div>
        <div class="stat-label">Completed Consultations</div>
        <div class="stat-value" style="color: var(--success);"><?php echo $completedVisitsCount; ?></div>
        <div class="stat-desc">Past doctor appointments attended</div>
    </div>

    <div class="stat-card stat-card-warning">
        <div class="stat-icon-badge" style="background: var(--warning-soft); color: var(--warning);">
            <i class="fa-solid fa-phone"></i>
        </div>
        <div class="stat-label">Registered Contact</div>
        <div class="stat-value" style="font-size: 16px; color: var(--gray-800);">
            <?php echo htmlspecialchars($profile['phone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <div class="stat-desc">Used for SMS queue &amp; check-in alerts</div>
    </div>
</div>

<!-- =========================================================================
     TWO-COLUMN SECTION: PATIENT SERVICES & HEALTHCARE PROFILE
     ========================================================================= -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
    <!-- Quick Actions Card -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title" style="font-size: 17px;">
                <i class="fa-solid fa-table-cells-large"></i> Patient Care Services
            </h2>
        </div>
        <p style="color: var(--gray-500); font-size: 14px; margin-top: 0;">
            Book consultations, monitor arrival queue status, or review past clinical visits.
        </p>

        <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 16px;">
            <a href="book.php" class="btn btn-primary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(255, 255, 255, 0.2); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-calendar-plus"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px;">Book Doctor Consultation</strong>
                    <div style="font-size: 11.5px; opacity: 0.9; font-weight: normal;">Browse specialists and reserve an exact 20-minute slot</div>
                </div>
            </a>

            <a href="appointments.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px; color: var(--gray-900);">My Appointments &amp; References</strong>
                    <div style="font-size: 11.5px; color: var(--gray-500); font-weight: normal;">View booking references, arrival tickets, or cancel</div>
                </div>
            </a>

            <a href="messages.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--warning-soft); color: var(--warning); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-comments"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px; color: var(--gray-900);">Messages &amp; Reschedule Notifications</strong>
                    <div style="font-size: 11.5px; color: var(--gray-500); font-weight: normal;">Notifications, schedule alerts, and 1-click missed visit options</div>
                </div>
            </a>

            <a href="<?php echo APP_BASE_URL; ?>/doctors.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--primary-soft); color: var(--primary-dark); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-user-doctor"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px; color: var(--gray-900);">Medical Faculty Directory</strong>
                    <div style="font-size: 11.5px; color: var(--gray-500); font-weight: normal;">Inspect specialist qualifications, specialties, and weekly shifts</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Patient Medical Card Summary -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title" style="font-size: 17px;">
                <i class="fa-solid fa-id-card"></i> Healthcare Profile
            </h2>
        </div>
        <table class="table">
            <tbody>
                <tr>
                    <td style="width: 140px; font-weight: 600; color: var(--gray-500);">Full Name</td>
                    <td><strong><?php echo htmlspecialchars($profile['full_name'] ?? $user['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500);">Email</td>
                    <td><?php echo htmlspecialchars($profile['email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500);">Authentication</td>
                    <td>
                        <?php if (!empty($profile['google_id'])): ?>
                            <span class="badge" style="background: #e0fafb; color: #0ecad4; font-weight: 600;">
                                <i class="fa-brands fa-google"></i> Google Connected
                            </span>
                        <?php else: ?>
                            <span class="badge badge-neutral">
                                <i class="fa-solid fa-lock"></i> Standard Password
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500);">Date of Birth</td>
                    <td><?php echo htmlspecialchars($profile['date_of_birth'] ?? 'Not specified', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500);">Gender</td>
                    <td><?php echo htmlspecialchars(ucfirst($profile['gender'] ?? 'Not specified'), ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500);">Residential Address</td>
                    <td><?php echo htmlspecialchars($profile['address'] ?? 'Not specified', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: var(--gray-500);">Emergency Contact</td>
                    <td>
                        <?php if (!empty($profile['emergency_contact_name'])): ?>
                            <strong><?php echo htmlspecialchars($profile['emergency_contact_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php if (!empty($profile['emergency_contact_phone'])): ?>
                                <div style="margin-top: 3px;">
                                    <a href="tel:<?php echo htmlspecialchars($profile['emergency_contact_phone'], ENT_QUOTES, 'UTF-8'); ?>" style="color: var(--primary); font-size: 13px; text-decoration: none;">
                                        <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($profile['emergency_contact_phone'], ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <em style="color: var(--gray-400);">None registered</em>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
