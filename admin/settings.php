<?php
/**
 * =============================================================================
 * CityCare Hospital - Administrator Clinic Settings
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
$errorMessage = '';
$successMessage = '';

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $errorMessage = 'Security validation failed (Invalid CSRF token).';
    } else {
        $clinicName = trim((string)($_POST['clinic_name'] ?? ''));
        $phone      = trim((string)($_POST['phone'] ?? ''));
        $email      = trim((string)($_POST['email'] ?? ''));
        $address    = trim((string)($_POST['address'] ?? ''));
        $openTime   = trim((string)($_POST['opening_time'] ?? '08:00'));
        $closeTime  = trim((string)($_POST['closing_time'] ?? '17:00'));
        $maxDays    = (int)($_POST['max_advance_booking_days'] ?? 30);
        $minCancel  = (int)($_POST['min_cancellation_hours_notice'] ?? 2);
        $timezone   = trim((string)($_POST['timezone'] ?? 'UTC'));

        if (empty($clinicName) || empty($phone) || empty($email) || empty($address)) {
            $errorMessage = 'Hospital name, phone, email, and address cannot be empty.';
        } else {
            try {
                $updateStmt = $pdo->prepare("
                    UPDATE clinic_settings 
                    SET clinic_name = :cname,
                        phone = :phone,
                        email = :email,
                        address = :address,
                        opening_time = :open_time,
                        closing_time = :close_time,
                        max_advance_booking_days = :max_days,
                        min_cancellation_hours_notice = :min_cancel,
                        timezone = :tz,
                        updated_at = NOW()
                    LIMIT 1
                ");
                $updateStmt->execute([
                    ':cname'      => $clinicName,
                    ':phone'      => $phone,
                    ':email'      => $email,
                    ':address'    => $address,
                    ':open_time'  => $openTime,
                    ':close_time' => $closeTime,
                    ':max_days'   => $maxDays,
                    ':min_cancel' => $minCancel,
                    ':tz'         => $timezone
                ]);

                // Record audit log
                require_once __DIR__ . '/../includes/audit.php';
                logAuditEvent((int)$user['id'], 'update_clinic_settings', 'clinic_settings', null, 'Administrator updated clinic operational parameters.');

                setFlash('success', 'Hospital settings saved successfully.');
                header('Location: settings.php');
                exit;
            } catch (PDOException $e) {
                $errorMessage = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch current clinic settings
$clinic = $pdo->query("SELECT * FROM clinic_settings LIMIT 1")->fetch();

$pageTitle = 'Clinic Settings';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card-header">
    <div>
        <h1 class="card-title">
            <i class="fa-solid fa-sliders"></i> Clinic Operational Settings
        </h1>
        <p style="margin: 4px 0 0 0; color: var(--gray-500); font-size: 14px;">
            Configure hospital operating hours, advance booking limits, and cancellation policies.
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

<div class="card" style="max-width: 760px;">
    <form method="POST" action="settings.php">
        <?php echo csrfField(); ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-hospital" style="color: var(--primary);"></i> Hospital / Clinic Name *
                </label>
                <input type="text" name="clinic_name" class="form-control" value="<?php echo htmlspecialchars($clinic['clinic_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-phone" style="color: var(--primary);"></i> Contact Phone *
                </label>
                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($clinic['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-envelope" style="color: var(--primary);"></i> Official Email *
                </label>
                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($clinic['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-globe" style="color: var(--primary);"></i> Timezone
                </label>
                <input type="text" name="timezone" class="form-control" value="<?php echo htmlspecialchars($clinic['timezone'] ?? 'UTC', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">
                <i class="fa-solid fa-location-dot" style="color: var(--primary);"></i> Physical Street Address *
            </label>
            <textarea name="address" rows="2" class="form-control" required><?php echo htmlspecialchars($clinic['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-clock" style="color: var(--primary);"></i> Clinic Opening Time (24h)
                </label>
                <input type="time" name="opening_time" class="form-control" value="<?php echo substr($clinic['opening_time'] ?? '08:00', 0, 5); ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-clock" style="color: var(--primary);"></i> Clinic Closing Time (24h)
                </label>
                <input type="time" name="closing_time" class="form-control" value="<?php echo substr($clinic['closing_time'] ?? '17:00', 0, 5); ?>" required>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-calendar-days" style="color: var(--primary);"></i> Maximum Advance Booking Days
                </label>
                <input type="number" name="max_advance_booking_days" class="form-control" min="1" max="180" value="<?php echo (int)($clinic['max_advance_booking_days'] ?? 30); ?>" required>
                <div style="font-size: 11px; color: var(--gray-500); margin-top: 4px;">Controls how many days into the future patients can schedule appointments.</div>
            </div>

            <div class="form-group">
                <label class="form-label">
                    <i class="fa-solid fa-ban" style="color: var(--primary);"></i> Minimum Cancellation Notice (Hours)
                </label>
                <input type="number" name="min_cancellation_hours_notice" class="form-control" min="0" max="72" value="<?php echo (int)($clinic['min_cancellation_hours_notice'] ?? 2); ?>" required>
                <div style="font-size: 11px; color: var(--gray-500); margin-top: 4px;">Hours before consultation required for patient self-cancellation.</div>
            </div>
        </div>

        <div style="margin-top: 22px;">
            <button type="submit" class="btn btn-primary" style="padding: 11px 24px;">
                <i class="fa-solid fa-floppy-disk"></i> Save Settings
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
