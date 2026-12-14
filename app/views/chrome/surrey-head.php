<?php
/* The Surrey Standard — masthead chrome (Toronto Telegraph style, Dec 2026). */
$w = pp_weather_line();
?>
<div class="ss-util"><div class="in">
  <div><span class="badge">SURREY · FRASER VALLEY · BC</span><span class="sep">|</span><span><?= e(pp_date('l, F j, Y')) ?></span><?php if ($w !== ''): ?><span class="sep">|</span><span><?= pp_weather_link(e(str_replace('|', ' · ', $w)), 'pp-wx') ?></span><?php endif; ?></div>
  <div><?= pp_lang_switcher_html($GLOBALS['pp_current_post'] ?? null) ?><?php if (pp_is_multilingual()): ?><span class="sep">|</span><?php endif; ?><a href="<?= e(url('tips')) ?>"><?= e(pp_t('Send a tip')) ?></a><span class="sep">·</span><a href="<?= e(url('about')) ?>"><?= e(pp_t('About')) ?></a><span class="sep">·</span><a href="<?= e(url('search')) ?>"><?= e(pp_t('Search')) ?></a><span class="sep">·</span><a href="/admin/"><?= e(pp_t('Sign in')) ?></a></div>
</div></div>
<header class="ss-head"><div class="in">
  <a class="ss-lock" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
    <img class="mark" src="<?= e(site_asset('mark.svg')) ?>" alt="" width="44" height="54">
    <span class="ss-name"><span class="top">The Surrey</span><span class="mid">Standard</span><span class="sub"><?= e($tagline ?: 'News that matters. Stories that connect.') ?></span></span>
  </a>
  <nav class="ss-nav" aria-label="Sections">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_t(pp_desk_label($cat['slug'], $cat['name']))) ?></a>
    <?php endforeach; ?>
    <a class="ss-sub-btn" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Subscribe')) ?></a>
  </nav>
</div></header>
<?php if (pp_breaking_live()): ?>
<div class="ss-breaking"><div class="in"><span class="tag">Breaking</span><a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a></div></div>
<?php endif; ?>
