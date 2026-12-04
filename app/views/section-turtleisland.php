<?php
/* Turtle Island Times — section front (Toronto Telegraph style, Dec 2026). */
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'language' || $sl === 'culture') return 'tit-chip tit-chip--acc'; if ($sl === 'land-water' || $sl === 'governance') return 'tit-chip tit-chip--sec'; return 'tit-chip'; };
?>
<div class="tit-wrap" style="padding-bottom:16px">
  <div class="tit-ttl" style="margin-top:26px"><h2><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></h2></div>
  <?php foreach ($posts as $pItem): ?>
  <article class="tit-row<?= $pItem['image'] ? '' : ' noart' ?>">
    <div><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3><?php if ($pItem['lede']): ?><p><?= e($pItem['lede']) ?></p><?php endif; ?><span class="meta"><?= dateline($pItem) ?></span></div>
    <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php if (!$posts): ?><div class="tit-empty">Nothing filed on this desk yet.</div><?php endif; ?>
  <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?><div style="margin:22px 0"><a class="tit-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">More <?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a></div><?php endif; ?>
</div>
