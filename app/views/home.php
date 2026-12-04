<?php if (!empty($slides)): require __DIR__ . '/_slider.php'; else: ?>
<section class="hero">
  <h1><?= e($club['name']) ?></h1>
  <p><?= e($club['about_text'] ?: 'A Toastmasters club where members build confidence in speaking and leadership.') ?></p>
  <div class="btn-row">
    <?php if ($bundle): ?><a class="btn" href="<?= e(url('meeting', ['id' => $bundle['meeting']['id']])) ?>">See the next meeting</a><?php endif; ?>
    <?php if (!current_user()): ?><a class="btn btn-secondary" href="<?= e(url('register')) ?>">Join the club website</a><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<div class="grid grid-2">
  <section class="card next-meeting">
    <h2 style="margin-top:0">Next meeting</h2>
    <?php if ($bundle): $m = $bundle['meeting']; ?>
      <div class="muted">Meeting <?= (int)$m['number'] ?> · <?= e($m['meeting_type']) ?></div>
      <?php if ($m['theme']): ?><div class="theme"><?= e($m['theme']) ?></div><?php endif; ?>
      <dl class="kv">
        <dt>Date</dt><dd><?= e(nice_date($m['meeting_date'])) ?></dd>
        <dt>Time</dt><dd><?= e(clock($m['start_time'])) ?> – <?= e(fmt_time($bundle['computed']['end_sec'])) ?></dd>
        <dt>Venue</dt><dd><?= e($m['venue'] ?: $club['venue_address']) ?><?= $m['online_allowed'] ? ' · also online' : '' ?></dd>
        <?php if (!empty($bundle['holders']['tmod'])): ?><dt>TMOD</dt><dd><?= e(implode(', ', $bundle['holders']['tmod'])) ?></dd><?php endif; ?>
        <?php if ($bundle['speeches']): ?><dt>Speakers</dt><dd><?= e(implode(', ', array_column($bundle['speeches'], 'speaker_name'))) ?></dd><?php endif; ?>
      </dl>
      <p><a href="<?= e(url('meeting', ['id' => $m['id']])) ?>">Full agenda →</a></p>
    <?php else: ?>
      <p>The next meeting's agenda hasn't been published yet. <?= e($club['meeting_schedule'] ?? '') ?></p>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2 style="margin-top:0">Our mission</h2>
    <p><?= e($club['mission']) ?></p>
    <h3>Visit us</h3>
    <p><?= e($club['meeting_schedule']) ?><br><?= e($club['venue_address']) ?></p>
    <p class="muted"><?= e($club['attendance_note']) ?> Guests are welcome — <a href="<?= e(url('contact')) ?>">get in touch</a>.</p>
  </section>
</div>
