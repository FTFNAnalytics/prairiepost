<?php
/* The London Lookout — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business') return 'lko-chip lko-chip--acc'; if ($sl === 'city-hall' || $sl === 'events') return 'lko-chip lko-chip--sec'; if ($sl === 'sports') return 'lko-chip lko-chip--alt'; return 'lko-chip'; };
?>
<?php if (!$hero): ?>
<div class="lko-wrap" style="padding-top:24px">
  <div class="lko-empty">The London Lookout newsroom is setting today’s Forest City edition.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="lko-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'London'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="lko-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="lko-hero lko-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'London'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="lko-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="lko-wrap">
  <div class="lko-home">
    <div>
      <div class="lko-ttl"><h2>Featured Stories</h2></div>
      <?php if ($grid): ?>
      <div class="lko-grid">
        <?php foreach ($grid as $pItem): ?>
        <article class="lko-card<?= $pItem['image'] ? '' : ' noart' ?>">
          <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'London'))) ?></span>
            <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
            <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?>
            <span class="meta"><?= dateline($pItem) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($more): ?>
      <div class="lko-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($more as $pItem): ?>
      <article class="lko-row<?= $pItem['image'] ? '' : ' noart' ?>">
        <div>
          <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span>
          <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
          <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 135)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($pItem) ?></span>
        </div>
        <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
      </article>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <aside class="lko-rail">
      <?php if (pp_weather_line() !== ''): ?>
      <div class="lko-box lko-weather">
        <div class="hd"><h3>London Weather</h3><span>ECCC</span></div>
        <div class="now">
          <span class="temp"><?= e(trim($wLine[0])) ?></span>
          <span class="cond"><?= e(trim($wLine[1])) ?></span>
        </div>
        <div class="src"><?= pp_weather_source_html() ?></div>
      </div>
      <?php endif; ?>
      <?php if ($trend): ?>
      <div class="lko-box lko-trend">
        <div class="hd"><h3>Most Read in London</h3><span>Trending</span></div>
        <ol>
          <?php $n = 0; foreach ($trend as $pItem): $n++; ?>
          <li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <div class="lko-subbox">
        <div class="kick">Weekday Morning Briefing</div>
        <h3><?= e(setting('newsletter_heading', 'The Forest City Brief')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'London’s local news every weekday morning — City Hall, transit, business, Western and neighbourhoods.')) ?></p>
        <a class="lko-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
