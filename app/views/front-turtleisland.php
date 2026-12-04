<?php
/* Turtle Island Times — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'language' || $sl === 'culture') return 'tit-chip tit-chip--acc'; if ($sl === 'land-water' || $sl === 'governance') return 'tit-chip tit-chip--sec'; return 'tit-chip'; };
?>
<?php if (!$hero): ?>
<div class="tit-wrap" style="padding-top:24px"><div class="tit-empty">Turtle Island Times newsroom is preparing today’s edition.</div></div>
<?php elseif ($hero['image']): ?>
<div class="tit-hero"><img class="bg" src="<?= e($hero['image']) ?>" alt=""><div class="scrim"></div><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Territories'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
  <a class="tit-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
</div></div>
<?php else: ?>
<div class="tit-hero tit-hero--noart"><img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt=""><div class="pad">
  <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Territories'))) ?></span>
  <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
  <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
  <a class="tit-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Story &rarr;</a>
</div></div>
<?php endif; ?>
<?php if ($hero): ?>
<div class="tit-wrap"><div class="tit-home">
  <div>
    <div class="tit-ttl"><h2>Across the Territories</h2></div>
    <?php if ($grid): ?><div class="tit-grid">
      <?php foreach ($grid as $pItem): ?>
      <article class="tit-card<?= $pItem['image'] ? '' : ' noart' ?>">
        <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
        <div class="txt">
          <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'Territories'))) ?></span>
          <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
          <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($pItem) ?></span>
        </div>
      </article>
      <?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($more): ?><div class="tit-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($more as $pItem): ?>
      <article class="tit-row<?= $pItem['image'] ? '' : ' noart' ?>">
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
  <aside class="tit-rail">
    <?php if ($trend): ?>
    <div class="tit-box tit-trend">
      <div class="hd"><h3>Most Read Across Turtle Island</h3><span>Featured</span></div>
      <ol><?php $n = 0; foreach ($trend as $pItem): $n++; ?><li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li><?php endforeach; ?></ol>
    </div>
    <?php endif; ?>
    <div class="tit-subbox">
      <div class="kick">Weekly Dispatch</div>
      <h3><?= e(setting('newsletter_heading', 'The Turtle Island Dispatch')) ?></h3>
      <p><?= e(setting('newsletter_copy', 'Independent Indigenous reporting on land and water, governance, language revitalization, and culture.')) ?></p>
      <a class="tit-btn" href="<?= e(url('newsletter/')) ?>">Subscribe</a>
    </div>
  </aside>
</div></div>
<?php endif; ?>
