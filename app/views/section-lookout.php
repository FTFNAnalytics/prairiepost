<?php
/* The London Lookout — section front (Toronto Telegraph style, Dec 2026). */
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business') return 'lko-chip lko-chip--acc'; if ($sl === 'city-hall' || $sl === 'events') return 'lko-chip lko-chip--sec'; if ($sl === 'sports') return 'lko-chip lko-chip--alt'; return 'lko-chip'; };
?>
<div class="lko-wrap" style="padding-bottom:16px">
  <div class="lko-ttl" style="margin-top:26px"><h2><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></h2></div>
  <?php foreach ($posts as $pItem): ?>
  <article class="lko-row<?= $pItem['image'] ? '' : ' noart' ?>">
    <div>
      <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span>
      <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
      <?php if ($pItem['lede']): ?><p><?= e($pItem['lede']) ?></p><?php endif; ?>
      <span class="meta"><?= dateline($pItem) ?></span>
    </div>
    <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php if (!$posts): ?>
  <div class="lko-empty">Nothing filed on this London desk yet.</div>
  <?php endif; ?>
  <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?>
  <div style="margin:22px 0"><a class="lko-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">More <?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a></div>
  <?php endif; ?>
</div>
