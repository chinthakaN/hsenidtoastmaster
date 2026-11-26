<?php
$row = function (string $key, array $o) use ($members) {
    ob_start(); ?>
    <tr>
      <td><input name="o[<?= e($key) ?>][sort_order]" value="<?= (int)($o['sort_order'] ?? 0) ?>" class="w-ord" type="number" aria-label="Order"></td>
      <td><input name="o[<?= e($key) ?>][title]" value="<?= e($o['title'] ?? '') ?>" aria-label="Title" placeholder="e.g. Treasurer"></td>
      <td>
        <select name="o[<?= e($key) ?>][user_id]" aria-label="Member">
          <option value="">— not a website member —</option>
          <?php foreach ($members as $m): ?><option value="<?= (int)$m['id'] ?>"<?= (int)($o['user_id'] ?? 0) === (int)$m['id'] ? ' selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
        </select>
      </td>
      <td><input name="o[<?= e($key) ?>][display_name]" value="<?= e($o['display_name'] ?? '') ?>" aria-label="Name shown" placeholder="Name shown (e.g. TM Jane Silva)"></td>
      <td><input name="o[<?= e($key) ?>][phone]" value="<?= e($o['phone'] ?? '') ?>" aria-label="Phone" class="w-dur" style="width:130px"></td>
      <td><label class="check"><input type="checkbox" name="o[<?= e($key) ?>][show_phone_public]" value="1"<?= !empty($o['show_phone_public']) ? ' checked' : '' ?>> Public</label></td>
      <td><button type="button" class="btn btn-small btn-secondary" data-remove-row>Remove</button></td>
    </tr>
    <?php return ob_get_clean();
};
?>
<h1>Club officers</h1>
<p class="muted">Officers are printed on every agenda with their phone numbers. Phone numbers appear on the public website only when "Public" is ticked — ask the officer first.</p>
<form method="post" class="form">
  <?= csrf_field() ?>
  <div class="table-wrap"><table class="table item-editor">
    <thead><tr><th>Order</th><th>Title</th><th>Member</th><th>Name shown</th><th>Phone</th><th>Phone on website</th><th></th></tr></thead>
    <tbody id="officers"><?php foreach ($officers as $o) { echo $row((string)$o['id'], $o); } ?></tbody>
  </table></div>
  <template id="officers-tpl"><?= $row('__IDX__', ['sort_order' => count($officers) + 1]) ?></template>
  <div class="btn-row">
    <button type="button" class="btn btn-secondary" data-add-row="officers">Add officer</button>
    <button class="btn">Save officers</button>
  </div>
</form>
