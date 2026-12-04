<?php
/* The Prairie Dispatch — front page (Toronto Telegraph style, Dec 2026). */
$pdSeen = $hero ? [(int) $hero['id']] : [];
$pdGrid = latest_posts(3, $pdSeen);
$pdSeen = array_merge($pdSeen, array_column($pdGrid, 'id'));
$pdMore = latest_posts(6, $pdSeen);
$pdTrend = latest_posts(5, []);
$pdW = array_pad(explode('|', pp_weather_line()), 2, '');
$pdChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion') return 'pd-chip pd-chip--barn';
    if ($slug === 'agriculture') return 'pd-chip pd-chip--ag';
    if ($slug === 'politics' || $slug === 'business') return 'pd-chip pd-chip--sky';
    return 'pd-chip';
};
?>
<?php if (!$hero): ?>
<div class="pd-wrap" style="padding-top:24px">
  <div class="pd-empty">The Prairie Dispatch newsroom is preparing today's edition. Sign in at <a href="/admin/">/admin/</a> to publish.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="pd-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Prairies'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="pd-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Dispatch &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="pd-hero pd-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Prairies'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="pd-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Dispatch &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="pd-wrap">
  <div class="pd-home">
    <div>
      <div class="pd-ttl"><h2>Featured Stories</h2></div>
      <?php if ($pdGrid): ?>
      <div class="pd-grid">
        <?php foreach ($pdGrid as $p): ?>
        <article class="pd-card<?= $p['image'] ? '' : ' noart' ?>">
          <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="<?= $pdChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) ($p['category_name'] ?: 'Prairies'))) ?></span>
            <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
            <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 95)) ?></p><?php endif; ?>
            <span class="meta"><?= dateline($p) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($pdMore): ?>
      <div class="pd-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($pdMore as $p): ?>
      <article class="pd-row<?= $p['image'] ? '' : ' noart' ?>">
        <div>
          <span class="<?= $pdChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
          <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
          <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 135)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($p) ?></span>
        </div>
        <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
      </article>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <aside class="pd-rail">
      <?php if (pp_weather_line() !== ''): ?>
      <div class="pd-box pd-weather">
        <div class="hd"><h3>Prairie Sky</h3><span>ECCC</span></div>
        <div class="now">
          <span class="temp"><?= e(trim($pdW[0])) ?></span>
          <span class="cond"><?= e(trim($pdW[1])) ?></span>
        </div>
        <div class="src"><?= pp_weather_source_html() ?></div>
      </div>
      <?php endif; ?>
      <?php if ($pdTrend): ?>
      <div class="pd-box pd-trend">
        <div class="hd"><h3>Across the Prairies</h3><span>Trending</span></div>
        <ol>
          <?php $n = 0; foreach ($pdTrend as $p): $n++; ?>
          <li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <?php $pdMarkets = pp_fresh_rows('markets'); if ($pdMarkets): ?>
      <div class="pd-box">
        <div class="hd"><h3>Closing Prices</h3><span>Markets</span></div>
        <table style="width:100%;border-collapse:collapse;font-family:var(--pd-mono);font-size:12.5px">
          <?php if (setting('markets_note')): ?><caption style="caption-side:bottom;text-align:left;font-family:var(--pd-sans);font-size:11.5px;color:var(--pd-muted);padding-top:8px"><?= e(setting('markets_note')) ?></caption><?php endif; ?>
          <?php foreach ($pdMarkets as $row): [$name, $price, $change] = array_pad((array) $row, 3, ''); ?>
          <tr style="border-bottom:1px solid var(--pd-hair)">
            <td style="padding:6px 4px 6px 0;font-family:var(--pd-sans);font-weight:600;color:var(--pd-ink)"><?= e($name) ?></td>
            <td style="padding:6px 4px;text-align:right;color:var(--pd-pine);font-weight:600"><?= e($price) ?></td>
            <td style="padding:6px 0 6px 4px;text-align:right;color:var(--pd-muted)"><?= e($change) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>
      <?php endif; ?>
      <div class="pd-subbox">
        <div class="kick">Weekday Morning Edition</div>
        <h3><?= e(setting('newsletter_heading', 'The Morning Dispatch')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'Alberta and Prairie reporting every weekday morning — agriculture, energy, rural municipalities and provincial politics.')) ?></p>
        <a class="pd-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
