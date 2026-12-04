<?php
/* Le Bleuet Blanc — section front (Toronto Telegraph style, Dec 2026). */
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'le-fil' || $sl === 'idees') return 'blb-chip blb-chip--acc'; if ($sl === 'economie' || $sl === 'regions') return 'blb-chip blb-chip--sec'; if ($sl === 'culture-qc') return 'blb-chip blb-chip--alt'; return 'blb-chip'; };
?>
<div class="blb-wrap" style="padding-bottom:16px">
  <div class="blb-ttl" style="margin-top:26px"><h2><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></h2></div>
  <?php foreach ($posts as $pItem): ?>
  <article class="blb-row<?= $pItem['image'] ? '' : ' noart' ?>">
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
  <div class="blb-empty">Aucun article publié dans cette rubrique pour le moment.</div>
  <?php endif; ?>
  <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?>
  <div style="margin:22px 0"><a class="blb-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">Plus d’articles en <?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a></div>
  <?php endif; ?>
</div>
