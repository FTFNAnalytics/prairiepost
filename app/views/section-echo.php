<?php
/* The Edmonton Echo — section front (Toronto Telegraph style, Dec 2026). */
$eeChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion' || $slug === 'business') return 'ee-chip ee-chip--copper';
    if ($slug === 'politics' || $slug === 'sports') return 'ee-chip ee-chip--river';
    if ($slug === 'culture') return 'ee-chip ee-chip--culture';
    return 'ee-chip';
};
?>
<div class="ee-wrap" style="padding-bottom:16px">
  <div class="ee-ttl" style="margin-top:26px"><h2><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></h2></div>
  <?php foreach ($posts as $p): ?>
  <article class="ee-row<?= $p['image'] ? '' : ' noart' ?>">
    <div>
      <span class="<?= $eeChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
      <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      <?php if ($p['lede']): ?><p><?= e($p['lede']) ?></p><?php endif; ?>
      <span class="meta"><?= dateline($p) ?></span>
    </div>
    <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php if (!$posts): ?>
  <div class="ee-empty">Nothing filed on this Edmonton desk yet — the newsroom is on it.</div>
  <?php endif; ?>
  <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?>
  <div style="margin:22px 0"><a class="ee-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">More <?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a></div>
  <?php endif; ?>
</div>
