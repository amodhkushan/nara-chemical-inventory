<?php
// Views/chemical-details.php - one chemical: balance, batch cards (issue / print label), activity timeline (loaded via AJAX)
use Inventory\Helpers\Auth;
use Inventory\Services\ChemicalCodeService;

$chemId   = (int) ($_GET['id'] ?? 0);
$canWrite = Auth::can('write');
?>

<div class="inventory-page">

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb" style="font-size:0.85rem;">
        <li class="breadcrumb-item"><a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=dashboard" class="text-decoration-none">Inventory</a></li>
        <li class="breadcrumb-item active text-muted" id="crumbName">Chemical</li>
    </ol>
</nav>

<div id="detailError" class="alert alert-danger d-none"></div>

<div class="inv-detail-hero" id="detailHero" data-chemical-id="<?php echo $chemId; ?>" data-can-write="<?php echo $canWrite ? '1' : '0'; ?>"
     data-institution="<?php echo htmlspecialchars(ChemicalCodeService::institution(), ENT_QUOTES, 'UTF-8'); ?>">
    <div class="d-flex justify-content-between flex-wrap gap-3">
        <div class="d-flex gap-3">
            <div class="inv-detail-icon"><i class="fas fa-flask"></i></div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="inv-detail-title" id="chemTitle"></h4>
                    <span id="chemBadges" class="d-flex gap-2 flex-wrap"></span>
                </div>
                <div class="text-muted small mt-1" id="chemSub"></div>
            </div>
        </div>
        <div class="d-flex gap-2 align-self-start flex-wrap">
            <?php if (Auth::can('manage')): ?>
                <a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=chemical-edit&id=<?php echo $chemId; ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-pen me-1"></i> Edit</a>
            <?php endif; ?>
            <?php if ($canWrite): ?>
                <a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=receive&chemical_id=<?php echo $chemId; ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-truck-loading me-1"></i> Receive More</a>
                <a href="<?php echo INVENTORY_ENTRY_URL; ?>?page=usage&chemical_id=<?php echo $chemId; ?>" class="btn btn-primary btn-sm"><i class="fas fa-vial me-1"></i> Record Usage</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="inv-stats">
        <div class="inv-stat"><div class="inv-stat-label">Current Balance</div><div class="inv-stat-value text-primary" id="statBalance">—</div></div>
        <div class="inv-stat is-green"><div class="inv-stat-label">Total Received</div><div class="inv-stat-value" id="statReceived">—</div></div>
        <div class="inv-stat is-red"><div class="inv-stat-label">Total Used</div><div class="inv-stat-value" id="statUsed">—</div></div>
        <div class="inv-stat is-amber"><div class="inv-stat-label">Nearest Expiry</div><div class="inv-stat-value" id="statExpiry">—</div></div>
    </div>

    <div class="inv-meta-row">
        <div><div class="inv-meta-label">Minimum stock level</div><div id="statThreshold">Not set</div></div>
        <div id="remarksBlock" class="d-none"><div class="inv-meta-label">Remarks</div><div id="statRemarks"></div></div>
    </div>
</div>

<!-- Batches -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h5 class="inv-section-heading"><i class="fas fa-boxes-stacked me-2"></i>Batches <span class="text-muted fw-normal" style="font-size:0.9rem;" id="countBatches"></span></h5>
    <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" id="showEmpty">
        <label class="form-check-label small text-muted" for="showEmpty">Show empty batches <span id="emptyCount"></span></label>
    </div>
</div>
<div class="row g-3 mb-4" id="batchCards"></div>

<!-- Activity timeline -->
<div class="inventory-table-container">
    <div class="inv-card-header">
        <h5><i class="fas fa-clock-rotate-left"></i>Activity</h5>
        <div class="inv-segment" id="timelineFilters">
            <button type="button" class="active" data-filter="all">All</button>
            <button type="button" data-filter="received">Received</button>
            <button type="button" data-filter="issued">Issued</button>
        </div>
    </div>
    <ul class="inv-timeline" id="timeline"></ul>
</div>

<?php if ($canWrite): ?>
<!-- Quick issue dialog -->
<div class="modal fade" id="issueModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="issueForm" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-vial me-2 text-primary"></i>Issue from batch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger inv-form-errors" id="issueErrors"></div>
                <div class="inv-info-strip mb-3">
                    <div class="inv-code" id="issueCode">—</div>
                    <div class="small text-muted" id="issueBatchInfo"></div>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label">Quantity Used <span class="text-danger">*</span> <span class="text-muted fw-normal" id="issueUnit"></span></label>
                        <input type="number" step="0.01" min="0.01" id="issueQty" class="form-control" required>
                        <div class="form-text" id="issueWarn"></div>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Date of Use <span class="text-danger">*</span></label>
                        <input type="date" id="issueDate" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Issued By <span class="text-danger">*</span></label>
                        <div id="issueByField"></div>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Issued To <span class="text-danger">*</span></label>
                        <input type="text" id="issueTo" maxlength="150" list="issuePeople" class="form-control" required placeholder="Researcher / analyst">
                        <datalist id="issuePeople"></datalist>
                        <input type="hidden" id="issueToUserId">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Lab Code / Reference</label>
                        <input type="text" id="issueRef" maxlength="50" list="issueRefs" class="form-control">
                        <datalist id="issueRefs"></datalist>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Purpose / Remarks</label>
                        <textarea id="issuePurpose" class="form-control" rows="2" placeholder="e.g. Post-harvest sample analysis"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btnIssueSave"><i class="fas fa-check me-1"></i> Save issue</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Print label dialog -->
<div class="modal fade" id="labelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-barcode me-2 text-primary"></i>Chemical code label</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="labelPreviewBox"></div>
                <div class="d-flex align-items-center gap-3 mt-3">
                    <label class="form-label mb-0" for="labelCopies">Copies (one per container)</label>
                    <input type="number" id="labelCopies" min="1" max="24" value="1" class="form-control" style="max-width:90px;">
                </div>
                <div class="form-text mt-2">Label size 70 × 40 mm. The barcode is Code 128: scanning it into the Chemical Code box on the usage form selects this batch.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnPrintLabel"><i class="fas fa-print me-1"></i> Print</button>
            </div>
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
<script src="/apps/inventory/public/assets/js/inventory-label.js"></script>
<script src="/apps/inventory/public/assets/js/chemical-details.js"></script>
