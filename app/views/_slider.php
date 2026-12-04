<?php
/** @var array $slides @var array $club @var ?array $bundle */
$n = count($slides);
?>
<section class="slider<?= $n > 1 ? ' has-controls' : '' ?>" data-slider tabindex="-1" aria-roledescription="carousel" aria-label="Club highlights">
  <h1 class="visually-hidden"><?= e($club['name']) ?></h1>
  <div class="slider-track" aria-live="off">
    <?php foreach ($slides as $i => $s): $hTag = 'h2'; ?>
      <article class="slide<?= $i === 0 ? ' is-active' : '' ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= $n ?>"<?= $i === 0 ? '' : ' aria-hidden="true" inert' ?>>
        <?php /* Caption carries the meaning, so the image is decorative. Later images load from data-src via site.js. */ ?>
        <img class="slide-img" alt="" decoding="async"
             <?= $i === 0 ? 'src="' . e(slide_src($s)) . '" fetchpriority="high"' : 'data-src="' . e(slide_src($s)) . '"' ?>>
        <div class="slide-shade" aria-hidden="true"></div>
        <div class="slide-caption">
          <?php if ($s['heading']): ?>
            <<?= $hTag ?> class="slide-title"><?= e($s['heading']) ?></<?= $hTag ?>>
            <?php if ($s['body']): ?><p><?= e($s['body']) ?></p><?php endif; ?>
            <?php if ($s['button_label'] && $s['button_url']): ?>
              <div class="btn-row"><a class="btn" href="<?= e($s['button_url']) ?>"><?= e($s['button_label']) ?> <span aria-hidden="true">→</span></a></div>
            <?php endif; ?>
          <?php else: ?>
            <<?= $hTag ?> class="slide-title"><?= e($club['name']) ?></<?= $hTag ?>>
            <p><?= e($club['about_text'] ?: 'A Toastmasters club where members build confidence in speaking and leadership.') ?></p>
            <div class="btn-row">
              <?php if ($bundle): ?><a class="btn" href="<?= e(url('meeting', ['id' => $bundle['meeting']['id']])) ?>">See the next meeting</a><?php endif; ?>
              <?php if (!current_user()): ?><a class="btn btn-ghost" href="<?= e(url('register')) ?>">Join the club website</a><?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if ($n > 1): ?>
    <button type="button" class="slider-pause" aria-label="Pause slideshow"><span class="i-pause" aria-hidden="true"></span><span class="i-play" aria-hidden="true"></span></button>
    <button type="button" class="slider-arrow slider-prev" aria-label="Previous slide"><span aria-hidden="true">‹</span></button>
    <button type="button" class="slider-arrow slider-next" aria-label="Next slide"><span aria-hidden="true">›</span></button>
    <div class="slider-dots">
      <?php for ($i = 0; $i < $n; $i++): ?>
        <button type="button" class="slider-dot" aria-label="Go to slide <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span></span></button>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</section>
