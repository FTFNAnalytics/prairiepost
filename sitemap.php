<?php
/** The Prairie Dispatch — XML sitemap. */
require __DIR__ . '/app/bootstrap.php';

pp_robots_header();
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$base = site_url();
$rows = [];
foreach (pp_site_languages() as $lCode) {
    $rows[] = [$base . pp_lang_url($lCode, ''), date('Y-m-d'), 'hourly', '1.0'];
    foreach (categories_all() as $cat) {
        $rows[] = [$base . pp_lang_url($lCode, 'desk/' . $cat['slug']), date('Y-m-d'), 'daily', '0.7'];
    }
}
// Wire links redirect to their source outlet, so they stay out of the sitemap.
$stmt = db()->prepare("SELECT p.slug, p.lang, p.published_at, p.updated_at FROM posts p
    JOIN post_sites ps ON ps.post_id = p.id AND ps.site_id = " . current_site_id() . "
    WHERE p.status = 'published' AND p.published_at <= ? AND p.post_type != 'link'
    ORDER BY p.published_at DESC LIMIT 5000");
$stmt->execute([now()]);
foreach ($stmt as $post) {
    $pLang = (string) ($post['lang'] ?? pp_default_lang());
    if (!in_array($pLang, pp_site_languages(), true)) {
        $pLang = pp_default_lang();
    }
    $rows[] = [
        $base . pp_lang_url($pLang, 'story/' . $post['slug']),
        date('Y-m-d', strtotime($post['updated_at'] ?: $post['published_at'])),
        'monthly',
        '0.6',
    ];
}
$authors = db()->query("SELECT DISTINCT u.slug FROM users u
    JOIN posts p ON p.author_id = u.id AND p.status = 'published'
    JOIN post_sites ps ON ps.post_id = p.id AND ps.site_id = " . current_site_id() . "
    WHERE u.slug != ''")->fetchAll();
foreach ($authors as $a) {
    $rows[] = [$base . '/author/' . $a['slug'], date('Y-m-d'), 'weekly', '0.4'];
}
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($rows as [$loc, $mod, $freq, $pri]): ?>
  <url><loc><?= e($loc) ?></loc><lastmod><?= e($mod) ?></lastmod><changefreq><?= e($freq) ?></changefreq><priority><?= e($pri) ?></priority></url>
<?php endforeach; ?>
</urlset>
