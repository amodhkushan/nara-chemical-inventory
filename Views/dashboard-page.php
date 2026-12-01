<?php
// Views/dashboard-page.php - inventory dashboard (KPI cards + searchable chemical list, loaded via AJAX)
use Inventory\Helpers\Auth;
use Inventory\Config\Settings;
?>

<div class="inventory-page">

    <!-- KPI strip -->
    <div class="kpi-grid mb-4">
        <div class="kpi-card border-top-primary shadow-sm"><div class="kpi-content w-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="kpi-title">Total Chemicals</div>
                <div class="kpi-icon bg-primary-light text-primary"><i class="fas fa-flask"></i></div>
            </div>
            <div class="kpi-value" id="kpiTotal">0</div>
            <div class="kpi-subtitle">Unique master records</div>
        </div></div>
        <div class="kpi-card border-top-danger shadow-sm"><div class="kpi-content w-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="kpi-title">Low Stock</div>
                <div class="kpi-icon bg-danger-light text-danger"><i class="fas fa-battery-quarter"></i></div>
            </div>
            <div class="kpi-value text-danger" id="kpiLow">0</div>
            <div class="kpi-subtitle">At or below minimum level</div>
        </div></div>
        <div class="kpi-card border-top-warning shadow-sm"><div class="kpi-content w-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="kpi-title">Expiring Soon</div>
                <div class="kpi-icon bg-warning-light text-warning"><i class="fas fa-hourglass-half"></i></div>
            </div>
            <div class="kpi-value" style="color:var(--warning)" id="kpiExpiring">0</div>
            <div class="kpi-subtitle">Within <?php echo (int) Settings::get('app.expiry_warning_days', 30); ?> days or overdue</div>
        </div></div>
        <div class="kpi-card border-top-info shadow-sm"><div class="kpi-content w-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="kpi-title">Categories</div>
                <div class="kpi-icon bg-info-light text-info"><i class="fas fa-tags"></i></div>
            </div>
            <div class="kpi-value" id="kpiCategories">0</div>
            <div class="kpi-subtitle">Active chemical groups</div>
        </div></div>
    </div>

    <!-- Filters -->
    <div class="inventory-filters">
        <div class="inv-search">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" class="form-control" placeholder="Search chemicals" title="Search by name, CAS number, brand, lot number or chemical code">
        </div>
        <select id="filterCategory" class="form-select"><option value="">All categories</option></select>
        <select id="filterStock" class="form-select">
            <option value="">All stock</option>
            <option value="in_stock">In stock</option>
            <option value="low">Low stock</option>
            <option value="out">No stock</option>
        </select>
        <select id="filterExpiry" class="form-select">
            <option value="">Any expiry</option>
            <option value="expired">Expired</option>
            <option value="soon">Expiring soon</option>
            <option value="ok">In date</option>
            <option value="none">No expiry date</option>
        </select>
        <button type="button" id="btnFilter" class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i> Filter</button>
        <button type="button" id="btnClear" class="btn btn-outline-secondary d-none" title="Clear filters"><i class="fas fa-times"></i></button>
        <?php if (Auth::can('write')): ?>
            <div class="inv-filters-end">
                <a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=receive" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Receive Chemical</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="inv-result-count" id="resultCount"></div>

    <!-- Inventory table -->
    <div class="inventory-table-container">
        <table class="inventory-table">
            <thead>
                <tr>
                    <th class="inv-sort" data-sort="name">Chemical <i class="fas fa-sort" id="sortIcon-name"></i></th>
                    <th>Category</th>
                    <th>CAS No.</th>
                    <th class="inv-sort" data-sort="balance">Balance <i class="fas fa-sort" id="sortIcon-balance"></i></th>
                    <th>Expiry</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody id="chemicalTableBody">
                <!-- Data loaded via AJAX -->
            </tbody>
        </table>
    </div>
</div>

<!-- Toast Container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="toastContainer"></div>
</div>

<!-- CSRF Token for AJAX -->
<input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<!-- Load External JS -->
<script src="/apps/inventory/public/assets/js/inventory-common.js"></script>
<script src="/apps/inventory/public/assets/js/dashboard-page.js"></script>
