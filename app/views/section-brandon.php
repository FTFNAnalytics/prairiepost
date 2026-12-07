<?php
/* The Brandon Bulletin — section page (Toronto Telegraph style, Dec 2026). */
?>
<div class="bdn-wrap">
  <div class="bdn-ttl"><h2><?= e(pp_desk_label((string) $cat['slug'], (string) $cat['name'])) ?></h2></div>
  <?php if (!$posts): ?>
    <div class="bdn-empty">Nothing on this desk yet — the newsroom is on it.</div>
  <?php else: ?>
    <?php foreach ($posts as $pItem): ?>
      <article class="bdn-row<?= $pItem['image'] ? '' : ' noart' ?>">
        <div>
          <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
          <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 145)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($pItem) ?></span>
        </div>
        <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if (($pages ?? 1) > 1 && ($page ?? 1) < $pages): ?>
      <div style="margin-top:22px"><a class="bdn-btn" href="<?= e(url('desk/' . $cat['slug'])) ?>?page=<?= (int) $page + 1 ?>">More <?= e(pp_desk_label((string) $cat['slug'], (string) $cat['name'])) ?></a></div>
    <?php endif; ?>
  <?php endif; ?>
</div>
