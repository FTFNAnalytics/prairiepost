<?php
/* Tri Cities Torch — masthead chrome (Toronto Telegraph style, Dec 2026). */
$w = pp_weather_line();
?>
<div class="tt-util"><div class="in">
  <div><span class="badge">COQUITLAM · PORT COQUITLAM · PORT MOODY</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><a href="<?= e(url('tips')) ?>"><?= e('Send a tip') ?></a><span class="sep">·</span><a href="<?= e(url('about')) ?>"><?= e('About') ?></a><span class="sep">·</span><a href="<?= e(url('search')) ?>"><?= e('Search') ?></a><span class="sep">·</span><a href="/admin/"><?= e('Sign in') ?></a></div>
</div></div>
<header class="tt-head"><div class="in">
  <a class="tt-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img class="mark" src="<?= e(site_asset('mark.svg')) ?>" alt="" width="36" height="58">
    <span class="tt-name"><span class="top">Tri Cities</span><span class="mid">Torch</span><span class="sub"><?= e($tagline ?: 'Coquitlam · Port Coquitlam · Port Moody') ?></span></span>
  </a>
  <nav class="tt-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
    <?php endforeach; ?>
    <a class="tt-sub-btn" href="<?= e(url('newsletter/')) ?>"><?= e('Subscribe') ?></a>
  </nav>
</div></header>
<?php if (pp_breaking_live()): ?>
<div class="tt-breaking"><div class="in"><span class="tag">Breaking</span><a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a></div></div>
<?php endif; ?>
