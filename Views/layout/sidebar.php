<?php
/**
 * Sidebar (ported from the LIMS sidebar).
 * Menu items declare the permission level they need ('write' | 'manage' | null = any signed-in user),
 * so the menu always agrees with the controllers' requireRole() checks.
 * Expects $user and $activeNav from the layout (BaseController::render / header.php).
 */
$menuItems = [
    ['id' => 'list', 'label' => 'Inventory', 'icon' => 'bi-clipboard2-data', 'url' => url('/')],

    ['id' => 'stock', 'label' => 'Stock Movements', 'icon' => 'bi-arrow-left-right', 'submenu' => [
        ['id' => 'receive', 'label' => 'Receive Chemical', 'url' => url('receive'), 'perm' => 'write'],
        ['id' => 'usage',   'label' => 'Record Usage',     'url' => url('usage'),   'perm' => 'write'],
    ]],

    ['id' => 'reports', 'label' => 'Reports', 'icon' => 'bi-graph-up', 'url' => url('reports')],

    ['id' => 'master-data', 'label' => 'Master Data', 'icon' => 'bi-database', 'submenu' => [
        ['id' => 'categories', 'label' => 'Categories', 'url' => url('categories'), 'perm' => 'manage'],
        ['id' => 'suppliers',  'label' => 'Suppliers',  'url' => url('suppliers'),  'perm' => 'manage'],
    ]],
];

$canSee = fn(array $i): bool => empty($i['perm']) || Auth::can($i['perm']);
$visibleSubs = fn(array $item): array => array_values(array_filter($item['submenu'] ?? [], $canSee));
?>
<div class="sidebar bg-gradient-primary text-white" id="sidebar">
    <button class="sidebar-close-btn" id="sidebarClose" type="button" aria-label="Close sidebar">
        <i class="bi bi-x-lg" style="font-size: 1.25rem;"></i>
    </button>

    <a class="sidebar-brand" href="<?= e(url('/')) ?>">
        <span class="sidebar-brand-icon"><i class="fas fa-flask"></i></span>
        <span>Chemical Inventory<small>Chemistry Laboratory</small></span>
    </a>

    <div class="p-3 bg-white bg-opacity-10">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center fw-semibold" style="width: 40px; height: 40px; min-width: 40px;">
                <?= e($user['initials'] ?? '?') ?>
            </div>
            <div class="flex-grow-1 overflow-hidden">
                <p class="mb-0 small fw-medium text-truncate"><?= e($user['name'] ?? '') ?></p>
                <p class="mb-0 text-white-50" style="font-size: 0.75rem;"><?= e(ucwords(str_replace('_', ' ', $user['role'] ?? ''))) ?></p>
            </div>
        </div>
    </div>

    <nav class="sidebar-nav flex-grow-1 overflow-auto py-3 px-2" aria-label="Main navigation">
        <?php foreach ($menuItems as $item):
            $hasSubmenu = isset($item['submenu']);
            $subs = $hasSubmenu ? $visibleSubs($item) : [];

            if ($hasSubmenu ? !$subs : !$canSee($item)) continue;      // nothing the user may open

            $submenuActive = false;
            foreach ($subs as $s) if ($s['id'] === $activeNav) $submenuActive = true;
            $isItemActive = !$hasSubmenu && $item['id'] === $activeNav;
        ?>
            <div class="nav-item mb-1">
                <?php if ($hasSubmenu): ?>
                    <button class="nav-link w-100 text-start d-flex align-items-center justify-content-between <?= $submenuActive ? 'active' : '' ?>"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#submenu-<?= e($item['id']) ?>"
                        aria-expanded="<?= $submenuActive ? 'true' : 'false' ?>"
                        aria-controls="submenu-<?= e($item['id']) ?>">
                        <div class="d-flex align-items-center gap-2 flex-grow-1 overflow-hidden">
                            <i class="bi <?= e($item['icon']) ?>"></i>
                            <span class="text-truncate"><?= e($item['label']) ?></span>
                        </div>
                        <i class="bi bi-chevron-down submenu-arrow"></i>
                    </button>

                    <div class="collapse <?= $submenuActive ? 'show' : '' ?>" id="submenu-<?= e($item['id']) ?>">
                        <div class="submenu ps-4 mt-1">
                            <?php foreach ($subs as $sub): $subActive = $sub['id'] === $activeNav; ?>
                                <a href="<?= e($sub['url']) ?>"
                                    class="nav-link submenu-link d-flex align-items-center <?= $subActive ? 'active' : '' ?>"
                                    <?= $subActive ? 'aria-current="page"' : '' ?>
                                    title="<?= e($sub['label']) ?>">
                                    <i class="bi bi-circle-fill me-2 flex-shrink-0"></i>
                                    <span class="text-nowrap"><?= e($sub['label']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= e($item['url']) ?>"
                        class="nav-link d-flex align-items-center gap-2 <?= $isItemActive ? 'active' : '' ?>"
                        <?= $isItemActive ? 'aria-current="page"' : '' ?>>
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span class="text-truncate"><?= e($item['label']) ?></span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <?php if (config('auth.logout_url')): ?>
    <div class="sidebar-footer p-2">
        <a href="<?= e(config('auth.logout_url')) ?>" class="nav-link logout-link d-flex align-items-center gap-2">
            <i class="bi bi-box-arrow-right"></i><span>Sign out</span>
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
