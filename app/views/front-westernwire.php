<?php
/* Western Wire — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'energy') return 'ww-chip ww-chip--acc'; if ($sl === 'politics' || $sl === 'business') return 'ww-chip ww-chip--sec'; return 'ww-chip'; };
?>
<?php if (!$hero): ?>
<div class="ww-wrap" style="padding-top:24px"><div class="ww-empty">Western Wire newsroom is preparing today’s edition.</div></div>
<?php elseif ($hero['image']): ?>
<div class="ww-hero"><img class="bg" src="<?= e($hero['image']) ?>" alt=""><div class="scrim"></div><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'The West'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
  <a class="ww-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Wire &rarr;</a>
</div></div>
<?php else: ?>
<div class="ww-hero ww-hero--noart"><img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt=""><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'The West'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
  <a class="ww-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Wire &rarr;</a>
</div></div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="ww-wrap"><div class="ww-home">
  <div>
    <div class="ww-ttl"><h2>Across the West</h2></div>
    <?php if ($grid): ?><div class="ww-grid">
      <?php foreach ($grid as $pItem): ?>
      <article class="ww-card<?= $pItem['image'] ? '' : ' noart' ?>">
        <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
        <div class="txt">
          <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'The West'))) ?></span>
          <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
          <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($pItem) ?></span>
        </div>
      </article>
      <?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="ww-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($more as $pItem): ?>
      <article class="ww-row<?= $pItem['image'] ? '' : ' noart' ?>">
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
  <aside class="ww-rail">
    <?php if ($trend): ?>
    <div class="ww-box ww-trend">
      <div class="hd"><h3>Most Read on the Wire</h3><span>Live Wire</span></div>
      <ol><?php $n = 0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol>
    </div>
    <?php endif; ?>
    <div class="ww-subbox">
      <div class="kick">Weekday Morning Wire</div>
      <h3><?= e(setting('newsletter_heading', 'The Western Wire Brief')) ?></h3>
      <p><?= e(setting('newsletter_copy', 'Energy, rail, agriculture, and provincial politics across B.C., Alberta, Saskatchewan and Manitoba.')) ?></p>
      <a class="ww-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
    </div>
  </aside>
</div></div>
<?php endif; ?>
