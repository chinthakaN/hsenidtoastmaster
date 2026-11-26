<?php
/** @var string $content @var string $title */
$club = club();
$user = current_user();
$page = $_GET['page'] ?? 'home';
$nav = [
    'home' => 'Home', 'meetings' => 'Meetings', 'officers' => 'Officers', 'contact' => 'Contact',
];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ? "$title · " : '') . e($club['name'] ?? 'Toastmasters Club') ?></title>
<meta name="description" content="<?= e($club['name'] ?? '') ?> — Toastmasters club <?= e($club['club_no'] ?? '') ?>, Area <?= e($club['area'] ?? '') ?>, District <?= e($club['district'] ?? '') ?>.">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="wrap header-row">
    <a class="brand" href="<?= e(url()) ?>">
      <?php if (!empty($club['logo_image'])): ?><img src="<?= e(upload_url($club['logo_image'])) ?>" alt="" class="brand-logo"><?php endif; ?>
      <span class="brand-text">
        <strong><?= e($club['name'] ?? 'Toastmasters Club') ?></strong>
        <small>Club <?= e($club['club_no'] ?? '') ?> · Area <?= e($club['area'] ?? '') ?> · District <?= e($club['district'] ?? '') ?></small>
      </span>
    </a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="site-nav">Menu</button>
    <nav id="site-nav" class="site-nav">
      <?php foreach ($nav as $p => $label): ?>
        <a href="<?= e(url($p)) ?>"<?= $page === $p ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($user): ?>
        <a href="<?= e(url('my_roles')) ?>"<?= $page === 'my_roles' ? ' aria-current="page"' : '' ?>>My roles</a>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= e(url('admin')) ?>" class="nav-admin"<?= str_starts_with($page, 'admin') ? ' aria-current="page"' : '' ?>>Admin</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('logout')) ?>" class="inline"><?= csrf_field() ?><button class="link">Log out</button></form>
      <?php else: ?>
        <a href="<?= e(url('login')) ?>"<?= $page === 'login' ? ' aria-current="page"' : '' ?>>Log in</a>
        <a href="<?= e(url('register')) ?>" class="btn btn-small">Join</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="main" class="wrap">
  <?php foreach (take_flashes() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="site-footer">
  <div class="wrap footer-row">
    <div>
      <strong><?= e($club['name'] ?? '') ?></strong><br>
      <?= e($club['venue_address'] ?? '') ?>
    </div>
    <div class="footer-links">
      <?php if (!empty($club['instagram_url'])): ?><a href="<?= e($club['instagram_url']) ?>" rel="noopener">Instagram</a><?php endif; ?>
      <a href="https://www.toastmasters.org" rel="noopener">toastmasters.org</a>
    </div>
  </div>
</footer>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
