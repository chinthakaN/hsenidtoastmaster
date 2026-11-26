<h1>Contact us</h1>
<div class="grid grid-2">
  <section class="card">
    <h2 style="margin-top:0">Visit a meeting</h2>
    <dl class="kv">
      <dt>When</dt><dd><?= e($club['meeting_schedule']) ?></dd>
      <dt>Where</dt><dd><?= e($club['venue_address']) ?></dd>
      <?php if ($club['attendance_note']): ?><dt>Joining</dt><dd><?= e($club['attendance_note']) ?></dd><?php endif; ?>
    </dl>
    <p class="muted">Guests are welcome at any meeting. Come early for Greetings &amp; Fellowship.</p>
  </section>
  <section class="card">
    <h2 style="margin-top:0">Get in touch</h2>
    <?php if ($club['contact_email']): ?><p>Email: <a href="mailto:<?= e($club['contact_email']) ?>"><?= e($club['contact_email']) ?></a></p><?php endif; ?>
    <?php if ($club['instagram_url']): ?><p>Instagram: <a href="<?= e($club['instagram_url']) ?>" rel="noopener"><?= e($club['instagram_url']) ?></a></p><?php endif; ?>
    <?php if ($club['instagram_qr_image']): ?><img src="<?= e(upload_url($club['instagram_qr_image'])) ?>" alt="Instagram QR code" style="max-width:140px"><?php endif; ?>
    <p>See the <a href="<?= e(url('officers')) ?>">club officers</a> page for who to speak to.</p>
    <p class="muted">Club <?= e($club['club_no']) ?> · Area <?= e($club['area']) ?> · District <?= e($club['district']) ?> · Toastmasters International</p>
  </section>
</div>
