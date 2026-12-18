<?php
/**
 * =============================================================================
 * CityCare Hospital - Administrator User Account Management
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

// Handle User Role / Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $errorMessage = 'Security validation failed (Invalid CSRF token).';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'toggle_user_status') {
            $targetId = (int)($_POST['target_user_id'] ?? 0);
            $newStatus = trim((string)($_POST['new_status'] ?? 'active'));

            if ($targetId === (int)$user['id']) {
                $errorMessage = 'You cannot modify your own administrative account status.';
            } else {
                $pdo->prepare("UPDATE users SET status = :status WHERE id = :id")
                    ->execute([':status' => $newStatus, ':id' => $targetId]);
                setFlash('info', "User account status updated to {$newStatus}.");
                header('Location: users.php');
                exit;
            }
        }
    }
}

// Filters
$roleFilter = isset($_GET['role']) ? trim((string)$_GET['role']) : '';
$statusFilter = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

$where = ['1=1'];
$params = [];

if (!empty($roleFilter)) {
    $where[] = 'role = :role';
    $params[':role'] = $roleFilter;
}

if (!empty($statusFilter)) {
    $where[] = 'status = :status';
    $params[':status'] = $statusFilter;
}

if (!empty($search)) {
    $where[] = '(full_name LIKE :q OR email LIKE :q OR phone LIKE :q)';
    $params[':q'] = "%{$search}%";
}

$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT id, full_name, email, phone, role, status, auth_provider, google_id, avatar_url, created_at
    FROM users
    WHERE {$whereSql}
    ORDER BY id DESC
");
$stmt->execute($params);
$usersList = $stmt->fetchAll();

$pageTitle = 'User Management';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card-header">
    <div>
        <h1 class="card-title">
            <i class="fa-solid fa-users"></i> User &amp; Patient Account Management
        </h1>
        <p style="margin: 4px 0 0 0; color: var(--gray-500); font-size: 14px;">
            View and manage patient, clinic staff, and administrator credentials and Google links.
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

<!-- Filters -->
<div class="card" style="padding: 18px; margin-bottom: 22px;">
    <form method="GET" action="users.php" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
        <div style="flex: 1; min-width: 140px;">
            <label class="form-label">
                <i class="fa-solid fa-shield-halved" style="color: var(--primary);"></i> Role
            </label>
            <select name="role" class="form-control">
                <option value="">All Roles</option>
                <option value="patient" <?php echo ($roleFilter === 'patient') ? 'selected' : ''; ?>>Patient</option>
                <option value="staff" <?php echo ($roleFilter === 'staff') ? 'selected' : ''; ?>>Staff</option>
                <option value="admin" <?php echo ($roleFilter === 'admin') ? 'selected' : ''; ?>>Administrator</option>
            </select>
        </div>

        <div style="flex: 1; min-width: 140px;">
            <label class="form-label">
                <i class="fa-solid fa-circle-check" style="color: var(--primary);"></i> Status
            </label>
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="active" <?php echo ($statusFilter === 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($statusFilter === 'inactive') ? 'selected' : ''; ?>>Inactive / Suspended</option>
            </select>
        </div>

        <div style="flex: 2; min-width: 200px;">
            <label class="form-label">
                <i class="fa-solid fa-magnifying-glass" style="color: var(--primary);"></i> Search
            </label>
            <input type="text" name="q" class="form-control" placeholder="Name, Email, or Phone" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary" style="height: 42px;">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <a href="users.php" class="btn btn-secondary" style="height: 42px; display: inline-flex; align-items: center;">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Auth Provider</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($usersList)): ?>
                    <?php foreach ($usersList as $u): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <?php if (!empty($u['avatar_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($u['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="width: 34px; height: 34px; border-radius: 50%; background: var(--primary-soft); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800;">
                                            <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <div style="font-size: 12px; color: var(--gray-500);"><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="role-tag role-tag-<?php echo htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo strtoupper($u['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($u['google_id'])): ?>
                                    <span class="badge" style="background: #e0fafb; color: #0ecad4; font-weight: 600;">
                                        <i class="fa-brands fa-google"></i> Google Connected
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">
                                        <i class="fa-solid fa-lock"></i> Password Auth
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['status'] === 'active'): ?>
                                    <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><i class="fa-solid fa-ban"></i> Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12px; color: var(--gray-500); white-space: nowrap;">
                                <?php echo date('M d, Y', strtotime($u['created_at'])); ?>
                            </td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                                    <form method="POST" action="users.php" style="display: inline;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="toggle_user_status">
                                        <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo ($u['status'] === 'active') ? 'inactive' : 'active'; ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm" style="<?php echo ($u['status'] === 'active') ? 'color: var(--danger);' : 'color: var(--success);'; ?>">
                                            <?php if ($u['status'] === 'active'): ?>
                                                <i class="fa-solid fa-user-xmark"></i> Suspend
                                            <?php else: ?>
                                                <i class="fa-solid fa-user-check"></i> Activate
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: var(--gray-400); font-style: italic;">Current Session</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--gray-500); padding: 30px;">
                            No user accounts found matching criteria.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
