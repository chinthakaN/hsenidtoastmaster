<?php
$m = $meeting;
$tabUrl = fn($t) => url('admin_meeting_edit', ['id' => $m['id'], 'tab' => $t]);
$blocked = has_errors($warnings);
$pathways = ['Dynamic Leadership', 'Engaging Humor', 'Motivational Strategies', 'Persuasive Influence', 'Presentation Mastery', 'Visionary Communication'];
?>
<p><a href="<?= e(url('admin_meetings')) ?>">← Meetings</a></p>
<div class="toolbar">
  <div>
    <h1 style="margin-bottom:0">Meeting <?= (int)$m['number'] ?><?= $m['theme'] ? ' · ' . e($m['theme']) : '' ?></h1>
    <span class="muted"><?= e(nice_date($m['meeting_date'])) ?> · <?= e(clock($m['start_time'])) ?> to <?= e(fmt_time($computed['end_sec'])) ?></span>
    <span class="badge badge-<?= e($m['status']) ?>"><?= e(ucfirst($m['status'])) ?></span>
  </div>
  <div class="btn-row">
    <a class="btn btn-secondary btn-small" href="<?= e(url('agenda_print', ['id' => $m['id']])) ?>" target="_blank" rel="noopener">Print / PDF</a>
    <a class="btn btn-secondary btn-small" href="<?= e(url('agenda_docx', ['id' => $m['id']])) ?>">Word (.docx)</a>
    <form method="post" class="inline-form"><?= csrf_field() ?>
      <?php if ($m['status'] === 'draft'): ?>
        <button class="btn btn-small" name="section" value="publish"<?= $blocked ? ' disabled title="Fix the problems in red first"' : '' ?>>Publish</button>
      <?php else: ?>
        <button class="btn btn-small btn-secondary" name="section" value="unpublish">Unpublish</button>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if ($errors): ?>
  <div class="flash flash-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($warnings): ?>
  <h2 style="margin-top:14px">Check before printing</h2>
  <ul class="warnings">
    <?php foreach ($warnings as $w): ?><li class="<?= e($w['level']) ?>"><?= $w['level'] === 'error' ? 'Must fix: ' : '' ?><?= e($w['message']) ?></li><?php endforeach; ?>
  </ul>
<?php else: ?>
  <div class="flash flash-success">No problems found in this agenda.</div>
<?php endif; ?>

<nav class="tabs" aria-label="Meeting sections">
  <?php foreach ($tabs as $k => $label): ?><a href="<?= e($tabUrl($k)) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
</nav>

