<div class="pf-strip">
  <div class="wrap">
    <div class="grp">
      <span><?= e(pp_date('l, F j, Y')) ?><?= pp_weather_text() !== '' ? ' · ' . pp_weather_link(e(pp_weather_text()), 'pp-wx') : '' ?></span>
    </div>
    <div class="grp">
      <?= pp_lang_switcher_html($GLOBALS['pp_current_post'] ?? null) ?>
      <a class="hide-s" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Newsletters')) ?></a>
      <a class="hide-s" href="/admin/"><?= e(pp_t('Sign in')) ?></a>
      <a class="pf-btn pf-btn--inlet" href="<?= e(url('subscribe')) ?>"><?= e(pp_t('Subscribe')) ?></a>
    </div>
  </div>
</div>
<header class="pf-plate">
  <div class="inner">
    <a href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
      <span class="the">The</span>
      <span class="name">
        <img class="mark" src="<?= e(site_asset('mark.svg')) ?>" alt="">
        <span><?= e(preg_replace('/^The\s+/i', '', $siteTitle)) ?></span>
      </span>
    </a>
  </div>
</header>
<nav class="pf-nav" aria-label="<?= e(pp_t('Sections')) ?>">
  <div class="wrap">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_t($cat['name'])) ?></a>
    <?php endforeach; ?>
    <a class="sp" href="<?= e(url('search')) ?>"><?= e(pp_t('Search')) ?></a>
  </div>
</nav>
<?php if (pp_breaking_live()): ?>
<div class="pf-breaking">
  <div class="wrap">
    <span class="b">Breaking</span>
    <a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a>
  </div>
</div>
<?php endif; ?>
