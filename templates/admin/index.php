<h1>Administration</h1>

<h2>Kategorier</h2>
<table>
  <tr><th>Navn</th><th>Annoncer</th><th></th></tr>
  <?php foreach ($categories as $c): ?>
  <tr>
    <td><?= e($c['name']) ?></td><td><?= (int)$c['cnt'] ?></td>
    <td><form method="post" class="inline" action="<?= e(url('/admin/categories/' . (int)$c['id'] . '/delete')) ?>"
              onsubmit="return confirm('Slet kategori?')"><?= Csrf::field() ?><button class="link danger">Slet</button></form></td>
  </tr>
  <?php endforeach; ?>
</table>
<form method="post" action="<?= e(url('/admin/categories')) ?>" class="form row">
  <?= Csrf::field() ?><input name="name" maxlength="80" placeholder="Ny kategori" required><button class="btn">Tilføj</button>
</form>

<h2>Brugere</h2>
<table>
  <tr><th>ID</th><th>Navn</th><th>E-mail</th><th>Rolle</th><th>Status</th><th></th></tr>
  <?php foreach ($users as $x): ?>
  <tr>
    <td><?= (int)$x['id'] ?></td><td><?= e($x['name']) ?></td><td><?= e($x['email']) ?></td>
    <td><?= e($x['role']) ?></td><td><?= $x['is_blocked'] ? 'Blokeret' : 'Aktiv' ?></td>
    <td><?php if ($x['role'] !== 'admin'): ?>
      <form method="post" class="inline" action="<?= e(url('/admin/users/' . (int)$x['id'] . '/block')) ?>">
        <?= Csrf::field() ?><button class="link"><?= $x['is_blocked'] ? 'Fjern blokering' : 'Bloker' ?></button></form>
    <?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table>

<h2>Annoncer</h2>
<table>
  <tr><th>ID</th><th>Titel</th><th>Sælger</th><th>Pris</th><th>Oprettet</th><th></th></tr>
  <?php foreach ($listings as $x): ?>
  <tr>
    <td><?= (int)$x['id'] ?></td>
    <td><a href="<?= e(url('/listings/' . (int)$x['id'])) ?>"><?= e($x['title']) ?></a></td>
    <td><?= e($x['seller']) ?></td><td><?= e(format_price($x['price'])) ?></td><td><?= e(fmt_date($x['created_at'])) ?></td>
    <td><form method="post" class="inline" action="<?= e(url('/admin/listings/' . (int)$x['id'] . '/delete')) ?>"
              onsubmit="return confirm('Slet annonce?')"><?= Csrf::field() ?><button class="link danger">Slet</button></form></td>
  </tr>
  <?php endforeach; ?>
</table>
