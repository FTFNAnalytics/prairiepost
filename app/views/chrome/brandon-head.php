<?php
/* The Brandon Bulletin — masthead chrome (Toronto Telegraph style, swapped amber & ink, Dec 2026). */
$w = pp_weather_line();
?>
<div class="bdn-util"><div class="in">
  <div><span class="badge">BRANDON · WESTMAN · MB</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><a href="<?= e(url('tips')) ?>">Send a tip</a><span class="sep">·</span><a href="<?= e(url('about')) ?>">About</a><span class="sep">·</span><a href="<?= e(url('search')) ?>">Search</a><span class="sep">·</span><a href="/admin/">Sign in</a></div>
</div></div>
<header class="bdn-head"><div class="in">
  <a class="bdn-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img src="<?= e(site_asset('mark.svg')) ?>" alt="" width="54" height="54">
    <span class="bdn-name"><span class="top">The Brandon</span><span class="mid">Bulletin</span><span class="sub"><?= e($tagline ?: 'News with heart. Rooted in place.') ?></span></span>
  </a>
  <nav class="bdn-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
    <?php endforeach; ?>
    <a class="bdn-sub-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
  </nav>
</div></header>
<?php if (pp_breaking_live()): ?>
<div class="bdn-breaking"><div class="in"><span class="tag">Breaking</span><a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a></div></div>
<?php endif; ?>
<main id="content">
