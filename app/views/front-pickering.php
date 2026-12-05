<?php
/* The Pickering Post — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $pItem): string { $sl = (string) ($pItem['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business') return 'pkp-chip pkp-chip--acc'; if ($sl === 'sports' || $sl === 'communities' || $sl === 'community') return 'pkp-chip pkp-chip--sec'; return 'pkp-chip'; };
?>
<?php if (!$hero): ?>
<div class="pkp-wrap" style="padding-top:24px"><div class="pkp-empty">The Pickering Post is preparing today’s edition.</div></div>
<?php else: $heroImg = is_file(site_asset_path('hero-default.jpg')) ? site_asset('hero-default.jpg') : ($hero['image'] ?? ''); ?>
<div class="pkp-hero"><img class="bg" src="<?= e($heroImg) ?>" alt=""><div class="scrim"></div><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Local News'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
  <a class="pkp-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
</div></div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="pkp-wrap"><div class="pkp-home">
  <div>
    <div class="pkp-ttl"><h2>Featured Stories</h2></div>
    <?php if ($grid): ?><div class="pkp-grid">
      <?php foreach ($grid as $pItem): ?><article class="pkp-card<?= $pItem['image'] ? '' : ' noart' ?>"><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?><div class="txt"><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'Local News'))) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div></article><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="pkp-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($more as $pItem): ?><article class="pkp-row<?= $pItem['image'] ? '' : ' noart' ?>"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div><?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?></article><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <aside class="pkp-rail">
    <?php if (pp_weather_line() !== ''): ?><div class="pkp-box pkp-weather"><div class="hd"><h3>Pickering Weather</h3><span>ECCC</span></div><div class="now"><span class="temp"><?= e(trim($wLine[0])) ?></span><span class="cond"><?= e(trim($wLine[1])) ?></span></div><div class="src"><?= pp_weather_source_html() ?></div></div><?php endif; ?>
    <?php if ($trend): ?><div class="pkp-box pkp-trend"><div class="hd"><h3>Most Read</h3><span>Trending</span></div><ol><?php $n=0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol></div><?php endif; ?>
    <div class="pkp-subbox"><div class="kick">Weekday Morning Edition</div><h3><?= e(setting('newsletter_heading', "The Harbour Morning")) ?></h3><p><?= e(setting('newsletter_copy', "Pickering and Durham Region civic news, waterfront updates, community and sports.")) ?></p><a class="pkp-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a></div>
  </aside>
</div></div>
<?php endif; ?>
