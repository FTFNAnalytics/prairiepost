<?php
/* Le Bleuet Blanc — article view (Toronto Telegraph style, Dec 2026). */
$chip = static function (array $p): string { $sl = (string) ($p['category_slug'] ?? ''); if ($sl === 'le-fil' || $sl === 'idees') return 'blb-chip blb-chip--acc'; if ($sl === 'economie' || $sl === 'regions') return 'blb-chip blb-chip--sec'; if ($sl === 'culture-qc') return 'blb-chip blb-chip--alt'; return 'blb-chip'; };
?>
<div class="blb-wrap">
  <article class="blb-article">
    <span class="<?= $chip($post) ?>"><?= e(pp_desk_label((string) $post['category_slug'], (string) ($post['category_name'] ?: 'Actualités'))) ?></span>
    <h1><?= e($post['title']) ?></h1>
    <?php if ($post['lede']): ?><p class="lede"><?= e($post['lede']) ?></p><?php endif; ?>
    <p class="blb-byline"><?= dateline($post) ?> &middot; <?= e(max(1, (int) ceil(str_word_count(strip_tags((string) $post['body'])) / 220))) ?> min de lecture</p>
    <?= story_photo($post, true) ?>
    <?php if (!empty($post['correction'])): ?>
    <div class="blb-empty" style="margin:18px 0;border-left-color:var(--blb-acc)">
      <strong style="font-family:var(--blb-mono);font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--blb-acc)">Correction &middot; <?= e(fmt_date($post['corrected_at'], 'M j, Y')) ?></strong>
      <p style="margin:6px 0 0"><?= e((string) $post['correction']) ?></p>
    </div>
    <?php endif; ?>
    <div class="body"><?= sanitize_html((string) $post['body']) ?></div>
    <?= function_exists('pp_article_disclosure') ? pp_article_disclosure($post) : '' ?>
  </article>
  <?php $rel = related_posts($post['category_id'] ? (int) $post['category_id'] : null, (int) $post['id']); ?>
  <?php if ($rel): ?>
  <div class="blb-related">
    <div class="blb-ttl"><h2>À lire aussi</h2></div>
    <?php foreach ($rel as $pItem): ?>
    <article class="blb-row noart">
      <div>
        <span class="<?= $chip($pItem) ?>"><?= e(pp_desk_label((string) $pItem['category_slug'], (string) $pItem['category_name'])) ?></span>
        <h3><a href="<?= e(url('story/' . $pItem['slug'])) ?>"><?= e($pItem['title']) ?></a></h3>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
