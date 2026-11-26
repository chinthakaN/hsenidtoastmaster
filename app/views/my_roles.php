<h1>My upcoming roles</h1>
<?php if (!$rows): ?>
  <p class="muted">You have no roles in upcoming meetings yet. Talk to the VP Education if you'd like one.</p>
<?php else: ?>
<div class="table-wrap"><table class="table">
  <tr><th>Meeting</th><th>Date</th><th>Role</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php if ($r['status'] === 'published' || is_admin()): ?><a href="<?= e(url('meeting', ['id' => $r['id']])) ?>">Meeting <?= (int)$r['number'] ?><?= $r['theme'] ? ' · ' . e($r['theme']) : '' ?></a>
          <?php else: ?>Meeting <?= (int)$r['number'] ?> <span class="badge badge-draft">Agenda not published yet</span><?php endif; ?></td>
      <td><?= e(nice_date($r['meeting_date'], 'D j M Y')) ?> · <?= e(clock($r['start_time'])) ?></td>
      <td><?= e($r['role']) ?></td>
    </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
