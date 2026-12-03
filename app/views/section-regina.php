<?php
/* Regina Record — section front (brand build, Dec 2026). */
$rrChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if (in_array($slug, ['opinion', 'politics'], true)) return 'rr-chip rr-chip--crimson';
    if ($slug === 'sports') return 'rr-chip rr-chip--teal';
    return 'rr-chip';
};
?>
<div class="rr-wrap" style="padding-bottom:16px">
  <div class="rr-ttl" style="margin-top:26px"><h2><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></h2></div>
  <?php foreach ($posts as $p): ?>
  <article class="rr-row<?= $p['image'] ? '' : ' noart' ?>">
    <div>
      <span class="<?= $rrChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
      <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      <?php if ($p['lede']): ?><p><?= e($p['lede']) ?></p><?php endif; ?>
      <span class="meta"><?= dateline($p) ?></span>
    </div>
    <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php if (!$posts): ?>
  <div class="rr-empty">Nothing filed on this Regina desk yet — the newsroom is on it.</div>
  <?php endif; ?>
  <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?>
  <div style="margin:22px 0"><a class="rr-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">More <?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a></div>
  <?php endif; ?>
</div>
