<?php
/* Western Wire — article view (Toronto Telegraph style, Dec 2026). */
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'energy') return 'ww-chip ww-chip--acc'; if ($sl === 'politics' || $sl === 'business') return 'ww-chip ww-chip--sec'; return 'ww-chip'; };
?>
<div class="ww-wrap">
  <article class="ww-article">
    <span class="<?= $chip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'The West'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="ww-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</p>
    <?= story_photo($post, true) ?>
    <?php if (!empty($post['correction'])): ?>
    <div class="ww-empty" style="margin:18px 0;border-left-color:var(--ww-acc)">
      <strong style="font-family:var(--ww-mono);font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--ww-acc)">Correction &middot; <?= e(fmt_date($post['corrected_at'], 'M j, Y')) ?></strong>
      <p style="margin:6px 0 0"><?= e((string) $post['correction']) ?></p>
    </div>
    <?php endif; ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $rel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($rel): ?><div class="ww-related"><div class="ww-ttl"><h2>More from Western Wire</h2></div>
    <?php foreach ($rel as $pItem): ?><article class="ww-row noart"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3></div></article><?php endforeach; ?>
  </div><?php endif; ?>
</div>
