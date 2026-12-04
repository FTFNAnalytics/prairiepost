<?php
/* The Edmonton Echo — front page (Toronto Telegraph style, Dec 2026). */
$eeSeen = $hero ? [(int) $hero['id']] : [];
$eeGrid = latest_posts(3, $eeSeen);
$eeSeen = array_merge($eeSeen, array_column($eeGrid, 'id'));
$eeMore = latest_posts(6, $eeSeen);
$eeTrend = latest_posts(5, []);
$eeW = array_pad(explode('|', pp_weather_line()), 2, '');
$eeChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion' || $slug === 'business') return 'ee-chip ee-chip--copper';
    if ($slug === 'politics' || $slug === 'sports') return 'ee-chip ee-chip--river';
    if ($slug === 'culture') return 'ee-chip ee-chip--culture';
    return 'ee-chip';
};
?>
<?php if (!$hero): ?>
<div class="ee-wrap" style="padding-top:24px">
  <div class="ee-empty">The Edmonton Echo newsroom is preparing today's edition. Sign in at <a href="/admin/">/admin/</a> to publish.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="ee-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Edmonton'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="ee-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="ee-hero ee-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Edmonton'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="ee-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="ee-wrap">
  <div class="ee-home">
    <div>
      <div class="ee-ttl"><h2>Featured Stories</h2></div>
      <?php if ($eeGrid): ?>
      <div class="ee-grid">
        <?php foreach ($eeGrid as $p): ?>
        <article class="ee-card<?= $p['image'] ? '' : ' noart' ?>">
          <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="<?= $eeChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) ($p['category_name'] ?: 'Edmonton'))) ?></span>
            <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
            <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 95)) ?></p><?php endif; ?>
            <span class="meta"><?= dateline($p) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($eeMore): ?>
      <div class="ee-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($eeMore as $p): ?>
      <article class="ee-row<?= $p['image'] ? '' : ' noart' ?>">
        <div>
          <span class="<?= $eeChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
          <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
          <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 135)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($p) ?></span>
        </div>
        <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
      </article>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <aside class="ee-rail">
      <?php if (pp_weather_line() !== ''): ?>
      <div class="ee-box ee-weather">
        <div class="hd"><h3>Edmonton Weather</h3><span>ECCC</span></div>
        <div class="now">
          <span class="temp"><?= e(trim($eeW[0])) ?></span>
          <span class="cond"><?= e(trim($eeW[1])) ?></span>
        </div>
        <div class="src"><?= pp_weather_source_html() ?></div>
      </div>
      <?php endif; ?>
      <?php if ($eeTrend): ?>
      <div class="ee-box ee-trend">
        <div class="hd"><h3>Most Read in Edmonton</h3><span>Trending</span></div>
        <ol>
          <?php $n = 0; foreach ($eeTrend as $p): $n++; ?>
          <li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <?php $eeTraffic = pp_fresh_rows('traffic_items'); if ($eeTraffic): ?>
      <div class="ee-box">
        <div class="hd"><h3>Edmonton Traffic</h3><span>Live</span></div>
        <div style="display:flex;flex-direction:column;gap:8px;font-family:var(--ee-sans);font-size:14px">
          <?php foreach ($eeTraffic as $t): [$label, $href] = array_pad((array) $t, 2, ''); ?>
          <a href="<?= e($href ?: '#') ?>" style="color:var(--ee-ink);font-weight:600"><?= e($label) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="ee-subbox">
        <div class="kick">Weekday Morning Briefing</div>
        <h3><?= e(setting('newsletter_heading', 'The Morning Echo')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'Edmonton\'s local news every weekday morning — City Hall, Legislature, transit, hockey and the river valley.')) ?></p>
        <a class="ee-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
