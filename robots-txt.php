<?php
/**
 * Per-site dynamic /robots.txt endpoint.
 * Emits an absolute Sitemap: URL using site_url() for the active paper.
 * Keeps Allow: / regardless of indexing_enabled so crawlers can still fetch
 * pages to observe the <meta name="robots" content="noindex"> tag.
 */
require __DIR__ . '/app/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$sitemap = rtrim(site_url(), '/') . '/sitemap.xml';
echo "User-agent: *\n"
   . "Allow: /\n"
   . "Disallow: /admin/\n"
   . "Disallow: /app/\n"
   . "Disallow: /data/\n"
   . "Disallow: /cron/\n"
   . "\n"
   . "Sitemap: {$sitemap}\n";
