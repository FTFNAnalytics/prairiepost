<div class="bb-util">
  <div class="wrap">
    <div class="grp">
      <span><?= e(pp_date('l, F j, Y')) ?><?= pp_weather_text() !== '' ? ' · ' . pp_weather_link(e(pp_weather_text()), 'pp-wx') : '' ?></span>
    </div>
    <div class="grp">
      <?= pp_lang_switcher_html($GLOBALS['pp_current_post'] ?? null) ?>
      <a href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Newsletters')) ?></a>
      <a href="/admin/"><?= e(pp_t('Sign in')) ?></a>
      <a class="bb-btn" href="<?= e(url('subscribe')) ?>"><?= e(pp_t('Subscribe')) ?></a>
    </div>
  </div>
</div>
<header class="bb-mast">
  <div class="wrap">
    <a class="brand" href="<?= e(url('')) ?>" aria-label="<?= e($siteTitle) ?> — front page">
      <img src="<?= e(site_asset('mark.svg')) ?>" alt="">
      <span class="plate"><?= e(preg_replace('/^The\s+/i', '', $siteTitle)) ?></span>
    </a>
    <span></span>
    <div class="vol">
      <?= e(pp_chrome('mast_note') ?: 'Independent · reader-funded') ?><br>
      <?= e($tagline) ?>
    </div>
  </div>
</header>
<nav class="bb-nav" aria-label="<?= e(pp_t('Sections')) ?>">
  <div class="wrap">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a<?= $cat['slug'] === 'opinion' ? ' class="op"' : '' ?> href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_t($cat['name'])) ?></a>
    <?php endforeach; ?>
    <?php if (pp_breaking_live()): ?>
    <a class="live" href="<?= e(setting('breaking_url')) ?>">
      <span class="dot"></span><span class="l">Live</span>
      <span class="t"><?= e(setting('breaking_label')) ?></span>
    </a>
    <?php else: ?>
    <a class="live" href="<?= e(url('search')) ?>" style="text-decoration:none"><span class="t" style="font-weight:400;color:var(--bb-muted)"><?= e(pp_t('Search')) ?></span></a>
    <?php endif; ?>
  </div>
</nav>
