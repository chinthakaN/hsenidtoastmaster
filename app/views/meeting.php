<?php $m = $meeting; ?>
<?php if ($m['status'] !== 'published'): ?><div class="flash flash-warning">Draft — only admins can see this page.</div><?php endif; ?>
<?php if ($m['banner_image']): ?><img class="banner" src="<?= e(upload_url($m['banner_image'])) ?>" alt=""><?php endif; ?>
<div class="toolbar">
  <div>
    <div class="muted">Meeting <?= (int)$m['number'] ?> · <?= e($m['meeting_type']) ?></div>
    <h1 style="margin:0"><?= e($m['theme'] ?: 'Club meeting') ?></h1>
    <div><?= e(nice_date($m['meeting_date'])) ?> · <?= e(clock($m['start_time'])) ?> – <?= e(fmt_time($computed['end_sec'])) ?></div>
    <div class="muted"><?= e($m['venue'] ?: $club['venue_address']) ?><?= $m['online_allowed'] ? ' · members can also join online' : '' ?></div>
    <?php if ($m['online_allowed'] && $m['online_link'] && current_user()): ?>
      <p><a class="btn btn-small" href="<?= e($m['online_link']) ?>" rel="noopener">Join online</a></p>
    <?php endif; ?>
  </div>
  <div class="btn-row">
    <a class="btn btn-secondary btn-small" href="<?= e(url('agenda_print', ['id' => $m['id']])) ?>" target="_blank" rel="noopener">Printable agenda (PDF)</a>
    <a class="btn btn-secondary btn-small" href="<?= e(url('agenda_docx', ['id' => $m['id']])) ?>">Word</a>
  </div>
</div>

<h2>Agenda</h2>
<?php $people = $holders; require __DIR__ . '/_agenda_table.php'; ?>

<?php if ($m['word_of_day'] || $m['phrase_of_day']): ?>
<div class="grid grid-2" style="margin-top:22px">
  <?php if ($m['word_of_day']): ?>
    <section class="card">
      <div class="muted">Word of the Day</div>
      <h3 style="margin-top:4px"><?= e($m['word_of_day']) ?> <span class="muted">(<?= e($m['word_pos']) ?>)</span></h3>
      <p><?= e($m['word_meaning']) ?></p>
      <?php if ($m['word_example']): ?><p class="muted"><em>“<?= e($m['word_example']) ?>”</em></p><?php endif; ?>
    </section>
  <?php endif; ?>
  <?php if ($m['phrase_of_day']): ?>
    <section class="card">
      <div class="muted">Phrase of the Day</div>
      <h3 style="margin-top:4px"><?= e($m['phrase_of_day']) ?> <span class="muted">(<?= e($m['phrase_type']) ?>)</span></h3>
      <p><?= e($m['phrase_meaning']) ?></p>
      <?php foreach (array_filter([$m['phrase_example1'], $m['phrase_example2']]) as $ex): ?><p class="muted"><em>“<?= e($ex) ?>”</em></p><?php endforeach; ?>
    </section>
  <?php endif; ?>
</div>
<?php endif; ?>
