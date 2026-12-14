<?php
/* The Kitchener Chronicle — masthead chrome (Toronto Telegraph style, Dec 2026). */
$w = pp_weather_line();
?>
<div class="kn-util"><div class="in">
  <div><span class="badge">KITCHENER · WATERLOO · ON</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><a href="<?= e(url('tips')) ?>"><?= e('Send a tip') ?></a><span class="sep">·</span><a href="<?= e(url('about')) ?>"><?= e('About') ?></a><span class="sep">·</span><a href="<?= e(url('search')) ?>"><?= e('Search') ?></a><span class="sep">·</span><a href="/admin/"><?= e('Sign in') ?></a></div>
</div></div>
<header class="kn-head"><div class="in">
  <a class="kn-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img class="mark" src="<?= e(site_asset('mark.svg')) ?>" alt="" width="52" height="52">
    <span class="kn-name"><span class="top">The Kitchener</span><span class="mid">Chronicle</span><span class="sub"><?= e($tagline ?: 'Kitchener · Waterloo · Ontario') ?></span></span>
  </a>
  <nav class="kn-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
    <?php endforeach; ?>
    <a class="kn-sub-btn" href="<?= e(url('newsletter/')) ?>"><?= e('Subscribe') ?></a>
  </nav>
</div></header>
<?php if (pp_breaking_live()): ?>
<div class="kn-breaking"><div class="in"><span class="tag">Breaking</span><a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a></div></div>
<?php endif; ?>
