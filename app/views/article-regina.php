<?php
/* Regina Record — article view (brand build, Dec 2026). */
$rrChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if (in_array($slug, ['opinion', 'politics'], true)) return 'rr-chip rr-chip--crimson';
    if ($slug === 'sports') return 'rr-chip rr-chip--teal';
    return 'rr-chip';
};
?>
<div class="rr-wrap">
  <article class="rr-article">
    <span class="<?= $rrChip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Regina'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="rr-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</p>
    <?= story_photo($post, true) ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $rrRel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($rrRel): ?>
  <div class="rr-related">
    <div class="rr-ttl"><h2>More from Regina Record</h2></div>
    <?php foreach ($rrRel as $p): ?>
    <article class="rr-row noart">
      <div>
        <span class="<?= $rrChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
        <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
