<?php
/**
 * =============================================================================
 * CityCare Hospital - 403 Forbidden Access Page
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';

http_response_code(403);
$pageTitle = 'Access Denied (403)';
$user = currentUser();

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper" style="max-width: 540px; margin: 40px auto; text-align: center;">
    <div class="card" style="padding: 48px 32px; box-shadow: var(--shadow-lg); border-top: 4px solid var(--danger);">
        <div style="width: 72px; height: 72px; border-radius: 20px; background: var(--danger-soft); color: var(--danger); display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 20px auto; box-shadow: 0 4px 14px rgba(239, 68, 68, 0.18);">
            <i class="fa-solid fa-shield-halved"></i>
        </div>

        <span class="badge badge-danger" style="font-size: 11px; padding: 4px 10px; margin-bottom: 12px;">
            <i class="fa-solid fa-lock"></i> HTTP 403 &bull; Restricted Authorization
        </span>

        <h1 style="margin: 0 0 10px 0; font-size: 26px; font-weight: 800; color: var(--gray-900); letter-spacing: -0.5px;">
            Access Denied
        </h1>

        <p style="color: var(--gray-600); font-size: 14.5px; line-height: 1.6; margin-bottom: 24px;">
            You do not possess the required clinical authorization or administrative privileges to view or perform operations on this resource.
        </p>

        <?php if ($user): ?>
            <div style="background: var(--gray-50); border: 1px solid var(--gray-200); padding: 16px; border-radius: var(--radius-sm); margin-bottom: 24px; font-size: 13.5px; text-align: left;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="color: var(--gray-500); font-weight: 600;">Signed in as:</span>
                    <strong style="color: var(--gray-800);"><?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="color: var(--gray-500); font-weight: 600;">Active Role:</span>
                    <span class="role-tag role-tag-<?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="fa-solid fa-user-shield" style="font-size: 10px;"></i>
                        <?php echo htmlspecialchars(strtoupper($user['role']), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <a href="<?php echo getDashboardUrl(); ?>" class="btn btn-primary" style="padding: 11px 22px;">
                    <i class="fa-solid fa-gauge-high"></i> Return to Authorized Portal
                </a>
                <a href="<?php echo APP_BASE_URL; ?>/logout.php" class="btn btn-secondary" style="padding: 11px 18px;">
                    <i class="fa-solid fa-right-from-bracket"></i> Switch Account
                </a>
            </div>
        <?php else: ?>
            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <a href="<?php echo APP_BASE_URL; ?>/login.php" class="btn btn-primary" style="padding: 11px 24px;">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In with Authorized Credentials
                </a>
                <a href="<?php echo APP_BASE_URL; ?>/index.php" class="btn btn-secondary" style="padding: 11px 18px;">
                    <i class="fa-solid fa-house"></i> Clinic Home
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
