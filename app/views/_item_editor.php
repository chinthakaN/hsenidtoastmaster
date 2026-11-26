<?php
/**
 * Agenda item editor. Expects $rows (DB rows from template_items or meeting_items).
 * Durations are typed as m:ss. Sub-items pick a saved top-level item as parent.
 */
$topLevel = array_values(array_filter($rows, fn($r) => $r['parent_id'] === null));
usort($rows, function ($a, $b) use ($rows) {
    $pa = $a['parent_id'] ?? $a['id'];
    $pb = $b['parent_id'] ?? $b['id'];
    $byId = array_column($rows, null, 'id');
    $oa = [(int)($byId[$pa]['sort_order'] ?? 0), (int)$pa, $a['parent_id'] === null ? 0 : 1, (int)$a['sort_order'], (int)$a['id']];
    $ob = [(int)($byId[$pb]['sort_order'] ?? 0), (int)$pb, $b['parent_id'] === null ? 0 : 1, (int)$b['sort_order'], (int)$b['id']];
    return $oa <=> $ob;
});
$segments = timing_rules();
$itemRow = function (string $key, array $r) use ($topLevel, $segments) {
    $k = 'items[' . e($key) . ']';
    ob_start(); ?>
  <tr class="<?= !empty($r['parent_id']) ? 'sub' : '' ?>">
    <td><input class="w-ord" type="number" name="<?= $k ?>[sort_order]" value="<?= (int)($r['sort_order'] ?? 0) ?>" aria-label="Order"></td>
    <td>
      <input class="w-title" name="<?= $k ?>[title]" value="<?= e($r['title'] ?? '') ?>" aria-label="Title" maxlength="200">
      <div style="margin-top:4px">
        <select name="<?= $k ?>[parent_id]" aria-label="Part of">
          <option value="">Top-level item</option>
          <?php foreach ($topLevel as $p): if ((string)$p['id'] === $key) continue; ?>
            <option value="<?= (int)$p['id'] ?>"<?= (int)($r['parent_id'] ?? 0) === (int)$p['id'] ? ' selected' : '' ?>>Part of: <?= e(mb_strimwidth($p['title'], 0, 40, '…')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </td>
    <td><input class="w-dur" name="<?= $k ?>[dur]" value="<?= e(dur_value(isset($r['duration_sec']) ? (int)$r['duration_sec'] : 0)) ?>" aria-label="Duration" placeholder="m:ss"></td>
    <td><?= role_select("{$k}[role_code]", $r['role_code'] ?? null) ?></td>
    <td>
      <select name="<?= $k ?>[kind]" aria-label="Type">
        <option value="normal">Normal</option>
        <option value="speech_block"<?= ($r['kind'] ?? '') === 'speech_block' ? ' selected' : '' ?>>Prepared speeches</option>
      </select>
      <div class="muted" style="margin-top:4px">Intro per speech <input class="w-dur" name="<?= $k ?>[intro]" value="<?= e(dur_value(isset($r['intro_sec']) ? (int)$r['intro_sec'] : 0)) ?>" placeholder="m:ss" aria-label="Intro per speech"></div>
    </td>
    <td>
      <input class="w-dur" name="<?= $k ?>[per_each]" value="<?= e(dur_value(isset($r['per_each_sec']) ? (int)$r['per_each_sec'] : null)) ?>" placeholder="m:ss" aria-label="Time per person">
      <div style="margin-top:4px"><?= role_select("{$k}[per_each_role]", $r['per_each_role'] ?? null) ?></div>
    </td>
    <td><input class="w-dur" name="<?= $k ?>[override]" value="<?= e(dur_value(isset($r['override_sec']) ? (int)$r['override_sec'] : null)) ?>" placeholder="auto" aria-label="Fixed total"></td>
    <td>
      <select name="<?= $k ?>[card_segment]" aria-label="Timing cards">
        <option value="">—</option>
        <?php foreach ($segments as $code => $s): ?><option value="<?= e($code) ?>"<?= ($r['card_segment'] ?? '') === $code ? ' selected' : '' ?>><?= e($s['label']) ?></option><?php endforeach; ?>
      </select>
    </td>
    <td><button type="button" class="btn btn-small btn-secondary" data-remove-row>Remove</button></td>
  </tr>
<?php return ob_get_clean();
};
?>
<div class="table-wrap"><table class="table item-editor">
  <thead><tr>
    <th>Order</th><th>Item</th><th>Duration</th><th>Role shown</th><th>Type</th>
    <th title="Duration = this time × number of people in the role">Per person</th>
    <th title="Leave empty to calculate">Fixed total</th><th>Cards</th><th></th>
  </tr></thead>
  <tbody id="items"><?php foreach ($rows as $r) { echo $itemRow((string)$r['id'], $r); } ?></tbody>
</table></div>
<template id="items-tpl"><?= $itemRow('__IDX__', ['sort_order' => 999, 'duration_sec' => 60]) ?></template>
<p class="muted">
  Durations are minutes:seconds (e.g. <code>2:30</code>). An item with sub-items takes the sum of its sub-items.
  "Prepared speeches" takes each speech's maximum time plus the intro time. "Per person" multiplies by the number of people in the chosen role.
  "Fixed total" overrides the calculation (a warning shows if it is too short). To nest a new item, save it first, then choose "Part of".
</p>
<button type="button" class="btn btn-secondary" data-add-row="items">Add item</button>
