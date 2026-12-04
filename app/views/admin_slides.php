<?php
/** @var array $slides @var array $form @var array $errors @var string $today */
$labels = ['showing' => 'Showing', 'scheduled' => 'Scheduled', 'expired' => 'Expired', 'hidden' => 'Hidden'];
$editing = (int)$form['id'] > 0;
?>
<h1>Home slides</h1>
<p class="muted">Photos and announcements shown in the slider at the top of the home page. Slides change every 6 seconds. When no slide of yours is showing, three built-in default slides appear instead.</p>

<?php if ($slides): ?>
<section class="card" style="margin-bottom:22px">
  <h2 style="margin-top:0">Slides <span class="muted" style="font-size:.9rem;font-weight:400">— drag to reorder, then save the order</span></h2>
  <ul class="slide-list" data-sortable="slide-order">
    <?php foreach ($slides as $i => $s): $st = slide_status($s, $today); ?>
      <li class="slide-row" draggable="true" data-id="<?= (int)$s['id'] ?>">
        <span class="drag-handle" aria-hidden="true">⋮⋮</span>
        <img src="<?= e(upload_url($s['image'])) ?>" alt="" loading="lazy">
        <div class="slide-meta">
          <strong><?= e($s['heading'] ?: '(photo only)') ?></strong>
          <span class="badge badge-slide-<?= e($st) ?>"><?= e($labels[$st]) ?></span>
          <div class="muted slide-note">
            <?php if ($s['show_from'] || $s['show_until']): ?>
              <?= $s['show_from'] ? 'From ' . e(nice_date($s['show_from'], 'j M Y')) : 'Now' ?> – <?= $s['show_until'] ? e(nice_date($s['show_until'], 'j M Y')) : 'no end date' ?>
            <?php else: ?>No dates<?php endif; ?>
            <?php if ($s['button_label']): ?> · Button: <?= e($s['button_label']) ?><?php endif; ?>
          </div>
        </div>
        <div class="btn-row slide-actions">
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-secondary btn-small" name="dir" value="up" title="Move up" aria-label="Move up"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
            <button class="btn btn-secondary btn-small" name="dir" value="down" title="Move down" aria-label="Move down"<?= $i === count($slides) - 1 ? ' disabled' : '' ?>>↓</button>
          </form>
          <a class="btn btn-secondary btn-small" href="<?= e(url('admin_slides', ['edit' => $s['id']])) ?>#slide-form">Edit</a>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-secondary btn-small"><?= (int)$s['is_active'] ? 'Hide' : 'Show' ?></button>
          </form>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-danger btn-small" data-confirm="Delete this slide and its image?">Delete</button>
          </form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
  <form method="post" id="slide-order" class="slide-order-form" hidden>
    <?= csrf_field() ?><input type="hidden" name="action" value="order">
    <?php foreach ($slides as $s): ?><input type="hidden" name="ids[]" value="<?= (int)$s['id'] ?>"><?php endforeach; ?>
    <button class="btn">Save order</button> <span class="muted">The new order is not saved yet.</span>
  </form>
</section>
<?php endif; ?>

<h2 id="slide-form"><?= $editing ? 'Edit slide' : 'Add a slide' ?></h2>
<?php if ($errors): ?>
  <div class="flash flash-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form card" action="<?= e(url('admin_slides')) ?>#slide-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
  <fieldset>
    <legend>Image<?= $editing ? '' : ' (required)' ?></legend>
    <?php if ($form['image']): ?><img class="thumb slide-thumb" src="<?= e(upload_url($form['image'])) ?>" alt="Current image"><span class="muted">Choose a new file only to replace it.</span><?php endif; ?>
    <input type="file" name="image" accept="image/png,image/jpeg,image/webp"<?= $editing ? '' : ' required' ?>>
    <p class="muted slide-note">PNG, JPG or WEBP, up to 5 MB. Best size: 1920 × 800 (landscape). Keep the main subject near the centre.</p>
  </fieldset>
  <label>Heading <span class="muted">(leave empty for a photo-only slide; it then shows the club name)</span>
    <input name="heading" value="<?= e($form['heading']) ?>" maxlength="120"></label>
  <label>Text <span class="muted">(optional, up to 300 characters)</span>
    <textarea name="body" maxlength="300" rows="3"><?= e($form['body']) ?></textarea></label>
  <div class="form-row">
    <label>Button label <span class="muted">(optional)</span><input name="button_label" value="<?= e($form['button_label']) ?>" maxlength="40" placeholder="Register now"></label>
    <label>Button link <input type="url" name="button_url" value="<?= e($form['button_url']) ?>" maxlength="255" placeholder="https://"></label>
  </div>
  <div class="form-row">
    <label>Show from <span class="muted">(optional)</span><input type="date" name="show_from" value="<?= e($form['show_from']) ?>"></label>
    <label>Show until <span class="muted">(optional, inclusive)</span><input type="date" name="show_until" value="<?= e($form['show_until']) ?>"></label>
  </div>
  <label class="check"><input type="checkbox" name="is_active" value="1"<?= (int)$form['is_active'] ? ' checked' : '' ?>> Show this slide</label>
  <div class="btn-row">
    <button class="btn"><?= $editing ? 'Save slide' : 'Add slide' ?></button>
    <?php if ($editing): ?><a class="btn btn-secondary" href="<?= e(url('admin_slides')) ?>">Cancel</a><?php endif; ?>
  </div>
</form>
