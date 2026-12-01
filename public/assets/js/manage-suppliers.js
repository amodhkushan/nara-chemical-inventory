(function () {

// ===== SUPPLIERS MANAGEMENT SCRIPT =====

const CONTROLLER_PATH = '/apps/inventory/Controllers/SupplierController.php';
const { sendAjax, showToast } = window.InvUI;
const esc = window.escapeHtml;

const modalOverlay = document.getElementById('modalOverlay');
const supplierForm = document.getElementById('supplierForm');
const btnNewSupplier = document.getElementById('btnNewSupplier');
const btnCloseModal = document.getElementById('btnCloseModal');
const btnCancel = document.getElementById('btnCancel');
const btnSave = document.getElementById('btnSave');
const btnUpdate = document.getElementById('btnUpdate');
const formTitle = document.getElementById('formTitle');
const deleteModalEl = document.getElementById('deleteModal');

const f = {
    id: document.getElementById('supplierId'),
    name: document.getElementById('supplierName'),
    contact: document.getElementById('supplierContact'),
    phone: document.getElementById('supplierPhone'),
    email: document.getElementById('supplierEmail'),
    address: document.getElementById('supplierAddress'),
    active: document.getElementById('supplierActive')
};
const nameError = document.getElementById('supplierNameError');

let deleteSupplierId = null;
let suppliersById = {};

const toastType = res => res.status === 'success' ? 'success' : (res.status === 'warning' ? 'warning' : 'danger');

function payload() {
    return {
        supplier_name: f.name.value.trim(),
        contact_person: f.contact.value.trim(),
        phone: f.phone.value.trim(),
        email: f.email.value.trim(),
        address: f.address.value.trim(),
        is_active: f.active.value
    };
}

// === LOAD STATISTICS ===
function loadStatistics() {
    sendAjax(CONTROLLER_PATH, 'getStatistics').then(res => {
        if (res.status === 'success') {
            document.getElementById('totalSuppliers').textContent = res.data.total || 0;
            document.getElementById('activeSuppliers').textContent = res.data.active || 0;
            document.getElementById('inactiveSuppliers').textContent = res.data.inactive || 0;
        }
    });
}

// === LOAD SUPPLIERS ===
function loadSuppliers() {
    const filters = {
        search: document.getElementById('searchInput').value,
        status: document.getElementById('filterStatus').value,
        sort: document.getElementById('sortBy').value
    };

    sendAjax(CONTROLLER_PATH, 'fetchAll', filters).then(res => {
        const tbody = document.getElementById('suppliersTableBody');
        tbody.innerHTML = '';
        suppliersById = {};

        if (res.status === 'success' && Array.isArray(res.data) && res.data.length > 0) {
            res.data.forEach(s => {
                suppliersById[s.supplier_id] = s;
                const statusLabel = s.is_active == 1
                    ? '<span class="badge badge-status bg-success">Active</span>'
                    : '<span class="badge badge-status bg-secondary">Inactive</span>';
                tbody.insertAdjacentHTML('beforeend', `
                    <tr data-id="${s.supplier_id}">
                        <td data-label="Supplier:"><strong>${esc(s.supplier_name)}</strong>${s.address ? '<div class="text-muted small">' + esc(s.address) + '</div>' : ''}</td>
                        <td data-label="Contact:">${s.contact_person ? esc(s.contact_person) : '<span class="text-muted">—</span>'}</td>
                        <td data-label="Phone:">${s.phone ? esc(s.phone) : '<span class="text-muted">—</span>'}</td>
                        <td data-label="Email:">${s.email ? esc(s.email) : '<span class="text-muted">—</span>'}</td>
                        <td data-label="Receipts:"><span class="badge bg-info">${s.receipt_count}</span></td>
                        <td data-label="Status:">${statusLabel}</td>
                        <td data-label="Actions:" style="text-align: center;">
                            <button class="btn btn-suppliers-edit btn-edit" title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-suppliers-edit btn-toggle" title="${s.is_active == 1 ? 'Deactivate' : 'Activate'}"><i class="fas ${s.is_active == 1 ? 'fa-toggle-on' : 'fa-toggle-off'}"></i></button>
                            <button class="btn btn-suppliers-delete btn-delete" title="Delete"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`);
            });
            attachRowEvents();
        } else if (res.status === 'success') {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No suppliers found</td></tr>';
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">' + esc(res.message || 'Could not load suppliers') + '</td></tr>';
        }
    });
}

// === VALIDATION ===
function validateName() {
    if (f.name.value.trim() === '') {
        f.name.classList.add('is-invalid');
        nameError.textContent = 'Supplier name is required.';
        nameError.style.display = 'block';
        return false;
    }
    f.name.classList.remove('is-invalid');
    f.name.classList.add('is-valid');
    nameError.style.display = 'none';
    return true;
}
function clearValidation() {
    f.name.classList.remove('is-invalid', 'is-valid');
    nameError.style.display = 'none';
}
f.name.addEventListener('input', validateName);

// === MODAL CONTROL ===
function openModal(mode) {
    modalOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';

    if (mode === 'create') {
        supplierForm.reset();
        f.id.value = '';
        f.active.value = '1';
        btnSave.classList.remove('d-none');
        btnUpdate.classList.add('d-none');
        formTitle.textContent = 'Add New Supplier';
    } else {
        btnSave.classList.add('d-none');
        btnUpdate.classList.remove('d-none');
        formTitle.textContent = 'Update Supplier';
    }
    clearValidation();
}
function closeModal() {
    modalOverlay.classList.remove('active');
    document.body.style.overflow = 'auto';
    supplierForm.reset();
    clearValidation();
}

btnNewSupplier.onclick = () => openModal('create');
btnCloseModal.onclick = closeModal;
btnCancel.onclick = closeModal;
modalOverlay.onclick = e => { if (e.target === modalOverlay) closeModal(); };

// === INSERT ===
supplierForm.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validateName()) return;

    sendAjax(CONTROLLER_PATH, 'insert', payload()).then(res => {
        showToast(res.message, toastType(res));
        if (res.status === 'success') { closeModal(); loadSuppliers(); loadStatistics(); }
    });
});

