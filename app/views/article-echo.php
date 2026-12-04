<?php
/* The Edmonton Echo — article view (Toronto Telegraph style, Dec 2026). */
$eeChip = static function (array $p): string {
    $slug = (string) ($p['category_slug'] ?? '');
    if ($slug === 'opinion' || $slug === 'business') return 'ee-chip ee-chip--copper';
    if ($slug === 'politics' || $slug === 'sports') return 'ee-chip ee-chip--river';
    if ($slug === 'culture') return 'ee-chip ee-chip--culture';
    return 'ee-chip';
};
?>
<div class="ee-wrap">
  <article class="ee-article">
    <span class="<?= $eeChip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Edmonton'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="ee-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</p>
    <?= story_photo($post, true) ?>
    <?php if (!empty($post['correction'])): ?>
    <div class="ee-empty" style="margin:18px 0;border-left-color:var(--ee-copper)">
      <strong style="font-family:var(--ee-mono);font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--ee-copper)">Correction &middot; <?= e(fmt_date($post['corrected_at'], 'M j, Y')) ?></strong>
      <p style="margin:6px 0 0"><?= e((string) $post['correction']) ?></p>
    </div>
    <?php endif; ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $eeRel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($eeRel): ?>
  <div class="ee-related">
    <div class="ee-ttl"><h2>More from The Echo</h2></div>
    <?php foreach ($eeRel as $p): ?>
    <article class="ee-row noart">
      <div>
        <span class="<?= $eeChip($p) ?>"><?= e(pp_desk_label((string) $p['category_slug'], (string) $p['category_name'])) ?></span>
        <h3><a href="<?= e(url('story/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
