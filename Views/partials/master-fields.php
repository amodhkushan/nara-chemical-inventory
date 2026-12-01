<?php
// Views/partials/master-fields.php - chemical master-record fields, shared by "Receive new chemical" and "Edit chemical".
// Category / brand lists are filled by the page script (InventoryController getEditData / ReceiveController getFormData).
?>
<div class="row g-3">
    <div class="col-md-7">
        <label class="form-label">Chemical Name <span class="text-danger">*</span></label>
        <input type="text" name="chemical_name" maxlength="150" class="form-control" placeholder="e.g. Acetone">
    </div>
    <div class="col-md-5">
        <label class="form-label">Category <span class="text-danger">*</span></label>
        <select name="category_id" class="form-select" id="categorySelect">
            <option value="">Select category</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Chemical Abbreviation <span class="text-danger">*</span></label>
        <input type="text" name="abbreviation" id="abbreviationInput" maxlength="6" class="form-control text-uppercase" placeholder="e.g. ACT" autocomplete="off">
        <div class="form-text">Used in the chemical code, e.g. ACT &rarr; NARA/ACL/ACT/01. Suggested from the name. Existing codes never change.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label">CAS Number</label>
        <input type="text" name="cas_number" maxlength="50" class="form-control" placeholder="e.g. 67-64-1">
        <div class="form-text">Leave blank if not available.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label">Brand / Manufacturer</label>
        <input type="text" name="brand_name" maxlength="100" list="brandList" class="form-control" placeholder="e.g. Merck">
        <datalist id="brandList"></datalist>
    </div>
    <div class="col-md-4">
        <label class="form-label">Concentration</label>
        <input type="text" name="concentration" maxlength="50" class="form-control" placeholder="e.g. 37%, 0.1 M">
    </div>
    <div class="col-md-4">
        <label class="form-label">Minimum Stock Level</label>
        <input type="number" step="0.01" min="0" name="minimum_stock_threshold" class="form-control" placeholder="0 = no alert">
        <div class="form-text">Flagged as low stock at or below this, in the chemical's unit.</div>
    </div>
    <div class="col-12">
        <label class="form-label">General Remarks</label>
        <textarea name="general_remarks" class="form-control" rows="2" placeholder="Storage notes, hazard notes, etc."></textarea>
    </div>
</div>
