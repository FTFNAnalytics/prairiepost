<?php
/* Terminal City Times — article. Toronto Telegraph's article in Terminal
   City's own identity (1 Dec 2026) ($post resolved). Chip kicker over the
   Newsreader headline, ruled byline strip, Newsreader body. */
?>
<div class="tc-wrap">
  <article class="tc-article">
    <span class="tc-chip"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'News'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="tc-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> <?= e(pp_t('min read')) ?></p>
    <?= story_photo($post, true) ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
  </article>
  <?php $tcRel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($tcRel): ?>
  <div class="tc-related">
    <div class="tc-ttl"><h2>More from the Times</h2></div>
    <?php foreach ($tcRel as $p): ?>
    <article class="tc-row noart">
      <div>
        <span class="tc-chip"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
        <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
