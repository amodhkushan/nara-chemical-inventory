<?php
// Views/receive-chemical.php - register a chemical / receive a new batch (form data + save via AJAX)
$preselect = (int) ($_GET['chemical_id'] ?? 0);
?>

<div class="inventory-page">

<div class="alert alert-danger inv-form-errors" id="formErrors"></div>

<form id="receiveForm" class="row g-4" autocomplete="off" data-preselect="<?php echo $preselect; ?>">
    <div class="col-xl-8">
        <div class="card inventory-form-card">
            <div class="card-header">
                <h4><i class="fas fa-truck-loading me-2"></i>Add / Receive Chemical</h4>
                <small>Create a new chemical record, or log a new batch against an existing one. Each receipt gets its own chemical code.</small>
            </div>
            <div class="card-body">

                <div class="inv-section">
                    <h5 class="inv-step-title"><i class="fas fa-flask"></i>1. Choose the Chemical</h5>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label">Existing chemical</label>
                            <select class="form-select" id="existingChemical" name="existing_chemical_id">
                                <option value="">— New chemical (register below) —</option>
                            </select>
                            <div class="form-text">Selecting an existing chemical skips the master-record fields — you'll only fill in the receipt.</div>
                        </div>
                        <div class="col-md-5 d-flex align-items-end">
                            <span class="text-muted small"><i class="fas fa-circle-info me-1"></i> Multiple receipts of the same chemical are linked, not duplicated.</span>
                        </div>
                    </div>
                </div>

                <div class="inv-section" id="masterRecordSection">
                    <h5 class="inv-step-title"><i class="fas fa-id-card"></i>2. Chemical Master Record <span class="inv-step-note">only when registering a chemical for the first time</span></h5>
                    <?php require INVENTORY_VIEWS . '/partials/master-fields.php'; ?>
                </div>

                <div class="inv-section">
                    <h5 class="inv-step-title"><i class="fas fa-box-open"></i>3. Receiving Details <span class="inv-step-note">as in the manual receiving register</span></h5>
                    <div class="row g-3">

                        <div class="col-12">
                            <div class="inv-info-strip d-flex justify-content-between align-items-center gap-3 flex-wrap">
                                <div>
                                    <div class="inv-info-label">Chemical Code (auto-generated)</div>
                                    <div class="inv-info-value is-code" id="codePreview">—</div>
                                    <div class="text-muted small">Assigned when you save: institution / section / abbreviation / sequence.</div>
                                </div>
                                <div id="sectionWrap" class="d-none" style="min-width:220px;">
                                    <label class="form-label mb-1 small">Laboratory / Section</label>
                                    <select name="lab_section" id="sectionSelect" class="form-select form-select-sm"></select>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Batch / Lot Number <span class="text-danger">*</span></label>
                            <input type="text" name="lot_batch_no" maxlength="100" required class="form-control" placeholder="e.g. ACE-2026-001">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date Received <span class="text-danger">*</span></label>
                            <input type="date" name="received_date" id="receivedDate" required class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Package Integrity</label>
                            <select name="package_integrity" id="integritySelect" class="form-select"></select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Measured By <span class="text-danger">*</span></label>
                            <select id="measureType" class="form-select">
                                <option value="Volume">Volume (L, mL)</option>
                                <option value="Weight">Weight (kg, g, mg)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Unit Pack Size <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="unit_pack_size" id="packSize" required class="form-control" placeholder="e.g. 2.5">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Unit <span class="text-danger">*</span></label>
                            <select name="unit_id" id="unitSelect" class="form-select" required>
                                <option value="">Select unit</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Number of Packs <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="1" name="number_of_packs" id="packCount" required class="form-control" placeholder="e.g. 2" value="1">
                        </div>
                        <div class="col-12 form-text mt-0" id="unitNote"></div>

                        <div class="col-12">
                            <div class="inv-info-strip d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="inv-info-label">Total Received Quantity (pack size &times; packs)</div>
                                    <div class="inv-info-value" id="totalPreview">—</div>
                                </div>
                                <i class="fas fa-calculator" style="font-size:1.4rem;color:#93c5fd;"></i>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control">
                            <div class="form-text">Leave blank if the chemical does not expire.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="supplierSelect" class="form-select" required>
                                <option value="">Select approved supplier</option>
                            </select>
                            <?php if (\Inventory\Helpers\Auth::can('manage')): ?>
                                <div class="form-text"><a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=suppliers">Manage the approved supplier list</a></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Laboratory Code / Reference</label>
                            <input type="text" name="reference_code" maxlength="50" list="refList" class="form-control" placeholder="e.g. LAB-001">
                            <datalist id="refList"></datalist>
                        </div>
                        <div class="col-md-6" id="receivedByWrap">
                            <label class="form-label">Received By</label>
                            <div id="receivedByField"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Remarks</label>
                            <input type="text" name="remarks" class="form-control" placeholder="e.g. Package intact">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2">
                    <a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=dashboard" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4" id="btnSave"><i class="fas fa-check me-1"></i> Save Receipt</button>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="inventory-table-container mb-4">
            <div class="inv-card-header"><h5><i class="fas fa-clock-rotate-left"></i>Recent Receipts</h5></div>
            <table class="inventory-table" style="font-size:0.85rem;"><tbody id="recentBody"></tbody></table>
        </div>

        <div class="alert alert-info">
            <div class="fw-semibold mb-1"><i class="fas fa-circle-info me-2"></i>How receiving works</div>
            <div class="small">Each receipt is stored against its chemical as a separate batch with its own chemical code. The current balance is calculated automatically — it is never typed in. A chemical is always tracked in one unit.</div>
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
<script src="/apps/inventory/public/assets/js/receive-chemical.js"></script>
