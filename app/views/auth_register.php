<section class="narrow card">
  <?php if ($done): ?>
    <h1>Thanks for registering</h1>
    <p>Your request has been sent to the club admins. You'll be able to log in once an admin approves it.</p>
    <p><a class="btn" href="<?= e(url()) ?>">Back to the home page</a></p>
  <?php else: ?>
    <h1>Join the club website</h1>
    <p class="muted">Anyone can register. An admin approves each request before you can log in.</p>
    <?php if ($errors): ?>
      <div class="flash flash-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Full name <input name="name" value="<?= e($v['name']) ?>" required maxlength="120" autocomplete="name"></label>
      <label>Email <input type="email" name="email" value="<?= e($v['email']) ?>" required maxlength="190" autocomplete="email"></label>
      <label>Phone <span class="muted">(optional, seen only by admins)</span> <input name="phone" value="<?= e($v['phone']) ?>" maxlength="40" autocomplete="tel"></label>
      <label>Password <span class="muted">(at least 8 characters)</span> <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label>Confirm password <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
      <button class="btn">Send registration</button>
    </form>
  <?php endif; ?>
</section>
