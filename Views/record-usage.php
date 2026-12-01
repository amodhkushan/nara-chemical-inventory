<?php
// Views/record-usage.php - issue / record chemical usage (form data + save via AJAX)
$preselect = (int) ($_GET['chemical_id'] ?? 0);
?>

<div class="inventory-page">

<div class="alert alert-danger inv-form-errors" id="formErrors"></div>

<div class="row g-4">
    <div class="col-xl-7">
        <form id="usageForm" class="card inventory-form-card" autocomplete="off" data-preselect="<?php echo $preselect; ?>">
            <div class="card-header">
                <h4><i class="fas fa-vial me-2"></i>Record Chemical Usage / Issue</h4>
                <small>Log chemical issued from inventory: who released it, who received it, and why. The balance updates automatically.</small>
            </div>
            <div class="card-body">

                <div class="inv-section">
                    <h5 class="inv-step-title"><i class="fas fa-flask"></i>1. Chemical &amp; Batch</h5>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Chemical Code</label>
                            <input type="text" class="form-control text-uppercase" id="codeLookup" list="codeList" placeholder="e.g. NARA/ACL/ACT/01" autocomplete="off">
                            <datalist id="codeList"></datalist>
                            <div class="form-text" id="codeNote">Type or scan a code to pick the chemical and batch, or choose them below.</div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Chemical Name <span class="text-danger">*</span></label>
                            <select class="form-select" id="usageChemical" name="chemical_id" required>
                                <option value="">Select chemical</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Batch / Lot</label>
                            <select class="form-select" id="usageBatch" name="receipt_id">
                                <option value="">Automatic (earliest expiry)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="inv-info-strip d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="inv-info-label">Current Balance</div>
                                    <div class="inv-info-value" id="balancePreview">Select a chemical</div>
                                </div>
                                <i class="fas fa-database" style="font-size:1.4rem;color:#93c5fd;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="inv-section">
                    <h5 class="inv-step-title"><i class="fas fa-scale-balanced"></i>2. Quantity &amp; Date</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Quantity Used <span class="text-danger">*</span> <span class="text-muted fw-normal" id="qtyUnit"></span></label>
                            <input type="number" step="0.01" min="0.01" name="quantity_used" id="usageQty" required class="form-control" placeholder="0.00">
                            <div class="form-text" id="qtyWarn"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date of Use <span class="text-danger">*</span></label>
                            <input type="date" name="usage_date" id="usageDate" required class="form-control">
                        </div>
                    </div>
                </div>

                <div class="inv-section">
                    <h5 class="inv-step-title"><i class="fas fa-user-check"></i>3. Issue Details</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Issued By <span class="text-danger">*</span></label>
                            <div id="issuedByField"></div>
                            <div class="form-text">Staff member releasing / authorising the chemical.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Issued To <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="issuedTo" name="issued_to" maxlength="150" list="peopleList" required placeholder="Researcher / analyst receiving it">
                            <datalist id="peopleList"></datalist>
                            <input type="hidden" name="issued_to_user_id" id="issuedToUserId">
                            <div class="form-text">Pick a staff member or type a name.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lab Code / Reference</label>
                            <input type="text" name="reference_code" maxlength="50" list="refList" class="form-control" placeholder="e.g. LR-3301">
                            <datalist id="refList"></datalist>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Purpose / Remarks</label>
                            <textarea name="purpose_remarks" class="form-control" rows="2" placeholder="e.g. Post-harvest sample analysis"></textarea>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2">
                    <a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=dashboard" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4" id="btnSave"><i class="fas fa-check me-1"></i> Save Usage Record</button>
                </div>
            </div>
        </form>
    </div>

    <div class="col-xl-5">
        <div class="inventory-table-container">
            <div class="inv-card-header">
                <h5><i class="fas fa-clipboard-list"></i>Recent Usage</h5>
                <span class="inv-badge inv-badge-cat" id="recentCount">0 entries</span>
            </div>
            <table class="inventory-table" style="font-size:0.85rem;">
                <thead><tr><th>Chemical</th><th>Issued By &rarr; To</th><th class="text-end">Qty</th></tr></thead>
                <tbody id="recentBody"></tbody>
            </table>
        </div>
    </div>
</div>

</div><!-- /.inventory-page -->

<!-- Toast Container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="toastContainer"></div>
</div>

<!-- CSRF Token for AJAX -->
<input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<!-- Load External JS -->
<script src="/apps/inventory/public/assets/js/inventory-common.js"></script>
<script src="/apps/inventory/public/assets/js/record-usage.js"></script>
