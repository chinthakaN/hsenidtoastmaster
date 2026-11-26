<?php
$list = function (array $rows) {
    foreach ($rows as $m): ?>
      <a class="card" style="display:block;text-decoration:none;color:inherit" href="<?= e(url('meeting', ['id' => $m['id']])) ?>">
        <div class="muted">Meeting <?= (int)$m['number'] ?> · <?= e($m['meeting_type']) ?></div>
        <strong><?= e($m['theme'] ?: 'Club meeting') ?></strong>
        <div><?= e(nice_date($m['meeting_date'], 'D j M Y')) ?> · <?= e(clock($m['start_time'])) ?></div>
      </a>
    <?php endforeach;
};
?>
<h1>Meetings</h1>
<h2>Coming up</h2>
<?php if ($upcoming): ?><div class="grid grid-3"><?php $list($upcoming); ?></div>
<?php else: ?><p class="muted">No upcoming agenda has been published yet.</p><?php endif; ?>
<?php if ($past): ?>
  <h2>Past meetings</h2>
  <div class="grid grid-3"><?php $list($past); ?></div>
<?php endif; ?>
