<?php
/**
 * =============================================================================
 * CityCare Hospital - Patient Consultation Booking Page
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking.php';

// Role Guard: Patient & Admin
requireLogin(['patient', 'admin']);

$user = currentUser();
$settings = getClinicSettings();
$doctors = getDoctors(true);

$selectedDoctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
if ($selectedDoctorId === 0 && !empty($doctors)) {
    $selectedDoctorId = (int)$doctors[0]['id'];
}

$today = date('Y-m-d');
$maxDays = (int)$settings['max_advance_booking_days'];
$maxDate = date('Y-m-d', strtotime("+{$maxDays} days"));

$selectedDate = isset($_GET['date']) ? trim((string)$_GET['date']) : $today;
// Default to tomorrow if today is past clinic closing time or weekend
if (date('H:i') >= substr($settings['closing_time'], 0, 5)) {
    $selectedDate = date('Y-m-d', strtotime('+1 day'));
}

$slotsResult = getDoctorAvailableSlots($selectedDoctorId, $selectedDate);
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($submittedToken)) {
        $errorMessage = 'Security validation failed (Invalid CSRF token). Please try again.';
    } else {
        $docId     = (int)($_POST['doctor_id'] ?? 0);
        $appDate   = trim((string)($_POST['appointment_date'] ?? ''));
        $startTime = trim((string)($_POST['start_time'] ?? ''));

        $res = createAppointment((int)$user['id'], $docId, $appDate, $startTime);

        if ($res['success']) {
            setFlash('success', "Appointment scheduled! Your booking reference is {$res['booking_reference']}.");
            header('Location: ' . APP_BASE_URL . '/patient/appointments.php?new_ref=' . urlencode($res['booking_reference']));
            exit;
        } else {
            $errorMessage = $res['message'];
            $selectedDoctorId = $docId;
            $selectedDate = $appDate;
            $slotsResult = getDoctorAvailableSlots($selectedDoctorId, $selectedDate);
        }
    }
}

$pageTitle = 'Book Appointment';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card-header">
    <div>
        <h1 class="card-title">
            <i class="fa-solid fa-calendar-plus"></i> Book a Doctor Consultation
        </h1>
        <p style="margin: 4px 0 0 0; color: var(--gray-500); font-size: 14px;">
            Select a medical specialist, choose an available day, and reserve a 20-minute consultation slot.
        </p>
    </div>
    <a href="<?php echo APP_BASE_URL; ?>/doctors.php" class="btn btn-secondary" style="font-size: 13px;">
        <i class="fa-solid fa-user-doctor"></i> View Doctor Qualifications
    </a>
</div>

<?php if (!empty($errorMessage)): ?>
    <div class="alert alert-danger">
        <span class="alert-icon"><i class="fa-solid fa-circle-xmark"></i></span>
        <div><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
    <!-- Step 1 & 2: Selection Form -->
    <div class="card">
        <h2 style="font-size: 17px; font-weight: 800; margin: 0 0 18px 0; color: var(--primary-dark); display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-clipboard-check"></i> 1. Consultation Details
        </h2>

        <form method="POST" action="book.php" id="bookingForm">
            <?php echo csrfField(); ?>

            <div class="form-group">
                <label for="doctor_id" class="form-label">
                    <i class="fa-solid fa-user-doctor" style="color: var(--primary); margin-right: 4px;"></i> Select Specialist Doctor *
                </label>
                <select id="doctor_id" name="doctor_id" class="form-control" onchange="refreshSlots()" required>
                    <?php foreach ($doctors as $d): ?>
                        <option value="<?php echo $d['id']; ?>" <?php echo ($selectedDoctorId === (int)$d['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['full_name'], ENT_QUOTES, 'UTF-8'); ?> &mdash; <?php echo htmlspecialchars($d['specialty'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($d['room_number'], ENT_QUOTES, 'UTF-8'); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="appointment_date" class="form-label">
                    <i class="fa-solid fa-calendar-days" style="color: var(--primary); margin-right: 4px;"></i> Consultation Date *
                </label>
                <input 
                    type="date" 
                    id="appointment_date" 
                    name="appointment_date" 
                    class="form-control" 
                    min="<?php echo $today; ?>" 
                    max="<?php echo $maxDate; ?>" 
                    value="<?php echo htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8'); ?>"
                    onchange="refreshSlots()"
                    required
                >
                <div style="font-size: 12px; color: var(--gray-500); margin-top: 5px;">
                    <i class="fa-solid fa-circle-info"></i> Appointments may be booked up to <?php echo $maxDays; ?> days in advance.
                </div>
            </div>

            <div class="form-group" style="margin-top: 24px;">
                <label class="form-label">
                    <i class="fa-solid fa-clock" style="color: var(--primary); margin-right: 4px;"></i> Select Available 20-Minute Time Slot *
                </label>
                <div id="slotsContainer">
                    <?php if (!empty($slotsResult['slots'])): ?>
                        <?php 
                        $morningSlots = [];
                        $afternoonSlots = [];
                        $hasAvailable = false;
                        foreach ($slotsResult['slots'] as $slot) {
                            if ($slot['is_available']) {
                                $hasAvailable = true;
                            }
                            $hour = (int)substr($slot['start_time'], 0, 2);
                            if ($hour < 12) {
                                $morningSlots[] = $slot;
                            } else {
                                $afternoonSlots[] = $slot;
                            }
                        }
                        ?>

                        <?php if (!empty($morningSlots)): ?>
                            <div style="font-size: 11.5px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.5px; margin: 10px 0 6px 0; display: flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-sun" style="color: #f59e0b;"></i> Morning Consultation Slots
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(105px, 1fr)); gap: 10px; margin-bottom: 14px;">
                                <?php foreach ($morningSlots as $slot): ?>
                                    <?php if ($slot['is_available']): ?>
                                        <label style="display: block; cursor: pointer; margin: 0;">
                                            <input type="radio" name="start_time" value="<?php echo $slot['start_time']; ?>" style="display: none;" onchange="updateSelectedSlot(this)" required>
                                            <div class="slot-pill slot-available">
                                                <?php echo $slot['display_time']; ?>
                                            </div>
                                        </label>
                                    <?php else: ?>
                                        <div class="slot-pill slot-unavailable" title="<?php echo $slot['is_booked'] ? 'Already reserved' : 'Slot passed'; ?>">
                                            <?php echo $slot['display_time']; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($afternoonSlots)): ?>
                            <div style="font-size: 11.5px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.5px; margin: 10px 0 6px 0; display: flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-cloud-sun" style="color: var(--primary);"></i> Afternoon Consultation Slots
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(105px, 1fr)); gap: 10px;">
                                <?php foreach ($afternoonSlots as $slot): ?>
                                    <?php if ($slot['is_available']): ?>
                                        <label style="display: block; cursor: pointer; margin: 0;">
                                            <input type="radio" name="start_time" value="<?php echo $slot['start_time']; ?>" style="display: none;" onchange="updateSelectedSlot(this)" required>
                                            <div class="slot-pill slot-available">
                                                <?php echo $slot['display_time']; ?>
                                            </div>
                                        </label>
                                    <?php else: ?>
                                        <div class="slot-pill slot-unavailable" title="<?php echo $slot['is_booked'] ? 'Already reserved' : 'Slot passed'; ?>">
                                            <?php echo $slot['display_time']; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!$hasAvailable): ?>
                            <div class="alert alert-warning" style="margin-top: 14px;">
                                <span class="alert-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                                <div>All consultation slots for this date are fully reserved or have passed. Please select another date.</div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-info" style="margin-top: 10px;">
                            <span class="alert-icon"><i class="fa-solid fa-circle-info"></i></span>
                            <div><?php echo htmlspecialchars($slotsResult['message'] ?? 'No shifts found on this date.'); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="margin-top: 28px;">
                <button type="submit" id="submitBtn" class="btn btn-primary btn-block" style="padding: 13px; font-size: 15px;">
                    <i class="fa-solid fa-calendar-check"></i> Confirm &amp; Schedule Appointment &rarr;
                </button>
            </div>
        </form>
    </div>

    <!-- Booking Summary & Guidelines -->
    <div>
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h2 class="card-title" style="font-size: 16px;">
                    <i class="fa-solid fa-circle-info"></i> Appointment Guidelines
                </h2>
            </div>
            <ul style="margin: 0; padding-left: 20px; font-size: 13.5px; color: var(--gray-700); line-height: 1.7;">
                <li>Please arrive at the clinic <strong>10 minutes prior</strong> to your scheduled time.</li>
                <li>Check in at the front desk or mobile kiosk using your <strong>Booking Reference</strong> to receive your queue ticket.</li>
                <li>Cancellations are accepted up to <strong><?php echo $settings['min_cancellation_hours_notice']; ?> hours</strong> before your appointment.</li>
                <li>All consultations are normalized to 20-minute sessions to ensure punctual clinic scheduling.</li>
            </ul>
        </div>

        <div class="card" style="background: var(--gray-50); border: 1px dashed var(--gray-300);">
            <h3 style="margin: 0 0 10px 0; font-size: 14px; font-weight: 700; color: var(--gray-800); display: flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-user-check"></i> Patient Information
            </h3>
            <div style="font-size: 13.5px; color: var(--gray-600); line-height: 1.6;">
                <div>Name: <strong><?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div>Email: <strong><?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                <div>Phone: <strong><?php echo htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            </div>
        </div>
    </div>
</div>

<script>
function updateSelectedSlot(input) {
    document.querySelectorAll('.slot-pill').forEach(el => el.classList.remove('active'));
    if (input.checked) {
        input.nextElementSibling.classList.add('active');
    }
}

function refreshSlots() {
    const docId = document.getElementById('doctor_id').value;
    const dateVal = document.getElementById('appointment_date').value;
    const container = document.getElementById('slotsContainer');

    if (!docId || !dateVal) return;

    container.innerHTML = '<div style="padding: 16px; text-align: center; color: var(--gray-500); font-size: 13px;"><i class="fa-solid fa-spinner fa-spin"></i> Checking schedule availability...</div>';

    fetch('<?php echo APP_BASE_URL; ?>/api/get_slots.php?doctor_id=' + encodeURIComponent(docId) + '&date=' + encodeURIComponent(dateVal))
        .then(response => response.json())
        .then(data => {
            if (!data.success || !data.slots || data.slots.length === 0) {
                container.innerHTML = '<div class="alert alert-info" style="margin-top: 10px;"><span class="alert-icon"><i class="fa-solid fa-circle-info"></i></span><div>' + (data.message || 'No scheduled consultation shifts on this day.') + '</div></div>';
                return;
            }

            const morning = [];
            const afternoon = [];
            let availableCount = 0;

            data.slots.forEach(slot => {
                const hour = parseInt(slot.start_time.split(':')[0], 10);
                if (hour < 12) {
                    morning.push(slot);
                } else {
                    afternoon.push(slot);
                }
            });

            const renderGrid = (slots) => {
                let sHtml = '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(105px, 1fr)); gap: 10px; margin-bottom: 14px;">';
                slots.forEach(slot => {
                    if (slot.is_available) {
                        availableCount++;
                        sHtml += `
                            <label style="display: block; cursor: pointer; margin: 0;">
                                <input type="radio" name="start_time" value="${slot.start_time}" style="display: none;" onchange="updateSelectedSlot(this)" required>
                                <div class="slot-pill slot-available">${slot.display_time}</div>
                            </label>
                        `;
                    } else {
                        const title = slot.is_booked ? 'Already reserved' : 'Slot passed';
                        sHtml += `<div class="slot-pill slot-unavailable" title="${title}">${slot.display_time}</div>`;
                    }
                });
                sHtml += '</div>';
                return sHtml;
            };

            let html = '';
            if (morning.length > 0) {
                html += '<div style="font-size: 11.5px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.5px; margin: 10px 0 6px 0; display: flex; align-items: center; gap: 6px;"><i class="fa-solid fa-sun" style="color: #f59e0b;"></i> Morning Consultation Slots</div>';
                html += renderGrid(morning);
            }
            if (afternoon.length > 0) {
                html += '<div style="font-size: 11.5px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.5px; margin: 10px 0 6px 0; display: flex; align-items: center; gap: 6px;"><i class="fa-solid fa-cloud-sun" style="color: var(--primary);"></i> Afternoon Consultation Slots</div>';
                html += renderGrid(afternoon);
            }

            if (availableCount === 0) {
                html += '<div class="alert alert-warning" style="margin-top: 12px;"><span class="alert-icon"><i class="fa-solid fa-triangle-exclamation"></i></span><div>All consultation slots for this date are booked or have elapsed.</div></div>';
            }

            container.innerHTML = html;
        })
        .catch(err => {
            container.innerHTML = '<div class="alert alert-danger"><span class="alert-icon"><i class="fa-solid fa-circle-xmark"></i></span><div>Error retrieving doctor availability. Please reload the page.</div></div>';
        });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
