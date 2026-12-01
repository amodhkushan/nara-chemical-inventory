<?php
// Views/manage-suppliers.php - suppliers (same layout as the LIMS Manage Cities page)
?>

<link rel="stylesheet" href="/apps/inventory/public/assets/css/manage-suppliers.css">

<div class="suppliers-container">

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-primary"><i class="fas fa-truck"></i></div>
                <div class="stat-details">
                    <p class="stat-label">Total Suppliers</p>
                    <h3 class="stat-value" id="totalSuppliers">0</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-success"><i class="fas fa-check-circle"></i></div>
                <div class="stat-details">
                    <p class="stat-label">Active</p>
                    <h3 class="stat-value" id="activeSuppliers">0</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon bg-info"><i class="fas fa-pause-circle"></i></div>
                <div class="stat-details">
                    <p class="stat-label">Inactive</p>
                    <h3 class="stat-value" id="inactiveSuppliers">0</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-info py-2 small mb-3">
        <i class="fas fa-circle-info me-1"></i>
        This is the <strong>approved supplier list</strong>. Every chemical receipt must be linked to an active supplier from here;
        mark a supplier inactive to stop new receipts without losing history.
    </div>

    <!-- Filter Card -->
    <div class="suppliers-card-filter suppliers-filters">
        <input type="text" class="form-control" id="searchInput" placeholder="Search suppliers..." style="max-width: 250px;">

        <select class="form-select" id="filterStatus" style="max-width: 180px;">
            <option value="all">All Suppliers</option>
            <option value="active">Active Only</option>
            <option value="inactive">Inactive Only</option>
        </select>

        <select class="form-select" id="sortBy" style="max-width: 170px;">
            <option value="name">Sort by Name</option>
            <option value="receipts">Sort by Receipts</option>
        </select>

        <button id="btnFilter" class="btn btn-suppliers-filter"><i class="fas fa-filter"></i> Filter</button>

        <div class="ms-auto">
            <button class="btn btn-suppliers-new" id="btnNewSupplier"><i class="fas fa-plus"></i> New Supplier</button>
        </div>
    </div>

    <!-- Table -->
    <div class="suppliers-table-container">
        <table class="table suppliers-table">
            <thead>
                <tr>
                    <th style="width: 20%;">Supplier</th>
                    <th style="width: 16%;">Contact</th>
                    <th style="width: 13%;">Phone</th>
                    <th style="width: 17%;">Email</th>
                    <th style="width: 8%;">Receipts</th>
                    <th style="width: 9%;">Status</th>
                    <th style="width: 17%; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="suppliersTableBody">
                <!-- Data loaded via AJAX -->
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="suppliers-modal-overlay" id="modalOverlay">
    <div class="suppliers-modal-form">
        <div class="suppliers-modal-header">
            <h5 id="formTitle">Add New Supplier</h5>
            <button class="btn-close-modal" id="btnCloseModal"><i class="fas fa-times"></i></button>
        </div>

        <form id="supplierForm">
            <input type="hidden" id="supplierId">

            <div class="mb-3">
                <label class="suppliers-form-label">Supplier Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control suppliers-form-control" id="supplierName" maxlength="150" required placeholder="e.g. Sigma Lanka">
                <div class="invalid-feedback" id="supplierNameError"></div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label class="suppliers-form-label">Contact Person</label>
                    <input type="text" class="form-control suppliers-form-control" id="supplierContact" maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="suppliers-form-label">Phone</label>
                    <input type="text" class="form-control suppliers-form-control" id="supplierPhone" maxlength="30" placeholder="+94 11 234 5678">
                </div>
            </div>

            <div class="mb-3">
                <label class="suppliers-form-label">Email</label>
                <input type="email" class="form-control suppliers-form-control" id="supplierEmail" maxlength="150">
            </div>

            <div class="mb-3">
                <label class="suppliers-form-label">Address</label>
                <input type="text" class="form-control suppliers-form-control" id="supplierAddress" maxlength="500">
            </div>

            <div class="mb-3" id="statusGroup">
                <label class="suppliers-form-label">Status</label>
                <select class="form-select suppliers-form-control" id="supplierActive">
                    <option value="1">Active</option>
                    <option value="0">Inactive (hidden from the receive form)</option>
                </select>
            </div>

            <div class="suppliers-modal-footer-btns">
                <button type="button" class="btn btn-secondary" id="btnCancel">Cancel</button>
                <button type="submit" class="btn btn-success" id="btnSave">Save Supplier</button>
                <button type="button" class="btn btn-warning d-none" id="btnUpdate">Update Supplier</button>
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
                <p>Are you sure you want to delete <strong><span id="deleteSupplierName"></span></strong>?</p>
                <p class="text-muted mb-0">A supplier that has receipts cannot be deleted — mark it inactive instead.</p>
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
<script src="/apps/inventory/public/assets/js/manage-suppliers.js"></script>
