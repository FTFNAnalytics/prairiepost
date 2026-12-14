<?php
/* The Cariboo Compass — masthead chrome (Toronto Telegraph style, Dec 2026). */
$w = pp_weather_line();
?>
<div class="cc-util"><div class="in">
  <div><span class="badge">CARIBOO · PRINCE GEORGE · BC</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><a href="<?= e(url('tips')) ?>"><?= e('Send a tip') ?></a><span class="sep">·</span><a href="<?= e(url('about')) ?>"><?= e('About') ?></a><span class="sep">·</span><a href="<?= e(url('search')) ?>"><?= e('Search') ?></a><span class="sep">·</span><a href="/admin/"><?= e('Sign in') ?></a></div>
</div></div>
<header class="cc-head"><div class="in">
  <a class="cc-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img class="mark" src="<?= e(site_asset('mark.svg')) ?>" alt="" width="52" height="52">
    <span class="cc-name"><span class="top">The Cariboo</span><span class="mid">Compass</span><span class="sub"><?= e($tagline ?: 'Cariboo News. Community First.') ?></span></span>
  </a>
  <nav class="cc-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
    <?php endforeach; ?>
    <a class="cc-sub-btn" href="<?= e(url('newsletter/')) ?>"><?= e('Subscribe') ?></a>
  </nav>
</div></header>
<?php if (pp_breaking_live()): ?>
<div class="cc-breaking"><div class="in"><span class="tag">Breaking</span><a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a></div></div>
<?php endif; ?>
