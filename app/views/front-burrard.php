<?php
/* The Burrard Brief — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $pItem): string { $sl = (string) ($pItem['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business' || $sl === 'politics') return 'bur-chip bur-chip--acc'; if ($sl === 'sports' || $sl === 'communities' || $sl === 'culture' || $sl === 'environment') return 'bur-chip bur-chip--sec'; return 'bur-chip'; };
?>
<?php if (!$hero): ?>
<div class="bur-wrap" style="padding-top:24px"><div class="bur-empty"><?= e(pp_t('Nothing filed yet.')) ?></div></div>
<?php else: $heroImg = is_file(site_asset_path('hero-default.jpg')) ? site_asset('hero-default.jpg') : ($hero['image'] ?? ''); ?>
<div class="bur-hero"><img class="bg" src="<?= e($heroImg) ?>" alt=""><div class="scrim"></div><div class="pad">
  <span class="kick"><?= e(pp_t(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'The City')))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
  <a class="bur-btn" href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e(pp_t('Read the Story')) ?> &rarr;</a>
</div></div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="bur-wrap"><div class="bur-home">
  <div>
    <div class="bur-ttl"><h2><?= e(pp_t('Featured')) ?></h2></div>
    <?php if ($grid): ?><div class="bur-grid">
      <?php foreach ($grid as $pItem): ?><article class="bur-card<?= $pItem['image'] ? '' : ' noart' ?>"><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?><div class="txt"><span class="<?= $chip($pItem) ?>"><?= e(pp_t(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'The City')))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div></article><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="bur-ttl"><h2><?= e(pp_t('More top stories')) ?></h2></div>
      <?php foreach ($more as $pItem): ?><article class="bur-row<?= $pItem['image'] ? '' : ' noart' ?>"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_t(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name']))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?></article><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="bur-rail">
    <?php if (pp_weather_line() !== ''): ?><div class="bur-box bur-weather"><div class="hd"><h3>Vancouver Weather</h3><span>ECCC</span></div><div class="now"><span class="temp"><?= e(trim($wLine[0])) ?></span><span class="cond"><?= e(trim($wLine[1])) ?></span></div><div class="src"><?= pp_weather_source_html() ?></div></div><?php endif; ?>
    <?php if ($trend): ?><div class="bur-box bur-trend"><div class="hd"><h3><?= e(pp_t('Trending now')) ?></h3><span>Vancouver</span></div><ol><?php $n=0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol></div><?php endif; ?>
    <div class="bur-subbox"><div class="kick">Weekday Morning Edition</div><h3><?= e(setting('newsletter_heading', "The Burrard Morning")) ?></h3><p><?= e(setting('newsletter_copy', "Vancouver City Hall, housing, transit and Lower Mainland reporting every weekday morning.")) ?></p><a class="bur-btn" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Subscribe')) ?></a></div>
  </aside>
</div></div>
<?php endif; ?>
