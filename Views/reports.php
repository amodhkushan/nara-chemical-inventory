<?php
// Views/reports.php - report catalogue + on-screen report + CSV export
?>

<div class="inventory-page report-page">

    <div class="alert alert-info mb-4">
        <i class="fas fa-circle-info me-2"></i>View a report on screen, print it (or save as PDF from the print dialog), or download it as CSV.
    </div>

    <div class="row g-3 mb-4 no-print" id="reportCards">
        <!-- Report cards loaded via AJAX -->
    </div>

    <div class="inventory-table-container d-none" id="reportPanel">
        <div class="inv-card-header">
            <h5 id="reportTitle"></h5>
            <div class="d-flex gap-2 no-print">
                <a class="btn btn-outline-secondary btn-sm" id="btnCsv" href="#"><i class="fas fa-download me-1"></i> CSV</a>
                <button class="btn btn-outline-secondary btn-sm" id="btnPrint" type="button"><i class="fas fa-print me-1"></i> Print</button>
            </div>
        </div>
        <div class="report-print-only small text-muted mb-2" id="reportPrintMeta"></div>
        <table class="inventory-table" style="font-size: 0.85rem;">
            <thead><tr id="reportHead"></tr></thead>
            <tbody id="reportBody"></tbody>
        </table>
        <div class="text-muted small px-4 py-3 border-top" id="reportFooter"></div>
    </div>

    <div class="alert alert-danger d-none" id="reportError"></div>
</div>

<!-- Toast Container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="toastContainer"></div>
</div>

<!-- CSRF Token for AJAX -->
<input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<!-- Load External JS -->
<script src="/apps/inventory/public/assets/js/inventory-common.js"></script>
<script src="/apps/inventory/public/assets/js/reports.js"></script>
