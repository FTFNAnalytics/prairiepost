<?php
/* The Kermode Chronicle — article page (Toronto Telegraph style, Dec 2026). */
?>
<div class="kc-wrap">
  <article class="kc-article">
    <?php if (!empty($post['category_slug'])): ?><a class="kc-chip" href="<?= e(url('desk/' . $post['category_slug'])) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Environment'))) ?></a><?php endif; ?>
    <h1><?= e($post['title']) ?></h1>
    <?php if (!empty($post['lede'])): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <div class="kc-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</div>
    <?php if (!empty($post['correction'])): ?>
      <div class="kc-corr" role="note"><strong>Correction<?php if (!empty($post['corrected_at'])): ?> (<?= e(pp_date('M j, Y', strtotime((string) $post['corrected_at']))) ?>)<?php endif; ?>:</strong> <?= e($post['correction']) ?></div>
    <?php endif; ?>
    <?= story_photo($post, true) ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?php if (function_exists('pp_article_sources_html')): echo pp_article_sources_html((int) $post['id']); endif; ?>
  </article>
  <?php $kcRel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($kcRel): ?>
  <section class="kc-related"><div class="kc-ttl"><h2>More from the Chronicle</h2></div>
    <?php foreach ($kcRel as $r): ?><article class="kc-row noart"><div><h3><a href="<?= e(url('story/' . $r['slug'])) ?>"><?= e($r['title']) ?></a></h3><?php if (!empty($r['lede'])): ?><p><?= e(excerpt($r['lede'], 130)) ?></p><?php endif; ?><span class="meta"><?= dateline($r) ?></span></div></article><?php endforeach; ?>
  </section>
  <?php endif; ?>
</div>
