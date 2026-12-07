<h1>Mine annoncer</h1>
<?php if (!$listings): ?>
  <p>Du har ingen annoncer endnu. <a href="<?= e(url('/listings/new')) ?>">Opret din første</a>.</p>
<?php else: ?>
  <?php require ROOT . '/templates/listings/_grid.php'; ?>
<?php endif; ?>
