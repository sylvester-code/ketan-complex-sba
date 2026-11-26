<?php
/**
 * KETAN M/A B COMPLEX - Topbar & Main Wrapper Component
 */
$user = currentUser();
$term = getActiveTerm();
$year = getActiveAcademicYear();
// Generate initials for avatar
$initials = '';
$nameParts = explode(' ', $user['full_name'] ?? 'U');
foreach (array_slice($nameParts, 0, 2) as $part) {
    $initials .= strtoupper(mb_substr($part, 0, 1));
}
?>
<main class="app-main">
    <header class="app-topbar no-print">
        <div class="topbar-left">
            <button type="button" class="topbar-toggler" id="sidebarToggle" aria-label="Toggle Sidebar">
                <i class="bi bi-list"></i>
            </button>

            <?php if ($term && $year): ?>
                <div class="term-pill-badge" title="Current Academic Period">
                    <span class="term-pill-dot"></span>
                    <span><?= htmlspecialchars($year['year_name']) ?> &mdash; <?= htmlspecialchars($term['term_name']) ?></span>
                </div>
            <?php else: ?>
                <span class="badge bg-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>No Active Term</span>
            <?php endif; ?>
        </div>

        <div class="topbar-right">
            <!-- Quick Global Student Search -->
            <form action="<?= url('students.php') ?>" method="GET" class="d-none d-md-flex align-items-center topbar-search">
                <div class="input-group input-group-sm" style="width:230px;">
                    <input type="text" name="q" class="form-control" placeholder="Search students…" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </form>

            <!-- User Profile Dropdown -->
            <div class="dropdown">
                <button class="user-profile-btn dropdown-toggle border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="user-avatar-sm"><?= htmlspecialchars($initials ?: 'U') ?></span>
                    <span class="d-none d-sm-inline" style="font-weight:650; font-size:0.84rem; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <?= htmlspecialchars($user['full_name'] ?? 'User') ?>
                    </span>
                    <i class="bi bi-chevron-down" style="font-size:0.65rem; color:#94a3b8;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <!-- Profile card in dropdown -->
                    <li class="px-3 py-2 mb-1">
                        <div class="d-flex align-items-center gap-3">
                            <span class="user-avatar-sm" style="width:42px;height:42px;font-size:1rem;border-radius:14px;flex-shrink:0;"><?= htmlspecialchars($initials ?: 'U') ?></span>
                            <div style="min-width:0;">
                                <div style="font-size:0.88rem;font-weight:700;color:#1e1b4b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px;"><?= htmlspecialchars($user['full_name'] ?? '') ?></div>
                                <div style="font-size:0.73rem;color:#6b7280;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px;"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                                <span class="badge bg-primary mt-1" style="font-size:0.6rem;"><?= htmlspecialchars(ucfirst($user['role'] ?? '')) ?></span>
                            </div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= url('dashboard.php') ?>"><i class="bi bi-speedometer2 me-2 text-indigo-500"></i>Dashboard</a></li>
                    <?php if (isAdmin()): ?>
                        <li><a class="dropdown-item" href="<?= url('settings.php') ?>"><i class="bi bi-sliders me-2"></i>Settings</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                </ul>
            </div>
        </div>
    </header>
    <div class="app-content">
        <!-- Flash Messages -->
        <?php foreach (getFlashes() as $flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show d-flex align-items-center gap-2 mb-3 animate-fade-up" role="alert">
                <?php
                $icon = match($flash['type']) {
                    'success' => 'bi-check-circle-fill',
                    'danger'  => 'bi-exclamation-octagon-fill',
                    'warning' => 'bi-exclamation-triangle-fill',
                    default   => 'bi-info-circle-fill',
                };
                ?>
                <i class="bi <?= $icon ?> flex-shrink-0" style="font-size:1.1rem;"></i>
                <div><?= $flash['message'] ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
