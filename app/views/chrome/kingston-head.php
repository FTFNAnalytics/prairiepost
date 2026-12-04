<?php
/* Kingston Courier — masthead chrome (Toronto Telegraph style, Dec 2026). */
?>
<div class="kgn-util"><div class="in">
  <div><span class="badge">KINGSTON, ON</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><span class="sep">|</span><span><?= e($tagline) ?></span></div>
  <div><a href="<?= e(url('tips')) ?>">News tips</a><span class="sep">|</span><a href="/admin/">Sign in</a></div>
</div></div>
<header class="kgn-head"><div class="in">
  <a class="kgn-lock" href="/" aria-label="<?= e($siteTitle) ?> — front page"><img src="<?= e(site_asset('mark.svg')) ?>" alt=""><span class="kgn-name"><span class="top">Kingston</span><span class="mid">Courier</span><span class="sub"><?= e($tagline) ?></span></span></a>
  <nav class="kgn-nav" aria-label="Sections">
    <a href="/"<?= ($GLOBALS['pp_front_page'] ?? false) ? ' aria-current="page"' : '' ?>>Home</a>
    <?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?>
    <a href="<?= e(url('search')) ?>">Search</a>
    <a class="kgn-sub-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
  </nav>
</div></header>
<main id="content">
