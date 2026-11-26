<h1>Meetings</h1>
<details class="card"<?= $errors || !$meetings ? ' open' : '' ?>>
  <summary><strong>Create a meeting</strong></summary>
  <?php if ($errors): ?>
    <div class="flash flash-error" role="alert" style="margin-top:12px"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" class="form" style="margin-top:12px">
    <?= csrf_field() ?>
    <div class="form-row">
      <label>Meeting number <input type="number" name="number" value="<?= e($v['number']) ?>" min="1" required></label>
      <label>Date <input type="date" name="meeting_date" value="<?= e($v['meeting_date']) ?>" required></label>
      <label>Start time <input type="time" name="start_time" value="<?= e($v['start_time']) ?>" required></label>
    </div>
    <div class="form-row">
      <label>Type
        <select name="meeting_type">
          <?php foreach (['Regular', 'Themed', 'Special', 'Contest', 'Joint'] as $t): ?><option<?= $v['meeting_type'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Theme <input name="theme" value="<?= e($v['theme']) ?>" maxlength="150" placeholder="e.g. Eau de Confidence"></label>
      <label>Agenda template
        <select name="template_id">
          <option value="0">— start empty —</option>
          <?php foreach ($templates as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (string)$t['id'] === $v['template_id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <label>Venue <span class="muted">(leave empty to use the club venue)</span><input name="venue" value="<?= e($v['venue']) ?>" maxlength="255"></label>
    <input type="hidden" name="online_allowed" value="0">
    <label class="check"><input type="checkbox" name="online_allowed" value="1"<?= $v['online_allowed'] === '1' ? ' checked' : '' ?>> Members can also join online</label>
    <div><button class="btn">Create meeting</button></div>
  </form>
</details>

<h2>All meetings</h2>
<?php if (!$meetings): ?>
  <p class="muted">No meetings yet.</p>
<?php else: ?>
<div class="table-wrap"><table class="table">
  <tr><th>No.</th><th>Date</th><th>Theme</th><th>Status</th><th></th></tr>
  <?php foreach ($meetings as $m): ?>
    <tr>
      <td><?= (int)$m['number'] ?></td>
      <td><?= e(nice_date($m['meeting_date'], 'D j M Y')) ?> · <?= e(clock($m['start_time'])) ?></td>
      <td><?= e($m['theme'] ?: $m['meeting_type']) ?></td>
      <td><span class="badge badge-<?= e($m['status']) ?>"><?= e(ucfirst($m['status'])) ?></span></td>
      <td class="btn-row">
        <a class="btn btn-small" href="<?= e(url('admin_meeting_edit', ['id' => $m['id']])) ?>">Edit</a>
        <a class="btn btn-small btn-secondary" href="<?= e(url('agenda_print', ['id' => $m['id']])) ?>" target="_blank" rel="noopener">Print / PDF</a>
        <a class="btn btn-small btn-secondary" href="<?= e(url('agenda_docx', ['id' => $m['id']])) ?>">Word</a>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
