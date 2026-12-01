(function () {

// ===== INVENTORY DASHBOARD SCRIPT =====

const CONTROLLER_PATH = '/apps/inventory/Controllers/InventoryController.php';
const { sendAjax, showToast, stockBadge, expiryBadge, pageUrl, debounce } = window.InvUI;

const tbody = document.getElementById('chemicalTableBody');
const searchInput = document.getElementById('searchInput');
const filterCategory = document.getElementById('filterCategory');
const filterStock = document.getElementById('filterStock');
const filterExpiry = document.getElementById('filterExpiry');
const btnClear = document.getElementById('btnClear');

let sortKey = 'name';          // name | balance
let sortDir = 'asc';

// === LOAD STATISTICS ===
function loadStatistics() {
    sendAjax(CONTROLLER_PATH, 'getStatistics').then(res => {
        if (res.status === 'success') {
            document.getElementById('kpiTotal').textContent = res.data.total || 0;
            document.getElementById('kpiLow').textContent = res.data.low || 0;
            document.getElementById('kpiExpiring').textContent = res.data.expiring || 0;
            document.getElementById('kpiCategories').textContent = res.data.categories || 0;
        }
    });
}

// === LOAD CATEGORY FILTER ===
function loadFilters() {
    sendAjax(CONTROLLER_PATH, 'getFilters').then(res => {
        if (res.status !== 'success') return;
        res.data.categories.forEach(c => {
            const o = document.createElement('option');
            o.value = c.category_id;
            o.textContent = c.category_name;
            filterCategory.appendChild(o);
        });
    });
}

function hasFilter() {
    return searchInput.value.trim() !== '' || filterCategory.value || filterStock.value || filterExpiry.value;
}

function updateSortIcons() {
    ['name', 'balance'].forEach(k => {
        const icon = document.getElementById('sortIcon-' + k);
        icon.className = 'fas ' + (sortKey === k ? (sortDir === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort');
    });
}

// === LOAD CHEMICALS ===
function loadChemicals() {
    const filters = {
        search: searchInput.value.trim(),
        category: filterCategory.value,
        stock: filterStock.value,
        expiry: filterExpiry.value,
        sort: sortKey + '_' + sortDir
    };
    btnClear.classList.toggle('d-none', !hasFilter());
    updateSortIcons();

    sendAjax(CONTROLLER_PATH, 'fetchAll', filters).then(res => {
        tbody.innerHTML = '';
        if (res.status !== 'success') {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">' + window.escapeHtml(res.message || 'Could not load chemicals') + '</td></tr>';
            return;
        }
        document.getElementById('resultCount').textContent = res.total + (res.total === 1 ? ' chemical' : ' chemicals');

        if (!res.data.length) {
            tbody.innerHTML = `<tr><td colspan="6"><div class="inv-empty-state"><i class="fas fa-flask"></i>${
                hasFilter() ? 'No chemicals match these filters.' : 'No chemicals yet. Receive your first chemical to get started.'}</div></td></tr>`;
            return;
        }

        res.data.forEach(c => {
            const flagged = c.stock_state === 'low' || c.expiry_state === 'soon' || c.expiry_state === 'expired';
            const nameLine = c.chemical_name + (c.concentration ? ' · ' + c.concentration : '');
            const url = pageUrl('chemical-details', { id: c.chemical_id });
            tbody.insertAdjacentHTML('beforeend', `
                <tr class="${flagged ? 'inv-row-flag' : ''}" data-id="${c.chemical_id}">
                    <td>
                        <div class="inv-name"><a href="${url}">${window.escapeHtml(nameLine)}</a></div>
                        <span class="inv-sub">${window.escapeHtml(c.brand_name || '')}${c.abbreviation ? (c.brand_name ? ' · ' : '') + 'Code ' + window.escapeHtml(c.abbreviation) : ''}</span>
                    </td>
                    <td><span class="inv-badge inv-badge-cat">${window.escapeHtml(c.category_name)}</span></td>
                    <td>${c.cas_number ? window.escapeHtml(c.cas_number) : '<span class="inv-dash">—</span>'}</td>
                    <td>${stockBadge(c)}</td>
                    <td>${expiryBadge(c.expiry_state, c.nearest_expiry_fmt)}</td>
                    <td class="text-end"><a href="${url}" class="inv-btn-icon" title="View chemical"><i class="fas fa-eye"></i> View</a></td>
                </tr>`);
        });
    });
}

// === EVENTS ===
document.getElementById('btnFilter').addEventListener('click', loadChemicals);
btnClear.addEventListener('click', () => {
    searchInput.value = '';
    filterCategory.value = filterStock.value = filterExpiry.value = '';
    loadChemicals();
});
[filterCategory, filterStock, filterExpiry].forEach(el => el.addEventListener('change', loadChemicals));
searchInput.addEventListener('input', debounce(loadChemicals, 300));
searchInput.addEventListener('keydown', e => { if (e.key === 'Enter') loadChemicals(); });

document.querySelectorAll('th.inv-sort').forEach(th => th.addEventListener('click', () => {
    const k = th.dataset.sort;
    if (sortKey === k) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
    else { sortKey = k; sortDir = 'asc'; }
    loadChemicals();
}));

// === INIT ===
loadStatistics();
loadFilters();
loadChemicals();

})();
