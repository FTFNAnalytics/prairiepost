<?php
/* The Winnipeg Watchman — masthead chrome (Toronto Telegraph style, Dec 2026). */
$w = pp_weather_line();
?>
<div class="ww-util"><div class="in">
  <div><span class="badge">WINNIPEG · MANITOBA</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><a href="<?= e(url('tips')) ?>">Send a tip</a><span class="sep">·</span><a href="<?= e(url('about')) ?>">About</a><span class="sep">·</span><a href="<?= e(url('search')) ?>">Search</a><span class="sep">·</span><a href="/admin/">Sign in</a></div>
</div></div>
<header class="ww-head"><div class="in">
  <a class="ww-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img src="<?= e(site_asset('mark.svg')) ?>" alt="" width="54" height="54">
    <span class="ww-name"><span class="top">The Winnipeg</span><span class="mid">Watchman</span><span class="sub"><?= e($tagline ?: 'Eyes on the Forks. Accountable to Winnipeg.') ?></span></span>
  </a>
  <nav class="ww-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
    <?php endforeach; ?>
    <a class="ww-sub-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
  </nav>
</div></header>
<?php if (pp_breaking_live()): ?>
<div class="ww-breaking"><div class="in"><span class="tag">Breaking</span><a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a></div></div>
<?php endif; ?>
