<?php
/* The Brampton Bulletin — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $pItem): string { $sl = (string) ($pItem['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business' || $sl === 'politics') return 'bb-chip bb-chip--acc'; if ($sl === 'sports' || $sl === 'communities' || $sl === 'culture' || $sl === 'environment') return 'bb-chip bb-chip--sec'; return 'bb-chip'; };
?>
<?php if (!$hero): ?>
<div class="bb-wrap" style="padding-top:24px"><div class="bb-empty"><?= e(pp_t('Nothing filed yet.')) ?></div></div>
<?php else: $heroImg = is_file(site_asset_path('hero-default.jpg')) ? site_asset('hero-default.jpg') : ($hero['image'] ?? ''); ?>
<div class="bb-hero"><img class="bg" src="<?= e($heroImg) ?>" alt=""><div class="scrim"></div><div class="pad">
  <span class="kick"><?= e(pp_t(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'City Hall')))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
  <a class="bb-btn" href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e(pp_t('Read the Story')) ?> &rarr;</a>
</div></div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="bb-wrap"><div class="bb-home">
  <div>
    <div class="bb-ttl"><h2><?= e(pp_t('Featured')) ?></h2></div>
    <?php if ($grid): ?><div class="bb-grid">
      <?php foreach ($grid as $pItem): ?><article class="bb-card<?= $pItem['image'] ? '' : ' noart' ?>"><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?><div class="txt"><span class="<?= $chip($pItem) ?>"><?= e(pp_t(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'City Hall')))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div></article><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="bb-ttl"><h2><?= e(pp_t('More top stories')) ?></h2></div>
      <?php foreach ($more as $pItem): ?><article class="bb-row<?= $pItem['image'] ? '' : ' noart' ?>"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_t(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name']))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?></article><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="bb-rail">
    <?php if (pp_weather_line() !== ''): ?><div class="bb-box bb-weather"><div class="hd"><h3>Brampton Weather</h3><span>ECCC</span></div><div class="now"><span class="temp"><?= e(trim($wLine[0])) ?></span><span class="cond"><?= e(trim($wLine[1])) ?></span></div><div class="src"><?= pp_weather_source_html() ?></div></div><?php endif; ?>
    <?php if ($trend): ?><div class="bb-box bb-trend"><div class="hd"><h3><?= e(pp_t('Trending now')) ?></h3><span>Brampton</span></div><ol><?php $n=0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol></div><?php endif; ?>
    <div class="bb-subbox"><div class="kick">Weekday Morning Edition</div><h3><?= e(setting('newsletter_heading', "The Flower City Morning")) ?></h3><p><?= e(setting('newsletter_copy', "Brampton City Hall, Peel courts, transit, housing and GTA reporting every weekday morning.")) ?></p><a class="bb-btn" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Subscribe')) ?></a></div>
  </aside>
</div></div>
<?php endif; ?>
