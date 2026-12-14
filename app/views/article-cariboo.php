<?php
/* The Cariboo Compass — article page (Toronto Telegraph style, Dec 2026). */
?>
<div class="cc-wrap">
  <article class="cc-article">
    <?php if (!empty($post['category_slug'])): ?><a class="cc-chip" href="<?= e(url('desk/' . $post['category_slug'])) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'News'))) ?></a><?php endif; ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if (!empty($post['lede'])): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <div class="cc-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</div>
    <?php if (!empty($post['correction'])): ?>
      <div class="cc-corr" role="note"><strong><?= e('Correction') ?><?php if (!empty($post['corrected_at'])): ?> (<?= e(pp_date('M j, Y', strtotime((string) $post['corrected_at']))) ?>)<?php endif; ?>:</strong> <?= e($post['correction']) ?></div>
    <?php endif; ?>
    <?= story_photo($post, true) ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?php if (function_exists('pp_article_sources_html')): echo pp_article_sources_html((int) $post['id']); endif; ?>
  </article>
  <?php $relList = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($relList): ?>
  <section class="cc-related"><div class="cc-ttl"><h2><?= e('More from the Compass') ?></h2></div>
    <?php foreach ($relList as $r): ?><article class="cc-row noart"><div><h3><a href="<?= e(url('story/' . $r['slug'])) ?>"><?= e($r['title']) ?></a></h3><?php if (!empty($r['lede'])): ?><p><?= e(excerpt($r['lede'], 130)) ?></p><?php endif; ?><span class="meta"><?= dateline($r) ?></span></div></article><?php endforeach; ?>
  </section>
  <?php endif; ?>
</div>
