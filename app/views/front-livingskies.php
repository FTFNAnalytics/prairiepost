<?php
/* Living Skies Ledger — front page (brand build, Dec 2026). */
$lslSeen = $hero ? [(int) $hero['id']] : [];
$lslGrid = latest_posts(3, $lslSeen);
$lslSeen = array_merge($lslSeen, array_column($lslGrid, 'id'));
$lslMore = latest_posts(6, $lslSeen);
$lslLedger = latest_posts(5, []);
$lslW = array_pad(explode('|', pp_weather_line()), 2, '');
$lslChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion') return 'lsl-chip lsl-chip--lily';
    if ($slug === 'agriculture') return 'lsl-chip lsl-chip--ag';
    if ($slug === 'business') return 'lsl-chip lsl-chip--sky';
    return 'lsl-chip';
};
?>
<?php if (!$hero): ?>
<div class="lsl-wrap" style="padding-top:24px">
  <div class="lsl-empty">Living Skies Ledger's first provincial edition is being set. Sign in at <a href="/admin/">/admin/</a> to file the opening dispatch.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="lsl-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Saskatchewan'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="lsl-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Dispatch &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="lsl-hero lsl-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Saskatchewan'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="lsl-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Dispatch &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="lsl-wrap">
  <div class="lsl-home">
    <div>
      <div class="lsl-ttl"><h2>Provincial Report</h2><span class="tag">Across Saskatchewan</span></div>
      <?php if ($lslGrid): ?>
      <div class="lsl-grid">
        <?php foreach ($lslGrid as $p): ?>
        <article class="lsl-card<?= $p['image'] ? '' : ' noart' ?>">
          <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="<?= $lslChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) ($p['category_name'] ?: 'Saskatchewan'))) ?></span>
            <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
            <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 95)) ?></p><?php endif; ?>
            <span class="meta"><?= dateline($p) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($lslMore): ?>
      <div class="lsl-ttl"><h2>From the Grid Roads &amp; Desks</h2><span class="tag">Latest</span></div>
      <?php foreach ($lslMore as $p): ?>
      <article class="lsl-row<?= $p['image'] ? '' : ' noart' ?>">
        <div>
          <span class="<?= $lslChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
          <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
          <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 135)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($p) ?></span>
        </div>
        <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
      </article>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <aside class="lsl-rail">
      <?php if (pp_weather_line() !== ''): ?>
      <div class="lsl-box lsl-weather">
        <div class="hd"><h3>Saskatchewan Sky</h3><span>ECCC</span></div>
        <div class="now">
          <span class="temp"><?= e(trim($lslW[0])) ?></span>
          <span class="cond"><?= e(trim($lslW[1])) ?></span>
        </div>
        <div class="src"><?= pp_weather_source_html() ?></div>
      </div>
      <?php endif; ?>
      <?php if ($lslLedger): ?>
      <div class="lsl-box lsl-ledger">
        <div class="hd"><h3>On the Ledger</h3><span>Latest</span></div>
        <ol>
          <?php $n = 0; foreach ($lslLedger as $p): $n++; ?>
          <li><span class="n"><?= sprintf('%02d', $n) ?></span><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <div class="lsl-subbox">
        <div class="kick">Weekday Morning Edition</div>
        <h3><?= e(setting('newsletter_heading', 'The Grid Road Brief')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'Saskatchewan\'s provincial news every weekday morning.')) ?></p>
        <a class="lsl-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
