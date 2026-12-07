<h1>Opret bruger</h1>
<?php foreach ($errors as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" action="<?= e(url('/register')) ?>" class="form narrow">
  <?= Csrf::field() ?>
  <label>Navn <input name="name" maxlength="80" required value="<?= old('name') ?>"></label>
  <label>E-mail <input type="email" name="email" required value="<?= old('email') ?>"></label>
  <label>Adgangskode (min. 8 tegn) <input type="password" name="password" minlength="8" required></label>
  <label>Gentag adgangskode <input type="password" name="password2" minlength="8" required></label>
  <button class="btn" type="submit">Opret bruger</button>
</form>
