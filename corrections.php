<?php
/**
 * The Prairie Dispatch — the corrections file.
 * Every correction the paper has run, in public, newest first. Being seen
 * to fix mistakes is the cheapest credibility a paper can buy.
 */
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/views/ui.php';

$posts = corrected_posts();

// Words through pp_t(), in the paper's language. The strings are the
// table's own, printed as the literals they replaced were; only stored
// values go through e().
page_header([
    'title' => pp_t('The corrections file'),
    'description' => sprintf(pp_t('Every correction %s has run, in public. When we get it wrong, this is where we say so.'), setting('site_title', 'The Prairie Dispatch')),
]);
?>
<div class="pagehead wrap" style="--desk:#9C3B22">
  <span class="pp-meta" style="color:#5A6A5C"><?= pp_t('The record') ?></span>
  <h1><?= pp_t('The corrections file') ?></h1>
  <p class="desc"><?= sprintf(pp_t('When the paper gets something wrong, the story is corrected where it stands and the correction is logged here. If you\'ve caught an error, %s.'), '<a href="' . e(url('tips')) . '">' . pp_t('tell the editors') . '</a>') ?></p>
  <div class="pp-horizon"></div>
</div>

<div class="archive wrap">
  <?php if (!$posts): ?>
  <div class="empty"><?= pp_t('No corrections on file. That record lasts exactly until the next mistake — and then this page says so.') ?></div>
  <?php else: ?>
  <?php foreach ($posts as $post): ?>
  <article class="correction" style="max-width:68ch;margin-bottom:22px">
    <span class="k"><?= pp_t('Correction') ?> · <?= e(pp_list_date($post['corrected_at'])) ?></span>
    <p style="margin:8px 0 10px;font-size:16.5px"><?= e((string) $post['correction']) ?></p>
    <p class="pp-meta" style="margin:0"><a href="<?= e(url('story/' . $post['slug'])) ?>"><?= e($post['title']) ?></a> · <?= pp_t('first published') ?> <?= e(pp_list_date($post['published_at'])) ?></p>
  </article>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php page_footer(); ?>
