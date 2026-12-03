<?php
/* Regina Record — front page (brand build, Dec 2026). */
$rrSeen = $hero ? [(int) $hero['id']] : [];
$rrGrid = latest_posts(3, $rrSeen);
$rrSeen = array_merge($rrSeen, array_column($rrGrid, 'id'));
$rrMore = latest_posts(6, $rrSeen);
$rrTrend = latest_posts(5, []);
$rrW = array_pad(explode('|', pp_weather_line()), 2, '');
$rrChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if (in_array($slug, ['opinion', 'politics'], true)) return 'rr-chip rr-chip--crimson';
    if ($slug === 'sports') return 'rr-chip rr-chip--teal';
    return 'rr-chip';
};
?>
<?php if (!$hero): ?>
<div class="rr-wrap" style="padding-top:24px">
  <div class="rr-empty">Regina Record's first edition is being set. Sign in at <a href="/admin/">/admin/</a> to file the opening story.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="rr-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Regina'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="rr-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="rr-hero rr-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Regina'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="rr-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="rr-wrap">
  <div class="rr-home">
    <div>
      <div class="rr-ttl"><h2>Queen City Dispatches</h2></div>
      <?php if ($rrGrid): ?>
      <div class="rr-grid">
        <?php foreach ($rrGrid as $p): ?>
        <article class="rr-card<?= $p['image'] ? '' : ' noart' ?>">
          <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="<?= $rrChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) ($p['category_name'] ?: 'Regina'))) ?></span>
            <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
            <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 95)) ?></p><?php endif; ?>
            <span class="meta"><?= dateline($p) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($rrMore): ?>
      <div class="rr-ttl"><h2>More from Regina</h2></div>
      <?php foreach ($rrMore as $p): ?>
      <article class="rr-row<?= $p['image'] ? '' : ' noart' ?>">
        <div>
          <span class="<?= $rrChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
          <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
          <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 135)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($p) ?></span>
        </div>
        <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
      </article>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <aside class="rr-rail">
      <?php if (pp_weather_line() !== ''): ?>
      <div class="rr-box rr-weather">
        <div class="hd"><h3>Regina Weather</h3><span>YQR</span></div>
        <div class="now">
          <span class="temp"><?= e(trim($rrW[0])) ?></span>
          <span class="cond"><?= e(trim($rrW[1])) ?></span>
        </div>
        <div class="src"><?= pp_weather_source_html() ?></div>
      </div>
      <?php endif; ?>
      <?php if ($rrTrend): ?>
      <div class="rr-box rr-trend">
        <div class="hd"><h3>Around Wascana</h3><span>Latest</span></div>
        <ol>
          <?php $n = 0; foreach ($rrTrend as $p): $n++; ?>
          <li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <div class="rr-subbox">
        <div class="kick">Weekday Morning Edition</div>
        <h3><?= e(setting('newsletter_heading', 'The Wascana Morning')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'Regina\'s civic news every weekday morning.')) ?></p>
        <a class="rr-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
