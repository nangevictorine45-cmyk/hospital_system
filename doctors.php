<?php
/**
 * =============================================================================
 * CityCare Hospital - Doctor Directory & Medical Specialties
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/booking.php';

$specialtyFilter = isset($_GET['specialty']) ? trim((string)$_GET['specialty']) : null;
$doctors = getDoctors(true, $specialtyFilter);

// Get distinct specialties for filter tabs
$pdo = getDBConnection();
$specStmt = $pdo->query("SELECT DISTINCT specialty FROM doctors WHERE active_status = 1 ORDER BY specialty ASC");
$allSpecialties = $specStmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Medical Specialists & Doctors';
require_once __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom: 28px;">
    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
        <span class="badge badge-primary">
            <i class="fa-solid fa-user-doctor"></i> Medical Faculty
        </span>
        <span class="badge badge-success">
            <i class="fa-solid fa-calendar-check"></i> Shift Based Scheduling
        </span>
    </div>
    <h1 style="font-size: 28px; font-weight: 800; margin: 0 0 8px 0; color: var(--gray-900); letter-spacing: -0.5px;">
        Clinical Specialists &amp; Medical Faculty
    </h1>
    <p style="color: var(--gray-600); font-size: 15px; margin: 0; max-width: 680px; line-height: 1.5;">
        Browse our certified doctors across primary and specialized healthcare fields. Select a specialist to view consultation hours and book an appointment.
    </p>
</div>

<!-- Specialty Filter Tabs -->
<div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 28px; align-items: center;">
    <span style="font-size: 13px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; margin-right: 4px;">
        Filter:
    </span>
    <a href="doctors.php" class="btn <?php echo empty($specialtyFilter) ? 'btn-primary' : 'btn-secondary'; ?>" style="padding: 7px 14px; font-size: 13px;">
        <i class="fa-solid fa-layer-group"></i> All Specialties
    </a>
    <?php foreach ($allSpecialties as $spec): ?>
        <a href="doctors.php?specialty=<?php echo urlencode($spec); ?>" 
           class="btn <?php echo ($specialtyFilter === $spec) ? 'btn-primary' : 'btn-secondary'; ?>" 
           style="padding: 7px 14px; font-size: 13px;">
            <i class="fa-solid fa-stethoscope"></i> <?php echo htmlspecialchars($spec, ENT_QUOTES, 'UTF-8'); ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Doctors Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
    <?php if (!empty($doctors)): ?>
        <?php foreach ($doctors as $doc): ?>
            <?php $schedules = getDoctorWeeklySchedules((int)$doc['id']); ?>
            <div class="card card-hover" style="display: flex; flex-direction: column; justify-content: space-between; margin-bottom: 0;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px;">
                        <div>
                            <span class="badge badge-primary" style="margin-bottom: 6px;">
                                <i class="fa-solid fa-stethoscope"></i>
                                <?php echo htmlspecialchars($doc['specialty'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <div style="display: flex; align-items: center; gap: 10px; margin-top: 4px;">
                                <div style="width: 38px; height: 38px; border-radius: 10px; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                                    <i class="fa-solid fa-user-doctor"></i>
                                </div>
                                <h2 style="margin: 0; font-size: 19px; font-weight: 800; color: var(--gray-900);">
                                    <?php echo htmlspecialchars($doc['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </h2>
                            </div>
                        </div>
                        <span class="badge badge-neutral" style="font-size: 12px;">
                            <i class="fa-solid fa-door-open"></i>
                            <?php echo htmlspecialchars($doc['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <p style="color: var(--gray-600); font-size: 13.5px; margin-bottom: 18px; line-height: 1.5;">
                        <?php echo htmlspecialchars($doc['description'] ?? 'Dedicated healthcare professional providing personalized outpatient care.', ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                    <div style="background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 14px; margin-bottom: 20px;">
                        <div style="font-size: 11px; font-weight: 700; color: var(--gray-500); text-transform: uppercase; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                            <i class="fa-solid fa-clock"></i> Weekly Consultation Shifts:
                        </div>
                        <?php if (!empty($schedules)): ?>
                            <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: var(--gray-700); line-height: 1.6;">
                                <?php foreach ($schedules as $sch): ?>
                                    <li>
                                        <strong><?php echo $sch['day_of_week']; ?>:</strong> 
                                        <?php echo substr($sch['start_time'], 0, 5); ?> &ndash; <?php echo substr($sch['end_time'], 0, 5); ?>
                                        <span style="color: var(--primary); font-size: 11.5px; font-weight: 600;">(<?php echo $sch['slot_duration_minutes']; ?>m slots)</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div style="font-size: 13px; color: var(--gray-400); font-style: italic;">
                                <i class="fa-solid fa-info-circle"></i> No regular weekly shifts listed currently.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <a href="<?php echo APP_BASE_URL; ?>/patient/book.php?doctor_id=<?php echo $doc['id']; ?>" class="btn btn-primary btn-block" style="padding: 12px; font-size: 14px;">
                        <i class="fa-solid fa-calendar-plus"></i> Book Consultation with <?php echo htmlspecialchars($doc['full_name'], ENT_QUOTES, 'UTF-8'); ?> &rarr;
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 48px 24px;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--gray-100); color: var(--gray-400); display: flex; align-items: center; justify-content: center; font-size: 24px; margin: 0 auto 16px auto;">
                <i class="fa-solid fa-user-slash"></i>
            </div>
            <h3 style="margin: 0 0 8px 0; font-size: 18px; color: var(--gray-900);">No Specialists Found</h3>
            <p style="color: var(--gray-500); margin-bottom: 20px; font-size: 14px;">
                No doctors matched the selected specialty filter.
            </p>
            <a href="doctors.php" class="btn btn-secondary">
                <i class="fa-solid fa-rotate-left"></i> View All Doctors
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
