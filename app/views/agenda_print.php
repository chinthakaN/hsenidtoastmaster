<?php
$m = $meeting;
$c = $club;
$venue = $m['venue'] ?: $c['venue_address'];
$cards = function (int $g, int $a, int $r): string {
    return '<span class="cards"><i class="g"></i>' . fmt_dur($g) . ' <i class="a"></i>' . fmt_dur($a) . ' <i class="r"></i>' . fmt_dur($r) . '</span>';
};
$hasPage2 = $speeches || $m['word_of_day'] || $m['phrase_of_day'] || $m['theme_image'] || $c['instagram_qr_image'];
?>
<div class="toolbar no-print">
  <button onclick="window.print()">Print / Save as PDF</button>
  <span>In the print dialog choose <strong>Save as PDF</strong>, paper <strong>A4</strong>, margins <strong>Default</strong>, and tick <strong>Background graphics</strong>.</span>
  <strong id="overflow-note" hidden style="color:#b42318">This agenda is longer than one A4 page — shorten item titles or move items.</strong>
  <a href="<?= e(is_admin() ? url('admin_meeting_edit', ['id' => $m['id']]) : url('meeting', ['id' => $m['id']])) ?>">Back</a>
</div>

<section class="page">
  <header class="band">
    <div class="band-left">
      <?php if ($c['logo_image']): ?><img src="<?= e(upload_url($c['logo_image'])) ?>" alt="" class="logo"><?php endif; ?>
      <div>
        <div class="club"><?= e($c['name']) ?></div>
        <div class="club-meta">Club No. <?= e($c['club_no']) ?> · Area <?= e($c['area']) ?> · District <?= e($c['district']) ?></div>
      </div>
    </div>
    <div class="band-right">
      <div class="mno">Meeting <?= (int)$m['number'] ?></div>
      <div class="mtype"><?= e($m['meeting_type']) ?> meeting</div>
    </div>
  </header>
  <?php if ($m['banner_image']): ?>
    <div class="theme-banner" style="background-image:url('<?= e(upload_url($m['banner_image'])) ?>')"><?php if ($m['theme']): ?><span><?= e($m['theme']) ?></span><?php endif; ?></div>
  <?php elseif ($m['theme']): ?>
    <div class="theme-title"><?= e($m['theme']) ?></div>
  <?php endif; ?>

  <div class="columns">
    <aside class="sidebar">
      <h4>Date</h4>
      <p class="date"><?= e(nice_date($m['meeting_date'])) ?></p>
      <p><?= e(clock($m['start_time'])) ?> – <?= e(fmt_time($computed['end_sec'])) ?></p>
      <h4>Club officers</h4>
      <?php foreach ($officers as $o): ?>
        <p class="officer"><b><?= e($o['title']) ?></b><br><?= e($o['display_name']) ?><?php if ($o['phone']): ?><br><span class="phone"><?= e($o['phone']) ?></span><?php endif; ?></p>
      <?php endforeach; ?>
      <?php if ($c['meeting_schedule']): ?><h4>Meeting schedule</h4><p><?= e($c['meeting_schedule']) ?></p><?php endif; ?>
      <?php if ($c['attendance_note'] || $m['online_allowed']): ?>
        <p class="note"><?= e(trim($c['attendance_note'] . ($m['online_allowed'] ? ' Online attendance is available.' : ''))) ?></p>
      <?php endif; ?>
      <?php if ($c['mission']): ?><h4>Club mission</h4><p class="mission"><?= e($c['mission']) ?></p><?php endif; ?>
      <p class="web"><?= e(preg_replace('~^https?://~', '', $c['website_url'] ?: 'www.toastmasters.org')) ?></p>
    </aside>

    <div class="main">
      <table class="agenda">
        <thead><tr><th class="t">Time</th><th>Agenda item</th><th class="d">Duration</th><th class="h">Role holder</th></tr></thead>
        <tbody>
        <?php foreach (flatten_items($computed['items']) as $it): ?>
          <tr class="<?= $it['depth'] ? 'sub' : 'top' ?>">
            <td class="t"><?= e(fmt_time($it['start_sec'])) ?></td>
            <td><?= e($it['title']) ?>
              <?php if ($it['card_segment'] && isset($rules[$it['card_segment']])): $r = $rules[$it['card_segment']]; ?>
                <?= $cards((int)$r['green_sec'], (int)$r['amber_sec'], (int)$r['red_sec']) ?>
              <?php endif; ?>
            </td>
            <td class="d"><?= $it['duration_sec'] ? e(fmt_dur($it['duration_sec'])) : '—' ?></td>
            <td class="h"><?= e(holders_text($holders, $it['role_code'])) ?></td>
          </tr>
          <?php foreach ($it['speeches'] ?? [] as $n => $s): ?>
            <tr class="sub speech">
              <td class="t"><?= e(fmt_time($s['start_sec'])) ?></td>
              <td>Speech <?= $n + 1 ?>: <b><?= e($s['speaker_name']) ?></b> <?= $cards($s['cards']['green'], $s['cards']['amber'], $s['cards']['red']) ?></td>
              <td class="d"><?= e(fmt_dur($s['max_minutes'] * 60)) ?></td>
              <td class="h"><?= $s['evaluators'] ? e(implode(', ', array_column($s['evaluators'], 'name'))) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
          <tr class="top end"><td class="t"><?= e(fmt_time($computed['end_sec'])) ?></td><td colspan="3">End of meeting</td></tr>
        </tbody>
      </table>

    </div>
  </div>
  <footer class="pfoot"><span><?= e($venue) ?></span><span>Page 1<?= $hasPage2 ? ' of 2' : '' ?></span></footer>
