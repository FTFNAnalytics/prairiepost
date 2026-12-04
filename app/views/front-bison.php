<?php
/* The Bison Bulletin — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business') return 'bsn-chip bsn-chip--acc'; if ($sl === 'sports' || $sl === 'politics') return 'bsn-chip bsn-chip--sec'; if ($sl === 'culture') return 'bsn-chip bsn-chip--alt'; return 'bsn-chip'; };
?>
<?php if (!$hero): ?>
<div class="bsn-wrap" style="padding-top:24px">
  <div class="bsn-empty">The Bison Bulletin newsroom is setting today’s Manitoba edition.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="bsn-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Manitoba'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="bsn-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="bsn-hero bsn-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Manitoba'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="bsn-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="bsn-wrap">
  <div class="bsn-home">
    <div>
      <div class="bsn-ttl"><h2>Featured Stories</h2></div>
      <?php if ($grid): ?>
      <div class="bsn-grid">
        <?php foreach ($grid as $pItem): ?>
        <article class="bsn-card<?= $pItem['image'] ? '' : ' noart' ?>">
          <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'Manitoba'))) ?></span>
            <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
            <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?>
            <span class="meta"><?= dateline($pItem) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($more): ?>
      <div class="bsn-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($more as $pItem): ?>
      <article class="bsn-row<?= $pItem['image'] ? '' : ' noart' ?>">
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

    <aside class="bsn-rail">
      <?php if (pp_weather_line() !== ''): ?>
      <div class="bsn-box bsn-weather">
        <div class="hd"><h3>Winnipeg Weather</h3><span>ECCC</span></div>
        <div class="now">
          <span class="temp"><?= e(trim($wLine[0])) ?></span>
          <span class="cond"><?= e(trim($wLine[1])) ?></span>
        </div>
        <div class="src"><?= pp_weather_source_html() ?></div>
      </div>
      <?php endif; ?>
      <?php if ($trend): ?>
      <div class="bsn-box bsn-trend">
        <div class="hd"><h3>Most Read in Manitoba</h3><span>Trending</span></div>
        <ol>
          <?php $n = 0; foreach ($trend as $pItem): $n++; ?>
          <li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <div class="bsn-subbox">
        <div class="kick">Weekday Morning Edition</div>
        <h3><?= e(setting('newsletter_heading', 'The Morning Bulletin')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'Manitoba news in your inbox every weekday morning — Winnipeg, the Legislature, business and sports.')) ?></p>
        <a class="bsn-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
