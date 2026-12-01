<?php
/* Terminal City Times — masthead chrome. Toronto Telegraph's masthead in
   Terminal City's own identity (1 Dec 2026, the owner's order): the
   station roundel (mark.svg) and the wordmark set in Newsreader, "Terminal
   City" in brick red and "Times" in ink, over the tagline. In scope from
   page_header(): $siteTitle, $tagline, $activeDesk. The breaking strip
   is brick red and shows only while pp_breaking_live() holds
   (app/freshness.php); its label is "Breaking" in the served HTML,
   uppercased by CSS. */
?>
<div class="tc-util">
  <div class="in">
    <div>
      <span><?= e(pp_date_full()) ?></span>
      <span class="sep">|</span><span><?= e($tagline) ?></span>
    </div>
    <div>
      <a href="<?= e(url('tips')) ?>">News tips</a><span class="sep">|</span>
      <a href="/admin/"><?= e(pp_t('Sign in')) ?></a>
    </div>
  </div>
</div>
<header class="tc-head">
  <div class="in">
    <a class="tc-lock" href="/" aria-label="<?= e($siteTitle) ?> — front page">
      <img class="mk" src="<?= e(site_asset('mark.svg')) ?>" alt="" width="56" height="56">
      <span class="tc-name"><span class="wm"><span class="tct">Terminal City</span> Times</span><span class="sub"><?= e($tagline) ?></span></span>
    </a>
    <nav class="tc-nav" aria-label="<?= e(pp_t('Sections')) ?>">
      <a href="/"<?= ($GLOBALS['pp_front_page'] ?? false) ? ' aria-current="page"' : '' ?>><?= e(pp_t('Home')) ?></a>
      <?php foreach (pp_nav_categories() as $cat): ?>
      <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('search')) ?>"><?= e(pp_t('Search')) ?></a>
      <a class="tc-sub-btn" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Subscribe')) ?></a>
    </nav>
  </div>
</header>
<?php if (pp_breaking_live()): ?>
<div class="tc-brk">
  <div class="in">
    <span class="lbl">Breaking</span>
    <a href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a>
  </div>
</div>
<?php endif; ?>
<main id="content">
