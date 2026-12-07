<?php $editing = isset($listing['id']); ?>
<h1><?= e($title) ?></h1>
<?php foreach ($errors as $er): ?><div class="flash err"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data"
      action="<?= e(url($editing ? '/listings/' . (int)$listing['id'] . '/edit' : '/listings')) ?>" class="form">
  <?= Csrf::field() ?>
  <label>Titel <input name="title" maxlength="120" required value="<?= e($listing['title']) ?>"></label>
  <label>Kategori
    <select name="category_id" required>
      <option value="">Vælg …</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (int)$listing['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Pris (kr.) <input name="price" inputmode="decimal" required value="<?= e($listing['price']) ?>"></label>
  <label>Beskrivelse <textarea name="description" rows="8" maxlength="5000" required><?= e($listing['description']) ?></textarea></label>

  <?php if ($images): ?>
    <p>Nuværende billeder:</p>
    <div class="thumbs">
    <?php foreach ($images as $img): ?>
      <figure>
        <img src="<?= e(url('/uploads/' . $img['filename'])) ?>" alt="">
        <button class="link danger" type="submit" form="delimg<?= (int)$img['id'] ?>">Slet</button>
      </figure>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (count($images) < $maxFiles): ?>
  <label>Tilføj billeder (JPG, PNG, WEBP, GIF – maks. <?= (int)$maxFiles ?> i alt)
    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
  </label>
  <?php endif; ?>
  <button class="btn" type="submit"><?= $editing ? 'Gem ændringer' : 'Opret annonce' ?></button>
</form>

<?php if ($editing): foreach ($images as $img): ?>
  <form id="delimg<?= (int)$img['id'] ?>" method="post" class="inline"
        action="<?= e(url('/listings/' . (int)$listing['id'] . '/images/' . (int)$img['id'] . '/delete')) ?>">
    <?= Csrf::field() ?>
  </form>
<?php endforeach; endif; ?>
