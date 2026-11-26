<?php
/** Read-only agenda table. Expects $computed and $people (role holders by role code). */
$rules = timing_rules();
$cardsHtml = function (array $c): string {
    return '<span class="cards" title="Green ' . fmt_dur($c['green']) . ', amber ' . fmt_dur($c['amber']) . ', red ' . fmt_dur($c['red']) . '">'
        . '<span class="dot dot-g"></span>' . fmt_dur($c['green']) . ' <span class="dot dot-a"></span>' . fmt_dur($c['amber'])
        . ' <span class="dot dot-r"></span>' . fmt_dur($c['red']) . '</span>';
};
?>
<div class="table-wrap"><table class="table agenda">
  <thead><tr><th>Time</th><th>Item</th><th>Duration</th><th>Role holder</th></tr></thead>
  <tbody>
  <?php foreach (flatten_items($computed['items']) as $it): ?>
    <tr class="<?= $it['depth'] ? 'sub' : '' ?>">
      <td class="num"><?= e(fmt_time($it['start_sec'])) ?></td>
      <td>
        <?= e($it['title']) ?>
        <?php if (!empty($it['card_segment']) && isset($rules[$it['card_segment']])): $r = $rules[$it['card_segment']]; ?>
          <div><?= $cardsHtml(['green' => (int)$r['green_sec'], 'amber' => (int)$r['amber_sec'], 'red' => (int)$r['red_sec']]) ?></div>
        <?php endif; ?>
      </td>
      <td class="num"><?= $it['duration_sec'] ? e(fmt_dur($it['duration_sec'])) : '—' ?></td>
      <td><?= e(holders_text($people, $it['role_code'])) ?></td>
    </tr>
    <?php foreach ($it['speeches'] ?? [] as $n => $s): ?>
      <tr class="sub">
        <td class="num"><?= e(fmt_time($s['start_sec'])) ?></td>
        <td>
          Speech <?= $n + 1 ?>: <strong><?= e($s['speaker_name']) ?></strong>
          <?php if ($s['title']): ?>— “<?= e($s['title']) ?>”<?php endif; ?>
          <div class="muted"><?= e(trim($s['pathway'] . ' · ' . $s['level_project'], ' ·')) ?> · <?= (int)$s['min_minutes'] ?>–<?= (int)$s['max_minutes'] ?> min</div>
          <div><?= $cardsHtml($s['cards']) ?></div>
        </td>
        <td class="num"><?= e(fmt_dur((int)$s['max_minutes'] * 60)) ?></td>
        <td><?= $s['evaluators'] ? 'Evaluator: ' . e(implode(', ', array_column($s['evaluators'], 'name'))) : '<span class="muted">No evaluator</span>' ?></td>
      </tr>
    <?php endforeach; ?>
  <?php endforeach; ?>
    <tr><td class="num"><strong><?= e(fmt_time($computed['end_sec'])) ?></strong></td><td colspan="3"><strong>End of meeting</strong></td></tr>
  </tbody>
</table></div>
