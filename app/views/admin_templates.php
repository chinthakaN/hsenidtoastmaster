<h1>Agenda templates</h1>
<p class="muted">A new meeting starts as a copy of a template. Changing a template doesn't change meetings already created.</p>
<div class="table-wrap"><table class="table">
  <tr><th>Template</th><th>Items</th><th></th></tr>
  <?php foreach ($templates as $t): ?>
    <tr>
      <td><a href="<?= e(url('admin_template_edit', ['id' => $t['id']])) ?>"><?= e($t['name']) ?></a></td>
      <td><?= (int)$t['items'] ?></td>
      <td>
        <form method="post" class="inline-form">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <a class="btn btn-small" href="<?= e(url('admin_template_edit', ['id' => $t['id']])) ?>">Edit</a>
          <button class="btn btn-small btn-secondary" name="action" value="duplicate">Copy</button>
          <button class="btn btn-small btn-danger" name="action" value="delete" data-confirm="Delete the template “<?= e($t['name']) ?>”?">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
<h2>New template</h2>
<form method="post" class="inline-form">
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <input name="name" placeholder="Template name" required maxlength="120" aria-label="Template name">
  <button class="btn">Create</button>
</form>
