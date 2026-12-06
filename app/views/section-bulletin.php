<?php
/* The Brampton Bulletin — section page (Toronto Telegraph style, Dec 2026). */
?>
<div class="bb-wrap">
  <div class="bb-ttl"><h2><?= e(pp_t(pp_desk_label((string) $category['slug'], (string) $category['name']))) ?></h2></div>
  <?php if (!empty($category['description'])): ?><p style="color:var(--bb-muted);margin:-8px 0 20px"><?= e($category['description']) ?></p><?php endif; ?>
  <?php if (!$posts): ?>
    <div class="bb-empty"><?= e(pp_t('Nothing filed yet.')) ?></div>
  <?php else: ?>
    <?php foreach ($posts as $pItem): ?>
      <article class="bb-row<?= $pItem['image'] ? '' : ' noart' ?>">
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
