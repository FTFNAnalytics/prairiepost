<?php
/* The Bison Bulletin — article view (Toronto Telegraph style, Dec 2026). */
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'opinion' || $sl === 'business') return 'bsn-chip bsn-chip--acc'; if ($sl === 'sports' || $sl === 'politics') return 'bsn-chip bsn-chip--sec'; if ($sl === 'culture') return 'bsn-chip bsn-chip--alt'; return 'bsn-chip'; };
?>
<div class="bsn-wrap">
  <article class="bsn-article">
    <span class="<?= $chip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Manitoba'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="bsn-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</p>
    <?= story_photo($post, true) ?>
    <?php if (!empty($post['correction'])): ?>
    <div class="bsn-empty" style="margin:18px 0;border-left-color:var(--bsn-acc)">
      <strong style="font-family:var(--bsn-mono);font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--bsn-acc)">Correction &middot; <?= e(fmt_date($post['corrected_at'], 'M j, Y')) ?></strong>
      <p style="margin:6px 0 0"><?= e((string) $post['correction']) ?></p>
    </div>
    <?php endif; ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $rel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($rel): ?>
  <div class="bsn-related">
    <div class="bsn-ttl"><h2>More from The Bulletin</h2></div>
    <?php foreach ($rel as $pItem): ?>
    <article class="bsn-row noart">
      <div>
        <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span>
        <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
