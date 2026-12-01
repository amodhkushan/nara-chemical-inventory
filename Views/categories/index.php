<div class="co-page-header">
  <div class="co-page-title">Chemical Categories</div>
  <p class="co-page-subtitle">Add or rename the groups used to organise the inventory.</p>
</div>

<form method="post" action="<?= e(url('categories')) ?>" class="co-form-card mb-4">
  <?= csrf_field() ?>
  <div class="card-header"><h5><i class="fas fa-plus me-2 text-primary"></i>Add Category</h5></div>
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-md-4"><label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="category_name" maxlength="100" required class="form-control" value="<?= e(old('category_name')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" value="<?= e(old('description')) ?>"></div>
      <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="fas fa-plus me-1"></i> Add</button></div>
    </div>
  </div>
</form>

<div class="card shadow-sm border-0 rounded-3">
  <div class="card-body p-0"><div class="table-responsive">
    <table class="table table-borderless align-middle mb-0" style="font-size: 0.9rem;">
      <thead class="bg-light text-muted"><tr>
        <th class="ps-3 fw-semibold">Name</th><th class="fw-semibold">Description</th><th class="fw-semibold">Chemicals</th><th class="pe-3 text-end fw-semibold">Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($categories as $c): $fid = 'cat' . (int)$c['category_id']; ?>
        <tr>
          <td class="ps-3" style="width:28%"><input form="<?= $fid ?>" type="text" name="category_name" maxlength="100" required class="form-control form-control-sm" value="<?= e($c['category_name']) ?>"></td>
          <td><input form="<?= $fid ?>" type="text" name="description" class="form-control form-control-sm" value="<?= e($c['description'] ?? '') ?>"></td>
          <td><span class="co-badge co-badge-cat"><?= (int)$c['chem_count'] ?></span></td>
          <td class="pe-3 text-end text-nowrap">
            <form id="<?= $fid ?>" method="post" action="<?= e(url('categories/' . $c['category_id'])) ?>" class="d-inline"><?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-floppy-disk"></i> Save</button></form>
            <form method="post" action="<?= e(url('categories/' . $c['category_id'] . '/delete')) ?>" class="d-inline"
                  onsubmit="return confirm('Delete this category?');"><?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit" <?= $c['chem_count'] > 0 ? 'disabled title="In use by chemicals"' : '' ?>><i class="fas fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
</div>
