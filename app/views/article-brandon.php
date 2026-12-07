<?php
/* The Brandon Bulletin — article page (Toronto Telegraph style, Dec 2026). */
?>
<div class="bdn-wrap">
  <article class="bdn-article">
    <?php if (!empty($post['category_slug'])): ?><a class="bdn-chip" href="<?= e(url('desk/' . $post['category_slug'])) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Local News'))) ?></a><?php endif; ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if (!empty($post['lede'])): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <div class="bdn-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</div>
    <?php if (!empty($post['correction'])): ?>
      <div class="bdn-corr" role="note"><strong>Correction<?php if (!empty($post['corrected_at'])): ?> (<?= e(pp_date('M j, Y', strtotime((string) $post['corrected_at']))) ?>)<?php endif; ?>:</strong> <?= e($post['correction']) ?></div>
    <?php endif; ?>
    <?= story_photo($post, true) ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?php if (function_exists('pp_article_sources_html')): echo pp_article_sources_html((int) $post['id']); endif; ?>
  </article>
  <?php $bdnRel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($bdnRel): ?>
  <section class="bdn-related"><div class="bdn-ttl"><h2>More from the Bulletin</h2></div>
    <?php foreach ($bdnRel as $r): ?><article class="bdn-row noart"><div><h3><a href="<?= e(url('story/' . $r['slug'])) ?>"><?= e($r['title']) ?></a></h3><?php if (!empty($r['lede'])): ?><p><?= e(excerpt($r['lede'], 130)) ?></p><?php endif; ?><span class="meta"><?= dateline($r) ?></span></div></article><?php endforeach; ?>
  </section>
  <?php endif; ?>
</div>
