<div class="co-page-header">
  <div class="co-page-title">Reports</div>
  <p class="co-page-subtitle">View on screen, print (or save as PDF from the print dialog), or download as CSV.</p>
</div>
<div class="row g-3">
  <?php foreach ($types as $key => [$title, $desc]): ?>
    <div class="col-md-6 col-xl-4">
      <div class="card shadow-sm border-0 rounded-3 h-100"><div class="card-body d-flex flex-column">
        <h6 class="fw-bold"><i class="fas fa-file-lines me-2 text-primary"></i><?= e($title) ?></h6>
        <p class="text-muted small flex-grow-1"><?= e($desc) ?></p>
        <div class="d-flex gap-2">
          <a class="btn btn-sm btn-primary" href="<?= e(url('reports/' . $key)) ?>"><i class="fas fa-eye me-1"></i> View</a>
          <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('reports/' . $key . '?format=csv')) ?>"><i class="fas fa-download me-1"></i> CSV</a>
        </div>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>
