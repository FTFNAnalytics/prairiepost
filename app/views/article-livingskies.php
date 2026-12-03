<?php
/* Living Skies Ledger — article view (brand build, Dec 2026). */
$lslChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion') return 'lsl-chip lsl-chip--lily';
    if ($slug === 'agriculture') return 'lsl-chip lsl-chip--ag';
    if ($slug === 'business') return 'lsl-chip lsl-chip--sky';
    return 'lsl-chip';
};
?>
<div class="lsl-wrap">
  <article class="lsl-article">
    <span class="<?= $lslChip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Saskatchewan'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="lsl-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</p>
    <?= story_photo($post, true) ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $lslRel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($lslRel): ?>
  <div class="lsl-related">
    <div class="lsl-ttl"><h2>More from the Ledger</h2></div>
    <?php foreach ($lslRel as $p): ?>
    <article class="lsl-row noart">
      <div>
        <span class="<?= $lslChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
        <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
