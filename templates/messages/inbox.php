<h1>Beskeder</h1>
<?php if (!$threads): ?>
  <p>Du har ingen beskeder endnu.</p>
<?php else: ?>
<ul class="threads">
<?php foreach ($threads as $t): ?>
  <li>
    <a href="<?= e(url('/messages/' . (int)$t['listing_id'] . '/' . (int)$t['other_id'])) ?>">
      <strong><?= e($t['other_name']) ?></strong> – <?= e($t['title']) ?>
      <?php if ((int)$t['unread'] > 0): ?><span class="badge"><?= (int)$t['unread'] ?> ny</span><?php endif; ?>
      <br><span class="muted"><?= e(mb_strimwidth($t['last']['body'] ?? '', 0, 100, '…')) ?> · <?= e(fmt_date($t['last']['created_at'])) ?></span>
    </a>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
