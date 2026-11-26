<p><a href="<?= e(url('admin_templates')) ?>">← Templates</a></p>
<h1>Edit template</h1>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label>Template name <input name="name" value="<?= e($template['name']) ?>" maxlength="120" required></label>
  <?php require __DIR__ . '/_item_editor.php'; ?>
  <div><button class="btn">Save template</button></div>
</form>
<h2>Preview</h2>
<p class="muted">Times assume the club's usual start, with no speeches or evaluators yet (those items show 00:00 here).</p>
<?php $people = []; require __DIR__ . '/_agenda_table.php'; ?>
