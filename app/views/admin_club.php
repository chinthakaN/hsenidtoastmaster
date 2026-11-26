<h1>Club settings</h1>
<p class="muted">These details appear in the header and sidebar of every agenda and on the public pages.</p>
<?php if ($errors): ?>
  <div class="flash flash-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form card">
  <?= csrf_field() ?>
  <label>Club name <input name="name" value="<?= e($club['name']) ?>" required maxlength="150"></label>
  <div class="form-row">
    <label>Club number <input name="club_no" value="<?= e($club['club_no']) ?>" maxlength="20"></label>
    <label>Area <input name="area" value="<?= e($club['area']) ?>" maxlength="20"></label>
    <label>District <input name="district" value="<?= e($club['district']) ?>" maxlength="20"></label>
  </div>
  <label>About the club <span class="muted">(home page)</span><textarea name="about_text"><?= e($club['about_text']) ?></textarea></label>
  <label>Club mission <textarea name="mission"><?= e($club['mission']) ?></textarea></label>
  <label>Meeting schedule text <span class="muted">(e.g. "1st and 3rd Thursday, 3:30–5:00 PM")</span><input name="meeting_schedule" value="<?= e($club['meeting_schedule']) ?>" maxlength="255"></label>
  <div class="form-row">
    <label>Meetings start <input type="time" name="scheduled_start" value="<?= e(substr((string)$club['scheduled_start'], 0, 5)) ?>"></label>
    <label>Meetings should end by <input type="time" name="scheduled_end" value="<?= e(substr((string)$club['scheduled_end'], 0, 5)) ?>"></label>
  </div>
  <label>Venue address <input name="venue_address" value="<?= e($club['venue_address']) ?>" maxlength="255"></label>
  <label>Attendance note <span class="muted">(printed in the agenda sidebar)</span><input name="attendance_note" value="<?= e($club['attendance_note']) ?>" maxlength="255"></label>
  <div class="form-row">
    <label>Contact email <input type="email" name="contact_email" value="<?= e($club['contact_email']) ?>" maxlength="190"></label>
    <label>Website link <input type="url" name="website_url" value="<?= e($club['website_url']) ?>" maxlength="255"></label>
    <label>Instagram link <input type="url" name="instagram_url" value="<?= e($club['instagram_url']) ?>" maxlength="255"></label>
  </div>
  <div class="form-row">
    <fieldset>
      <legend>Club logo</legend>
      <?php if ($club['logo_image']): ?><img class="thumb" src="<?= e(upload_url($club['logo_image'])) ?>" alt="Current logo">
        <label class="check"><input type="checkbox" name="remove_logo_image" value="1"> Remove</label><?php endif; ?>
      <input type="file" name="logo_image" accept="image/png,image/jpeg,image/webp,image/gif">
    </fieldset>
    <fieldset>
      <legend>Instagram QR code</legend>
      <?php if ($club['instagram_qr_image']): ?><img class="thumb" src="<?= e(upload_url($club['instagram_qr_image'])) ?>" alt="Current QR code">
        <label class="check"><input type="checkbox" name="remove_instagram_qr_image" value="1"> Remove</label><?php endif; ?>
      <input type="file" name="instagram_qr_image" accept="image/png,image/jpeg,image/webp,image/gif">
    </fieldset>
  </div>
  <p class="muted">Images: PNG, JPG, WEBP or GIF, up to 2 MB.</p>
  <div><button class="btn">Save settings</button></div>
</form>
