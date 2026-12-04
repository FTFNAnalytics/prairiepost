<?php
/* The Prairie Dispatch — section front (Toronto Telegraph style, Dec 2026). */
$pdChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion') return 'pd-chip pd-chip--barn';
    if ($slug === 'agriculture') return 'pd-chip pd-chip--ag';
    if ($slug === 'politics' || $slug === 'business') return 'pd-chip pd-chip--sky';
    return 'pd-chip';
};
?>
<div class="pd-wrap" style="padding-bottom:16px">
  <div class="pd-ttl" style="margin-top:26px"><h2><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></h2></div>
  <?php foreach ($posts as $p): ?>
  <article class="pd-row<?= $p['image'] ? '' : ' noart' ?>">
    <div>
      <span class="<?= $pdChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
      <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      <?php if ($p['lede']): ?><p><?= e($p['lede']) ?></p><?php endif; ?>
      <span class="meta"><?= dateline($p) ?></span>
    </div>
    <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php if (!$posts): ?>
  <div class="pd-empty">Nothing filed on this desk yet — the newsroom is on it.</div>
  <?php endif; ?>
  <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?>
  <div style="margin:22px 0"><a class="pd-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">More <?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a></div>
  <?php endif; ?>
</div>
