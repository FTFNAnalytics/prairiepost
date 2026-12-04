<?php
/* Le Bleuet Blanc — front page (Toronto Telegraph style, Dec 2026). */
$seen = $hero ? [(int) $hero['id']] : [];
$grid = latest_posts(3, $seen);
$seen = array_merge($seen, array_column($grid, 'id'));
$more = latest_posts(6, $seen);
$trend = latest_posts(5, []);
$wLine = array_pad(explode('|', pp_weather_line()), 2, '');
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'le-fil' || $sl === 'idees') return 'blb-chip blb-chip--acc'; if ($sl === 'economie' || $sl === 'regions') return 'blb-chip blb-chip--sec'; if ($sl === 'culture-qc') return 'blb-chip blb-chip--alt'; return 'blb-chip'; };
?>
<?php if (!$hero): ?>
<div class="blb-wrap" style="padding-top:24px">
  <div class="blb-empty">La rédaction du Bleuet Blanc prépare l’édition du jour.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="blb-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Actualités'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 155)) ?></span><?php endif; ?>
    <a class="blb-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Lire l’article &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="blb-hero blb-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'Actualités'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="blb-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Lire l’article &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="blb-wrap">
  <div class="blb-home">
    <div>
      <div class="blb-ttl"><h2>À la une</h2></div>
      <?php if ($grid): ?>
      <div class="blb-grid">
        <?php foreach ($grid as $pItem): ?>
        <article class="blb-card<?= $pItem['image'] ? '' : ' noart' ?>">
          <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) ($pItem['category_name'] ?: 'Actualités'))) ?></span>
            <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
            <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 95)) ?></p><?php endif; ?>
            <span class="meta"><?= dateline($pItem) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($more): ?>
      <div class="blb-ttl"><h2>Plus de titres</h2></div>
      <?php foreach ($more as $pItem): ?>
      <article class="blb-row<?= $pItem['image'] ? '' : ' noart' ?>">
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

    <aside class="blb-rail">

      <?php if ($trend): ?>
      <div class="blb-box blb-trend">
        <div class="hd"><h3>Les plus lus</h3><span>En continu</span></div>
        <ol>
          <?php $n = 0; foreach ($trend as $pItem): $n++; ?>
          <li><span class="n"><?= $n ?></span><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <div class="blb-subbox">
        <div class="kick">Édition matinale</div>
        <h3><?= e(setting('newsletter_heading', 'L’infolettre du matin')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'Six textes par courriel, du lundi au vendredi, avant sept heures.')) ?></p>
        <a class="blb-btn" href="<?= e(url('newsletter/')) ?>">S’abonner</a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
