<?php
// Views/sidebar.php - same markup/behaviour as the LIMS sidebar

use Inventory\Helpers\Auth;
require_once INVENTORY_HELPERS . '/Auth.php';

// $navPage keeps the parent entry highlighted on pages reached from another page (e.g. chemical details)
$currentPage = $navPage ?? (isset($_GET['page']) ? $_GET['page'] : 'dashboard');

// Get user role
$userRole = $user['role'] ?? 'Client';

// Minimal safety fallback for $user data
if (!isset($user)) {
    $user = ['name' => 'User', 'role' => $userRole, 'initials' => 'U'];
}

$menuItems = [
    ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-house-door', 'url' => INVENTORY_ENTRY_URL . '?page=dashboard'],

    ['id' => 'stock-movements', 'label' => 'Stock Movements', 'icon' => 'bi-arrow-left-right', 'submenu' => [
        ['id' => 'receive', 'label' => 'Receive Chemical', 'url' => INVENTORY_ENTRY_URL . '?page=receive'],
        ['id' => 'usage', 'label' => 'Record Usage', 'url' => INVENTORY_ENTRY_URL . '?page=usage']
    ]],

    ['id' => 'reports', 'label' => 'Reports', 'icon' => 'bi-graph-up', 'url' => INVENTORY_ENTRY_URL . '?page=reports'],

    ['id' => 'master-data', 'label' => 'Master Data', 'icon' => 'bi-database', 'submenu' => [
        ['id' => 'categories', 'label' => 'Categories', 'url' => INVENTORY_ENTRY_URL . '?page=categories'],
        ['id' => 'suppliers', 'label' => 'Suppliers', 'url' => INVENTORY_ENTRY_URL . '?page=suppliers']
    ]]
];

/**
 * Permission check for one menu id. Levels come from Middleware/access-control.php ($pageLevels),
 * so the menu always agrees with the page guard. Pages not listed there are open to every signed-in user.
 */
function inventoryHasPermission(string $userRole, string $pageId)
{
    global $pageLevels;
    $level = $pageLevels[$pageId] ?? null;
    return $level === null || Auth::can($level);
}

function isActive(string $menuId, string $currentPage)
{
    return $currentPage === $menuId;
}

function hasActiveSubmenu(array $submenu, string $currentPage, string $userRole)
{
    foreach ($submenu as $item) {
        if (inventoryHasPermission($userRole, $item['id']) && $item['id'] === $currentPage) {
            return true;
        }
    }
    return false;
}

/**
 * Check if user has access to menu item
 * For submenu groups, checks individual sub-items instead of the group ID
 */
function hasAccess(array $item, string $userRole)
{
    if (isset($item['submenu'])) {
        return hasVisibleSubmenu($item['submenu'], $userRole);
    }
    return inventoryHasPermission($userRole, $item['id']);
}

/**
 * Check if submenu has any visible items
 */
function hasVisibleSubmenu(array $submenu, string $userRole)
{
    foreach ($submenu as $item) {
        if (inventoryHasPermission($userRole, $item['id'])) {
            return true;
        }
    }
    return false;
}
?>

<div class="sidebar bg-gradient-primary text-white" id="sidebar">
    <button class="sidebar-close-btn" id="sidebarClose" type="button" aria-label="Close sidebar">
        <i class="bi bi-x-lg" style="font-size: 1.25rem;"></i>
    </button>

    <div class="p-3 bg-white bg-opacity-10">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center fw-semibold" style="width: 40px; height: 40px; min-width: 40px;">
                <?php echo htmlspecialchars($user['initials'] ?? ''); ?>
            </div>
            <div class="flex-grow-1 overflow-hidden">
                <p class="mb-0 small fw-medium text-truncate"><?php echo htmlspecialchars($user['name']); ?></p>
                <p class="mb-0 text-white-50" style="font-size: 0.75rem;"><?php echo htmlspecialchars($user['role']); ?></p>
            </div>
        </div>
    </div>

    <nav class="sidebar-nav flex-grow-1 overflow-auto py-3 px-2">
        <?php foreach ($menuItems as $item):
            // Check if user has access to this menu item
            if (!hasAccess($item, $userRole)) {
                continue;
            }

            $isItemActive = isActive($item['id'], $currentPage);
            $hasSubmenu = isset($item['submenu']);

            // For submenus, check if there are any visible items
            if ($hasSubmenu && !hasVisibleSubmenu($item['submenu'], $userRole)) {
                continue;
            }

            $submenuActive = $hasSubmenu ? hasActiveSubmenu($item['submenu'], $currentPage, $userRole) : false;
        ?>
            <div class="nav-item mb-1">
                <?php if ($hasSubmenu): ?>
                    <button class="nav-link w-100 text-start d-flex align-items-center justify-content-between <?php echo $submenuActive ? 'active' : ''; ?>"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#submenu-<?php echo $item['id']; ?>"
                        aria-expanded="<?php echo $submenuActive ? 'true' : 'false'; ?>"
                        aria-controls="submenu-<?php echo $item['id']; ?>">
                        <div class="d-flex align-items-center gap-2 flex-grow-1 overflow-hidden">
                            <i class="bi <?php echo $item['icon']; ?>"></i>
                            <span class="text-truncate"><?php echo $item['label']; ?></span>
                        </div>
                        <i class="bi bi-chevron-down submenu-arrow"></i>
                    </button>

                    <div class="collapse <?php echo $submenuActive ? 'show' : ''; ?>" id="submenu-<?php echo $item['id']; ?>">
                        <div class="submenu ps-4 mt-1">
                            <?php foreach ($item['submenu'] as $subItem):
                                // Check access for submenu items
                                if (!inventoryHasPermission($userRole, $subItem['id'])) {
                                    continue;
                                }
                            ?>
                                <a href="<?php echo $subItem['url']; ?>"
                                    class="nav-link submenu-link d-flex align-items-center <?php echo isActive($subItem['id'], $currentPage) ? 'active' : ''; ?>"
                                    <?php if (isActive($subItem['id'], $currentPage)) echo 'aria-current="page"'; ?>
                                    title="<?php echo htmlspecialchars($subItem['label']); ?>">
                                    <i class="bi bi-circle-fill me-2 flex-shrink-0" style="font-size: 0.4rem;"></i>
                                    <span class="text-nowrap"><?php echo $subItem['label']; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?php echo $item['url']; ?>"
                        class="nav-link d-flex align-items-center gap-2 <?php echo $isItemActive ? 'active' : ''; ?>"
                        <?php if ($isItemActive) echo 'aria-current="page"'; ?>>
                        <i class="bi <?php echo $item['icon']; ?>"></i>
                        <span class="text-truncate"><?php echo $item['label']; ?></span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </nav>
</div>

<div class="sidebar-overlay" id="sidebarOverlay"></div>