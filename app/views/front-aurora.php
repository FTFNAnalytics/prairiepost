<?php
/* Grande Prairie Gazette — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$events = pp_events_upcoming(setting_json('events_items'));
$eventsLabel = (string) (pp_chrome('events_label') ?: 'This week in Grande Prairie');
$chip = static function (array $pItem): string {
    $sl = (string) ($pItem['category_slug'] ?? '');
    if ($sl === 'opinion' || $sl === 'community') return 'ga-chip ga-chip--acc';
    if ($sl === 'politics' || $sl === 'business') return 'ga-chip ga-chip--sec';
    return 'ga-chip';
};
?>
<?php if (!$hero): ?>
<div class="ga-wrap" style="padding-top:24px"><div class="ga-empty">Nothing filed yet — the newsroom is on it.</div></div>
<?php else: $heroImg = is_file(site_asset_path('hero-default.jpg')) ? site_asset('hero-default.jpg') : ($hero['image'] ?? ''); ?>
<div class="ga-hero">
  <?php if ($heroImg !== ''): ?><img class="bg" src="<?= e($heroImg) ?>" alt=""><?php endif; ?>
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'News'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="ga-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="ga-wrap"><div class="ga-home">
  <div>
    <div class="ga-ttl"><h2>Featured</h2></div>
    <?php if ($grid): ?><div class="ga-grid">
      <?php foreach ($grid as $pItem): ?><article class="ga-card<?= $pItem['image'] ? '' : ' noart' ?>"><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?><div class="txt"><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'News'))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div></article><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="ga-ttl"><h2>Across the Peace Country</h2></div>
      <?php foreach ($more as $pItem): ?><article class="ga-row<?= $pItem['image'] ? '' : ' noart' ?>"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?></article><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="ga-rail">
    <?php if (pp_weather_line() !== ''): ?><div class="ga-box ga-weather"><div class="hd"><h3>Grande Prairie Weather</h3><span>ECCC</span></div><div class="now"><span class="temp"><?= e(trim($wLine[0])) ?></span><span class="cond"><?= e(trim($wLine[1])) ?></span></div><div class="src"><?= pp_weather_source_html() ?></div></div><?php endif; ?>
    <?php if ($trend): ?><div class="ga-box ga-trend"><div class="hd"><h3>Trending now</h3><span>Peace Country</span></div><ol><?php $n = 0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol></div><?php endif; ?>
    <?php if ($events): ?><div class="ga-box ga-events"><div class="hd"><h3><?= e($eventsLabel) ?></h3><span>Calendar</span></div><?php foreach ($events as $row): [$label, $href, $when, $venue] = array_pad((array) $row, 4, ''); ?><div class="ga-ev"><span class="d"><?= e($when) ?></span><div><p class="t"><?php if ($href !== '' && $href !== '#'): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><?= e($label) ?><?php endif; ?></p><?php if ($venue !== ''): ?><p class="v"><?= e($venue) ?></p><?php endif; ?></div></div><?php endforeach; ?></div><?php endif; ?>
    <div class="ga-subbox"><div class="kick">Weekday Morning Edition</div><h3><?= e(setting('newsletter_heading', 'The Morning Aurora')) ?></h3><p><?= e(setting('newsletter_copy', 'Everything that happened in Grande Prairie, in your inbox by 6 a.m. Free, five days a week.')) ?></p><a class="ga-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a></div>
  </aside>
</div></div>
<?php endif; ?>
