<section class="narrow card">
  <h1>First-time setup</h1>
  <p>Create the first admin account for the club website. This page works only once; after that, new people register and an admin approves them.</p>
  <?php if ($errors): ?>
    <div class="flash flash-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Your name <input name="name" value="<?= e($v['name']) ?>" required maxlength="120"></label>
    <label>Email <input type="email" name="email" value="<?= e($v['email']) ?>" required maxlength="190"></label>
    <label>Password <span class="muted">(at least 10 characters)</span> <input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <label>Confirm password <input type="password" name="password_confirm" required minlength="10" autocomplete="new-password"></label>
    <button class="btn">Create admin account</button>
  </form>
</section>