</section>

<?php if ($hasPage2): ?>
<section class="page page2">
  <header class="band slim">
    <div class="club"><?= e($c['name']) ?> · Meeting <?= (int)$m['number'] ?></div>
    <div class="mtype"><?= e($m['theme']) ?></div>
  </header>
      <?php if ($speeches): ?>
        <h3 class="p2h">Prepared speeches</h3>
        <table class="speakers">
          <thead><tr><th>Speaker</th><th>Pathway</th><th>Project</th><th>Time</th><th>Evaluator</th></tr></thead>
          <tbody>
          <?php foreach ($speeches as $s): ?>
            <tr>
              <td><b><?= e($s['speaker_name']) ?></b><?php if ($s['title']): ?><br><i>“<?= e($s['title']) ?>”</i><?php endif; ?></td>
              <td><?= e($s['pathway']) ?></td>
              <td><?= e($s['level_project']) ?></td>
              <td class="nowrap"><?= (int)$s['min_minutes'] ?>–<?= (int)$s['max_minutes'] ?> min</td>
              <td><?= $s['evaluators'] ? e(implode(', ', array_column($s['evaluators'], 'name'))) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
  <div class="lang">
    <?php if ($m['word_of_day']): ?>
      <div class="lang-box">
        <h4>Word of the Day</h4>
        <div class="word"><?= e($m['word_of_day']) ?> <span><?= $m['word_pos'] ? '(' . e($m['word_pos']) . ')' : '' ?></span></div>
        <p><?= e($m['word_meaning']) ?></p>
        <?php if ($m['word_example']): ?><p class="ex">“<?= e($m['word_example']) ?>”</p><?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($m['phrase_of_day']): ?>
      <div class="lang-box">
        <h4>Phrase of the Day</h4>
        <div class="word"><?= e($m['phrase_of_day']) ?> <span><?= $m['phrase_type'] ? '(' . e($m['phrase_type']) . ')' : '' ?></span></div>
        <p><?= e($m['phrase_meaning']) ?></p>
        <?php foreach (array_filter([$m['phrase_example1'], $m['phrase_example2']]) as $ex): ?><p class="ex">“<?= e($ex) ?>”</p><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <?php if ($m['theme_image']): ?><div class="theme-img"><img src="<?= e(upload_url($m['theme_image'])) ?>" alt=""></div><?php endif; ?>
  <?php if ($c['instagram_qr_image']): ?>
    <div class="qr"><img src="<?= e(upload_url($c['instagram_qr_image'])) ?>" alt="Instagram QR code"><div>Follow us on Instagram<?= $c['instagram_url'] ? '<br>' . e(preg_replace('~^https?://(www\.)?~', '', $c['instagram_url'])) : '' ?></div></div>
  <?php endif; ?>
  <footer class="pfoot"><span><?= e($venue) ?></span><span>Page 2 of 2</span></footer>
</section>
<?php endif; ?>
<script>
// Fit page 1 on one A4 sheet: scale the agenda block down (not below 75%) when it runs long.
window.addEventListener('load', function () {
  var px = 96 / 25.4, pageH = 297 * px, footer = 15 * px;
  var page = document.querySelector('.page'), cols = page && page.querySelector('.columns');
  if (!cols) return;
  var top = cols.getBoundingClientRect().top - page.getBoundingClientRect().top;
  var avail = pageH - top - footer, need = cols.scrollHeight;
  if (need > avail) {
    var z = Math.max(0.75, avail / need);
    cols.style.zoom = z;
    if (need * z > avail + 2) document.getElementById('overflow-note').hidden = false;
  }
});
</script>
