<?php
/** The Prairie Dispatch — RSS 2.0 feed of the latest 20 stories. */
require __DIR__ . '/app/bootstrap.php';

$posts = latest_posts(20);
$siteTitle = setting('site_title', 'The Prairie Dispatch');

pp_robots_header();
header('Content-Type: application/rss+xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title><?= e($siteTitle) ?></title>
  <link><?= e(site_url() . pp_lang_url(pp_lang(), '')) ?></link>
  <description><?= e(setting('meta_description')) ?></description>
  <language><?= e(strtolower(pp_hreflang(pp_lang()))) ?></language>
  <lastBuildDate><?= e(date(DATE_RSS)) ?></lastBuildDate>
  <atom:link href="<?= e(site_url() . pp_lang_url(pp_lang(), 'feed/')) ?>" rel="self" type="application/rss+xml"/>
<?php foreach ($posts as $post): ?>
<?php // Wire links point at the source outlet; the local guid stays stable.
      $isLink = ($post['post_type'] ?? '') === 'link' && !empty($post['source_url']);
      $postLang = (string) ($post['lang'] ?? pp_default_lang());
      $localPermalink = site_url() . pp_lang_url($postLang, 'story/' . $post['slug']); ?>
  <item>
    <title><?= e($post['title']) ?></title>
    <link><?= $isLink ? e($post['source_url']) : e($localPermalink) ?></link>
    <guid isPermaLink="true"><?= e($localPermalink) ?></guid>
    <pubDate><?= e(date(DATE_RSS, strtotime($post['published_at']))) ?></pubDate>
    <?php if ($post['category_name']): ?><category><?= e($post['category_name']) ?></category>
    <?php endif; ?><description><?= e(excerpt((string) ($post['lede'] ?: $post['body']), 300)) ?><?= $isLink && !empty($post['source_name']) ? e(' (via ' . $post['source_name'] . ')') : '' ?></description>
  </item>
<?php endforeach; ?>
</channel>
</rss>
