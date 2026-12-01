(function () {

// ===== CATEGORIES MANAGEMENT SCRIPT =====

const CONTROLLER_PATH = '/apps/inventory/Controllers/CategoryController.php';
const { sendAjax, showToast } = window.InvUI;
const esc = window.escapeHtml;

const modalOverlay = document.getElementById('modalOverlay');
const categoryForm = document.getElementById('categoryForm');
const btnNewCategory = document.getElementById('btnNewCategory');
const btnCloseModal = document.getElementById('btnCloseModal');
const btnCancel = document.getElementById('btnCancel');
const btnSave = document.getElementById('btnSave');
const btnUpdate = document.getElementById('btnUpdate');
const formTitle = document.getElementById('formTitle');
const nameInput = document.getElementById('categoryName');
const nameError = document.getElementById('categoryNameError');
const descInput = document.getElementById('categoryDescription');
const deleteModalEl = document.getElementById('deleteModal');

let deleteCategoryId = null;

// === LOAD STATISTICS ===
function loadStatistics() {
    sendAjax(CONTROLLER_PATH, 'getStatistics').then(res => {
        if (res.status === 'success') {
            document.getElementById('totalCategories').textContent = res.data.total || 0;
            document.getElementById('usedCategories').textContent = res.data.in_use || 0;
            document.getElementById('emptyCategories').textContent = res.data.empty || 0;
        }
    });
}

// === LOAD CATEGORIES ===
function loadCategories() {
    const filters = {
        search: document.getElementById('searchInput').value,
        usage: document.getElementById('filterUsage').value,
        sort: document.getElementById('sortBy').value
    };

    sendAjax(CONTROLLER_PATH, 'fetchAll', filters).then(res => {
        const tbody = document.getElementById('categoriesTableBody');
        tbody.innerHTML = '';

        if (res.status === 'success' && Array.isArray(res.data) && res.data.length > 0) {
            res.data.forEach(cat => {
                tbody.insertAdjacentHTML('beforeend', `
                    <tr data-id="${cat.category_id}" data-name="${esc(cat.category_name)}" data-description="${esc(cat.description || '')}">
                        <td data-label="Category Name:"><strong>${esc(cat.category_name)}</strong></td>
                        <td data-label="Description:">${cat.description ? esc(cat.description) : '<span class="text-muted">—</span>'}</td>
                        <td data-label="Chemicals:"><span class="badge bg-info">${cat.chem_count}</span></td>
                        <td data-label="Actions:" style="text-align: center;">
                            <button class="btn btn-categories-edit btn-edit" title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-categories-delete btn-delete" title="Delete"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`);
            });
            attachRowEvents();
        } else if (res.status === 'success') {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No categories found</td></tr>';
        } else {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">' + esc(res.message || 'Could not load categories') + '</td></tr>';
        }
    });
}

// === VALIDATION ===
function validateName() {
    const val = nameInput.value.trim();
    if (val === '') {
        nameInput.classList.add('is-invalid');
        nameError.textContent = 'Category name is required.';
        nameError.style.display = 'block';
        return false;
    }
    nameInput.classList.remove('is-invalid');
    nameInput.classList.add('is-valid');
    nameError.style.display = 'none';
    return true;
}
function clearValidation() {
    nameInput.classList.remove('is-invalid', 'is-valid');
    nameError.style.display = 'none';
}
nameInput.addEventListener('input', validateName);

// === MODAL CONTROL ===
function openModal(mode) {
    modalOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';

    if (mode === 'create') {
        categoryForm.reset();
        document.getElementById('categoryId').value = '';
        btnSave.classList.remove('d-none');
        btnUpdate.classList.add('d-none');
        formTitle.textContent = 'Add New Category';
    } else {
        btnSave.classList.add('d-none');
        btnUpdate.classList.remove('d-none');
        formTitle.textContent = 'Update Category';
    }
    clearValidation();
}
function closeModal() {
    modalOverlay.classList.remove('active');
    document.body.style.overflow = 'auto';
    categoryForm.reset();
    clearValidation();
}

btnNewCategory.onclick = () => openModal('create');
btnCloseModal.onclick = closeModal;
btnCancel.onclick = closeModal;
modalOverlay.onclick = e => { if (e.target === modalOverlay) closeModal(); };

// === INSERT ===
categoryForm.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validateName()) return;

    sendAjax(CONTROLLER_PATH, 'insert', {
        category_name: nameInput.value.trim(),
        description: descInput.value.trim()
    }).then(res => {
        showToast(res.message, res.status === 'success' ? 'success' : (res.status === 'warning' ? 'warning' : 'danger'));
        if (res.status === 'success') { closeModal(); loadCategories(); loadStatistics(); }
    });
});

// === UPDATE ===
btnUpdate.onclick = function () {
    if (!validateName()) return;

    sendAjax(CONTROLLER_PATH, 'update', {
        category_id: document.getElementById('categoryId').value,
        category_name: nameInput.value.trim(),
        description: descInput.value.trim()
    }).then(res => {
        showToast(res.message, res.status === 'success' ? 'success' : (res.status === 'warning' ? 'warning' : 'danger'));
        if (res.status === 'success') { closeModal(); loadCategories(); loadStatistics(); }
    });
};

// === ROW EVENTS ===
function attachRowEvents() {
    document.querySelectorAll('#categoriesTableBody .btn-edit').forEach(btn => {
        btn.onclick = function () {
            const row = this.closest('tr');
            document.getElementById('categoryId').value = row.dataset.id;
            nameInput.value = row.dataset.name;
            descInput.value = row.dataset.description;
            openModal('edit');
        };
    });

    document.querySelectorAll('#categoriesTableBody .btn-delete').forEach(btn => {
        btn.onclick = function () {
            const row = this.closest('tr');
            deleteCategoryId = row.dataset.id;
            document.getElementById('deleteCategoryName').textContent = row.dataset.name;
            bootstrap.Modal.getOrCreateInstance(deleteModalEl).show();
        };
    });
}

// === DELETE ===
document.getElementById('confirmDeleteBtn').onclick = function () {
    sendAjax(CONTROLLER_PATH, 'delete', { category_id: deleteCategoryId }).then(res => {
        bootstrap.Modal.getOrCreateInstance(deleteModalEl).hide();
        showToast(res.message, res.status === 'success' ? 'success' : (res.status === 'warning' ? 'warning' : 'danger'));
        if (res.status === 'success') { loadCategories(); loadStatistics(); }
    });
};

// === FILTERS ===
document.getElementById('btnFilter').onclick = loadCategories;
document.getElementById('searchInput').addEventListener('input', window.InvUI.debounce(loadCategories, 300));
document.getElementById('filterUsage').addEventListener('change', loadCategories);
document.getElementById('sortBy').addEventListener('change', loadCategories);

// === INIT ===
loadStatistics();
loadCategories();

})();
