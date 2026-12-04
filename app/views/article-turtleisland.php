<?php
/* Turtle Island Times — article view (Toronto Telegraph style, Dec 2026). */
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'language' || $sl === 'culture') return 'tit-chip tit-chip--acc'; if ($sl === 'land-water' || $sl === 'governance') return 'tit-chip tit-chip--sec'; return 'tit-chip'; };
?>
<div class="tit-wrap">
  <article class="tit-article">
    <span class="<?= $chip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Territories'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="tit-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min read</p>
    <?= story_photo($post, true) ?>
    <?php if (!empty($post['correction'])): ?>
    <div class="tit-empty" style="margin:18px 0;border-left-color:var(--tit-acc)">
      <strong style="font-family:var(--tit-mono);font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--tit-acc)">Correction &middot; <?= e(fmt_date($post['corrected_at'], 'M j, Y')) ?></strong>
      <p style="margin:6px 0 0"><?= e((string) $post['correction']) ?></p>
    </div>
    <?php endif; ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $rel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($rel): ?><div class="tit-related"><div class="tit-ttl"><h2>More from Turtle Island Times</h2></div>
    <?php foreach ($rel as $pItem): ?><article class="tit-row noart"><div><span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span><h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3></div></article><?php endforeach; ?>
  </div><?php endif; ?>
</div>
