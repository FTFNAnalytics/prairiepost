<?php
/* The Burrard Brief — masthead chrome (Toronto Telegraph style, Dec 2026). */
$w = pp_weather_line();
?>
<div class="bur-util"><div class="in">
  <div><span class="badge">VANCOUVER · LOWER MAINLAND</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><a href="<?= e(url('tips')) ?>">Send a tip</a><span class="sep">·</span><a href="<?= e(url('about')) ?>">About</a><span class="sep">·</span><a href="<?= e(url('search')) ?>">Search</a><span class="sep">·</span><a href="/admin/">Sign in</a></div>
</div></div>
<header class="bur-head"><div class="in">
  <a class="bur-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img src="<?= e(site_asset('mark.svg')) ?>" alt="" width="54" height="54">
    <span class="bur-name"><span class="top">The Burrard</span><span class="mid">Brief</span><span class="sub"><?= e($tagline ?: "Vancouver & Lower Mainland news, briefly.") ?></span></span>
  </a>
  <nav class="bur-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
    <?php endforeach; ?>
    <a class="bur-sub-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
  </nav>
</div></header>
<main id="content">
