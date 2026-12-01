<div class="co-page-header">
  <div class="co-page-title">Suppliers</div>
  <p class="co-page-subtitle">Vendors chemicals are bought from. Pick one when receiving a batch. Mark a supplier inactive to hide it from the receive form without losing history.</p>
</div>

<form method="post" action="<?= e(url('suppliers')) ?>" class="co-form-card mb-4">
  <?= csrf_field() ?>
  <div class="card-header"><h5><i class="fas fa-plus me-2 text-primary"></i>Add Supplier</h5></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="supplier_name" maxlength="150" required class="form-control" value="<?= e(old('supplier_name')) ?>"></div>
      <div class="col-md-4"><label class="form-label">Contact person</label>
        <input type="text" name="contact_person" maxlength="100" class="form-control" value="<?= e(old('contact_person')) ?>"></div>
      <div class="col-md-4"><label class="form-label">Phone</label>
        <input type="text" name="phone" maxlength="30" class="form-control" value="<?= e(old('phone')) ?>"></div>
      <div class="col-md-4"><label class="form-label">Email</label>
        <input type="email" name="email" maxlength="150" class="form-control" value="<?= e(old('email')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Address</label>
        <input type="text" name="address" maxlength="500" class="form-control" value="<?= e(old('address')) ?>"></div>
      <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit"><i class="fas fa-plus me-1"></i> Add</button></div>
    </div>
  </div>
</form>

<div class="card shadow-sm border-0 rounded-3">
  <div class="card-body p-0"><div class="table-responsive">
    <table class="table table-borderless align-middle mb-0" style="font-size: 0.9rem; min-width: 980px;">
      <thead class="bg-light text-muted"><tr>
        <th class="ps-3 fw-semibold">Name</th><th class="fw-semibold">Contact</th><th class="fw-semibold">Phone</th>
        <th class="fw-semibold">Email</th><th class="fw-semibold">Address</th><th class="fw-semibold">Active</th>
        <th class="fw-semibold">Receipts</th><th class="pe-3 text-end fw-semibold">Actions</th>
      </tr></thead>
      <tbody>
      <?php if (!$suppliers): ?><tr><td colspan="8"><div class="co-empty-state"><i class="fas fa-truck"></i>No suppliers yet.</div></td></tr><?php endif; ?>
      <?php foreach ($suppliers as $s): $fid = 'sup' . (int)$s['supplier_id']; ?>
        <tr>
          <td class="ps-3" style="width:20%"><input form="<?= $fid ?>" type="text" name="supplier_name" maxlength="150" required class="form-control form-control-sm" value="<?= e($s['supplier_name']) ?>"></td>
          <td><input form="<?= $fid ?>" type="text" name="contact_person" maxlength="100" class="form-control form-control-sm" value="<?= e($s['contact_person'] ?? '') ?>"></td>
          <td><input form="<?= $fid ?>" type="text" name="phone" maxlength="30" class="form-control form-control-sm" value="<?= e($s['phone'] ?? '') ?>"></td>
          <td><input form="<?= $fid ?>" type="email" name="email" maxlength="150" class="form-control form-control-sm" value="<?= e($s['email'] ?? '') ?>"></td>
          <td><input form="<?= $fid ?>" type="text" name="address" maxlength="500" class="form-control form-control-sm" value="<?= e($s['address'] ?? '') ?>"></td>
          <td>
            <select form="<?= $fid ?>" name="is_active" class="form-select form-select-sm">
              <option value="1" <?= $s['is_active'] ? 'selected' : '' ?>>Active</option>
              <option value="0" <?= !$s['is_active'] ? 'selected' : '' ?>>Inactive</option>
            </select>
          </td>
          <td><span class="co-badge co-badge-cat"><?= (int)$s['receipt_count'] ?></span></td>
          <td class="pe-3 text-end text-nowrap">
            <form id="<?= $fid ?>" method="post" action="<?= e(url('suppliers/' . $s['supplier_id'])) ?>" class="d-inline"><?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-floppy-disk"></i> Save</button></form>
            <form method="post" action="<?= e(url('suppliers/' . $s['supplier_id'] . '/delete')) ?>" class="d-inline"
                  onsubmit="return confirm('Delete this supplier?');"><?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit" <?= $s['receipt_count'] > 0 ? 'disabled title="Has receipts - mark inactive instead"' : '' ?>><i class="fas fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
</div>
