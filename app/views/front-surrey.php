<?php
/* The Surrey Standard — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $pItem): string {
    $sl = (string) ($pItem['category_slug'] ?? '');
    if (in_array($sl, ['development', 'opinion'], true)) return 'ss-chip ss-chip--acc';
    if (in_array($sl, ['city-hall', 'education', 'sports'], true)) return 'ss-chip ss-chip--sec';
    return 'ss-chip';
};
?>
<?php if (!$hero): ?>
<div class="ss-wrap" style="padding-top:24px"><div class="ss-empty"><?= e(pp_t('Nothing filed yet.')) ?></div></div>
<?php else: $heroImg = is_file(site_asset_path('hero-default.jpg')) ? site_asset('hero-default.jpg') : ($hero['image'] ?? ''); ?>
<div class="ss-hero">
  <?php if ($heroImg !== ''): ?><img class="bg" src="<?= e($heroImg) ?>" alt=""><?php endif; ?>
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_t(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Surrey News')))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="ss-btn" href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e(pp_t('Read the Story')) ?> &rarr;</a>
  </div>
</div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="ss-wrap"><div class="ss-home">
  <div>
    <div class="ss-ttl"><h2><?= e(pp_t('Featured')) ?></h2></div>
    <?php if ($grid): ?><div class="ss-grid">
      <?php foreach ($grid as $pItem): ?><article class="ss-card<?= $pItem['image'] ? '' : ' noart' ?>"><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?><div class="txt"><span class="<?= $chip($pItem) ?>"><?= e(pp_t(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'Surrey News')))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div></article><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="ss-ttl"><h2><?= e(pp_t('More top stories')) ?></h2></div>
      <?php foreach ($more as $pItem): ?><article class="ss-row<?= $pItem['image'] ? '' : ' noart' ?>"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_t(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name']))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?></article><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="ss-rail">
    <?php if (pp_weather_line() !== ''): ?><div class="ss-box ss-weather"><div class="hd"><h3>Surrey Weather</h3><span>ECCC</span></div><div class="now"><span class="temp"><?= e(trim($wLine[0])) ?></span><span class="cond"><?= e(trim($wLine[1])) ?></span></div><div class="src"><?= pp_weather_source_html() ?></div></div><?php endif; ?>
    <?php if ($trend): ?><div class="ss-box ss-trend"><div class="hd"><h3><?= e(pp_t('Trending now')) ?></h3><span>Surrey</span></div><ol><?php $n = 0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol></div><?php endif; ?>
    <div class="ss-subbox"><div class="kick">Weekday Morning Edition</div><h3><?= e(setting('newsletter_heading', 'Stay in the Know')) ?></h3><p><?= e(setting('newsletter_copy', 'Surrey City Hall, transit, development, schools and community reporting every weekday morning.')) ?></p><a class="ss-btn" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Subscribe')) ?></a></div>
  </aside>
</div></div>
<?php endif; ?>
