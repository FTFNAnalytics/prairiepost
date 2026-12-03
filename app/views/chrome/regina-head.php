<?php
/* Regina Record — masthead chrome (Toronto Telegraph style, Dec 2026). */
?>
<div class="rr-util">
  <div class="in">
    <div>
      <span class="badge">REGINA, SK</span>
      <span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span>
      <span class="sep">|</span><span><?= e($tagline) ?></span>
    </div>
    <div>
      <a href="<?= e(url('tips')) ?>">News tips</a><span class="sep">|</span>
      <a href="/admin/">Sign in</a>
    </div>
  </div>
</div>
<header class="rr-head">
  <div class="in">
    <a class="rr-lock" href="/" aria-label="<?= e($siteTitle) ?> — front page">
      <img src="<?= e(site_asset('mark.svg')) ?>" alt="">
      <span class="rr-name"><span class="top">Regina</span><span class="mid">Record</span><span class="sub"><?= e($tagline) ?></span></span>
    </a>
    <nav class="rr-nav" aria-label="Sections">
      <a href="/"<?= ($GLOBALS['pp_front_page'] ?? false) ? ' aria-current="page"' : '' ?>>Home</a>
      <?php foreach (pp_nav_categories() as $cat): ?>
      <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('search')) ?>">Search</a>
      <a class="rr-sub-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
    </nav>
  </div>
</header>
<main id="content">
