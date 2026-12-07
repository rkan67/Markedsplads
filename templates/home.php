<?php $qs = fn(int $p) => e(url('/?' . http_build_query(array_filter(['q' => $q, 'category' => $cat, 'page' => $p])))); ?>
<form method="get" action="<?= e(url('/')) ?>" class="search">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Søg i annoncer …">
  <select name="category">
    <option value="0">Alle kategorier</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Søg</button>
</form>

<p class="muted"><?= (int)$total ?> annonce<?= $total === 1 ? '' : 'r' ?> fundet</p>
<?php if (!$listings): ?>
  <p>Ingen annoncer matcher din søgning.</p>
<?php else: ?>
  <?php require ROOT . '/templates/listings/_grid.php'; ?>
<?php endif; ?>

<?php if ($pages > 1): ?>
<nav class="pager">
  <?php if ($page > 1): ?><a href="<?= $qs($page - 1) ?>">← Forrige</a><?php endif; ?>
  <span>Side <?= (int)$page ?> af <?= (int)$pages ?></span>
  <?php if ($page < $pages): ?><a href="<?= $qs($page + 1) ?>">Næste →</a><?php endif; ?>
</nav>
<?php endif; ?>
