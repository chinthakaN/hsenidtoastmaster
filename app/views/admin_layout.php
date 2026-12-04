<?php
// Wraps an admin view with the admin side menu, then the site layout.
$pendingCount = (int)q_val("SELECT COUNT(*) FROM users WHERE status = 'pending'");
$cur = $_GET['page'] ?? 'admin';
$links = [
    'admin' => 'Dashboard',
    'admin_meetings' => 'Meetings',
    'admin_users' => 'Members',
    'admin_officers' => 'Officers',
    'admin_templates' => 'Agenda templates',
    'admin_club' => 'Club settings',
    'admin_slides' => 'Home slides',
];
$curGroup = $cur === 'admin_meeting_edit' ? 'admin_meetings' : ($cur === 'admin_template_edit' ? 'admin_templates' : $cur);
ob_start(); ?>
<div class="admin-layout">
  <nav class="admin-nav" aria-label="Admin">
    <?php foreach ($links as $p => $label): ?>
      <a href="<?= e(url($p)) ?>"<?= $curGroup === $p ? ' aria-current="page"' : '' ?>><?= e($label) ?>
        <?php if ($p === 'admin_users' && $pendingCount): ?><span class="count" title="Waiting for approval"><?= $pendingCount ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="admin-main"><?= $content ?></div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
