<?php
/* The Red River Register — section page (Toronto Telegraph style, Dec 2026). */
?>
<div class="rrr-wrap">
  <div class="rrr-ttl"><h2><?= e(pp_desk_label((string) $category['slug'], (string) $category['name'])) ?></h2></div>
  <?php if (!empty($category['description'])): ?><p style="color:var(--rrr-muted);margin:-8px 0 20px"><?= e($category['description']) ?></p><?php endif; ?>
  <?php if (!$posts): ?>
    <div class="rrr-empty">No stories filed in this desk yet.</div>
  <?php else: ?>
    <?php foreach ($posts as $pItem): ?>
      <article class="rrr-row<?= $pItem['image'] ? '' : ' noart' ?>">
        <div>
          <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
          <?php if ($pItem['lede']): ?><p><?= e(excerpt($pItem['lede'], 145)) ?></p><?php endif; ?>
          <span class="meta"><?= dateline($pItem) ?></span>
        </div>
        <?php if ($pItem['image']): ?><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><img src="<?= e($pItem['image']) ?>" alt=""></a><?php endif; ?>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