// === UPDATE ===
btnUpdate.onclick = function () {
    if (!validateName()) return;

    sendAjax(CONTROLLER_PATH, 'update', { supplier_id: f.id.value, ...payload() }).then(res => {
        showToast(res.message, toastType(res));
        if (res.status === 'success') { closeModal(); loadSuppliers(); loadStatistics(); }
    });
};

// === ROW EVENTS ===
function attachRowEvents() {
    document.querySelectorAll('#suppliersTableBody .btn-edit').forEach(btn => {
        btn.onclick = function () {
            const s = suppliersById[this.closest('tr').dataset.id];
            f.id.value = s.supplier_id;
            f.name.value = s.supplier_name;
            f.contact.value = s.contact_person || '';
            f.phone.value = s.phone || '';
            f.email.value = s.email || '';
            f.address.value = s.address || '';
            f.active.value = String(s.is_active);
            openModal('edit');
        };
    });

    document.querySelectorAll('#suppliersTableBody .btn-toggle').forEach(btn => {
        btn.onclick = function () {
            const s = suppliersById[this.closest('tr').dataset.id];
            sendAjax(CONTROLLER_PATH, 'toggleStatus', { supplier_id: s.supplier_id, is_active: s.is_active == 1 ? 0 : 1 }).then(res => {
                showToast(res.message, toastType(res));
                if (res.status === 'success') { loadSuppliers(); loadStatistics(); }
            });
        };
    });

    document.querySelectorAll('#suppliersTableBody .btn-delete').forEach(btn => {
        btn.onclick = function () {
            const s = suppliersById[this.closest('tr').dataset.id];
            deleteSupplierId = s.supplier_id;
            document.getElementById('deleteSupplierName').textContent = s.supplier_name;
            bootstrap.Modal.getOrCreateInstance(deleteModalEl).show();
        };
    });
}

// === DELETE ===
document.getElementById('confirmDeleteBtn').onclick = function () {
    sendAjax(CONTROLLER_PATH, 'delete', { supplier_id: deleteSupplierId }).then(res => {
        bootstrap.Modal.getOrCreateInstance(deleteModalEl).hide();
        showToast(res.message, toastType(res));
        if (res.status === 'success') { loadSuppliers(); loadStatistics(); }
    });
};

// === FILTERS ===
document.getElementById('btnFilter').onclick = loadSuppliers;
document.getElementById('searchInput').addEventListener('input', window.InvUI.debounce(loadSuppliers, 300));
document.getElementById('filterStatus').addEventListener('change', loadSuppliers);
document.getElementById('sortBy').addEventListener('change', loadSuppliers);

// === INIT ===
loadStatistics();
loadSuppliers();

})();
