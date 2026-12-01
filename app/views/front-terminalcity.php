<?php
/* Terminal City Times — front page. Toronto Telegraph's front in Terminal
   City's own identity (1 Dec 2026). $hero resolved by index.php: the photo
   hero under the ink scrim (the ink panel with the reversed station
   roundel when the lead has no art), Featured Stories cards beside the
   rail — weather, the latest five, the subscribe box. Renders the empty
   state cleanly: the paper carries no stories before its inaugural
   edition. */
$tcSeen = $hero ? [(int) $hero['id']] : [];
$tcGrid = latest_posts(3, $tcSeen);
$tcSeen = array_merge($tcSeen, array_column($tcGrid, 'id'));
$tcMore = latest_posts(6, $tcSeen);
$tcLatest = latest_posts(5, []);
$tcW = array_pad(explode('|', pp_weather_line()), 2, '');
?>
<?php if (!$hero): ?>
<div class="tc-wrap" style="padding-top:24px">
  <div class="tc-empty">The Times&#039; first edition is on the press. The newsroom signs in at <a href="/admin/">/admin/</a> and files the first story.</div>
</div>
<?php elseif ($hero['image']): ?>
<div class="tc-hero">
  <img class="bg" src="<?= e($hero['image']) ?>" alt="">
  <div class="scrim"></div>
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'News'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e(excerpt($hero['lede'], 150)) ?></span><?php endif; ?>
    <a class="tc-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Latest &rarr;</a>
  </div>
</div>
<?php else: ?>
<div class="tc-hero tc-hero--noart">
  <img class="wm" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
  <div class="pad">
    <span class="kick"><?= e(pp_desk_label((string) $hero['category_slug'], (string) ($hero['category_name'] ?: 'News'))) ?></span>
    <h1><a href="<?= e(url('story/' . $hero['slug'])) ?>"><?= e($hero['title']) ?></a></h1>
    <?php if ($hero['lede']): ?><span class="meta"><?= e($hero['lede']) ?></span><?php endif; ?>
    <a class="tc-btn" href="<?= e(url('story/' . $hero['slug'])) ?>">Read the Latest &rarr;</a>
  </div>
</div>
<?php endif; ?>

<?php if ($hero): ?>
<div class="tc-wrap">
  <div class="tc-home">
    <div>
      <div class="tc-ttl"><h2>Featured Stories</h2></div>
      <?php if ($tcGrid): ?>
      <div class="tc-grid">
        <?php foreach ($tcGrid as $p): ?>
        <article class="tc-card<?= $p['image'] ? '' : ' noart' ?>">
          <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
          <div class="txt">
            <span class="tc-chip"><?= e(pp_desk_label((string) $p['category_slug'], (string) ($p['category_name'] ?: 'News'))) ?></span>
            <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
            <?php if ($p['lede']): ?><span class="meta"><?= e(excerpt($p['lede'], 95)) ?></span><?php endif; ?>
            <span class="meta"><?= dateline($p) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="tc-empty">More stories are on the way — the newsroom is filing.</div>
      <?php endif; ?>

      <?php if ($tcMore): ?>
      <div class="tc-ttl"><h2>More Headlines</h2></div>
      <?php foreach ($tcMore as $p): ?>
      <article class="tc-row<?= $p['image'] ? '' : ' noart' ?>">
        <div>
          <span class="tc-chip"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
          <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
          <?php if ($p['lede']): ?><p><?= e(excerpt($p['lede'], 130)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($p) ?></span>
        </div>
        <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
      </article>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <aside class="tc-rail">
      <?php if (pp_weather_line() !== ''): ?>
      <div class="tc-box tc-weather">
        <div class="hd"><h3>Weather</h3></div>
        <div class="now">
          <span class="temp"><?= e(trim($tcW[0])) ?></span>
          <span class="cond"><?= e(trim($tcW[1])) ?></span>
        </div>
        <div class="src"><?= pp_weather_source_html() ?></div>
      </div>
      <?php endif; ?>
      <?php if ($tcLatest): ?>
      <div class="tc-box tc-trend">
        <div class="hd"><h3>Latest</h3></div>
        <ol>
          <?php $tcN = 0; foreach ($tcLatest as $p): $tcN++; ?>
          <li><span class="n"><?= $tcN ?></span><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>
      <div class="tc-subbox">
        <h3><?= e(setting('newsletter_heading', 'The Morning Departure')) ?></h3>
        <p><?= e(setting('newsletter_copy', 'The Times\' front page in your inbox every weekday morning: what Vancouver decided, built and argued about.')) ?></p>
        <a class="tc-btn" href="<?= e(url('newsletter/')) ?>"><?= e(pp_t('Subscribe')) ?></a>
      </div>
    </aside>
  </div>
</div>
<?php endif; ?>
