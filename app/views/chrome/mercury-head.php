<?php
/* Montreal Mercury — masthead chrome (Toronto Telegraph style, Dec 2026). */
?>
<div class="mtl-util"><div class="in">
  <div><span class="badge">MONTREAL, QC</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><span class="sep">|</span><span><?= e($tagline) ?></span></div>
  <div><a href="<?= e(url('tips')) ?>">News tips</a><span class="sep">|</span><a href="/admin/">Sign in</a></div>
</div></div>
<header class="mtl-head"><div class="in">
  <a class="mtl-lock" href="/" aria-label="<?= e($siteTitle) ?> — front page"><img src="<?= e(site_asset('mark.svg')) ?>" alt=""><span class="mtl-name"><span class="top">Montreal</span><span class="mid">Mercury</span><span class="sub"><?= e($tagline) ?></span></span></a>
  <nav class="mtl-nav" aria-label="Sections">
    <a href="/"<?= ($GLOBALS['pp_front_page'] ?? false) ? ' aria-current="page"' : '' ?>>Home</a>
    <?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?>
    <a href="<?= e(url('search')) ?>">Search</a>
    <a class="mtl-sub-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
  </nav>
</div></header>
<main id="content">
