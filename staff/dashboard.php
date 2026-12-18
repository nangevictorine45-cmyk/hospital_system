<?php
/**
 * =============================================================================
 * CityCare Hospital - Staff Clinical Operations Command Center
 * Modern, Icon-driven, High-Performance, Mobile-Responsive
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Role Guard: Staff & Admin only
requireLogin(['staff', 'admin']);

$user = currentUser();
$pdo = getDBConnection();

$todayDate = date('Y-m-d');
$todayDay = date('l'); // 'Monday', 'Tuesday', etc.
$currentHour = (int)date('H');
if ($currentHour < 12) {
    $timeGreeting = 'Good morning';
} elseif ($currentHour < 17) {
    $timeGreeting = 'Good afternoon';
} else {
    $timeGreeting = 'Good evening';
}

// 1. Doctors scheduled today & their live room state
$docStmt = $pdo->prepare("
    SELECT DISTINCT d.id, d.full_name, d.specialty, d.room_number, s.start_time, s.end_time
    FROM doctors d
    INNER JOIN doctor_schedules s ON d.id = s.doctor_id
    WHERE s.day_of_week = :day_name
      AND s.active_status = 1
      AND d.active_status = 1
    ORDER BY s.start_time ASC
");
$docStmt->execute([':day_name' => $todayDay]);
$scheduledDoctors = $docStmt->fetchAll();

// Augment each doctor with live room queue data
$roomsData = [];
foreach ($scheduledDoctors as $doc) {
    $docId = (int)$doc['id'];

    // In-service patient in this room
    $servingStmt = $pdo->prepare("
        SELECT q.queue_number, q.called_at, u.full_name AS patient_name, a.booking_reference
        FROM queue_entries q
        JOIN appointments a ON q.appointment_id = a.id
        JOIN users u ON a.patient_id = u.id
        WHERE a.doctor_id = :doc_id
          AND q.queue_date = :qdate
          AND q.status = 'in_service'
        ORDER BY q.called_at DESC
        LIMIT 1
    ");
    $servingStmt->execute([':doc_id' => $docId, ':qdate' => $todayDate]);
    $nowServing = $servingStmt->fetch();

    // Waiting count for this doctor
    $waitStmt = $pdo->prepare("
        SELECT COUNT(*) AS total_waiting
        FROM queue_entries q
        JOIN appointments a ON q.appointment_id = a.id
        WHERE a.doctor_id = :doc_id
          AND q.queue_date = :qdate
          AND q.status = 'waiting'
    ");
    $waitStmt->execute([':doc_id' => $docId, ':qdate' => $todayDate]);
    $waitingCount = (int)$waitStmt->fetchColumn();

    // Completed count for this doctor today
    $compStmt = $pdo->prepare("
        SELECT COUNT(*) AS total_completed
        FROM queue_entries q
        JOIN appointments a ON q.appointment_id = a.id
        WHERE a.doctor_id = :doc_id
          AND q.queue_date = :qdate
          AND q.status = 'completed'
    ");
    $compStmt->execute([':doc_id' => $docId, ':qdate' => $todayDate]);
    $completedCount = (int)$compStmt->fetchColumn();

    $roomsData[] = [
        'doctor'          => $doc,
        'now_serving'     => $nowServing,
        'waiting_count'   => $waitingCount,
        'completed_count' => $completedCount,
    ];
}

// 2. Count today's total appointments & arrival metrics
$appCountStmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_today,
        SUM(CASE WHEN status = 'checked_in' THEN 1 ELSE 0 END) AS checked_in_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
        SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) AS no_show_count
    FROM appointments 
    WHERE appointment_date = :today
");
$appCountStmt->execute([':today' => $todayDate]);
$appStats = $appCountStmt->fetch();

$todayAppCount = (int)($appStats['total_today'] ?? 0);
$totalCompleted = (int)($appStats['completed_count'] ?? 0);

// 3. Queue status metrics
$queueCountStmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_queue,
        SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) AS waiting_count,
        SUM(CASE WHEN status = 'in_service' THEN 1 ELSE 0 END) AS in_service_count
    FROM queue_entries 
    WHERE queue_date = :today
");
$queueCountStmt->execute([':today' => $todayDate]);
$queueStats = $queueCountStmt->fetch();

$totalWaiting = (int)($queueStats['waiting_count'] ?? 0);
$totalInService = (int)($queueStats['in_service_count'] ?? 0);

// 4. Live Waiting Patients Feed (Next 6 patients waiting in lobby)
$waitingListStmt = $pdo->prepare("
    SELECT q.id, q.queue_number, q.checked_in_at, TIMESTAMPDIFF(MINUTE, q.checked_in_at, NOW()) AS wait_minutes,
           a.booking_reference, a.start_time,
           u.full_name AS patient_name, u.phone AS patient_phone,
           d.id AS doctor_id, d.full_name AS doctor_name, d.room_number, d.specialty
    FROM queue_entries q
    JOIN appointments a ON q.appointment_id = a.id
    JOIN users u ON a.patient_id = u.id
    JOIN doctors d ON a.doctor_id = d.id
    WHERE q.queue_date = :today
      AND q.status = 'waiting'
    ORDER BY a.start_time ASC, q.checked_in_at ASC
    LIMIT 6
");
$waitingListStmt->execute([':today' => $todayDate]);
$waitingPatients = $waitingListStmt->fetchAll();

$pageTitle = 'Staff Clinical Operations Command Center';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- =========================================================================
     HERO COCKPIT BANNER
     ========================================================================= -->
<div class="dashboard-hero">
    <div class="dashboard-hero-inner">
        <div class="dashboard-hero-user">
            <?php if (!empty($user['avatar_url'])): ?>
                <img src="<?php echo htmlspecialchars($user['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" style="width: 58px; height: 58px; border-radius: 16px; object-fit: cover; border: 2px solid var(--primary-border);">
            <?php else: ?>
                <div class="dashboard-hero-avatar">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                    <span class="role-tag role-tag-staff">
                        <i class="fa-solid fa-user-nurse"></i> Clinical Front Desk
                    </span>
                    <span class="live-pulse-badge">
                        <span class="status-pulse-dot"></span>
                        Live Queue Engine Active
                    </span>
                </div>
                <h1 class="dashboard-hero-title">
                    <?php echo $timeGreeting; ?>, <?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?>!
                </h1>
                <p class="dashboard-hero-sub">
                    <span><i class="fa-solid fa-calendar-day" style="color: var(--primary);"></i> <?php echo $todayDay; ?>, <?php echo date('F d, Y'); ?></span>
                    <span>&bull;</span>
                    <span><i class="fa-solid fa-hospital" style="color: var(--primary);"></i> Outpatient Department</span>
                </p>
            </div>
        </div>

        <div class="dashboard-hero-actions">
            <a href="checkin.php" class="btn btn-primary" style="padding: 11px 18px; font-size: 13.5px;">
                <i class="fa-solid fa-ticket"></i> Check In Patient &rarr;
            </a>
            <a href="queue.php" class="btn btn-secondary" style="padding: 11px 16px; font-size: 13.5px;">
                <i class="fa-solid fa-bullhorn"></i> Calling Desk
            </a>
            <a href="<?php echo APP_BASE_URL; ?>/queue_display.php" target="_blank" class="btn btn-secondary" style="padding: 11px 16px; font-size: 13.5px;" title="Open Lobby TV Display">
                <i class="fa-solid fa-tv"></i> Lobby Display
            </a>
        </div>
    </div>
</div>

<!-- =========================================================================
     OPERATIONAL KPI METRICS
     ========================================================================= -->
<div class="stats-grid">
    <div class="stat-card stat-card-warning">
        <div class="stat-icon-badge" style="background: var(--warning-soft); color: var(--warning);">
            <i class="fa-solid fa-users"></i>
        </div>
        <div class="stat-label">Waiting in Queue</div>
        <div class="stat-value" style="color: var(--warning);"><?php echo $totalWaiting; ?></div>
        <div class="stat-desc">Checked-in &amp; awaiting room call</div>
    </div>

    <div class="stat-card stat-card-primary">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary);">
            <i class="fa-solid fa-stethoscope"></i>
        </div>
        <div class="stat-label">In Consultation</div>
        <div class="stat-value" style="color: var(--primary);"><?php echo $totalInService; ?></div>
        <div class="stat-desc">Active in specialist consultation rooms</div>
    </div>

    <div class="stat-card stat-card-success">
        <div class="stat-icon-badge" style="background: var(--success-soft); color: var(--success);">
            <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div class="stat-label">Today's Bookings</div>
        <div class="stat-value" style="color: var(--success);"><?php echo $todayAppCount; ?></div>
        <div class="stat-desc"><?php echo $totalCompleted; ?> consultations completed today</div>
    </div>

    <div class="stat-card stat-card-teal">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary-dark);">
            <i class="fa-solid fa-user-doctor"></i>
        </div>
        <div class="stat-label">Specialists on Duty</div>
        <div class="stat-value" style="color: var(--primary-dark);"><?php echo count($scheduledDoctors); ?></div>
        <div class="stat-desc">Consultation rooms open today</div>
    </div>
</div>

<!-- =========================================================================
     LIVE CONSULTATION ROOMS MONITOR (Real-Time Cockpit Widget)
     ========================================================================= -->
<div style="margin-bottom: 28px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
        <div>
            <h2 style="margin: 0; font-size: 19px; font-weight: 800; color: var(--gray-900); display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-door-open" style="color: var(--primary);"></i> Live Consultation Rooms &bull; Today's Shifts
            </h2>
            <p style="margin: 3px 0 0 0; color: var(--gray-500); font-size: 13.5px;">
                Real-time occupancy status and queue depth across all hospital outpatient rooms.
            </p>
        </div>
        <a href="queue.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-bullhorn"></i> Master Queue Calling Desk &rarr;
        </a>
    </div>

    <?php if (!empty($roomsData)): ?>
        <div class="room-live-grid">
            <?php foreach ($roomsData as $r): ?>
                <?php 
                $doc = $r['doctor'];
                $serving = $r['now_serving'];
                $waiting = $r['waiting_count'];
                $isOccupied = !empty($serving);
                $cardClass = $isOccupied ? 'is-busy' : ($waiting > 0 ? 'is-waiting' : 'is-free');
                ?>
                <div class="room-live-card <?php echo $cardClass; ?>">
                    <div>
                        <div class="room-live-header">
                            <div>
                                <span class="room-badge-pill">
                                    <i class="fa-solid fa-door-closed"></i> <?php echo htmlspecialchars($doc['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <h3 style="margin: 8px 0 2px 0; font-size: 16px; font-weight: 800; color: var(--gray-900);">
                                    <?php echo htmlspecialchars($doc['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <div style="font-size: 12.5px; color: var(--gray-500);">
                                    <?php echo htmlspecialchars($doc['specialty'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <?php if ($isOccupied): ?>
                                    <span class="badge badge-primary">
                                        <i class="fa-solid fa-user-doctor"></i> In Service
                                    </span>
                                <?php elseif ($waiting > 0): ?>
                                    <span class="badge badge-warning">
                                        <i class="fa-solid fa-hourglass-half"></i> Patient Waiting
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-success">
                                        <i class="fa-solid fa-circle-check"></i> Available
                                    </span>
                                <?php endif; ?>
                                <div style="font-size: 11px; color: var(--gray-400); margin-top: 4px;">
                                    <i class="fa-solid fa-clock"></i> <?php echo substr($doc['start_time'], 0, 5); ?>&ndash;<?php echo substr($doc['end_time'], 0, 5); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Current Occupancy Detail -->
                        <div style="background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 12px; margin-bottom: 14px;">
                            <div style="font-size: 11px; font-weight: 700; color: var(--gray-400); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                                Current Room Activity:
                            </div>
                            <?php if ($isOccupied): ?>
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span class="badge badge-primary" style="font-size: 13px; font-weight: 800; padding: 4px 10px;">
                                            <i class="fa-solid fa-ticket"></i> <?php echo htmlspecialchars($serving['queue_number'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                        <span style="font-size: 13.5px; font-weight: 700; color: var(--gray-800);">
                                            <?php echo htmlspecialchars($serving['patient_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </div>
                                    <span style="font-size: 11px; color: var(--gray-500);">
                                        Called: <?php echo date('h:i A', strtotime($serving['called_at'])); ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div style="font-size: 13px; color: var(--gray-500); display: flex; align-items: center; gap: 6px;">
                                    <i class="fa-solid fa-circle-info" style="color: var(--primary);"></i>
                                    <span>Ready for next consultation</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Queue Status Pills -->
                        <div style="display: flex; gap: 10px; margin-bottom: 16px;">
                            <div style="flex: 1; background: var(--gray-100); border-radius: var(--radius-xs); padding: 8px 12px; text-align: center;">
                                <div style="font-size: 11px; color: var(--gray-500); font-weight: 700; text-transform: uppercase;">In Line</div>
                                <div style="font-size: 18px; font-weight: 800; color: <?php echo $waiting > 0 ? 'var(--warning-dark)' : 'var(--gray-700)'; ?>;">
                                    <?php echo $waiting; ?>
                                </div>
                            </div>
                            <div style="flex: 1; background: var(--gray-100); border-radius: var(--radius-xs); padding: 8px 12px; text-align: center;">
                                <div style="font-size: 11px; color: var(--gray-500); font-weight: 700; text-transform: uppercase;">Completed</div>
                                <div style="font-size: 18px; font-weight: 800; color: var(--success);">
                                    <?php echo $r['completed_count']; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="queue.php?doctor_id=<?php echo $doc['id']; ?>" class="btn btn-secondary btn-block" style="padding: 9px; font-size: 13px;">
                        <i class="fa-solid fa-bullhorn"></i> Open Room Calling Desk &rarr;
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 36px 20px;">
            <div style="font-size: 32px; color: var(--gray-400); margin-bottom: 10px;">
                <i class="fa-solid fa-calendar-xmark"></i>
            </div>
            <h3 style="margin: 0 0 6px 0; color: var(--gray-800); font-size: 17px;">No Doctors Scheduled Today (<?php echo $todayDay; ?>)</h3>
            <p style="color: var(--gray-500); font-size: 13.5px; margin: 0 0 16px 0;">
                No weekly shift patterns are active for this day. You can view or adjust doctor schedules in Doctor Directory.
            </p>
            <a href="<?php echo APP_BASE_URL; ?>/doctors.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-calendar-days"></i> View All Weekly Shift Schedules
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- =========================================================================
     TWO-COLUMN WORKFLOW SECTION: WAITING PATIENTS & QUICK OPERATIONS
     ========================================================================= -->
<div style="display: grid; grid-template-columns: 1.4fr 0.9fr; gap: 24px; margin-bottom: 24px;">
    <!-- Column 1: Live Waiting Lobby Feed -->
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header">
            <div>
                <h2 class="card-title" style="font-size: 17px;">
                    <i class="fa-solid fa-users-viewfinder"></i> Live Waiting Room Lobby (<?php echo count($waitingPatients); ?>)
                </h2>
                <div style="font-size: 12.5px; color: var(--gray-500); margin-top: 2px;">
                    Patients checked-in and holding ticket slips in the waiting area
                </div>
            </div>
            <a href="queue.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-bullhorn"></i> Call Next
            </a>
        </div>

        <?php if (!empty($waitingPatients)): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Patient Name</th>
                            <th>Doctor &amp; Room</th>
                            <th>Wait Time</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($waitingPatients as $p): ?>
                            <tr>
                                <td>
                                    <span class="badge badge-primary" style="font-size: 13px; font-weight: 800; padding: 4px 9px;">
                                        <?php echo htmlspecialchars($p['queue_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <div style="font-size: 11px; color: var(--gray-400); margin-top: 2px;">
                                        <code><?php echo htmlspecialchars($p['booking_reference'], ENT_QUOTES, 'UTF-8'); ?></code>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($p['patient_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <div style="font-size: 11.5px; color: var(--gray-500);">
                                        <i class="fa-solid fa-phone" style="font-size: 10px;"></i> <?php echo htmlspecialchars($p['patient_phone'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </td>
                                <td>
                                    <div><strong><?php echo htmlspecialchars($p['doctor_name'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                    <div style="font-size: 11.5px; color: var(--gray-500);">
                                        <i class="fa-solid fa-door-closed" style="font-size: 10px;"></i> <?php echo htmlspecialchars($p['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-warning" style="font-size: 11px;">
                                        <i class="fa-solid fa-clock"></i> <?php echo (int)$p['wait_minutes']; ?>m
                                    </span>
                                </td>
                                <td>
                                    <a href="queue.php?doctor_id=<?php echo $p['doctor_id']; ?>" class="btn btn-primary btn-sm" style="padding: 5px 10px; font-size: 12px;" title="Call Patient to Room">
                                        <i class="fa-solid fa-bullhorn"></i> Call
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 36px 16px; color: var(--gray-500);">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--gray-100); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto; font-size: 20px; color: var(--gray-400);">
                    <i class="fa-solid fa-mug-hot"></i>
                </div>
                <h4 style="margin: 0 0 4px 0; color: var(--gray-800); font-size: 15px;">Waiting Room is Clear</h4>
                <p style="margin: 0 0 16px 0; font-size: 13px;">No patients are currently waiting in the lobby queue.</p>
                <a href="checkin.php" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-ticket"></i> Check In Arriving Patient
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Column 2: Front Desk Operations Launcher -->
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header">
            <h2 class="card-title" style="font-size: 17px;">
                <i class="fa-solid fa-toolbox"></i> Front Desk Operations
            </h2>
        </div>
        <p style="color: var(--gray-500); font-size: 13.5px; margin-top: 0;">
            Primary tools and clinical workflow launchers for receptionists.
        </p>

        <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 14px;">
            <a href="checkin.php" class="btn btn-primary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(255, 255, 255, 0.2); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-ticket"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px;">Patient Check-In Terminal</strong>
                    <div style="font-size: 11.5px; opacity: 0.9; font-weight: normal;">Lookup reference, verify arrived patient, print ticket</div>
                </div>
            </a>

            <a href="queue.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px; color: var(--gray-900);">Queue Calling Desk</strong>
                    <div style="font-size: 11.5px; color: var(--gray-500); font-weight: normal;">Advance queue, notify consultation room, mark finished</div>
                </div>
            </a>

            <a href="appointments.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--primary-soft); color: var(--primary-dark); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px; color: var(--gray-900);">Master Appointment Roster</strong>
                    <div style="font-size: 11.5px; color: var(--gray-500); font-weight: normal;">Search all bookings across all clinical specialties</div>
                </div>
            </a>

            <a href="missed_appointments.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--warning-soft); color: var(--warning); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px; color: var(--gray-900);">Missed Visit Recovery</strong>
                    <div style="font-size: 11.5px; color: var(--gray-500); font-weight: normal;">Auto-detect no-shows &amp; dispatch reschedule options</div>
                </div>
            </a>

            <a href="<?php echo APP_BASE_URL; ?>/queue_display.php" target="_blank" class="btn btn-secondary" style="justify-content: flex-start; padding: 12px 16px; border-radius: var(--radius-md);">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--primary-soft); color: var(--primary-dark); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-right: 12px; flex-shrink: 0;">
                    <i class="fa-solid fa-tv"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="display: block; font-size: 14px; color: var(--gray-900);">Overhead Lobby TV Screen</strong>
                    <div style="font-size: 11.5px; color: var(--gray-500); font-weight: normal;">High-contrast monitor mode with audio chime alerts</div>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
@media (max-width: 992px) {
    div[style*="grid-template-columns: 1.4fr 0.9fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
