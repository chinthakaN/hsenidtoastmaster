<section class="narrow card">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn">Log in</button>
  </form>
  <p class="muted">New to the club? <a href="<?= e(url('register')) ?>">Register here</a>. An admin approves new accounts before you can log in.</p>
</section>
