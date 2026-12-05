<?php
/* The Red River Register — article page (Toronto Telegraph style, Dec 2026). */
?>
<div class="rrr-wrap">
  <article class="rrr-article">
    <?php if (!empty($post['category_slug'])): ?><a class="rrr-chip" href="<?= e(url('desk/' . $post['category_slug'])) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) $post['category_name'])) ?></a><?php endif; ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if (!empty($post['lede'])): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <div class="rrr-byline"><?= dateline($post) ?></div>
    <?php if (!empty($post['correction'])): ?>
      <div class="rrr-corr" role="note"><strong>Correction<?php if (!empty($post['corrected_at'])): ?> (<?= e(pp_date('M j, Y', strtotime((string) $post['corrected_at']))) ?>)<?php endif; ?>:</strong> <?= e($post['correction']) ?></div>
    <?php endif; ?>
    <?php if (!empty($post['image'])): ?><figure style="margin:0 0 22px"><img src="<?= e($post['image']) ?>" alt="<?= e((string) ($post['image_alt'] ?? '')) ?>"><?php if (!empty($post['image_caption']) || !empty($post['image_credit'])): ?><figcaption style="font-size:13.5px;color:var(--rrr-muted);margin-top:6px"><?= e((string) ($post['image_caption'] ?? '')) ?><?php if (!empty($post['image_credit'])): ?> <span style="opacity:.8">(<?= e((string) $post['image_credit']) ?>)</span><?php endif; ?></figcaption><?php endif; ?></figure><?php endif; ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?php if (function_exists('pp_article_sources_html')): echo pp_article_sources_html((int) $post['id']); endif; ?>
  </article>
  <?php if (!empty($related)): ?>
  <section class="rrr-related"><div class="rrr-ttl"><h2>Related Reporting</h2></div>
    <?php foreach ($related as $r): ?><article class="rrr-row noart"><div><h3><a href="<?= e(url('story/' . $r['slug'])) ?>"><?= e($r['title']) ?></a></h3><?php if (!empty($r['lede'])): ?><p><?= e(excerpt($r['lede'], 130)) ?></p><?php endif; ?><span class="meta"><?= dateline($r) ?></span></div></article><?php endforeach; ?>
  </section>
  <?php endif; ?>
</div>
