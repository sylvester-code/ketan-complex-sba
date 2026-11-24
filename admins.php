<?php
/**
 * KETAN M/A B COMPLEX - Admin Account Management (Superadmin Only)
 * Only the superadmin (id=1 / sylvester) can create and manage admin accounts.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/session.php';

requireRole(['admin']);

// Only the superadmin (id = 1) can access this page
if ((int)(currentUserId()) !== 1) {
    flash('danger', 'Access denied. Only the Super Administrator can manage admin accounts.');
    header('Location: ' . url('dashboard.php'));
    exit;
}

$db = getDB();
$pageErrors = [];
$pageSuccess = '';

// ─── Handle POST Actions ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        flash('danger', 'Security verification failed. Please try again.');
        header('Location: admins.php');
        exit;
    }

    $action = $_POST['action'];

    // ── Create new admin ──────────────────────────────────────────────────
    if ($action === 'create_admin') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        if (empty($fullName) || empty($username) || empty($email) || empty($password)) {
            flash('danger', 'Full Name, Username, Email, and Password are all required.');
        } elseif ($password !== $confirmPw) {
            flash('danger', 'Passwords do not match. Please re-enter.');
        } elseif (strlen($password) < 6) {
            flash('danger', 'Password must be at least 6 characters long.');
        } else {
            // Check uniqueness
            $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->execute([$username, $email]);
            if ($check->fetch()) {
                flash('danger', 'An account with that username or email already exists.');
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("
                        INSERT INTO users (full_name, username, email, phone, password_hash, role, status)
                        VALUES (?, ?, ?, ?, ?, 'admin', 'active')
                    ");
                    $stmt->execute([$fullName, $username, $email, $phone, $hash]);
                    $newId = $db->lastInsertId();
                    logActivity('CREATE_ADMIN', "Super Admin created new admin account for {$fullName} ({$username})", 'users', $newId);
                    flash('success', "Admin account for <strong>{$fullName}</strong> created successfully.");
                } catch (Exception $e) {
                    flash('danger', 'Failed to create admin: ' . $e->getMessage());
                }
            }
        }
        header('Location: admins.php');
        exit;
    }

    // ── Update admin (including password) ─────────────────────────────────
    if ($action === 'update_admin') {
        $id        = (int)($_POST['id'] ?? 0);
        $fullName  = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $status    = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';
        $newPass   = $_POST['password'] ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        // Prevent editing the superadmin itself via this form
        if ($id === 1) {
            flash('danger', 'Use your profile settings to update the Super Administrator account.');
            header('Location: admins.php');
            exit;
        }

        if (empty($fullName) || empty($email)) {
            flash('danger', 'Full Name and Email are required.');
        } elseif (!empty($newPass) && $newPass !== $confirmPw) {
            flash('danger', 'Passwords do not match.');
        } elseif (!empty($newPass) && strlen($newPass) < 6) {
            flash('danger', 'New password must be at least 6 characters.');
        } else {
            try {
                if (!empty($newPass)) {
                    $hash = password_hash($newPass, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("UPDATE users SET full_name=?, email=?, phone=?, status=?, password_hash=? WHERE id=? AND role='admin'");
                    $stmt->execute([$fullName, $email, $phone, $status, $hash, $id]);
                } else {
                    $stmt = $db->prepare("UPDATE users SET full_name=?, email=?, phone=?, status=? WHERE id=? AND role='admin'");
                    $stmt->execute([$fullName, $email, $phone, $status, $id]);
                }
                logActivity('UPDATE_ADMIN', "Updated admin account ID: {$id} ({$fullName})", 'users', $id);
                flash('success', "Admin account for <strong>{$fullName}</strong> updated successfully.");
            } catch (Exception $e) {
                flash('danger', 'Update error: ' . $e->getMessage());
            }
        }
        header('Location: admins.php');
        exit;
    }

    // ── Delete / Deactivate admin ─────────────────────────────────────────
    if ($action === 'delete_admin') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 1) {
            flash('danger', 'The Super Administrator account cannot be deleted.');
        } else {
            try {
                $userRow = $db->prepare("SELECT username, full_name FROM users WHERE id=? AND role='admin'");
                $userRow->execute([$id]);
                $admin = $userRow->fetch();
                if ($admin) {
                    $db->prepare("DELETE FROM users WHERE id=? AND role='admin'")->execute([$id]);
                    logActivity('DELETE_ADMIN', "Deleted admin account: {$admin['full_name']} ({$admin['username']})", 'users', $id);
                    flash('success', "Admin account <strong>{$admin['full_name']}</strong> has been permanently deleted.");
                } else {
                    flash('danger', 'Admin account not found or cannot be deleted.');
                }
            } catch (Exception $e) {
                flash('danger', 'Delete error: ' . $e->getMessage());
            }
        }
        header('Location: admins.php');
        exit;
    }
}

// ─── Fetch all admin accounts ────────────────────────────────────────────────
$adminUsers = $db->query("SELECT id, username, full_name, email, phone, status, created_at, last_login FROM users WHERE role='admin' ORDER BY id ASC")->fetchAll();

$pageTitle = 'Admin Management';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="h3 fw-bold mb-1" style="font-family: 'Outfit';">
            <i class="bi bi-shield-lock-fill text-primary me-2"></i>Admin Account Management
        </h2>
        <div class="text-muted small">Create and manage administrator accounts — Super Administrator only</div>
    </div>
    <button class="btn btn-primary-custom px-4" data-bs-toggle="modal" data-bs-target="#createAdminModal">
        <i class="bi bi-person-plus-fill me-2"></i>Create New Admin
    </button>
</div>

<!-- Admin List Table -->
<div class="card-custom shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-people-fill text-primary me-2"></i>Administrator Accounts</span>
        <span class="badge bg-primary"><?= count($adminUsers) ?> Admin<?= count($adminUsers) !== 1 ? 's' : '' ?></span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($adminUsers)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-person-x fs-1 d-block mb-2"></i>
                No administrator accounts found.
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($adminUsers as $i => $admin): ?>
                    <tr>
                        <td class="text-muted small"><?= $i + 1 ?></td>
                        <td>
                            <span class="fw-bold"><?= htmlspecialchars($admin['full_name']) ?></span>
                            <?php if ((int)$admin['id'] === 1): ?>
                                <span class="badge bg-warning text-dark ms-1 small">Super Admin</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars($admin['username']) ?></code></td>
                        <td class="small"><?= htmlspecialchars($admin['email']) ?></td>
                        <td class="small"><?= htmlspecialchars($admin['phone'] ?? '—') ?></td>
                        <td>
                            <?php if ($admin['status'] === 'active'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted">
                            <?= $admin['last_login'] ? date('d M Y H:i', strtotime($admin['last_login'])) : 'Never' ?>
                        </td>
                        <td>
                            <?php if ((int)$admin['id'] !== 1): ?>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-primary"
                                    onclick="openEditModal(<?= htmlspecialchars(json_encode($admin)) ?>)"
                                    title="Edit Admin">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <form method="POST" action="admins.php"
                                    onsubmit="return confirm('Permanently delete admin account for <?= htmlspecialchars(addslashes($admin['full_name'])) ?>? This cannot be undone.');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_admin">
                                    <input type="hidden" name="id" value="<?= (int)$admin['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Admin">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </form>
                            </div>
                            <?php else: ?>
                                <span class="text-muted small"><i class="bi bi-lock-fill"></i> Protected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ─── Create Admin Modal ──────────────────────────────────────────────── -->
<div class="modal fade" id="createAdminModal" tabindex="-1" aria-labelledby="createAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #0c1f2c 0%, #143347 100%); color:#fff;">
                <h5 class="modal-title fw-bold" id="createAdminModalLabel">
                    <i class="bi bi-person-plus-fill me-2"></i>Create New Admin Account
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="admins.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_admin">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" placeholder="e.g. John Mensah" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" placeholder="e.g. jmensah" required autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="admin@school.edu.gh" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" placeholder="+233...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password" id="createPassword" class="form-control"
                                    placeholder="Min. 6 characters" required autocomplete="new-password" minlength="6">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePw('createPassword', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="createPasswordConfirm" class="form-control"
                                    placeholder="Re-enter password" required autocomplete="new-password" minlength="6">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePw('createPasswordConfirm', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info d-flex gap-2 mt-3 small border-0 bg-info-subtle text-info-emphasis">
                        <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
                        <div>Admin accounts have full access to the system (school settings, teachers, students, marks, reports). Only grant this role to trusted staff.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="bi bi-person-check-fill me-2"></i>Create Admin Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ─── Edit Admin Modal ────────────────────────────────────────────────── -->
<div class="modal fade" id="editAdminModal" tabindex="-1" aria-labelledby="editAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #143347 0%, #1a3a54 100%); color:#fff;">
                <h5 class="modal-title fw-bold" id="editAdminModalLabel">
                    <i class="bi bi-pencil-fill me-2"></i>Edit Admin Account
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="admins.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_admin">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" id="editFullName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Username</label>
                            <input type="text" id="editUsername" class="form-control" disabled>
                            <div class="form-text small">Username cannot be changed after creation.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <input type="tel" name="phone" id="editPhone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Account Status</label>
                            <select name="status" id="editStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <hr class="my-1">
                            <div class="small text-muted fw-bold mb-2"><i class="bi bi-key me-1"></i>Change Password (leave blank to keep current)</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">New Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="editPassword" class="form-control"
                                    placeholder="Leave blank to keep current" autocomplete="new-password" minlength="6">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePw('editPassword', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Confirm New Password</label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="editPasswordConfirm" class="form-control"
                                    placeholder="Re-enter new password" autocomplete="new-password" minlength="6">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePw('editPasswordConfirm', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="bi bi-save me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(admin) {
    document.getElementById('editId').value        = admin.id;
    document.getElementById('editFullName').value  = admin.full_name;
    document.getElementById('editUsername').value  = admin.username;
    document.getElementById('editEmail').value     = admin.email;
    document.getElementById('editPhone').value     = admin.phone || '';
    document.getElementById('editStatus').value    = admin.status;
    document.getElementById('editPassword').value  = '';
    document.getElementById('editPasswordConfirm').value = '';
    new bootstrap.Modal(document.getElementById('editAdminModal')).show();
}

function togglePw(fieldId, btn) {
    const field = document.getElementById(fieldId);
    const icon  = btn.querySelector('i');
    if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        field.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

