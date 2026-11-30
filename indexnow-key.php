<?php
/**
 * The IndexNow key file, GET /<32 hex>.txt. router.php and .htaccess both
 * send that path here, with the hex as ?key=.
 *
 * Each paper has its own key (its indexnow_key setting, app/indexnow.php),
 * so no file on disk can answer for every paper. The key is served only to
 * a request that names it, on the paper that holds it. Anything else is a
 * plain 404, from here rather than from the server finding no file.
 */
require __DIR__ . '/app/bootstrap.php';

$key = $_GET['key'] ?? '';
if (is_string($key) && preg_match('/^[a-f0-9]{32}$/', $key) === 1 && pp_indexnow_serve_key($key)) {
    exit;
}
http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "Not found\n";
