<?php
/**
 * =============================================================================
 * CityCare Hospital - Administrator System Command Center
 * Modern, Icon-driven, High-Performance, Mobile-Responsive
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Role Guard: Administrator only
requireLogin(['admin']);

$user = currentUser();
$pdo = getDBConnection();

// 1. User Counts by Role
$userCountStmt = $pdo->query("
    SELECT role, COUNT(*) AS total 
    FROM users 
    GROUP BY role
");
$userCounts = [];
while ($row = $userCountStmt->fetch()) {
    $userCounts[$row['role']] = (int)$row['total'];
}

// 2. Doctor and Schedule Counts
$docCount = (int)$pdo->query("SELECT COUNT(*) FROM doctors WHERE active_status = 1")->fetchColumn();
$schedCount = (int)$pdo->query("SELECT COUNT(*) FROM doctor_schedules WHERE active_status = 1")->fetchColumn();

// 3. Appointment Counts
$totalAppointments = (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$upcomingAppointments = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date >= CURDATE() AND status IN ('pending', 'confirmed')")->fetchColumn();

// 4. Clinic Settings
$clinic = $pdo->query("SELECT * FROM clinic_settings LIMIT 1")->fetch();

// 5. Recent Appointments (Last 5)
$recentAppsStmt = $pdo->query("
    SELECT a.id, a.booking_reference, a.appointment_date, a.start_time, a.status,
           u.full_name AS patient_name, u.email AS patient_email,
           d.full_name AS doctor_name, d.specialty
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    JOIN doctors d ON a.doctor_id = d.id
    ORDER BY a.id DESC
    LIMIT 6
");
$recentAppointments = $recentAppsStmt->fetchAll();

// 6. Recent Audit Logs (Last 8)
$auditStmt = $pdo->query("
    SELECT 
        a.id, 
        a.action, 
        a.entity_type, 
        a.description, 
        a.ip_address, 
        a.created_at,
        u.email AS actor_email,
        u.role AS actor_role
    FROM audit_logs a
    LEFT JOIN users u ON a.actor_user_id = u.id
    ORDER BY a.id DESC
    LIMIT 8
");
$recentLogs = $auditStmt->fetchAll();

$currentHour = (int)date('H');
if ($currentHour < 12) {
    $timeGreeting = 'Good morning';
} elseif ($currentHour < 17) {
    $timeGreeting = 'Good afternoon';
} else {
    $timeGreeting = 'Good evening';
}

$pageTitle = 'Administrator Command Center';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     ADMINISTRATOR COMMAND CENTER HERO BANNER
     ========================================================================= -->
<div class="dashboard-hero">
    <div class="dashboard-hero-inner">
        <div class="dashboard-hero-user">
            <?php if (!empty($user['avatar_url'])): ?>
                <img src="<?php echo htmlspecialchars($user['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" style="width: 58px; height: 58px; border-radius: 16px; object-fit: cover; border: 2px solid var(--primary-border);">
            <?php else: ?>
                <div class="dashboard-hero-avatar" style="background: linear-gradient(135deg, #be185d 0%, #831843 100%);">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                    <span class="role-tag role-tag-admin">
                        <i class="fa-solid fa-shield-halved"></i> Super Administrator
                    </span>
                    <span class="live-pulse-badge">
                        <span class="status-pulse-dot"></span>
                        Hospital System Active
                    </span>
                </div>
                <h1 class="dashboard-hero-title">
                    <?php echo $timeGreeting; ?>, <?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?>!
                </h1>
                <p class="dashboard-hero-sub">
                    <span><i class="fa-solid fa-hospital" style="color: var(--primary);"></i> <?php echo htmlspecialchars($clinic['clinic_name'] ?? APP_NAME, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>&bull;</span>
                    <span><i class="fa-solid fa-envelope" style="color: var(--primary);"></i> <?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
            </div>
        </div>

        <div class="dashboard-hero-actions">
            <a href="doctors.php" class="btn btn-primary" style="padding: 11px 18px; font-size: 13.5px;">
                <i class="fa-solid fa-user-doctor"></i> Add Doctor &rarr;
            </a>
            <a href="<?php echo APP_BASE_URL; ?>/staff/dashboard.php" class="btn btn-secondary" style="padding: 11px 16px; font-size: 13.5px;" title="Preview Staff Desk">
                <i class="fa-solid fa-user-nurse"></i> Staff View
            </a>
            <a href="<?php echo APP_BASE_URL; ?>/patient/dashboard.php" class="btn btn-secondary" style="padding: 11px 16px; font-size: 13.5px;" title="Preview Patient Portal">
                <i class="fa-solid fa-user"></i> Patient View
            </a>
        </div>
    </div>
</div>

<!-- =========================================================================
     ADMINISTRATION FUNCTIONALITY MENU (Primary Action Cards)
     ========================================================================= -->
<div style="margin-bottom: 26px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
        <h2 style="font-size: 14px; margin: 0; color: var(--gray-500); font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px;">
            Hospital Administration &amp; Operations
        </h2>
    </div>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px;">
        <!-- Card 1: Doctors & Shifts -->
        <div class="card card-hover" style="margin-bottom: 0; padding: 22px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 14px;">
                    <i class="fa-solid fa-user-doctor"></i>
                </div>
                <h3 style="margin: 0 0 6px 0; font-size: 17px; font-weight: 800; color: var(--gray-900);">Doctor &amp; Shift Management</h3>
                <p style="margin: 0 0 16px 0; color: var(--gray-500); font-size: 13px; line-height: 1.5;">
                    Configure <?php echo $docCount; ?> medical specialists, consultation rooms, and weekly schedule shifts.
                </p>
            </div>
            <a href="doctors.php" class="btn btn-primary" style="padding: 10px; font-size: 13px;">
                <i class="fa-solid fa-user-doctor"></i> Manage Doctors &amp; Shifts &rarr;
            </a>
        </div>

        <!-- Card 2: Master Appointment Roster -->
        <div class="card card-hover" style="margin-bottom: 0; padding: 22px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--primary-soft); color: var(--primary-dark); display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 14px;">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>
                <h3 style="margin: 0 0 6px 0; font-size: 17px; font-weight: 800; color: var(--gray-900);">Master Appointment Roster</h3>
                <p style="margin: 0 0 16px 0; color: var(--gray-500); font-size: 13px; line-height: 1.5;">
                    Search, filter, and inspect all patient consultation bookings across all clinical departments.
                </p>
            </div>
            <a href="<?php echo APP_BASE_URL; ?>/staff/appointments.php" class="btn btn-primary" style="padding: 10px; font-size: 13px;">
                <i class="fa-solid fa-clipboard-list"></i> Open Hospital Roster &rarr;
            </a>
        </div>

        <!-- Card 3: Clinic Operating Settings -->
        <div class="card card-hover" style="margin-bottom: 0; padding: 22px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--warning-soft); color: var(--warning); display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 14px;">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <h3 style="margin: 0 0 6px 0; font-size: 17px; font-weight: 800; color: var(--gray-900);">Clinic Operating Settings</h3>
                <p style="margin: 0 0 16px 0; color: var(--gray-500); font-size: 13px; line-height: 1.5;">
                    Adjust clinic hours (<?php echo substr($clinic['opening_time'] ?? '08:00', 0, 5); ?> &ndash; <?php echo substr($clinic['closing_time'] ?? '17:00', 0, 5); ?>), advance windows, and notice policies.
                </p>
            </div>
            <a href="settings.php" class="btn btn-secondary" style="padding: 10px; font-size: 13px;">
                <i class="fa-solid fa-sliders"></i> Edit Clinic Settings &rarr;
            </a>
        </div>

        <!-- Card 4: User Accounts -->
        <div class="card card-hover" style="margin-bottom: 0; padding: 22px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--primary-soft); color: var(--primary-dark); display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 14px;">
                    <i class="fa-solid fa-users"></i>
                </div>
                <h3 style="margin: 0 0 6px 0; font-size: 17px; font-weight: 800; color: var(--gray-900);">User &amp; Patient Accounts</h3>
                <p style="margin: 0 0 16px 0; color: var(--gray-500); font-size: 13px; line-height: 1.5;">
                    Review registered patients, staff accounts, account statuses, and Google OAuth links.
                </p>
            </div>
            <a href="users.php" class="btn btn-secondary" style="padding: 10px; font-size: 13px;">
                <i class="fa-solid fa-users"></i> Manage Users &rarr;
            </a>
        </div>
    </div>
</div>

<!-- =========================================================================
     KEY PERFORMANCE METRICS
     ========================================================================= -->
<div class="stats-grid">
    <div class="stat-card stat-card-primary">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary);">
            <i class="fa-solid fa-users"></i>
        </div>
        <div class="stat-label">Registered Patients</div>
        <div class="stat-value" style="color: var(--primary);"><?php echo $userCounts['patient'] ?? 0; ?></div>
        <div class="stat-desc">Active patient health records</div>
    </div>

    <div class="stat-card stat-card-success">
        <div class="stat-icon-badge" style="background: var(--success-soft); color: var(--success);">
            <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div class="stat-label">Upcoming Appointments</div>
        <div class="stat-value" style="color: var(--success);"><?php echo $upcomingAppointments; ?></div>
        <div class="stat-desc"><?php echo $totalAppointments; ?> total bookings recorded</div>
    </div>

    <div class="stat-card stat-card-teal">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary-dark);">
            <i class="fa-solid fa-user-doctor"></i>
        </div>
        <div class="stat-label">Active Specialists</div>
        <div class="stat-value" style="color: var(--primary-dark);"><?php echo $docCount; ?></div>
        <div class="stat-desc"><?php echo $schedCount; ?> weekly shift slots active</div>
    </div>

    <div class="stat-card stat-card-warning">
        <div class="stat-icon-badge" style="background: var(--warning-soft); color: var(--warning);">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div class="stat-label">Operating Hours</div>
        <div class="stat-value" style="font-size: 20px; color: var(--gray-800);">
            <?php echo substr($clinic['opening_time'] ?? '08:00', 0, 5); ?> &ndash; <?php echo substr($clinic['closing_time'] ?? '17:00', 0, 5); ?>
        </div>
        <div class="stat-desc">Advance limit: <?php echo $clinic['max_advance_booking_days'] ?? 30; ?> days</div>
    </div>
</div>

<!-- =========================================================================
     RECENT PATIENT BOOKINGS
     ========================================================================= -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title" style="font-size: 17px;">
            <i class="fa-solid fa-clock-rotate-left"></i> Recent Patient Bookings
        </h2>
        <a href="<?php echo APP_BASE_URL; ?>/staff/appointments.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-list"></i> View All in Master Roster &rarr;
        </a>
    </div>

    <?php if (!empty($recentAppointments)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Booking Ref</th>
                        <th>Patient</th>
                        <th>Specialist</th>
                        <th>Date &amp; Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentAppointments as $app): ?>
                        <tr>
                            <td><strong><code><?php echo htmlspecialchars($app['booking_reference'], ENT_QUOTES, 'UTF-8'); ?></code></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($app['patient_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <div style="font-size: 11px; color: var(--gray-500);"><?php echo htmlspecialchars($app['patient_email'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <div><strong><?php echo htmlspecialchars($app['doctor_name'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                <div style="font-size: 11px; color: var(--gray-500);"><?php echo htmlspecialchars($app['specialty'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td>
                                <div><?php echo date('M d, Y', strtotime($app['appointment_date'])); ?></div>
                                <div style="font-size: 12px; color: var(--gray-700);"><?php echo date('h:i A', strtotime($app['start_time'])); ?></div>
                            </td>
                            <td>
                                <?php if ($app['status'] === 'confirmed'): ?>
                                    <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Confirmed</span>
                                <?php elseif ($app['status'] === 'checked_in'): ?>
                                    <span class="badge badge-primary"><i class="fa-solid fa-ticket"></i> Checked In</span>
                                <?php elseif ($app['status'] === 'completed'): ?>
                                    <span class="badge badge-neutral"><i class="fa-solid fa-check-double"></i> Completed</span>
                                <?php elseif ($app['status'] === 'cancelled'): ?>
                                    <span class="badge badge-danger"><i class="fa-solid fa-ban"></i> Cancelled</span>
                                <?php else: ?>
                                    <span class="badge badge-warning"><?php echo ucfirst($app['status']); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p style="text-align: center; color: var(--gray-500); padding: 20px; margin: 0;">No appointments recorded yet.</p>
    <?php endif; ?>
</div>

<!-- =========================================================================
     REAL-TIME SECURITY & SYSTEM AUDIT TRAIL
     ========================================================================= -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title" style="font-size: 17px;">
            <i class="fa-solid fa-shield-halved"></i> Real-Time System Audit Trail
        </h2>
        <span class="badge badge-neutral">Latest Security Events</span>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Action</th>
                    <th>Actor</th>
                    <th>Description</th>
                    <th>Client IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($recentLogs)): ?>
                    <?php foreach ($recentLogs as $log): ?>
                        <tr>
                            <td style="font-size: 13px; color: var(--gray-500); white-space: nowrap;">
                                <?php echo htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td>
                                <code><?php echo htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8'); ?></code>
                            </td>
                            <td>
                                <?php if (!empty($log['actor_email'])): ?>
                                    <strong><?php echo htmlspecialchars($log['actor_email'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span class="role-tag role-tag-<?php echo htmlspecialchars($log['actor_role'] ?? 'patient', ENT_QUOTES, 'UTF-8'); ?>" style="font-size: 10px; margin-left: 4px;">
                                        <?php echo htmlspecialchars(strtoupper($log['actor_role'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php else: ?>
                                    <em style="color: var(--gray-500);">System / Guest</em>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 13px;">
                                <?php echo htmlspecialchars($log['description'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td>
                                <code style="font-size: 12px;"><?php echo htmlspecialchars($log['ip_address'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></code>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--gray-500); padding: 24px;">
                            No audit log records recorded yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