<?php if ($tab === 'details'): ?>
  <form method="post" enctype="multipart/form-data" class="form card">
    <?= csrf_field() ?><input type="hidden" name="section" value="details">
    <div class="form-row">
      <label>Meeting number <input type="number" name="number" value="<?= (int)$m['number'] ?>" min="1" required></label>
      <label>Date <input type="date" name="meeting_date" value="<?= e($m['meeting_date']) ?>" required></label>
      <label>Start time <input type="time" name="start_time" value="<?= e(substr($m['start_time'], 0, 5)) ?>" required></label>
    </div>
    <div class="form-row">
      <label>Type
        <select name="meeting_type">
          <?php foreach (['Regular', 'Themed', 'Special', 'Contest', 'Joint'] as $t): ?><option<?= $m['meeting_type'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Theme <input name="theme" value="<?= e($m['theme']) ?>" maxlength="150"></label>
    </div>
    <label>Venue <span class="muted">(empty = club venue: <?= e($club['venue_address'] ?? '') ?>)</span><input name="venue" value="<?= e($m['venue']) ?>" maxlength="255"></label>
    <input type="hidden" name="online_allowed" value="0">
    <label class="check"><input type="checkbox" name="online_allowed" value="1"<?= $m['online_allowed'] ? ' checked' : '' ?>> Members can also join online</label>
    <label>Online meeting link <span class="muted">(shown only to logged-in members)</span><input type="url" name="online_link" value="<?= e($m['online_link']) ?>" maxlength="255"></label>
    <fieldset>
      <legend>Theme banner <span class="muted">(top of the agenda)</span></legend>
      <?php if ($m['banner_image']): ?><img class="thumb" src="<?= e(upload_url($m['banner_image'])) ?>" alt="Current banner">
        <label class="check"><input type="checkbox" name="remove_banner" value="1"> Remove</label><?php endif; ?>
      <input type="file" name="banner_image" accept="image/png,image/jpeg,image/webp,image/gif">
    </fieldset>
    <div class="btn-row"><button class="btn">Save details</button></div>
  </form>
  <form method="post" class="inline-form" style="margin-top:18px"><?= csrf_field() ?>
    <button class="btn btn-small btn-danger" name="section" value="delete" data-confirm="Delete meeting <?= (int)$m['number'] ?> and everything in it?">Delete meeting</button>
  </form>

<?php elseif ($tab === 'agenda'): ?>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="section" value="agenda">
    <?php require __DIR__ . '/_item_editor.php'; ?>
    <div><button class="btn">Save agenda items</button></div>
  </form>
  <h2>How the agenda looks</h2>
  <?php $people = $holders; require __DIR__ . '/_agenda_table.php'; ?>
  <form method="post" class="inline-form" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="section" value="save_template">
    <input name="template_name" placeholder="Template name" maxlength="120" aria-label="Template name">
    <button class="btn btn-small btn-secondary">Save this agenda as a template</button>
  </form>

<?php elseif ($tab === 'roles'): ?>
  <p class="muted">Speakers and speech evaluators are set on the Speeches tab. Choose “Guest” for someone without a website account.</p>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="section" value="roles">
    <div class="table-wrap"><table class="table">
      <tr><th>Role</th><th>Person</th></tr>
      <?php
      $i = 0;
      $byRole = [];
      foreach ($assignments as $a) {
          $byRole[$a['role_code']][] = $a;
      }
      foreach (role_types() as $rt):
          if (in_array($rt['code'], SPEECH_ROLES, true)) continue;
          $list = $byRole[$rt['code']] ?? [];
          $slots = $rt['allows_multiple'] ? max(count($list) + 1, 2) : 1;
          for ($s = 0; $s < $slots; $s++): $a = $list[$s] ?? null; $i++; ?>
            <tr>
              <td><?= $s === 0 ? '<strong>' . e($rt['name']) . '</strong>' . (in_array($rt['code'], REQUIRED_ROLES, true) ? '' : ' <span class="muted">(optional)</span>') : '' ?></td>
              <td><input type="hidden" name="r[<?= $i ?>][role_code]" value="<?= e($rt['code']) ?>"><?= holder_picker("r[$i]", $a['user_id'] ?? null, $a['guest_name'] ?? null, $rt['name']) ?></td>
            </tr>
          <?php endfor;
      endforeach; ?>
    </table></div>
    <p class="muted">Roles that allow several people get an extra empty row each time you save.</p>
    <div><button class="btn">Save roles</button></div>
  </form>

<?php elseif ($tab === 'speeches'): ?>
  <?php
  $speechRow = function (string $k, ?array $s) use ($pathways) {
      $p = "s[$k]";
      ob_start(); ?>
      <tr>
        <td><?= holder_picker($p, $s['user_id'] ?? null, $s['guest_name'] ?? null, 'Speaker') ?></td>
        <td>
          <input name="<?= $p ?>[pathway]" value="<?= e($s['pathway'] ?? '') ?>" list="pathways" placeholder="Pathway" aria-label="Pathway" maxlength="80">
          <input name="<?= $p ?>[level_project]" value="<?= e($s['level_project'] ?? '') ?>" placeholder="Level / project, e.g. L1 P4" aria-label="Level and project" maxlength="40" style="margin-top:4px">
          <input name="<?= $p ?>[title]" value="<?= e($s['title'] ?? '') ?>" placeholder="Speech title (optional)" aria-label="Speech title" maxlength="200" style="margin-top:4px">
        </td>
        <td class="num">
          <input type="number" name="<?= $p ?>[min_minutes]" value="<?= (int)($s['min_minutes'] ?? 5) ?>" min="1" max="60" style="width:64px" aria-label="Minimum minutes"> –
          <input type="number" name="<?= $p ?>[max_minutes]" value="<?= (int)($s['max_minutes'] ?? 7) ?>" min="1" max="60" style="width:64px" aria-label="Maximum minutes"> min
        </td>
        <td>
          <?= eval_picker($p, 1, $s['evaluators'][0] ?? null) ?>
          <div style="margin-top:6px"><?= eval_picker($p, 2, $s['evaluators'][1] ?? null) ?></div>
        </td>
        <td><button type="button" class="btn btn-small btn-secondary" data-remove-row>Remove</button></td>
      </tr>
      <?php return ob_get_clean();
  };
  ?>
  <p class="muted">Timing cards come from each speech's own time range: green at the minimum, amber halfway, red at the maximum (e.g. an Ice Breaker at 4–6 min gets 4:00 / 5:00 / 6:00).</p>
  <datalist id="pathways"><?php foreach ($pathways as $pw): ?><option value="<?= e($pw) ?>"><?php endforeach; ?></datalist>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="section" value="speeches">
    <div class="table-wrap"><table class="table item-editor">
      <thead><tr><th>Speaker</th><th>Pathway &amp; project</th><th>Time</th><th>Evaluators (up to 2)</th><th></th></tr></thead>
      <tbody id="speeches">
        <?php foreach ($speeches as $n => $s) { echo $speechRow((string)$n, $s); } ?>
        <?php if (!$speeches) { echo $speechRow('0', null); } ?>
      </tbody>
    </table></div>
    <template id="speeches-tpl"><?= $speechRow('__IDX__', null) ?></template>
    <div class="btn-row">
      <button type="button" class="btn btn-secondary" data-add-row="speeches">Add speech</button>
      <button class="btn">Save speeches</button>
    </div>
  </form>

<?php elseif ($tab === 'language'): ?>
  <form method="post" enctype="multipart/form-data" class="form card">
    <?= csrf_field() ?><input type="hidden" name="section" value="language">
    <fieldset>
      <legend>Word of the Day</legend>
      <div class="form-row">
        <label>Word <input name="word_of_day" value="<?= e($m['word_of_day']) ?>" maxlength="80"></label>
        <label>Part of speech <input name="word_pos" value="<?= e($m['word_pos']) ?>" maxlength="40" placeholder="e.g. noun"></label>
      </div>
      <label>Meaning <input name="word_meaning" value="<?= e($m['word_meaning']) ?>" maxlength="255"></label>
      <label>Example <input name="word_example" value="<?= e($m['word_example']) ?>" maxlength="255"></label>
    </fieldset>
    <fieldset>
      <legend>Phrase of the Day</legend>
      <div class="form-row">
        <label>Phrase <input name="phrase_of_day" value="<?= e($m['phrase_of_day']) ?>" maxlength="120"></label>
        <label>Type <input name="phrase_type" value="<?= e($m['phrase_type']) ?>" maxlength="40" placeholder="e.g. idiom"></label>
      </div>
      <label>Meaning <input name="phrase_meaning" value="<?= e($m['phrase_meaning']) ?>" maxlength="255"></label>
      <label>Example 1 <input name="phrase_example1" value="<?= e($m['phrase_example1']) ?>" maxlength="255"></label>
      <label>Example 2 <input name="phrase_example2" value="<?= e($m['phrase_example2']) ?>" maxlength="255"></label>
    </fieldset>
    <fieldset>
      <legend>Theme image <span class="muted">(page 2 of the agenda)</span></legend>
      <?php if ($m['theme_image']): ?><img class="thumb" src="<?= e(upload_url($m['theme_image'])) ?>" alt="Current theme image">
        <label class="check"><input type="checkbox" name="remove_theme_image" value="1"> Remove</label><?php endif; ?>
      <input type="file" name="theme_image" accept="image/png,image/jpeg,image/webp,image/gif">
    </fieldset>
    <div><button class="btn">Save</button></div>
  </form>
<?php endif; ?>
