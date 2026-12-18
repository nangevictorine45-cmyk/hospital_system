<?php
/**
 * =============================================================================
 * CityCare Hospital - Main Entry & Modern Public Portal
 * Clean, Icon-driven, High-Performance, Fully Mobile-Responsive
 * =============================================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/booking.php';

$clinic = getClinicSettings();
$doctors = getDoctors(true);
$user = currentUser();

// Determine if the clinic is currently open
$currentDay = date('N'); // 1 (Mon) to 7 (Sun)
$currentTime = date('H:i:s');
$openTime = $clinic['opening_time'] ?? '08:00:00';
$closeTime = $clinic['closing_time'] ?? '17:00:00';
$isOpenNow = ($currentDay >= 1 && $currentDay <= 5 && $currentTime >= $openTime && $currentTime <= $closeTime);

$pageTitle = 'Home - Modern Outpatient Care & Scheduling';
require_once __DIR__ . '/includes/header.php';
?>

<!-- =========================================================================
     HERO SECTION
     ========================================================================= -->
<section class="hero-section">
    <div class="hero-grid">
        <div>
            <div class="hero-badge-wrap">
                <span class="badge badge-primary">
                    <i class="fa-solid fa-hospital"></i> Outpatient Center
                </span>
                <span class="badge badge-success">
                    <i class="fa-solid fa-calendar-check"></i> 20-Min Precision Slots
                </span>
                <span class="badge" style="background: var(--primary-soft); color: var(--primary-dark); border: 1px solid var(--primary-border);">
                    <i class="fa-solid fa-tv"></i> Live Queue Sync
                </span>
            </div>

            <h1 class="hero-title">
                Accessible Healthcare, <br>
                <span>Streamlined for You.</span>
            </h1>

            <p class="hero-desc">
                Schedule guaranteed appointments online with certified medical specialists. Arrive with peace of mind and track your consultation queue ticket in real-time from your phone or our lobby monitors.
            </p>

            <div class="hero-actions">
                <?php if ($user && $user['role'] === 'patient'): ?>
                    <a href="<?php echo APP_BASE_URL; ?>/patient/book.php" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-calendar-plus"></i> Book Consultation
                    </a>
                    <a href="<?php echo APP_BASE_URL; ?>/patient/appointments.php" class="btn btn-secondary btn-lg">
                        <i class="fa-solid fa-clock-rotate-left"></i> My Appointments
                    </a>
                <?php elseif ($user): ?>
                    <a href="<?php echo getDashboardUrl(); ?>" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-gauge-high"></i> Open <?php echo ucfirst($user['role']); ?> Portal
                    </a>
                    <a href="<?php echo APP_BASE_URL; ?>/doctors.php" class="btn btn-secondary btn-lg">
                        <i class="fa-solid fa-user-doctor"></i> Medical Faculty
                    </a>
                <?php else: ?>
                    <a href="<?php echo APP_BASE_URL; ?>/doctors.php" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-calendar-plus"></i> Book Appointment
                    </a>
                    <a href="<?php echo APP_BASE_URL; ?>/register.php" class="btn btn-secondary btn-lg">
                        <i class="fa-solid fa-user-plus"></i> New Patient Sign-Up
                    </a>
                <?php endif; ?>
                <a href="<?php echo APP_BASE_URL; ?>/queue_display.php" target="_blank" class="btn btn-secondary btn-lg" title="Open Public Lobby Waiting Display">
                    <i class="fa-solid fa-tv"></i> Live Queue Screen
                </a>
            </div>
        </div>

        <!-- Hero Status Card -->
        <div>
            <div class="hero-card-status">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <span style="font-size: 13px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.5px;">
                        Clinic Status
                    </span>
                    <?php if ($isOpenNow): ?>
                        <span class="status-pill-live">
                            <span class="status-pulse-dot"></span>
                            Open Now
                        </span>
                    <?php else: ?>
                        <span class="badge badge-neutral">
                            <i class="fa-solid fa-moon"></i> Closed Now
                        </span>
                    <?php endif; ?>
                </div>

                <div style="margin-bottom: 18px;">
                    <div style="font-size: 22px; font-weight: 800; color: var(--gray-900); margin-bottom: 4px;">
                        <?php echo htmlspecialchars($clinic['clinic_name'] ?? APP_NAME, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div style="font-size: 13.5px; color: var(--gray-600); display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-clock" style="color: var(--primary);"></i>
                        <span>Hours: <?php echo substr($clinic['opening_time'] ?? '08:00', 0, 5); ?> &ndash; <?php echo substr($clinic['closing_time'] ?? '17:00', 0, 5); ?> (Mon &ndash; Fri)</span>
                    </div>
                </div>

                <div style="border-top: 1px solid var(--gray-150); padding-top: 14px; margin-bottom: 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: var(--gray-400); text-transform: uppercase;">Specialists</div>
                        <div style="font-size: 18px; font-weight: 800; color: var(--primary);">
                            <i class="fa-solid fa-user-doctor"></i> <?php echo count($doctors); ?> Active
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: var(--gray-400); text-transform: uppercase;">Advance Days</div>
                        <div style="font-size: 18px; font-weight: 800; color: var(--success);">
                            <i class="fa-solid fa-calendar-days"></i> <?php echo $clinic['max_advance_booking_days'] ?? 30; ?> Days
                        </div>
                    </div>
                </div>

                <a href="tel:5550192834" class="btn btn-secondary btn-block" style="border-color: var(--danger-border); color: var(--danger); font-size: 13px;">
                    <i class="fa-solid fa-phone-volume"></i> Emergency: (555) 019-2834
                </a>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================================
     ACTIVE USER WELCOME BANNER (IF AUTHENTICATED)
     ========================================================================= -->
<?php if ($user): ?>
    <div class="card" style="background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border-color: var(--success-border);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div style="display: flex; align-items: center; gap: 14px;">
                <?php if (!empty($user['avatar_url'])): ?>
                    <img src="<?php echo htmlspecialchars($user['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 2px solid var(--success-border);">
                <?php else: ?>
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--primary-gradient); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; box-shadow: var(--shadow-sm);">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                        <span class="badge badge-success">
                            <i class="fa-solid fa-circle-check"></i> Active Session
                        </span>
                        <span class="role-tag role-tag-<?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars(strtoupper($user['role']), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    <h2 style="margin: 0; font-size: 19px; color: var(--gray-900);">
                        Welcome back, <?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?>!
                    </h2>
                    <p style="margin: 2px 0 0 0; color: var(--gray-600); font-size: 13px;">
                        Signed in as <strong><?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    </p>
                </div>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <?php if ($user['role'] === 'patient'): ?>
                    <a href="<?php echo APP_BASE_URL; ?>/patient/book.php" class="btn btn-secondary">
                        <i class="fa-solid fa-calendar-plus"></i> Book Consultation
                    </a>
                    <a href="<?php echo APP_BASE_URL; ?>/patient/appointments.php" class="btn btn-secondary">
                        <i class="fa-solid fa-clock-rotate-left"></i> My Appointments
                    </a>
                <?php elseif ($user['role'] === 'staff'): ?>
                    <a href="<?php echo APP_BASE_URL; ?>/staff/checkin.php" class="btn btn-secondary">
                        <i class="fa-solid fa-ticket"></i> Front Desk Check-In
                    </a>
                    <a href="<?php echo APP_BASE_URL; ?>/staff/queue.php" class="btn btn-secondary">
                        <i class="fa-solid fa-bullhorn"></i> Queue Calling Desk
                    </a>
                <?php elseif ($user['role'] === 'admin'): ?>
                    <a href="<?php echo APP_BASE_URL; ?>/admin/doctors.php" class="btn btn-secondary">
                        <i class="fa-solid fa-user-doctor"></i> Doctor Schedules
                    </a>
                    <a href="<?php echo APP_BASE_URL; ?>/admin/settings.php" class="btn btn-secondary">
                        <i class="fa-solid fa-sliders"></i> Operating Settings
                    </a>
                <?php endif; ?>
                <a href="<?php echo getDashboardUrl(); ?>" class="btn btn-primary" style="padding: 10px 20px;">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> Enter <?php echo ucfirst($user['role']); ?> Portal
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- =========================================================================
     QUICK CLINIC METRICS GRID
     ========================================================================= -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary);">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div class="stat-label">Operating Hours</div>
        <div class="stat-value" style="font-size: 22px;">
            <?php echo substr($clinic['opening_time'] ?? '08:00', 0, 5); ?> &ndash; <?php echo substr($clinic['closing_time'] ?? '17:00', 0, 5); ?>
        </div>
        <div class="stat-desc">Monday through Friday (Outpatient)</div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-badge" style="background: var(--primary-soft); color: var(--primary-dark);">
            <i class="fa-solid fa-user-doctor"></i>
        </div>
        <div class="stat-label">Active Specialists</div>
        <div class="stat-value" style="font-size: 22px; color: var(--primary);">
            <?php echo count($doctors); ?> Medical Doctors
        </div>
        <div class="stat-desc">Cardiology, Pediatrics, General Medicine</div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-badge" style="background: var(--success-soft); color: var(--success);">
            <i class="fa-solid fa-stopwatch"></i>
        </div>
        <div class="stat-label">Consultation Slots</div>
        <div class="stat-value" style="font-size: 22px; color: var(--success);">
            20-Minute
        </div>
        <div class="stat-desc">Normalized slots for punctual care</div>
    </div>

    <div class="stat-card">
        <div class="stat-icon-badge" style="background: var(--warning-soft); color: var(--warning);">
            <i class="fa-solid fa-headset"></i>
        </div>
        <div class="stat-label">Direct Line</div>
        <div class="stat-value" style="font-size: 19px; color: var(--gray-800);">
            <?php echo htmlspecialchars($clinic['phone'] ?? '(555) 019-2834'); ?>
        </div>
        <div class="stat-desc"><?php echo htmlspecialchars($clinic['email'] ?? 'info@citycare.local'); ?></div>
    </div>
</div>

<!-- =========================================================================
     HOW CITYCARE WORKS - 3-STEP FLOW
     ========================================================================= -->
<div style="margin-bottom: 36px;">
    <div style="text-align: center; max-width: 640px; margin: 0 auto 24px auto;">
        <span class="badge badge-primary" style="margin-bottom: 8px;">
            <i class="fa-solid fa-wand-magic-sparkles"></i> Simple 3-Step Process
        </span>
        <h2 style="font-size: 24px; font-weight: 800; color: var(--gray-900); margin: 0 0 8px 0; letter-spacing: -0.5px;">
            How Consultations &amp; Queuing Work
        </h2>
        <p style="margin: 0; color: var(--gray-600); font-size: 14.5px;">
            We've eliminated congested waiting rooms. Book ahead, check in, and relax while tracking your live queue turn.
        </p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
        <div class="feature-step-card">
            <div class="step-num-badge">1</div>
            <h3 style="margin: 0; font-size: 17px; font-weight: 700; color: var(--gray-900);">
                Select Specialist &amp; Slot
            </h3>
            <p style="margin: 0; font-size: 13.5px; color: var(--gray-600); line-height: 1.5;">
                Browse medical specialties and doctor shift availability up to <?php echo $clinic['max_advance_booking_days'] ?? 30; ?> days in advance. Reserve an exact 20-minute consultation slot.
            </p>
        </div>

        <div class="feature-step-card">
            <div class="step-num-badge">2</div>
            <h3 style="margin: 0; font-size: 17px; font-weight: 700; color: var(--gray-900);">
                Digital Check-In
            </h3>
            <p style="margin: 0; font-size: 13.5px; color: var(--gray-600); line-height: 1.5;">
                Arrive 10 minutes prior to your time. Check in at the reception desk with your unique booking reference code to generate your synchronized queue ticket number.
            </p>
        </div>

        <div class="feature-step-card">
            <div class="step-num-badge">3</div>
            <h3 style="margin: 0; font-size: 17px; font-weight: 700; color: var(--gray-900);">
                Real-Time Queue Tracking
            </h3>
            <p style="margin: 0; font-size: 13.5px; color: var(--gray-600); line-height: 1.5;">
                Watch the public overhead lobby screen or track your position on your mobile phone. An auditory chime rings when your specialist calls your number to their room.
            </p>
        </div>
    </div>
</div>

<!-- =========================================================================
     FEATURED MEDICAL SPECIALISTS DIRECTORY
     ========================================================================= -->
<div style="margin-bottom: 36px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
        <div>
            <h2 style="margin: 0; font-size: 22px; font-weight: 800; color: var(--gray-900); letter-spacing: -0.4px;">
                Medical Faculty &amp; Clinical Specialties
            </h2>
            <p style="margin: 4px 0 0 0; color: var(--gray-500); font-size: 13.5px;">
                Select a certified specialist to check weekly shifts or schedule an appointment.
            </p>
        </div>
        <a href="doctors.php" class="btn btn-secondary" style="font-size: 13px;">
            <i class="fa-solid fa-list-check"></i> View All Faculty Shifts &rarr;
        </a>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">
        <?php foreach ($doctors as $doc): ?>
            <div class="card card-hover" style="margin-bottom: 0; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 12px;">
                        <span class="badge badge-primary">
                            <i class="fa-solid fa-stethoscope"></i>
                            <?php echo htmlspecialchars($doc['specialty'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <span class="badge badge-neutral">
                            <i class="fa-solid fa-door-open"></i>
                            <?php echo htmlspecialchars($doc['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                        <div style="width: 42px; height: 42px; border-radius: 10px; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0;">
                            <i class="fa-solid fa-user-doctor"></i>
                        </div>
                        <h3 style="margin: 0; font-size: 18px; font-weight: 800; color: var(--gray-900);">
                            <?php echo htmlspecialchars($doc['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </h3>
                    </div>

                    <p style="color: var(--gray-600); font-size: 13.5px; line-height: 1.5; margin: 0 0 16px 0;">
                        <?php echo htmlspecialchars($doc['description'] ?? 'Certified medical professional dedicated to comprehensive patient health.', ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>

                <a href="<?php echo APP_BASE_URL; ?>/patient/book.php?doctor_id=<?php echo $doc['id']; ?>" class="btn btn-primary btn-block" style="padding: 11px; font-size: 13.5px;">
                    <i class="fa-solid fa-calendar-plus"></i> Schedule Consultation &rarr;
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- =========================================================================
     LIVE QUEUE & PUBLIC DISPLAY BANNER
     ========================================================================= -->
<div class="card" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; border: 1px solid #334155;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
        <div style="max-width: 680px;">
            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; background: rgba(14, 202, 212, 0.15); color: #0ecad4; font-size: 12px; font-weight: 700; margin-bottom: 10px;">
                <i class="fa-solid fa-tv"></i> Public Waiting Room Mode
            </div>
            <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 800; color: #ffffff;">
                Overhead Lobby Queue Display
            </h2>
            <p style="margin: 0; color: #94a3b8; font-size: 14px; line-height: 1.5;">
                Optimized for hospital lobby monitors, tablets, and kiosks. Features high-contrast typography, real-time ticket synchronization, and audio chime alerts on newly called patients.
            </p>
        </div>
        <div>
            <a href="queue_display.php" target="_blank" class="btn btn-primary" style="padding: 12px 24px; font-size: 14px; box-shadow: 0 4px 14px rgba(14, 202, 212, 0.35);">
                <i class="fa-solid fa-expand"></i> Launch Live Screen &rarr;
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
