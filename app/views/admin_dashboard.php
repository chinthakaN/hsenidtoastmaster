<h1>Dashboard</h1>
<div class="grid grid-3">
  <div class="card"><div class="muted">Approved members</div><div class="stat"><?= $stats['members'] ?></div></div>
  <div class="card"><div class="muted">Waiting for approval</div><div class="stat"><?= count($pending) ?></div></div>
  <div class="card"><div class="muted">Meetings created</div><div class="stat"><?= $stats['meetings'] ?></div></div>
</div>

<h2>Next meeting</h2>
<?php if ($next): ?>
  <div class="card next-meeting">
    <div class="toolbar">
      <div>
        <strong>Meeting <?= e($next['number']) ?></strong> · <?= e(nice_date($next['meeting_date'])) ?> · <?= e(clock($next['start_time'])) ?>
        <span class="badge badge-<?= e($next['status']) ?>"><?= e(ucfirst($next['status'])) ?></span>
        <?php if ($next['theme']): ?><div class="theme"><?= e($next['theme']) ?></div><?php endif; ?>
      </div>
      <a class="btn" href="<?= e(url('admin_meeting_edit', ['id' => $next['id']])) ?>">Open meeting</a>
    </div>
    <?php if ($warnings): ?>
      <ul class="warnings">
        <?php foreach ($warnings as $w): ?><li class="<?= e($w['level']) ?>"><?= e($w['message']) ?></li><?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="muted">No problems found in this agenda.</p>
    <?php endif; ?>
  </div>
<?php else: ?>
  <p>No upcoming meeting yet. <a href="<?= e(url('admin_meetings')) ?>">Create one</a>.</p>
<?php endif; ?>

<h2>Waiting for approval</h2>
<?php if ($pending): ?>
  <div class="table-wrap"><table class="table">
    <tr><th>Name</th><th>Email</th><th>Registered</th><th></th></tr>
    <?php foreach ($pending as $p): ?>
      <tr>
        <td><?= e($p['name']) ?></td><td><?= e($p['email']) ?></td><td><?= e(nice_date($p['created_at'], 'j M Y')) ?></td>
        <td>
          <form method="post" action="<?= e(url('admin_users')) ?>" class="inline-form">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="btn btn-small" name="action" value="approve">Approve</button>
            <button class="btn btn-small btn-secondary" name="action" value="reject">Reject</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php else: ?>
  <p class="muted">Nobody is waiting.</p>
<?php endif; ?>
