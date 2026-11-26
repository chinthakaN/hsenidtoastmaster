<h1>Club officers</h1>
<?php if (!$officers): ?>
  <p class="muted">The officer list will appear here soon.</p>
<?php else: ?>
<div class="grid grid-3">
  <?php foreach ($officers as $o): ?>
    <div class="card officer">
      <div class="title"><?= e($o['title']) ?></div>
      <div class="name"><?= e($o['display_name']) ?></div>
      <?php if ($o['phone']): ?><div><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $o['phone'])) ?>"><?= e($o['phone']) ?></a></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
