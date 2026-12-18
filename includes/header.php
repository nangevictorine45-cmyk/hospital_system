<?php
/**
 * =============================================================================
 * CityCare Hospital - Shared Header & Universal Navigation Menu
 * Clean, Icon-driven, Fully Mobile-Responsive
 * =============================================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/rescheduling.php';

$pageTitle = $pageTitle ?? APP_NAME;
$user = currentUser();
$flashes = getFlashes();
$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/hospital_system';
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentDir = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// Check unread notifications if patient
$unreadMsgCount = 0;
if ($user && $user['role'] === 'patient') {
    $unreadMsgCount = getUnreadMessageCount((int)$user['id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> - CityCare Hospital</title>
    <!-- Waspito Typography: Montserrat & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 Professional Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Main Design System Stylesheet -->
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">
</head>
<body>

<!-- =========================================================================
     TOP NAVIGATION BAR (Desktop & Mobile Optimized)
     ========================================================================= -->
<header class="navbar">
    <div class="nav-container">
        <div style="display: flex; align-items: center; gap: 12px;">
            <!-- Prominent Menu Button: Opens slide-out drawer on all screens -->
            <!-- <button type="button" class="nav-menu-btn" onclick="openNavDrawer()" id="menuButton" aria-label="Open Navigation Menu">
                <i class="fa-solid fa-bars"></i>
                <span>Menu</span>
            </button> -->

            <a href="<?php echo $baseUrl; ?>/index.php" class="brand">
                <span class="brand-icon">
                    <i class="fa-solid fa-hospital"></i>
                </span>
                <div>
                    <span class="brand-title">CityCare</span>
                    <span class="brand-subtitle">Hospital Center</span>
                </div>
            </a>
        </div>

        <nav>
            <ul class="nav-links" id="navLinks">
                <li>
                    <a href="<?php echo $baseUrl; ?>/index.php" class="nav-link <?php echo ($currentScript === 'index.php') ? 'active' : ''; ?>">
                        <i class="fa-solid fa-house"></i> Home
                    </a>
                </li>
                <li>
                    <a href="<?php echo $baseUrl; ?>/doctors.php" class="nav-link <?php echo ($currentScript === 'doctors.php') ? 'active' : ''; ?>">
                        <i class="fa-solid fa-user-doctor"></i> Specialists
                    </a>
                </li>
                <li>
                    <a href="<?php echo $baseUrl; ?>/queue_display.php" class="nav-link <?php echo ($currentScript === 'queue_display.php') ? 'active' : ''; ?>" target="_blank" title="Open Public Lobby Waiting Screen">
                        <i class="fa-solid fa-tv"></i> Live Queue
                    </a>
                </li>
                
                <?php if ($user): ?>
                    <!-- Patient Menu -->
                    <?php if ($user['role'] === 'patient'): ?>
                        <li class="nav-dropdown">
                            <a href="<?php echo $baseUrl; ?>/patient/dashboard.php" class="nav-link dropdown-toggle <?php echo ($currentDir === 'patient') ? 'active' : ''; ?>">
                                <i class="fa-solid fa-user"></i> Patient Portal 
                                <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left: 2px;"></i>
                            </a>
                            <div class="dropdown-menu">
                                <div class="dropdown-header">Patient Services</div>
                                <a href="<?php echo $baseUrl; ?>/patient/dashboard.php" class="dropdown-item">
                                    <i class="fa-solid fa-chart-line"></i> Portal Dashboard
                                </a>
                                <a href="<?php echo $baseUrl; ?>/patient/book.php" class="dropdown-item">
                                    <i class="fa-solid fa-calendar-plus"></i> Book Consultation
                                </a>
                                <a href="<?php echo $baseUrl; ?>/patient/appointments.php" class="dropdown-item">
                                    <i class="fa-solid fa-clock-rotate-left"></i> My Appointments
                                </a>
                                <a href="<?php echo $baseUrl; ?>/patient/messages.php" class="dropdown-item">
                                    <i class="fa-solid fa-comments"></i> Messages &amp; Rescheduling
                                    <?php if ($unreadMsgCount > 0): ?>
                                        <span class="badge badge-warning" style="margin-left: auto; font-size: 10px; padding: 2px 7px;">
                                            <?php echo $unreadMsgCount; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </div>
                        </li>

                        <!-- Direct Notification Link if unread messages exist -->
                        <li>
                            <a href="<?php echo $baseUrl; ?>/patient/messages.php" class="nav-link <?php echo ($currentScript === 'messages.php') ? 'active' : ''; ?>" style="position: relative;">
                                <i class="fa-solid fa-bell"></i> Messages
                                <?php if ($unreadMsgCount > 0): ?>
                                    <span class="badge badge-warning" style="padding: 2px 6px; font-size: 11px; margin-left: 2px;">
                                        <?php echo $unreadMsgCount; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Staff Menu -->
                    <?php if ($user['role'] === 'staff'): ?>
                        <li class="nav-dropdown">
                            <a href="<?php echo $baseUrl; ?>/staff/dashboard.php" class="nav-link dropdown-toggle <?php echo ($currentDir === 'staff') ? 'active' : ''; ?>">
                                <i class="fa-solid fa-user-nurse"></i> Staff Desk 
                                <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left: 2px;"></i>
                            </a>
                            <div class="dropdown-menu">
                                <div class="dropdown-header">Front Desk Operations</div>
                                <a href="<?php echo $baseUrl; ?>/staff/dashboard.php" class="dropdown-item">
                                    <i class="fa-solid fa-chart-line"></i> Clinical Operations Desk
                                </a>
                                <a href="<?php echo $baseUrl; ?>/staff/checkin.php" class="dropdown-item">
                                    <i class="fa-solid fa-ticket"></i> Front Desk Check-In
                                </a>
                                <a href="<?php echo $baseUrl; ?>/staff/queue.php" class="dropdown-item">
                                    <i class="fa-solid fa-bullhorn"></i> Queue Calling Desk
                                </a>
                                <a href="<?php echo $baseUrl; ?>/staff/appointments.php" class="dropdown-item">
                                    <i class="fa-solid fa-clipboard-list"></i> Master Appointment Roster
                                </a>
                                <a href="<?php echo $baseUrl; ?>/staff/missed_appointments.php" class="dropdown-item">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Missed Visit Recovery
                                </a>
                                <a href="<?php echo $baseUrl; ?>/doctors.php" class="dropdown-item">
                                    <i class="fa-solid fa-user-doctor"></i> Doctor Shift Directory
                                </a>
                            </div>
                        </li>
                    <?php endif; ?>

                    <!-- Admin Menu -->
                    <?php if ($user['role'] === 'admin'): ?>
                        <li class="nav-dropdown">
                            <a href="<?php echo $baseUrl; ?>/admin/dashboard.php" class="nav-link dropdown-toggle <?php echo ($currentDir === 'admin') ? 'active' : ''; ?>">
                                <i class="fa-solid fa-shield-halved"></i> Admin Portal 
                                <i class="fa-solid fa-chevron-down" style="font-size: 10px; margin-left: 2px;"></i>
                            </a>
                            <div class="dropdown-menu">
                                <div class="dropdown-header">Hospital Administration</div>
                                <a href="<?php echo $baseUrl; ?>/admin/dashboard.php" class="dropdown-item">
                                    <i class="fa-solid fa-chart-pie"></i> Command Center
                                </a>
                                <a href="<?php echo $baseUrl; ?>/admin/doctors.php" class="dropdown-item">
                                    <i class="fa-solid fa-user-doctor"></i> Doctor &amp; Shift Management
                                </a>
                                <a href="<?php echo $baseUrl; ?>/staff/appointments.php" class="dropdown-item">
                                    <i class="fa-solid fa-clipboard-list"></i> Master Hospital Roster
                                </a>
                                <a href="<?php echo $baseUrl; ?>/staff/missed_appointments.php" class="dropdown-item">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Missed Visit Recovery
                                </a>
                                <a href="<?php echo $baseUrl; ?>/admin/settings.php" class="dropdown-item">
                                    <i class="fa-solid fa-sliders"></i> Clinic Operating Settings
                                </a>
                                <a href="<?php echo $baseUrl; ?>/admin/users.php" class="dropdown-item">
                                    <i class="fa-solid fa-users"></i> User &amp; Patient Accounts
                                </a>
                                <div class="dropdown-divider"></div>
                                <div class="dropdown-header">Role Previews</div>
                                <a href="<?php echo $baseUrl; ?>/staff/dashboard.php" class="dropdown-item">
                                    <i class="fa-solid fa-user-nurse"></i> Staff Desk View
                                </a>
                                <a href="<?php echo $baseUrl; ?>/patient/dashboard.php" class="dropdown-item">
                                    <i class="fa-solid fa-user"></i> Patient Portal View
                                </a>
                            </div>
                        </li>
                    <?php endif; ?>

                    <!-- User Pill & Sign Out -->
                    <li>
                        <div class="user-pill">
                            <?php if (!empty($user['avatar_url'])): ?>
                                <img src="<?php echo htmlspecialchars($user['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" class="user-pill-avatar">
                            <?php else: ?>
                                <div class="user-pill-avatar">
                                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="role-tag role-tag-<?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars(strtoupper($user['role']), ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                    </li>
                    <li>
                        <a href="<?php echo $baseUrl; ?>/logout.php" class="btn btn-secondary btn-sm" title="Sign out of CityCare">
                            <i class="fa-solid fa-right-from-bracket"></i> Sign Out
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="<?php echo $baseUrl; ?>/login.php" class="nav-link">
                            <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $baseUrl; ?>/register.php" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-user-plus"></i> Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<!-- =========================================================================
     SLIDE-OUT UNIVERSAL NAVIGATION DRAWER (Mobile & Quick Access)
     ========================================================================= -->
<div class="drawer-overlay" id="drawerOverlay" onclick="closeNavDrawer()"></div>

<aside class="nav-drawer" id="navDrawer" aria-label="Navigation Drawer">
    <div class="drawer-header">
        <h2 class="drawer-title">
            <i class="fa-solid fa-hospital"></i> CityCare Navigation
        </h2>
        <button type="button" class="drawer-close" onclick="closeNavDrawer()" aria-label="Close Menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <?php if ($user): ?>
        <div style="background: var(--gray-50); padding: 16px 20px; border-bottom: 1px solid var(--gray-200); display: flex; align-items: center; gap: 14px;">
            <?php if (!empty($user['avatar_url'])): ?>
                <img src="<?php echo htmlspecialchars($user['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-border);">
            <?php else: ?>
                <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--primary-gradient); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px; box-shadow: var(--shadow-sm);">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div style="flex: 1; min-width: 0;">
                <div style="font-weight: 700; color: var(--gray-900); font-size: 14.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    <?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <div style="font-size: 12px; color: var(--gray-500); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    <?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <div style="margin-top: 5px;">
                    <span class="role-tag role-tag-<?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="fa-solid fa-circle fa-2xs"></i>
                        <?php echo htmlspecialchars(strtoupper($user['role']), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Section 1: Main Outpatient Services -->
    <div class="drawer-section">
        <div class="drawer-section-title">
            <i class="fa-solid fa-stethoscope"></i> General Hospital Services
        </div>
        <a href="<?php echo $baseUrl; ?>/index.php" class="drawer-link" onclick="closeNavDrawer()">
            <i class="fa-solid fa-house"></i>
            <span>Hospital Home</span>
        </a>
        <a href="<?php echo $baseUrl; ?>/doctors.php" class="drawer-link" onclick="closeNavDrawer()">
            <i class="fa-solid fa-user-doctor"></i>
            <span>Medical Specialists &amp; Shifts</span>
        </a>
        <a href="<?php echo $baseUrl; ?>/queue_display.php" class="drawer-link" target="_blank" onclick="closeNavDrawer()">
            <i class="fa-solid fa-tv"></i>
            <span>Live Queue Waiting Display</span>
        </a>
    </div>

    <!-- Section 2: Patient Portal -->
    <div class="drawer-section">
        <div class="drawer-section-title">
            <i class="fa-solid fa-user"></i> Patient Portal &amp; Bookings
        </div>
        <a href="<?php echo $baseUrl; ?>/patient/dashboard.php" class="drawer-link" onclick="closeNavDrawer()">
            <i class="fa-solid fa-chart-line"></i>
            <span>Patient Portal Dashboard</span>
        </a>
        <a href="<?php echo $baseUrl; ?>/patient/book.php" class="drawer-link" onclick="closeNavDrawer()">
            <i class="fa-solid fa-calendar-plus"></i>
            <span>Book Consultation Slot</span>
        </a>
        <a href="<?php echo $baseUrl; ?>/patient/appointments.php" class="drawer-link" onclick="closeNavDrawer()">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>My Scheduled Appointments</span>
        </a>
        <a href="<?php echo $baseUrl; ?>/patient/messages.php" class="drawer-link" onclick="closeNavDrawer()">
            <i class="fa-solid fa-comments"></i>
            <span>Messages &amp; Rescheduling</span>
            <?php if ($unreadMsgCount > 0): ?>
                <span class="badge badge-warning" style="margin-left: auto; font-size: 10px; padding: 2px 7px;">
                    <?php echo $unreadMsgCount; ?> unread
                </span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Section 3: Clinical Staff Operations -->
    <?php if ($user && in_array($user['role'], ['staff', 'admin'], true)): ?>
        <div class="drawer-section">
            <div class="drawer-section-title">
                <i class="fa-solid fa-user-nurse"></i> Clinical Staff Desk
            </div>
            <a href="<?php echo $baseUrl; ?>/staff/dashboard.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-chart-line"></i>
                <span>Clinical Operations Desk</span>
            </a>
            <a href="<?php echo $baseUrl; ?>/staff/checkin.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-ticket"></i>
                <span>Front Desk Check-In Desk</span>
            </a>
            <a href="<?php echo $baseUrl; ?>/staff/queue.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-bullhorn"></i>
                <span>Queue Calling Desk</span>
            </a>
            <a href="<?php echo $baseUrl; ?>/staff/appointments.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-clipboard-list"></i>
                <span>Master Appointment Roster</span>
            </a>
            <a href="<?php echo $baseUrl; ?>/staff/missed_appointments.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Missed Consultation Recovery Desk</span>
            </a>
        </div>
    <?php endif; ?>

    <!-- Section 4: Hospital Administration -->
    <?php if ($user && $user['role'] === 'admin'): ?>
        <div class="drawer-section">
            <div class="drawer-section-title">
                <i class="fa-solid fa-shield-halved"></i> Hospital Administration
            </div>
            <a href="<?php echo $baseUrl; ?>/admin/dashboard.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-chart-pie"></i>
                <span>System Command Center</span>
            </a>
            <a href="<?php echo $baseUrl; ?>/admin/doctors.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-user-doctor"></i>
                <span>Doctor Directory &amp; Schedules</span>
            </a>
            <a href="<?php echo $baseUrl; ?>/admin/settings.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-sliders"></i>
                <span>Clinic Operating Settings</span>
            </a>
            <a href="<?php echo $baseUrl; ?>/admin/users.php" class="drawer-link" onclick="closeNavDrawer()">
                <i class="fa-solid fa-users"></i>
                <span>User Accounts &amp; Roles</span>
            </a>
        </div>
    <?php endif; ?>

    <div class="drawer-footer-area">
        <?php if ($user): ?>
            <a href="<?php echo $baseUrl; ?>/logout.php" class="btn btn-dark btn-block" style="border-radius: 8px; padding: 11px; color: rgba(255,255,255,0.8); background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.12);">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out of CityCare
            </a>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <a href="<?php echo $baseUrl; ?>/login.php" class="btn btn-primary btn-block">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In to Account
                </a>
                <a href="<?php echo $baseUrl; ?>/register.php" class="btn btn-secondary btn-block" style="border-radius: 8px; color: rgba(255,255,255,0.7); background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.12);">
                    <i class="fa-solid fa-user-plus"></i> Register New Patient
                </a>
            </div>
        <?php endif; ?>
    </div>
</aside>

<script>
function openNavDrawer() {
    var drawer = document.getElementById('navDrawer');
    var overlay = document.getElementById('drawerOverlay');
    if (drawer) drawer.classList.add('active');
    if (overlay) overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeNavDrawer() {
    var drawer = document.getElementById('navDrawer');
    var overlay = document.getElementById('drawerOverlay');
    if (drawer) drawer.classList.remove('active');
    if (overlay) overlay.classList.remove('active');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeNavDrawer();
    }
});
</script>

<main class="main-content">
    <?php if (!empty($flashes)): ?>
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8'); ?>">
                <span class="alert-icon">
                    <?php if ($flash['type'] === 'success'): ?><i class="fa-solid fa-circle-check"></i><?php endif; ?>
                    <?php if ($flash['type'] === 'danger'): ?><i class="fa-solid fa-circle-xmark"></i><?php endif; ?>
                    <?php if ($flash['type'] === 'warning'): ?><i class="fa-solid fa-triangle-exclamation"></i><?php endif; ?>
                    <?php if ($flash['type'] === 'info'): ?><i class="fa-solid fa-circle-info"></i><?php endif; ?>
                </span>
                <div class="alert-body"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></div>
                <button type="button" class="alert-close" onclick="this.closest('.alert').remove()" aria-label="Close notification">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
