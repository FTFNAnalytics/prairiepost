<?php
/* Le Bleuet Blanc — masthead chrome (Toronto Telegraph style, Dec 2026). */
?>
<div class="blb-util">
  <div class="in">
    <div>
      <span class="badge">QUÉBEC</span>
      <span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span>
      <span class="sep">|</span><span><?= e($tagline) ?></span>
    </div>
    <div>
      <a href="<?= e(url('tips')) ?>">Nous écrire</a><span class="sep">|</span>
      <a href="/admin/">Connexion</a>
    </div>
  </div>
</div>
<header class="blb-head">
  <div class="in">
    <a class="blb-lock" href="/" aria-label="<?= e($siteTitle) ?> — une">
      <img src="<?= e(site_asset('mark.svg')) ?>" alt="">
      <span class="blb-name"><span class="top">Le Bleuet</span><span class="mid">Blanc</span><span class="sub"><?= e($tagline) ?></span></span>
    </a>
    <nav class="blb-nav" aria-label="Rubriques">
      <a href="/"<?= ($GLOBALS['pp_front_page'] ?? false) ? ' aria-current="page"' : '' ?>>Accueil</a>
      <?php foreach (pp_nav_categories() as $cat): ?>
      <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('search')) ?>">Rechercher</a>
      <a class="blb-sub-btn" href="<?= e(url('newsletter/')) ?>">S’abonner</a>
    </nav>
  </div>
</header>
<main id="content">
