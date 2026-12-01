<div class="co-empty-state py-5">
  <i class="fas fa-triangle-exclamation"></i>
  <h4 class="fw-bold"><?= (int)$code ?></h4>
  <p><?= e($message) ?></p>
  <a href="<?= e(url('/')) ?>" class="btn btn-primary">Back to inventory</a>
</div>
