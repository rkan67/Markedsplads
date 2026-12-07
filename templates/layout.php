<!doctype html>
<html lang="da">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? '') ?> – <?= e(env('APP_NAME', 'Markedsplads')) ?></title>
<link rel="stylesheet" href="<?= e(url('/css/style.css')) ?>">
</head>
<body>
<header class="top">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('/')) ?>"><?= e(env('APP_NAME', 'Markedsplads')) ?></a>
    <nav>
      <a href="<?= e(url('/listings/new')) ?>" class="btn small">+ Opret annonce</a>
      <?php if ($u = Auth::user()): ?>
        <a href="<?= e(url('/my-listings')) ?>">Mine annoncer</a>
        <a href="<?= e(url('/messages')) ?>">Beskeder<?php
            $unread = (int)Db::value('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0', [$u['id']]);
            echo $unread ? ' <span class="badge">' . $unread . '</span>' : ''; ?></a>
        <?php if ($u['role'] === 'admin'): ?><a href="<?= e(url('/admin')) ?>">Admin</a><?php endif; ?>
        <form method="post" action="<?= e(url('/logout')) ?>" class="inline">
          <?= Csrf::field() ?><button class="link" type="submit">Log ud (<?= e($u['name']) ?>)</button>
        </form>
      <?php else: ?>
        <a href="<?= e(url('/login')) ?>">Log ind</a>
        <a href="<?= e(url('/register')) ?>">Opret bruger</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap">
  <?php if ($f = flash()): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<footer class="wrap foot">© <?= date('Y') ?> <?= e(env('APP_NAME', 'Markedsplads')) ?></footer>
</body>
</html>
