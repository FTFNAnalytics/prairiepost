<?php
/* Badlands Bulletin — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $pItem): string { $sl = (string) ($pItem['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business') return 'bad-chip bad-chip--acc'; if ($sl === 'politics' || $sl === 'agriculture') return 'bad-chip bad-chip--sec'; return 'bad-chip'; };
?>
<?php if (!$hero): ?>
<div class="bad-wrap" style="padding-top:24px"><div class="bad-empty">Badlands Bulletin’s inaugural edition is being set.</div></div>
<?php elseif ($hero['image']): ?>
<div class="bad-hero"><img class="bg" src="<?= e($hero['image']) ?>" alt=""><div class="scrim"></div><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Drumheller'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
  <a class="bad-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Bulletin &rarr;</a>
</div></div>
<?php else: ?>
<div class="bad-hero bad-hero--noart"><img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt=""><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Drumheller'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
  <a class="bad-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Bulletin &rarr;</a>
</div></div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="bad-wrap"><div class="bad-home">
  <div>
    <div class="bad-ttl"><h2>Featured Stories</h2></div>
    <?php if ($grid): ?><div class="bad-grid">
      <?php foreach ($grid as $pItem): ?><article class="bad-card<?= $pItem['image'] ? '' : ' noart' ?>"><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?><div class="txt"><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'Drumheller'))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div></article><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="bad-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($more as $pItem): ?><article class="bad-row<?= $pItem['image'] ? '' : ' noart' ?>"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?></article><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="bad-rail">
    <?php if (pp_weather_line() !== ''): ?><div class="bad-box bad-weather"><div class="hd"><h3>Drumheller Weather</h3><span>ECCC</span></div><div class="now"><span class="temp"><?= e(trim($wLine[0])) ?></span><span class="cond"><?= e(trim($wLine[1])) ?></span></div><div class="src"><?= pp_weather_source_html() ?></div></div><?php endif; ?>
    <?php if ($trend): ?><div class="bad-box bad-trend"><div class="hd"><h3>Most Read in the Valley</h3><span>Trending</span></div><ol><?php $n=0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol></div><?php endif; ?>
    <div class="bad-subbox"><div class="kick">Weekday Morning Edition</div><h3><?= e(setting('newsletter_heading', 'The Coulee Morning')) ?></h3><p><?= e(setting('newsletter_copy', 'Drumheller, Hanna, Brooks and Alberta Badlands news every weekday morning.')) ?></p><a class="bad-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a></div>
  </aside>
</div></div>
<?php endif; ?>
