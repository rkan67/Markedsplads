<h1>Log ind</h1>
<?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/login')) ?>" class="form narrow">
  <?= Csrf::field() ?>
  <label>E-mail <input type="email" name="email" required autofocus value="<?= old('email') ?>"></label>
  <label>Adgangskode <input type="password" name="password" required></label>
  <button class="btn" type="submit">Log ind</button>
</form>
<p>Ingen bruger? <a href="<?= e(url('/register')) ?>">Opret dig her</a>.</p>
