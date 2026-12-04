<?php
/* Kingston Courier — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $pItem): string { $sl = (string) ($pItem['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business') return 'kgn-chip kgn-chip--acc'; if ($sl === 'politics' || $sl === 'agriculture') return 'kgn-chip kgn-chip--sec'; return 'kgn-chip'; };
?>
<?php if (!$hero): ?>
<div class="kgn-wrap" style="padding-top:24px"><div class="kgn-empty">Kingston Courier’s inaugural edition is being set.</div></div>
<?php elseif ($hero['image']): ?>
<div class="kgn-hero"><img class="bg" src="<?= e($hero['image']) ?>" alt=""><div class="scrim"></div><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Kingston'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
  <a class="kgn-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Courier &rarr;</a>
</div></div>
<?php else: ?>
<div class="kgn-hero kgn-hero--noart"><img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt=""><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Kingston'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
  <a class="kgn-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Courier &rarr;</a>
</div></div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="kgn-wrap"><div class="kgn-home">
  <div>
    <div class="kgn-ttl"><h2>Featured Stories</h2></div>
    <?php if ($grid): ?><div class="kgn-grid">
      <?php foreach ($grid as $pItem): ?><article class="kgn-card<?= $pItem['image'] ? '' : ' noart' ?>"><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?><div class="txt"><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'Kingston'))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div></article><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="kgn-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($more as $pItem): ?><article class="kgn-row<?= $pItem['image'] ? '' : ' noart' ?>"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?></article><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="kgn-rail">
    <?php if (pp_weather_line() !== ''): ?><div class="kgn-box kgn-weather"><div class="hd"><h3>Kingston Weather</h3><span>ECCC</span></div><div class="now"><span class="temp"><?= e(trim($wLine[0])) ?></span><span class="cond"><?= e(trim($wLine[1])) ?></span></div><div class="src"><?= pp_weather_source_html() ?></div></div><?php endif; ?>
    <?php if ($trend): ?><div class="kgn-box kgn-trend"><div class="hd"><h3>Most Read in Kingston</h3><span>Trending</span></div><ol><?php $n=0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol></div><?php endif; ?>
    <div class="kgn-subbox"><div class="kick">Weekday Morning Briefing</div><h3><?= e(setting('newsletter_heading', 'The Limestone Morning')) ?></h3><p><?= e(setting('newsletter_copy', 'Kingston, Frontenac County, Queen’s, CFB Kingston and waterfront news every weekday morning.')) ?></p><a class="kgn-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a></div>
  </aside>
</div></div>
<?php endif; ?>
