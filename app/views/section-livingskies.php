<?php
/* Living Skies Ledger — section front (brand build, Dec 2026). */
$lslChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion') return 'lsl-chip lsl-chip--lily';
    if ($slug === 'agriculture') return 'lsl-chip lsl-chip--ag';
    if ($slug === 'business') return 'lsl-chip lsl-chip--sky';
    return 'lsl-chip';
};
?>
<div class="lsl-wrap" style="padding-bottom:16px">
  <div class="lsl-ttl" style="margin-top:26px"><h2><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></h2></div>
  <?php foreach ($posts as $p): ?>
  <article class="lsl-row<?= $p['image'] ? '' : ' noart' ?>">
    <div>
      <span class="<?= $lslChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
      <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      <?php if ($p['lede']): ?><p><?= e($p['lede']) ?></p><?php endif; ?>
      <span class="meta"><?= dateline($p) ?></span>
    </div>
    <?php if ($p['image']): ?><a href="<?= e(url('story/' . $p['slug'])) ?>"><img src="<?= e($p['image']) ?>" alt=""></a><?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php if (!$posts): ?>
  <div class="lsl-empty">Nothing filed on this Saskatchewan desk yet — the newsroom is on it.</div>
  <?php endif; ?>
  <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?>
  <div style="margin:22px 0"><a class="lsl-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">More <?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a></div>
  <?php endif; ?>
</div>
