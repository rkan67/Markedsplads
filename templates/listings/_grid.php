<div class="grid">
<?php foreach ($listings as $l): ?>
  <a class="card" href="<?= e(url('/listings/' . (int)$l['id'])) ?>">
    <?php if (!empty($l['image'])): ?>
      <img src="<?= e(url('/uploads/' . $l['image'])) ?>" alt="" loading="lazy">
    <?php else: ?>
      <div class="noimg">Intet billede</div>
    <?php endif; ?>
    <div class="body">
      <strong><?= e($l['title']) ?></strong>
      <span class="price"><?= e(format_price($l['price'])) ?></span>
      <span class="muted"><?= e($l['category_name']) ?></span>
    </div>
  </a>
<?php endforeach; ?>
</div>
