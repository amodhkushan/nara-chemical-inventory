<?php
// Views/manage-categories.php - chemical categories (same layout as the LIMS Manage Cities page)
?>

<link rel="stylesheet" href="/apps/inventory/public/assets/css/manage-categories.css">

<div class="categories-container">

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-primary"><i class="fas fa-tags"></i></div>
                <div class="stat-details">
                    <p class="stat-label">Total Categories</p>
                    <h3 class="stat-value" id="totalCategories">0</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-success"><i class="fas fa-check-circle"></i></div>
                <div class="stat-details">
                    <p class="stat-label">In Use</p>
                    <h3 class="stat-value" id="usedCategories">0</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-info"><i class="fas fa-inbox"></i></div>
                <div class="stat-details">
                    <p class="stat-label">Empty</p>
                    <h3 class="stat-value" id="emptyCategories">0</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="categories-card-filter categories-filters">
        <input type="text" class="form-control" id="searchInput" placeholder="Search categories..." style="max-width: 250px;">

        <select class="form-select" id="filterUsage" style="max-width: 180px;">
            <option value="all">All Categories</option>
            <option value="used">In Use</option>
            <option value="empty">Empty</option>
        </select>

        <select class="form-select" id="sortBy" style="max-width: 170px;">
            <option value="name">Sort by Name</option>
            <option value="chemicals">Sort by Chemicals</option>
        </select>

        <button id="btnFilter" class="btn btn-categories-filter"><i class="fas fa-filter"></i> Filter</button>

        <div class="ms-auto">
            <button class="btn btn-categories-new" id="btnNewCategory"><i class="fas fa-plus"></i> New Category</button>
        </div>
    </div>

    <!-- Table -->
    <div class="categories-table-container">
        <table class="table categories-table">
            <thead>
                <tr>
                    <th style="width: 28%;">Category Name</th>
                    <th style="width: 40%;">Description</th>
                    <th style="width: 12%;">Chemicals</th>
                    <th style="width: 20%; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="categoriesTableBody">
                <!-- Data loaded via AJAX -->
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="categories-modal-overlay" id="modalOverlay">
    <div class="categories-modal-form">
        <div class="categories-modal-header">
            <h5 id="formTitle">Add New Category</h5>
            <button class="btn-close-modal" id="btnCloseModal"><i class="fas fa-times"></i></button>
        </div>

        <form id="categoryForm">
            <input type="hidden" id="categoryId">

            <div class="mb-3">
                <label class="categories-form-label">Category Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control categories-form-control" id="categoryName" name="categoryName" maxlength="100" required placeholder="e.g. Acids">
                <div class="invalid-feedback" id="categoryNameError"></div>
            </div>

            <div class="mb-3">
                <label class="categories-form-label">Description</label>
                <input type="text" class="form-control categories-form-control" id="categoryDescription" name="categoryDescription" maxlength="255" placeholder="Optional">
            </div>

            <div class="categories-modal-footer-btns">
                <button type="button" class="btn btn-secondary" id="btnCancel">Cancel</button>
                <button type="submit" class="btn btn-success" id="btnSave">Save Category</button>
                <button type="button" class="btn btn-warning d-none" id="btnUpdate">Update Category</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirm Deletion</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong><span id="deleteCategoryName"></span></strong>?</p>
                <p class="text-muted mb-0">A category that still has chemicals cannot be deleted.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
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
<script src="/apps/inventory/public/assets/js/manage-categories.js"></script>
