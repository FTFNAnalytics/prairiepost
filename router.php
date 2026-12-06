<?php
/**
 * Development router for PHP's built-in server. Mirrors .htaccess.
 * Usage: php -S localhost:8080 router.php
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Judge the path as the filesystem will see it: percent-decoded, with any
// traversal refused outright rather than resolved.
$decoded = rawurldecode((string) $path);
if (str_contains($decoded, "\0") || str_contains($decoded, '..') || str_contains($decoded, '\\')) {
    http_response_code(404);
    return true;
}
// Internal trees and dotfiles are never served: application code, runtime
// data, server-side tools and tests, the vendored dependencies, runbooks,
// and anything hidden (.git above all). Encoded variants hit the same wall
// because $decoded is the decoded path.
if (preg_match('#^/(app|data|tools|tests|vendor|docs)(/|$)#i', $decoded)
    || (preg_match('#/\.#', $decoded) && !str_starts_with($decoded, '/.well-known/acme-challenge/'))
    || preg_match('#^/(composer\.(json|lock)|config\.php|config\.example\.php|router\.php)$#i', $decoded)
    || preg_match('#\.(sqlite[0-9]*|sql|sh|md|bak|dist|lock)$#i', $decoded)
    || preg_match('#^/uploads/.+\.(php|phtml|phar)$#i', $decoded)) {
    http_response_code(404);
    return true;
}
$path = $decoded;

// Icons are per host, so they cannot be one file at the release root.
// The same tree serves every paper; icon.php reads the host.
if ($path === '/favicon.ico') {
    $_GET['kind'] = 'ico';
    require __DIR__ . '/icon.php';
    return true;
}
if ($path === '/favicon.svg') {
    $_GET['kind'] = 'svg';
    require __DIR__ . '/icon.php';
    return true;
}
if ($path === '/apple-touch-icon.png' || $path === '/apple-touch-icon-precomposed.png') {
    $_GET['kind'] = '180';
    require __DIR__ . '/icon.php';
    return true;
}
if ($path === '/site.webmanifest') {
    $_GET['kind'] = 'manifest';
    require __DIR__ . '/icon.php';
    return true;
}
if (preg_match('#^/icon-(16|32|48|180|192|512)\.png$#', $path, $m)) {
    $_GET['kind'] = $m[1];
    require __DIR__ . '/icon.php';
    return true;
}
// Optional language edition prefix (/pa/, /zh/, /ko/) for multilingual papers.
// The active site's palette.json (chrome.languages) validates the code in
// pp_lang(); papers that don't declare it fall back to their default edition.
if (preg_match('#^/(pa|zh|ko)(/.*)?$#', $path, $m)) {
    $_GET['_lang'] = $m[1];
    $path = ($m[2] ?? '') !== '' ? $m[2] : '/';
}
if (preg_match('#^/story/([a-z0-9-]+)/?$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/article.php';
    return true;
}
if (preg_match('#^/desk/([a-z0-9-]+)/?$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/section.php';
    return true;
}
if (preg_match('#^/region/([a-z0-9-]+)/?$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/region.php';
    return true;
}
if (preg_match('#^/author/([a-z0-9-]+)/?$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/author.php';
    return true;
}
if (preg_match('#^/card/([a-z0-9-]+)\.png$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/card.php';
    return true;
}
if (preg_match('#^/newsletter(/.*)?$#', $path, $m)) {
    $_GET['path'] = $m[1] ?? '';
    require __DIR__ . '/newsletter.php';
    return true;
}
$map = [
    '/search'       => '/search.php',
    '/feed'         => '/feed.php',
    '/feed/'        => '/feed.php',
    '/sitemap.xml'  => '/sitemap.php',
    '/subscribe'    => '/subscribe.php',
    '/contact'      => '/contact.php',
    '/ad'           => '/ad.php',
    '/corrections'  => '/corrections.php',
    '/about'        => '/about.php',
    '/about/'       => '/about.php',
    '/privacy'      => '/privacy.php',
    '/privacy/'     => '/privacy.php',
    '/standards'    => '/standards.php',
    '/standards/'   => '/standards.php',
    '/ads.txt'      => '/ads-txt.php',
    '/robots.txt'   => '/robots-txt.php',
    '/tips'         => '/tips.php',
    '/tips/'        => '/tips.php',
    '/api/ingest'   => '/ingest.php',
    '/api/ingest/'  => '/ingest.php',
    '/api/ingest/lookup'  => '/ingest-lookup.php',
    '/api/ingest/lookup/' => '/ingest-lookup.php',
    '/api/ingest/update'  => '/ingest-update.php',
    '/api/ingest/update/' => '/ingest-update.php',
    '/api/ingest/stories'  => '/ingest-stories.php',
    '/api/ingest/stories/' => '/ingest-stories.php',
    '/api/ingest/notes'  => '/ingest-notes.php',
    '/api/ingest/notes/' => '/ingest-notes.php',
    '/api/ingest-media'  => '/ingest-media.php',
    '/api/ingest-media/' => '/ingest-media.php',
    '/api/ingest-queue'    => '/ingest-queue.php',
    '/api/ingest-queue/'   => '/ingest-queue.php',
    '/api/ingest-publish'  => '/ingest-publish.php',
    '/api/ingest-publish/' => '/ingest-publish.php',
    '/api/monitor'  => '/monitor-ingest.php',
    '/api/monitor/' => '/monitor-ingest.php',
    '/api/media'    => '/media-gateway.php',
    '/api/media/'   => '/media-gateway.php',
];
if (isset($map[$path])) {
    require __DIR__ . $map[$path];
    return true;
}
// IndexNow per-site key verification file: GET /<32-hex>.txt. The script
// checks the key; .htaccess sends the same path to it.
if (preg_match('#^/([a-f0-9]{32})\.txt$#', $path, $m)) {
    $_GET['key'] = $m[1];
    require __DIR__ . '/indexnow-key.php';
    return true;
}
// The two ingest routes with a parameter in their path: a draft's reference
// and a whiteboard note's id. Each endpoint reads it from the request line.
if (preg_match('#^/api/ingest/drafts/[^/]+/?$#', $path)) {
    require __DIR__ . '/ingest-drafts.php';
    return true;
}
if (preg_match('#^/api/ingest/notes/[^/]+/?$#', $path)) {
    require __DIR__ . '/ingest-note.php';
    return true;
}
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false; // static file or explicit .php script
}
if ($path === '/' || $path === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}
if (is_dir(__DIR__ . $path) && is_file(__DIR__ . rtrim($path, '/') . '/index.php')) {
    require __DIR__ . rtrim($path, '/') . '/index.php';
    return true;
}
http_response_code(404);
require __DIR__ . '/article.php'; // renders the branded not-found page
return true;
