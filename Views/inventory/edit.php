<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb" style="font-size:0.85rem;">
    <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>" class="text-decoration-none">Inventory</a></li>
    <li class="breadcrumb-item"><a href="<?= e(url('chemicals/' . $chem['chemical_id'])) ?>" class="text-decoration-none"><?= e($chem['chemical_name']) ?></a></li>
    <li class="breadcrumb-item active text-muted">Edit</li>
  </ol>
</nav>
<div class="co-page-header"><div class="co-page-title">Edit Chemical</div>
  <p class="co-page-subtitle">Changes to the master record are written to the audit log. Balances are not editable.</p></div>

<form method="post" action="<?= e(url('chemicals/' . $chem['chemical_id'])) ?>" class="co-form-card" style="max-width: 900px;">
  <?= csrf_field() ?>
  <div class="card-header"><h5><i class="fas fa-id-card me-2 text-primary"></i>Chemical Master Record</h5></div>
  <div class="card-body">
    <?php $m = ['chemical_name' => $chem['chemical_name'], 'category_id' => $chem['category_id'], 'cas_number' => $chem['cas_number'],
                'brand_name' => $chem['brand_name'], 'concentration' => $chem['concentration'],
                'minimum_stock_threshold' => $chem['minimum_stock_threshold'], 'general_remarks' => $chem['general_remarks']];
          require APP_ROOT . '/Views/partials/master-fields.php'; ?>
    <div class="d-flex justify-content-end gap-2 mt-4">
      <a href="<?= e(url('chemicals/' . $chem['chemical_id'])) ?>" class="btn btn-outline-secondary px-4">Cancel</a>
      <button type="submit" class="btn btn-primary px-4"><i class="fas fa-check me-1"></i> Save Changes</button>
    </div>
  </div>
</form>
