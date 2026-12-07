<h1>Samtale med <?= e($other['name']) ?></h1>
<p>Om annoncen: <a href="<?= e(url('/listings/' . (int)$listing['id'])) ?>"><?= e($listing['title']) ?></a></p>
<div class="chat">
<?php foreach ($msgs as $m): ?>
  <div class="msg <?= (int)$m['sender_id'] === $me ? 'mine' : 'theirs' ?>">
    <div><?= nl2br(e($m['body'])) ?></div>
    <small class="muted"><?= e($m['sender_name']) ?> · <?= e(fmt_date($m['created_at'])) ?></small>
  </div>
<?php endforeach; ?>
<?php if (!$msgs): ?><p class="muted">Ingen beskeder endnu.</p><?php endif; ?>
</div>
<form method="post" class="form" action="<?= e(url('/messages/' . (int)$listing['id'] . '/' . (int)$other['id'])) ?>">
  <?= Csrf::field() ?>
  <textarea name="body" rows="4" maxlength="2000" required placeholder="Skriv en besked …"></textarea>
  <button class="btn" type="submit">Send</button>
</form>
