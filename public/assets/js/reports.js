(function () {

// ===== REPORTS SCRIPT =====

const CONTROLLER_PATH = '/apps/inventory/Controllers/ReportController.php';
const { sendAjax } = window.InvUI;
const esc = window.escapeHtml;

const panel = document.getElementById('reportPanel');
const errorBox = document.getElementById('reportError');

function loadCatalogue() {
    sendAjax(CONTROLLER_PATH, 'getCatalogue').then(res => {
        const wrap = document.getElementById('reportCards');
        if (res.status !== 'success') {
            errorBox.textContent = res.message || 'Could not load the reports.';
            errorBox.classList.remove('d-none');
            return;
        }
        res.data.forEach(r => {
            wrap.insertAdjacentHTML('beforeend', `
                <div class="col-md-6 col-xl-4">
                    <div class="inventory-card h-100 d-flex flex-column gap-2">
                        <div class="d-flex align-items-start gap-3">
                            <div class="inv-detail-icon" style="width:44px;height:44px;font-size:1.1rem;"><i class="fas fa-file-lines"></i></div>
                            <div>
                                <div class="fw-semibold" style="color:var(--inv-primary);">${esc(r.title)}</div>
                                <div class="text-muted small">${esc(r.description)}</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-auto pt-2">
                            <button type="button" class="btn btn-primary btn-sm btn-view" data-type="${esc(r.type)}"><i class="fas fa-eye me-1"></i> View</button>
                            <a class="btn btn-outline-secondary btn-sm" href="${CONTROLLER_PATH}?action=export&type=${encodeURIComponent(r.type)}"><i class="fas fa-download me-1"></i> CSV</a>
                        </div>
                    </div>
                </div>`);
        });
        wrap.querySelectorAll('.btn-view').forEach(b => b.addEventListener('click', () => loadReport(b.dataset.type)));

        const wanted = new URLSearchParams(window.location.search).get('type');
        if (wanted) loadReport(wanted);
    });
}

function loadReport(type) {
    errorBox.classList.add('d-none');
    sendAjax(CONTROLLER_PATH, 'getReport', { type }).then(res => {
        if (res.status !== 'success') {
            errorBox.textContent = res.message || 'Could not load this report.';
            errorBox.classList.remove('d-none');
            return;
        }
        const r = res.data;
        document.getElementById('reportTitle').textContent = r.title;
        document.getElementById('btnCsv').href = `${CONTROLLER_PATH}?action=export&type=${encodeURIComponent(r.type)}`;
        document.getElementById('reportHead').innerHTML = r.columns.map((c, i) => `<th>${esc(c)}</th>`).join('');

        const body = document.getElementById('reportBody');
        body.innerHTML = r.rows.length ? '' : `<tr><td colspan="${r.columns.length}"><div class="inv-empty-state"><i class="fas fa-inbox"></i>No data for this report yet.</div></td></tr>`;
        r.rows.forEach(row => {
            body.insertAdjacentHTML('beforeend', '<tr>' + row.map((v, i) => `<td>${esc(v)}</td>`).join('') + '</tr>');
        });
        document.getElementById('reportFooter').textContent = r.rows.length + ' rows';
        panel.classList.remove('d-none');
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
}

// Print on A4 landscape (see "Report printing" in inventory.css): only the report panel is printed.
function printReport() {
    const meta = document.getElementById('reportPrintMeta');
    if (meta) meta.textContent = 'Chemical Inventory · Printed ' + new Date().toLocaleString();
    document.body.classList.add('report-printing');
    const cleanup = () => {
        document.body.classList.remove('report-printing');
        window.removeEventListener('afterprint', cleanup);
    };
    window.addEventListener('afterprint', cleanup);
    window.print();
}
document.getElementById('btnPrint').addEventListener('click', printReport);

// === INIT ===
loadCatalogue();

})();
