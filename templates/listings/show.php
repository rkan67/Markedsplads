<article class="detail">
  <div class="gallery">
    <?php foreach ($images as $img): ?>
      <a href="<?= e(url('/uploads/' . $img['filename'])) ?>" target="_blank" rel="noopener">
        <img src="<?= e(url('/uploads/' . $img['filename'])) ?>" alt="<?= e($l['title']) ?>">
      </a>
    <?php endforeach; ?>
    <?php if (!$images): ?><div class="noimg">Intet billede</div><?php endif; ?>
  </div>
  <div>
    <h1><?= e($l['title']) ?></h1>
    <p class="price big"><?= e(format_price($l['price'])) ?></p>
    <p class="muted"><?= e($l['category_name']) ?> · Oprettet <?= e(fmt_date($l['created_at'])) ?> · Sælger: <?= e($l['seller_name']) ?></p>
    <div class="desc"><?= nl2br(e($l['description'])) ?></div>

    <?php if ($canEdit): ?>
      <div class="actions">
        <a class="btn" href="<?= e(url('/listings/' . (int)$l['id'] . '/edit')) ?>">Rediger</a>
        <form method="post" class="inline" action="<?= e(url('/listings/' . (int)$l['id'] . '/delete')) ?>"
              onsubmit="return confirm('Slet annoncen permanent?')">
          <?= Csrf::field() ?><button class="btn danger" type="submit">Slet</button>
        </form>
      </div>
    <?php endif; ?>

    <?php if (Auth::id() && Auth::id() !== (int)$l['user_id']): ?>
      <h2>Kontakt sælger</h2>
      <form method="post" class="form" action="<?= e(url('/messages/' . (int)$l['id'] . '/' . (int)$l['user_id'])) ?>">
        <?= Csrf::field() ?>
        <textarea name="body" rows="4" maxlength="2000" required placeholder="Skriv din besked …"></textarea>
        <button class="btn" type="submit">Send besked</button>
      </form>
    <?php elseif (!Auth::id()): ?>
      <p><a href="<?= e(url('/login')) ?>">Log ind</a> for at kontakte sælgeren.</p>
    <?php endif; ?>
  </div>
</article>
