<?php /** Authenticated application shell footer. */ ?>
  </div>
</div>
<div class="modal fade ff-modal" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-body">
        <div class="modal-icon"><i class="bi bi-exclamation-triangle"></i></div>
        <h5 id="confirmModalTitle">Please confirm</h5>
        <p id="confirmModalText">Are you sure you want to continue?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-soft btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger-soft btn-sm" id="confirmModalBtn">Yes, continue</button>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($useCharts): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<script src="<?= e(asset('assets/js/dashboard.js')) ?>"></script>
<script src="<?= e(asset('assets/js/notifications.js')) ?>"></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= e(asset('assets/js/' . $script . '.js')) ?>"></script>
<?php endforeach; ?>
<?php if ($inlineScript !== ''): ?><script><?= $inlineScript ?></script><?php endif; ?>
</body>
</html>
