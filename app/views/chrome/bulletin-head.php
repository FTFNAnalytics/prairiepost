<?php
/* The Brampton Bulletin — masthead chrome (Toronto Telegraph style, Dec 2026). */
$w = pp_weather_line();
?>
<div class="bb-util"><div class="in">
  <div><span class="badge">BRAMPTON · PEEL · ON</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><?= pp_lang_switcher_html($GLOBALS['pp_current_post'] ?? null) ?><?php if (pp_is_multilingual()): ?><span class="sep">|</span><?php endif; ?><a href="<?= e(url('tips')) ?>"><?= e(pp_t('Send a tip')) ?></a><span class="sep">·</span><a href="<?= e(url('about')) ?>"><?= e(pp_t('About')) ?></a><span class="sep">·</span><a href="<?= e(url('search')) ?>"><?= e(pp_t('Search')) ?></a><span class="sep">·</span><a href="/admin/"><?= e(pp_t('Sign in')) ?></a></div>
</div></div>
<header class="bb-head"><div class="in">
  <a class="bb-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img src="<?= e(site_asset('mark.svg')) ?>" alt="" width="54" height="54">
    <span class="bb-name"><span class="top">The Brampton</span><span class="mid">Bulletin</span><span class="sub"><?= e($tagline ?: "Brampton first. The GTA in full.") ?></span></span>
  </a>
  <nav class="bb-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_t(pp_desk_label($cat['slug'], $cat['name']))) ?></a>
    <?php endforeach; ?>
    <a class="bb-sub-btn" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Subscribe')) ?></a>
  </nav>
</div></header>
<?php if (pp_breaking_live()): ?>
<div class="bb-breaking"><div class="in"><span class="tag">Breaking</span><a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a></div></div>
<?php endif; ?>
<main id="content">
