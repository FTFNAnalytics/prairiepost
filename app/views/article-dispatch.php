<?php
/* The Prairie Dispatch — article view (Toronto Telegraph style, Dec 2026). */
$pdChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion') return 'pd-chip pd-chip--barn';
    if ($slug === 'agriculture') return 'pd-chip pd-chip--ag';
    if ($slug === 'politics' || $slug === 'business') return 'pd-chip pd-chip--sky';
    return 'pd-chip';
};
?>
<div class="pd-wrap">
  <article class="pd-article">
    <span class="<?= $pdChip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Prairies'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="pd-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</p>
    <?= story_photo($post, true) ?>
    <?php if (!empty($post['correction'])): ?>
    <div class="pd-empty" style="margin:18px 0;border-left-color:var(--pd-barn)">
      <strong style="font-family:var(--pd-mono);font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--pd-barn)">Correction &middot; <?= e(fmt_date($post['corrected_at'], 'M j, Y')) ?></strong>
      <p style="margin:6px 0 0"><?= e((string) $post['correction']) ?></p>
    </div>
    <?php endif; ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $pdRel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($pdRel): ?>
  <div class="pd-related">
    <div class="pd-ttl"><h2>More from The Dispatch</h2></div>
    <?php foreach ($pdRel as $p): ?>
    <article class="pd-row noart">
      <div>
        <span class="<?= $pdChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
        <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
