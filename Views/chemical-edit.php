<?php
// Views/chemical-edit.php - edit a chemical's master record (balances are never editable)
$chemId = (int) ($_GET['id'] ?? 0);
?>

<div class="inventory-page">

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb" style="font-size:0.85rem;">
        <li class="breadcrumb-item"><a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=dashboard" class="text-decoration-none">Inventory</a></li>
        <li class="breadcrumb-item"><a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=chemical-details&id=<?php echo $chemId; ?>" class="text-decoration-none" id="crumbName">Chemical</a></li>
        <li class="breadcrumb-item active text-muted">Edit</li>
    </ol>
</nav>

<div class="alert alert-danger inv-form-errors" id="formErrors"></div>

<form id="editForm" class="card inventory-form-card" style="max-width: 960px;" data-chemical-id="<?php echo $chemId; ?>">
    <div class="card-header">
        <h4><i class="fas fa-pen me-2"></i>Edit Chemical</h4>
        <small>Changes to the master record are written to the audit log. Balances are not editable.</small>
    </div>
    <div class="card-body">
        <h5 class="inv-step-title"><i class="fas fa-id-card"></i>Chemical Master Record</h5>
        <?php require INVENTORY_VIEWS . '/partials/master-fields.php'; ?>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=chemical-details&id=<?php echo $chemId; ?>" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-primary px-4" id="btnSave"><i class="fas fa-check me-1"></i> Save Changes</button>
        </div>
    </div>
</form>

</div><!-- /.inventory-page -->

<!-- Toast Container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="toastContainer"></div>
</div>

<!-- CSRF Token for AJAX -->
<input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<!-- Load External JS -->
<script src="/apps/inventory/public/assets/js/inventory-common.js"></script>
<script src="/apps/inventory/public/assets/js/chemical-edit.js"></script>
