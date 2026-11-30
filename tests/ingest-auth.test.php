<?php
/**
 * Every ingest endpoint against every kind of credential, over real HTTP on
 * a disposable database.
 *
 * Ten endpoints answer the ingest bearer token. Each must fail closed for
 * a token that is missing, unknown or revoked, and each must give a
 * draft-only token its documented answer (docs/api-ingest.md):
 * /api/ingest-media stores the upload, /api/ingest files a draft whatever
 * the desk or the flag asked for, /api/ingest-queue refuses, and
 * /api/ingest-publish refuses and leaves the story alone.
 *
 * tests/draft-only.test.php proves those rules as a list of cases. This
 * file proves them as a list of ENDPOINTS, because a list of cases is what
 * let one through: when draft-only tokens were added, the first commit
 * (952f285) reached three endpoints and the queue went on answering a
 * draft-only token until a later commit of the same pull request (0de31aa).
 * Section 1 reads the routes out of router.php and .htaccess and the
 * ingest*.php files out of the tree, and fails unless each one has a row in
 * $endpoints — and a row is not complete without saying what a draft-only
 * token gets. A fifth endpoint cannot arrive without that being written
 * down here.
 *
 * Refusals are compared as whole bodies, keys in order: these answers are
 * what agent authors code against, so a refactor must not move a word.
 *
 * The token check itself lives in app/ingest.php. Section 1 also fails if
 * an ingest*.php file reads the Authorization header or the token table on
 * its own instead of calling pp_ingest_authenticate().
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require __DIR__ . '/lib/fixture.php';
$fx = pp_fixture_create('ingestauth');
pp_fixture_prepare($fx);
$work = $fx['work'];
$config = $fx['config'];

$fails = 0;
function ok(bool $cond, string $label): void
{
    global $fails;
    if (!$cond) {
        echo "FAIL $label\n";
        $fails++;
    }
}

putenv('PP_CONFIG=' . $config);
define('PP_TEST_BOOT', 1);
require $root . '/app/bootstrap.php';
require $root . '/app/ingest.php';
require $root . '/app/ingest-edit.php';
$pdo = db();
// Say which engine this really ran on; tests/run.php prints the line for a
// passing file. Section 5b holds an assertion only PostgreSQL can fail.
$driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
ok($driver === $fx['engine'], "the app is connected to the engine the fixture built ({$fx['engine']}, got $driver)");
echo "engine: $driver server " . ((string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) ?: 'n/a') . " ({$fx['id']})\n";

/* ---- Fixtures: a wire desk and a plain desk, a second paper, six tokens ---- */
$pdo->prepare('INSERT INTO categories (name, slug) VALUES (?,?)')->execute(['Local News', 'local-news']);
$pdo->prepare('INSERT INTO categories (name, slug) VALUES (?,?)')->execute(['Environment', 'environment']);
$pdo->prepare('INSERT INTO domains (hostname, site_slug, created_at) VALUES (?,?,?)')
    ->execute(['paper.test', 'prairiedispatch', now()]);
$pdo->prepare('INSERT INTO sites (name, slug, created_at) VALUES (?,?,?)')
    ->execute(['Other Paper', 'other-paper', now()]);
$siteId = (int) $pdo->query("SELECT id FROM sites WHERE slug = 'prairiedispatch'")->fetchColumn();
// local-news is this paper's live wire: a standard token publishes there at once.
$pdo->prepare('INSERT INTO settings (site_id, skey, svalue) VALUES (?, ?, ?)')
    ->execute([$siteId, 'wire_desks', 'local-news']);

$mint = function (string $name, string $sites, string $desks, int $enabled, int $draftOnly, string $lookup = '', int $update = 0, string $read = '', int $editDrafts = 0, string $notes = '') use ($pdo): string {
    $t = 'hermes_' . bin2hex(random_bytes(28));
    $pdo->prepare('INSERT INTO ingest_agents (name, token_hash, sites, desks, enabled, draft_only, lookup_scope, update_published, read_scope, edit_drafts, notes_scope, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$name, hash('sha256', $t), $sites, $desks, $enabled, $draftOnly, $lookup, $update, $read, $editDrafts, $notes, now()]);
    return $t;
};
// The standard token holds every grant, so in every refusal below the
// credential is the only thing wrong with the call.
$standard         = $mint('authtest-standard', 'prairiedispatch', '', 1, 0, 'all', 1, 'all', 1, 'write');
$draftOnly        = $mint('authtest-draft-only', 'prairiedispatch', '', 1, 1);
$revoked          = $mint('authtest-revoked', 'prairiedispatch', '', 0, 0);
$revokedDraftOnly = $mint('authtest-revoked-draft-only', 'prairiedispatch', '', 0, 1);
$elsewhere        = $mint('authtest-elsewhere', 'other-paper', '', 1, 0);
$deskBound        = $mint('authtest-desk-bound', 'prairiedispatch', 'environment', 1, 0);
$neverIssued      = 'hermes_' . bin2hex(random_bytes(28));   // well-formed, in no row

$port = 9100 + random_int(0, 80);
$cmd = 'PP_CONFIG=' . escapeshellarg($config) . ' ' . escapeshellarg(PHP_BINARY)
     . ' -S 127.0.0.1:' . $port . ' router.php >' . escapeshellarg("$work/server.log") . ' 2>&1 & echo $!';
$serverPid = (int) trim((string) shell_exec('cd ' . escapeshellarg($root) . ' && ' . $cmd));
usleep(700000);
$storedFiles = [];
register_shutdown_function(function () use ($serverPid, $fx, &$storedFiles, $root) {
    if ($serverPid) {
        @posix_kill($serverPid, 15);
    }
    foreach ($storedFiles as $f) {
        @unlink($root . $f);
    }
    pp_fixture_destroy($fx);
});

$codes = [];   // every HTTP status this suite saw — none may be 5xx
/**
 * One request. $authorization is the whole header value, or null to send
 * none. Returns [status, decoded body (null when it is not JSON), raw body,
 * content type].
 */
function api(int $port, string $method, string $path, ?string $authorization, $body = null, string $ctype = 'application/json', array $extraHeaders = []): array
{
    global $codes;
    $ch = curl_init('http://127.0.0.1:' . $port . $path);
    $headers = $authorization !== null ? ['Authorization: ' . $authorization] : [];
    foreach ($extraHeaders as $h) {
        $headers[] = $h;
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
                            CURLOPT_CUSTOMREQUEST => $method]);
    if ($body !== null) {
        $headers[] = 'Content-Type: ' . $ctype;
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $codes[] = $code;
    return [$code, json_decode($raw, true), $raw, $type];
}

// Reads after the server writes go through a fresh connection: under WAL
// an open cursor pins the long-lived handle to a read snapshot.
function fresh(): PDO
{
    global $config, $pdo;
    $cfg = require $config;
    if (($cfg['db']['driver'] ?? '') !== 'sqlite') {
        return $pdo;   // read-committed engines see other processes' commits
    }
    $p = new PDO('sqlite:' . $cfg['db']['sqlite_path']);
    $p->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $p;
}
function one(string $sql, array $args = []): array|false
{
    $s = fresh()->prepare($sql);
    $s->execute($args);
    $r = $s->fetch();
    $s->closeCursor();
    return $r;
}
function scalar(string $sql, array $args = []): int
{
    $r = one($sql, $args);
    return $r ? (int) array_values($r)[0] : 0;
}
function post(string $slug): array|false
{
    return one('SELECT id, status, awaiting_image, image, published_at, filed_by FROM posts WHERE slug = ?', [$slug]);
}
/** The story's current version, as the reader would hand it out. */
function ver(int $id): string
{
    return $id > 0 ? (string) (pp_ingest_edit_load(fresh(), $id)['version'] ?? '') : '';
}
/** The opaque reference the reader hands out for a story on this paper. */
function refOf(int $id): string
{
    return pp_ingest_article_ref((int) $GLOBALS['siteId'], $id, pp_ingest_ref_key());
}
function uploadsOnDisk(string $root): int
{
    return count(glob($root . '/uploads/*/*/*') ?: []);
}

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$json = 'application/json; charset=utf-8';

/* ---- 1. The endpoints: the tree's list and this file's list are the same --- */
// Each row is the request a standard token is answered 2xx for, so that in
// every case below the credential is the only thing wrong with the call.
// $art and $waitSlug are filled in by the setup calls that follow.
$art = '';
$waitSlug = '';
$waitId = 0;
$plainId = 0;
$noteId = 0;
$filing = fn (array $over): array => array_merge([
    'site' => 'prairiedispatch', 'desk' => 'environment',
    'lede' => 'A lede long enough to pass the gate.',
    'body' => '<p>Body copy for the ingest-auth suite.</p>',
], $over);
// The filing that asks for everything a token can ask for: the wire desk,
// the ready flag, and the art that would let the flag publish at once.
$askForEverything = fn (string $title): array => $filing([
    'desk' => 'local-news', 'title' => $title, 'publish_on_image' => true, 'image' => $GLOBALS['art'],
]);

$endpoints = [
    '/api/ingest-media' => [
        'file' => 'ingest-media.php', 'method' => 'POST', 'other_method' => 'GET',
        'method_error' => 'POST one image per call',
        'send' => fn (?string $authorization) => api($port, 'POST', '/api/ingest-media', $authorization, $png, 'image/png'),
    ],
    '/api/ingest' => [
        'file' => 'ingest.php', 'method' => 'POST', 'other_method' => 'GET',
        'method_error' => 'POST one JSON story per call',
        'send' => fn (?string $authorization) => api($port, 'POST', '/api/ingest', $authorization, $askForEverything('Refused filing')),
    ],
    '/api/ingest-queue' => [
        'file' => 'ingest-queue.php', 'method' => 'GET', 'other_method' => 'POST',
        'method_error' => 'GET, with the bearer token',
        'send' => fn (?string $authorization) => api($port, 'GET', '/api/ingest-queue', $authorization),
    ],
    '/api/ingest-publish' => [
        'file' => 'ingest-publish.php', 'method' => 'POST', 'other_method' => 'GET',
        'method_error' => 'POST one JSON attach-and-publish per call',
        'send' => fn (?string $authorization) => api($port, 'POST', '/api/ingest-publish', $authorization,
            ['story' => $GLOBALS['waitSlug'], 'image' => $GLOBALS['art']]),
    ],
    // Read-only, and host-checked: the request must arrive on the paper's
    // own hostname (the Host header below is the fixture's domains row).
    '/api/ingest/lookup' => [
        'file' => 'ingest-lookup.php', 'method' => 'POST', 'other_method' => 'GET',
        'method_error' => 'POST one lookup per call',
        'send' => fn (?string $authorization) => api($port, 'POST', '/api/ingest/lookup', $authorization,
            ['site' => 'prairiedispatch', 'desk' => 'environment', 'headline' => 'No such coverage anywhere'],
            'application/json', ['Host: paper.test']),
    ],
    // Changes a PUBLISHED story, so it is host-checked like lookup. By
    // section 6 the waiting story has been published; this retitles it.
    '/api/ingest/update' => [
        'file' => 'ingest-update.php', 'method' => 'POST', 'other_method' => 'GET',
        'method_error' => 'POST one update per call',
        'send' => fn (?string $authorization) => api($port, 'POST', '/api/ingest/update', $authorization,
            ['site' => 'prairiedispatch', 'desk' => 'environment',
             'url' => 'https://paper.test/story/' . $GLOBALS['waitSlug'], 'title' => 'Retitled by the auth suite',
             'if_version' => ver((int) $GLOBALS['waitId'])],
            'application/json', ['Host: paper.test']),
    ],
    // Edits an existing DRAFT in place, at a path carrying its reference.
    // Host-checked like the other story lanes; this adds a cover to the
    // ordinary newsroom draft and leaves it a draft.
    '/api/ingest/drafts/{ref}' => [
        'file' => 'ingest-drafts.php', 'method' => 'PATCH', 'other_method' => 'POST',
        'path' => '/api/ingest/drafts/ar_000000000000000000000000',
        'method_error' => 'PATCH one draft edit per call, at /api/ingest/drafts/{ref}',
        'send' => fn (?string $authorization) => api($port, 'PATCH', '/api/ingest/drafts/' . refOf((int) $GLOBALS['plainId']), $authorization,
            ['site' => 'prairiedispatch', 'desk' => 'environment', 'image' => $GLOBALS['art'],
             'image_alt' => 'A test pattern', 'if_version' => ver((int) $GLOBALS['plainId'])],
            'application/json', ['Host: paper.test']),
    ],
    // The read: lists this paper's stories. Host-checked like lookup.
    '/api/ingest/stories' => [
        'file' => 'ingest-stories.php', 'method' => 'GET', 'other_method' => 'POST',
        'method_error' => 'GET, with the bearer token and ?site=',
        'send' => fn (?string $authorization) => api($port, 'GET', '/api/ingest/stories?site=prairiedispatch', $authorization,
            null, 'application/json', ['Host: paper.test']),
    ],
    // The whiteboard: GET lists it, POST pins a note (the call below). One
    // paper per request, the one the hostname serves.
    '/api/ingest/notes' => [
        'file' => 'ingest-notes.php', 'method' => 'POST', 'other_method' => 'DELETE',
        'method_error' => 'GET to read the board, POST to pin one note',
        'send' => fn (?string $authorization) => api($port, 'POST', '/api/ingest/notes', $authorization,
            ['body' => 'Pinned by the auth suite', 'source_url' => 'https://example.test/auth-suite'],
            'application/json', ['Host: paper.test']),
    ],
    // Edits a note the key pinned, at a path carrying its id. DELETE does
    // not exist for an agent.
    '/api/ingest/notes/{ref}' => [
        'file' => 'ingest-note.php', 'method' => 'PATCH', 'other_method' => 'DELETE',
        'path' => '/api/ingest/notes/1',
        'method_error' => 'PATCH one of your own notes, at /api/ingest/notes/{id}; agents cannot delete notes',
        'send' => fn (?string $authorization) => api($port, 'PATCH', '/api/ingest/notes/' . (int) $GLOBALS['noteId'], $authorization,
            ['status' => 'checking'], 'application/json', ['Host: paper.test']),
    ],
];

// What the tree routes. router.php and .htaccess are two of the three homes
// a route has (the third is each paper's nginx block, which is not in a
// checkout to read).
$routed = [];
preg_match_all("#'(/api/ingest[a-z-]*(?:/[a-z-]+)?)/?'\s*=>\s*'/([a-z-]+\.php)'#", (string) file_get_contents($root . '/router.php'), $mm, PREG_SET_ORDER);
foreach ($mm as $m) {
    $routed[$m[1]] = $m[2];
}
// …and the routes with a reference in the path, written as {ref}.
preg_match_all('~preg_match\(\'#\^(/api/ingest[a-z/-]*)/\[\^/\]\+/\?\$#\', \$path\)\) \{\s*require __DIR__ \. \'/([a-z-]+\.php)\'~',
    (string) file_get_contents($root . '/router.php'), $mm, PREG_SET_ORDER);
foreach ($mm as $m) {
    $routed[$m[1] . '/{ref}'] = $m[2];
}
$rewritten = [];
preg_match_all('#^RewriteRule \^api/(ingest[a-z-]*(?:/[a-z-]+)?)/\?\$ ([a-z-]+\.php) #m', (string) file_get_contents($root . '/.htaccess'), $mm, PREG_SET_ORDER);
foreach ($mm as $m) {
    $rewritten['/api/' . $m[1]] = $m[2];
}
preg_match_all('#^RewriteRule \^api/(ingest[a-z/-]*)/\[\^/\]\+/\?\$ ([a-z-]+\.php) #m', (string) file_get_contents($root . '/.htaccess'), $mm, PREG_SET_ORDER);
foreach ($mm as $m) {
    $rewritten['/api/' . $m[1] . '/{ref}'] = $m[2];
}
$onDisk = array_map('basename', glob($root . '/ingest*.php') ?: []);
$known = array_map(fn (array $e): string => $e['file'], $endpoints);
ksort($routed);
ksort($rewritten);
ksort($known);
sort($onDisk);
$knownFiles = array_values($known);
sort($knownFiles);

ok(count($routed) >= 4, 'router.php was read: it routes at least the four ingest endpoints (found ' . count($routed) . ')');
ok($routed === $known,
   'every ingest route in router.php has a row in this file, and nothing else does (router: '
   . json_encode($routed) . ')');
ok($rewritten === $routed, '.htaccess rewrites exactly the routes router.php maps (.htaccess: ' . json_encode($rewritten) . ')');
ok($onDisk === $knownFiles,
   'every ingest*.php file in the web root is one of those endpoints (on disk: ' . implode(', ', $onDisk) . ')');
// Each of those files gets its agent from app/ingest.php and holds no token
// check of its own to drift from it. Read from the tree, not from the table
// above, so a file this suite has never heard of is held to it too.
foreach ($onDisk as $file) {
    $src = (string) file_get_contents($root . '/' . $file);
    ok(preg_match('/^\$agent = pp_ingest_authenticate\(\);$/m', $src) === 1
       && !str_contains($src, 'token_hash') && !str_contains($src, 'HTTP_AUTHORIZATION'),
       "$file authenticates through pp_ingest_authenticate() and reads neither the Authorization header nor the token table itself");
}

/* ---- Setup, by a standard token: the art, and a story that waits for it ---- */
[$code, $j] = $endpoints['/api/ingest-media']['send']("Bearer $standard");
ok($code === 201 && is_array($j) && str_starts_with((string) ($j['path'] ?? ''), '/uploads/'), "setup: a standard token uploads the art (got $code)");
$art = (string) ($j['path'] ?? '');
$storedFiles[] = $art;
[$code, $j] = api($port, 'POST', '/api/ingest', "Bearer $standard",
    $filing(['title' => 'Waiting for art on the first paper', 'publish_on_image' => true]));
ok($code === 201 && is_array($j) && ($j['awaiting_image'] ?? false) === true, "setup: a standard token's flagged filing waits for art (got $code)");
$waitSlug = (string) ($j['slug'] ?? '');
$waitId = (int) ($j['id'] ?? 0);
[$code, $j] = api($port, 'POST', '/api/ingest', "Bearer $elsewhere",
    $filing(['site' => 'other-paper', 'title' => 'Waiting for art on the other paper', 'publish_on_image' => true]));
ok($code === 201 && is_array($j) && ($j['awaiting_image'] ?? false) === true, "setup: the other paper has a waiting story of its own (got $code)");
$otherWaitSlug = (string) ($j['slug'] ?? '');
[$code, $j] = api($port, 'POST', '/api/ingest', "Bearer $standard", $filing(['title' => 'An ordinary newsroom draft']));
ok($code === 201 && is_array($j) && ($j['status'] ?? '') === 'draft' && !isset($j['awaiting_image']), "setup: an unflagged draft exists (got $code)");
$plainSlug = (string) ($j['slug'] ?? '');
$plainId = (int) ($j['id'] ?? 0);
[$code, $j] = api($port, 'POST', '/api/ingest/notes', "Bearer $standard", ['body' => 'A note for the auth suite to edit'],
    'application/json', ['Host: paper.test']);
ok($code === 201 && is_array($j) && ($j['note']['editable'] ?? false) === true, "setup: the standard token pins a note of its own (got $code)");
$noteId = (int) ($j['id'] ?? 0);

/* ---- 2. The method is checked before the token, on every endpoint ---------- */
foreach ($endpoints as $route => $e) {
    [$code, $j, , $type] = api($port, $e['other_method'], $e['path'] ?? $route, null);
    ok($code === 405 && $j === ['ok' => false, 'error' => $e['method_error']] && $type === $json,
       "$route answers {$e['other_method']} with 405 and its own message, token or no token (got $code " . json_encode($j) . ')');
}

/* ---- 3. No agent: 401 on every endpoint, and nothing happens -------------- */
// The first three never reach the token table; the last three do, and a
// revoked token must be indistinguishable from one that was never issued.
$noAgent = [
    'no Authorization header'                 => [null, 'missing bearer token'],
    'a scheme other than Bearer'              => ['Basic ' . base64_encode('agent:' . $standard), 'missing bearer token'],
    'a bearer value too short to be a token'  => ['Bearer hermes_tooshort', 'missing bearer token'],
    'a token that was never issued'           => ["Bearer $neverIssued", 'unknown or revoked token'],
    'a revoked token'                         => ["Bearer $revoked", 'unknown or revoked token'],
    'a revoked draft-only token'              => ["Bearer $revokedDraftOnly", 'unknown or revoked token'],
];
$postsBefore = scalar('SELECT COUNT(*) FROM posts');
$auditBefore = scalar('SELECT COUNT(*) FROM audit_log');
$filesBefore = uploadsOnDisk($root);
foreach ($endpoints as $route => $e) {
    $bodies = [];
    foreach ($noAgent as $label => [$authorization, $error]) {
        [$code, $j, $raw, $type] = $e['send']($authorization);
        ok($code === 401 && $j === ['ok' => false, 'error' => $error] && $type === $json,
           "$route, $label: 401 \"$error\" (got $code " . json_encode($j) . ')');
        $bodies[$label] = $raw;
    }
    ok($bodies['a revoked token'] === $bodies['a token that was never issued']
       && $bodies['a revoked draft-only token'] === $bodies['a token that was never issued'],
       "$route answers a revoked token byte for byte as it answers one that never existed");
}
ok(scalar('SELECT COUNT(*) FROM posts') === $postsBefore && post('refused-filing') === false, 'the 401s filed nothing');
ok(scalar('SELECT COUNT(*) FROM audit_log') === $auditBefore, 'the 401s wrote no audit row');
ok(uploadsOnDisk($root) === $filesBefore, 'the 401s stored no upload');
$p = post($waitSlug);
ok($p && $p['status'] === 'draft' && (int) $p['awaiting_image'] === 1 && $p['image'] === '' && $p['published_at'] === null,
   'the 401s left the waiting story waiting, art unattached');
ok(scalar("SELECT COUNT(*) FROM ingest_agents WHERE name IN ('authtest-revoked', 'authtest-revoked-draft-only') AND last_used_at IS NOT NULL") === 0,
   'a revoked token is not recorded as used');

/* ---- 4. A draft-only token: the documented answer on every endpoint -------- */
// One entry per endpoint, checked against the table above: an endpoint with
// no entry here fails the suite, which is the case this file exists for.
$draftOnlyAnswer = [
    // Uploads are open to it: a file under /uploads publishes nothing.
    '/api/ingest-media' => function () use (&$endpoints, &$storedFiles, $draftOnly, $png, $root, $json): void {
        [$code, $j, , $type] = $endpoints['/api/ingest-media']['send']("Bearer $draftOnly");
        $path = is_array($j) ? (string) ($j['path'] ?? '') : '';
        ok($code === 201 && $j === ['ok' => true, 'path' => $path, 'bytes' => strlen($png)] && $type === $json
           && preg_match('#^/uploads/\d{4}/\d{2}/agent-image-[0-9a-f]{6}\.png$#', $path) === 1,
           "/api/ingest-media stores a draft-only token's upload: 201 {ok, path, bytes} (got $code " . json_encode($j) . ')');
        ok($path !== '' && is_file($root . $path), 'the upload is on disk where the path says');
        $storedFiles[] = $path;
        $a = one("SELECT site_id, user_id, user_name, detail, ip FROM audit_log WHERE action = 'ingest-media' AND target = ?", [$path]);
        ok($a && (int) $a['site_id'] === 0 && (int) $a['user_id'] === 0 && $a['user_name'] === 'hermes:authtest-draft-only'
           && $a['detail'] === strlen($png) . ' bytes' && $a['ip'] === '127.0.0.1',
           'the upload is audited: the token named, the path as target, the size as detail (got ' . json_encode($a) . ')');
    },
    // It files, but neither publish instruction is honoured.
    '/api/ingest' => function () use ($port, $draftOnly, $askForEverything, &$art, $json): void {
        [$code, $j, , $type] = api($port, 'POST', '/api/ingest', "Bearer $draftOnly", $askForEverything('Draft-only token asks for everything'));
        $id = is_array($j) ? (int) ($j['id'] ?? 0) : 0;
        ok($code === 201 && $type === $json && $id > 0 && $j === [
            'ok' => true, 'id' => $id, 'slug' => 'draft-only-token-asks-for-everything', 'status' => 'draft',
            'reason' => 'draft_only token: this credential files drafts for the newsroom to publish'
                      . ' (wire-desk auto-publish withheld; publish_on_image not honoured)',
            'image' => $art,
        ], "/api/ingest files a draft-only token's wire-desk, ready-flagged, illustrated story as a draft with the reason; no url, no awaiting_image (got $code " . json_encode($j) . ')');
        $p = post('draft-only-token-asks-for-everything');
        ok($p && $p['status'] === 'draft' && (int) $p['awaiting_image'] === 0 && $p['published_at'] === null
           && $p['image'] === $art && $p['filed_by'] === 'authtest-draft-only',
           'the row is a plain draft: not published, not queued, the art kept for the newsroom');
        [$pcode] = api($port, 'GET', '/story/draft-only-token-asks-for-everything', null);
        ok($pcode === 404, "and it is publicly invisible (got $pcode)");
    },
    // The queue is closed to it: a refusal, never an empty list.
    '/api/ingest-queue' => function () use (&$endpoints, $draftOnly, $json): void {
        [$code, $j, $raw, $type] = $endpoints['/api/ingest-queue']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token is draft-only — the publish-on-image queue is closed to it',
            'reason' => 'draft_only token: it cannot publish, so it cannot read the stories waiting to be published',
        ], "/api/ingest-queue refuses a draft-only token: 403 {ok, error, reason} (got $code " . json_encode($j) . ')');
        // The whole-body comparison above already shows there is no `stories`
        // key; this says the same of the raw bytes.
        ok(!str_contains($raw, 'Waiting for art'), 'the refusal leaks no headline');
    },
    // Attaching the art is the act that publishes, so it is refused — but
    // only once the request is known to name a waiting story in its scope.
    '/api/ingest-publish' => function () use (&$endpoints, $port, $draftOnly, &$art, &$waitSlug, &$waitId, $plainSlug, $otherWaitSlug, $siteId, $json): void {
        $attach = fn (array $body) => api($port, 'POST', '/api/ingest-publish', "Bearer $draftOnly", $body);
        [$code, $j] = $attach(['story' => $waitSlug, 'image' => 'not-an-upload-path']);
        ok($code === 422 && $j === ['ok' => false, 'error' => 'image must be an /uploads/ path returned by /api/ingest-media'],
           "a draft-only token's malformed attach answers 422 first, as for any token (got $code)");
        [$code, $j] = $attach(['story' => 'no-such-story', 'image' => $art]);
        ok($code === 404 && $j === ['ok' => false, 'error' => 'no such story'],
           "its attach to an unknown story answers 404 first (got $code)");
        [$code, $j] = $attach(['story' => $otherWaitSlug, 'image' => $art]);
        ok($code === 403 && $j === ['ok' => false, 'error' => 'this token is not scoped to that story\'s site'],
           "its attach to another paper's story answers the scope 403 first, with no reason (got $code " . json_encode($j) . ')');
        [$code, $j] = $attach(['story' => $plainSlug, 'image' => $art]);
        ok($code === 409 && $j === ['ok' => false, 'error' => 'that story was not filed as publish-on-image — only its newsroom can publish it'],
           "its attach to a story that is not waiting answers 409 first (got $code)");
        ok(scalar("SELECT COUNT(*) FROM audit_log WHERE action = 'ingest-publish'") === 0, 'none of those four wrote an audit row');

        [$code, $j, , $type] = $endpoints['/api/ingest-publish']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token is draft-only — it cannot publish; the story stays a draft for its newsroom',
            'id' => $waitId,
            'slug' => $waitSlug,
            'status' => 'draft',
            'reason' => 'draft_only token: attach-and-publish refused, nothing written',
        ], "/api/ingest-publish refuses a draft-only token on a waiting story: 403 {ok, error, id, slug, status, reason} (got $code " . json_encode($j) . ')');
        $p = post($waitSlug);
        ok($p && $p['status'] === 'draft' && (int) $p['awaiting_image'] === 1 && $p['image'] === '' && $p['published_at'] === null,
           'nothing was written: the story still waits, art unattached');
        $a = one("SELECT site_id, user_name, target, detail FROM audit_log WHERE action = 'ingest-publish'");
        ok(scalar("SELECT COUNT(*) FROM audit_log WHERE action = 'ingest-publish'") === 1
           && $a && (int) $a['site_id'] === $siteId && $a['user_name'] === 'hermes:authtest-draft-only' && $a['target'] === $waitSlug
           && $a['detail'] === 'REFUSED: draft-only token attempted attach-and-publish; story left as a draft, art not attached',
           'the refusal is audited once, against the paper, naming the token and the story (got ' . json_encode($a) . ')');
    },
    // Lookup checks its own separate grant, not draft_only: this token was
    // minted without lookup_scope, so it is refused outright — and the
    // refusal reveals nothing about any story. (A draft-only token minted
    // WITH the grant may look up; tests/ingest-lookup.test.php proves it.)
    '/api/ingest/lookup' => function () use (&$endpoints, $draftOnly, $json): void {
        [$code, $j, $raw, $type] = $endpoints['/api/ingest/lookup']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token has no lookup permission',
            'reason' => 'article:lookup is granted at minting (lookup_scope own|all); without it this surface answers nothing',
        ], "/api/ingest/lookup refuses a token without the grant: 403 {ok, error, reason} (got $code " . json_encode($j) . ')');
        ok(!str_contains($raw, 'result'), 'the refusal carries no lookup result');
    },
    // Updating a live story is its own grant, independent of draft_only:
    // this token was minted without it, so it is refused before anything
    // is read, and the story is untouched.
    '/api/ingest/update' => function () use (&$endpoints, $draftOnly, &$waitSlug, $json): void {
        [$code, $j, , $type] = $endpoints['/api/ingest/update']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token has no update permission',
            'reason' => 'update_published is granted at minting (--update-published); without it this surface changes nothing',
        ], "/api/ingest/update refuses a token without the grant: 403 {ok, error, reason} (got $code " . json_encode($j) . ')');
        $p = one('SELECT title FROM posts WHERE slug = ?', [$waitSlug]);
        ok($p && $p['title'] === 'Waiting for art on the first paper', 'the refused update changed nothing');
    },
    // Reading is its own grant too: none minted here, so refused outright,
    // and the refusal carries no story.
    '/api/ingest/stories' => function () use (&$endpoints, $draftOnly, $json): void {
        [$code, $j, $raw, $type] = $endpoints['/api/ingest/stories']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token has no read permission',
            'reason' => 'story reading is granted at minting (read_scope published|all); without it this surface answers nothing',
        ], "/api/ingest/stories refuses a token without the grant: 403 {ok, error, reason} (got $code " . json_encode($j) . ')');
        ok(!str_contains($raw, 'stories'), 'the refusal carries no stories');
    },
    // Editing a draft is its own grant as well: refused before anything is
    // read, and the draft keeps no cover.
    '/api/ingest/drafts/{ref}' => function () use (&$endpoints, $draftOnly, &$plainId, $json): void {
        [$code, $j, , $type] = $endpoints['/api/ingest/drafts/{ref}']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token has no draft-edit permission',
            'reason' => 'edit_drafts is granted at minting (--edit-drafts); without it this surface changes nothing',
        ], "/api/ingest/drafts/{ref} refuses a token without the grant: 403 {ok, error, reason} (got $code " . json_encode($j) . ')');
        $p = one('SELECT image, image_alt, status FROM posts WHERE id = ?', [$plainId]);
        ok($p && $p['image'] === '' && $p['image_alt'] === '' && $p['status'] === 'draft', 'the refused draft edit changed nothing');
    },
    // The whiteboard is its own grant: refused before anything is read, and
    // nothing is pinned.
    '/api/ingest/notes' => function () use (&$endpoints, $draftOnly, $json): void {
        [$code, $j, $raw, $type] = $endpoints['/api/ingest/notes']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token has no notes permission',
            'reason' => 'the whiteboard lane is granted per key (notes_scope read|write); without it this surface answers nothing',
        ], "/api/ingest/notes refuses a token without the grant: 403 {ok, error, reason} (got $code " . json_encode($j) . ')');
        ok(scalar("SELECT COUNT(*) FROM whiteboard_notes WHERE body = 'Pinned by the auth suite'") === 0, 'the refusal pinned nothing');
    },
    '/api/ingest/notes/{ref}' => function () use (&$endpoints, $draftOnly, &$noteId, $json): void {
        [$code, $j, , $type] = $endpoints['/api/ingest/notes/{ref}']['send']("Bearer $draftOnly");
        ok($code === 403 && $type === $json && $j === [
            'ok' => false,
            'error' => 'this token has no notes permission',
            'reason' => 'the whiteboard lane is granted per key (notes_scope read|write); without it this surface answers nothing',
        ], "/api/ingest/notes/{ref} refuses a token without the grant: 403 {ok, error, reason} (got $code " . json_encode($j) . ')');
        $n = one('SELECT status FROM whiteboard_notes WHERE id = ?', [$noteId]);
        ok($n && $n['status'] === 'unverified', 'the refused note edit changed nothing');
    },
];
foreach ($endpoints as $route => $e) {
    ok(isset($draftOnlyAnswer[$route]), "$route has a draft-only answer written down in this file");
    if (isset($draftOnlyAnswer[$route])) {
        $draftOnlyAnswer[$route]();
    }
}
ok(array_diff_key($draftOnlyAnswer, $endpoints) === [], 'no draft-only answer is written for an endpoint that does not exist');

/* ---- 5. Scope: a token reaches only its own papers and desks -------------- */
[$code, $j] = api($port, 'POST', '/api/ingest', "Bearer $elsewhere", $filing(['title' => 'Filed across the fence']));
ok($code === 403 && $j === ['ok' => false, 'error' => 'this token is not scoped to that site'] && post('filed-across-the-fence') === false,
   "another paper's token cannot file here: 403, nothing filed (got $code)");
[$code, $j] = api($port, 'POST', '/api/ingest-publish', "Bearer $elsewhere", ['story' => $waitSlug, 'image' => $art]);
ok($code === 403 && $j === ['ok' => false, 'error' => 'this token is not scoped to that story\'s site'],
   "another paper's token cannot publish this paper's waiting story: 403 (got $code)");
[$code, $j] = $endpoints['/api/ingest-queue']['send']("Bearer $elsewhere");
ok($code === 200 && is_array($j) && count($j['stories'] ?? []) === 1 && ($j['stories'][0]['slug'] ?? '') === $otherWaitSlug,
   "another paper's token reads its own paper's queue and not this one's (got $code, " . count($j['stories'] ?? []) . ' stories)');
[$code, $j] = api($port, 'POST', '/api/ingest', "Bearer $deskBound", $filing(['desk' => 'local-news', 'title' => 'Off the desk']));
ok($code === 403 && $j === ['ok' => false, 'error' => 'this token is not scoped to that desk'] && post('off-the-desk') === false,
   "a desk-bound token cannot file to another desk: 403, nothing filed (got $code)");
[$code, $j] = api($port, 'POST', '/api/ingest', "Bearer $deskBound", $filing(['title' => 'On the desk']));
$p = post('on-the-desk');
ok($code === 201 && is_array($j) && ($j['status'] ?? '') === 'draft' && $p && $p['filed_by'] === 'authtest-desk-bound',
   "a desk-bound token files to its own desk, under its own name (got $code)");

/* ---- 5b. A token whose name fills its column still uploads ----------------- */
// ingest_agents.name holds 120 characters and so does audit_log.user_name,
// but the audit row signs as 'hermes:' + name. A name of 114 characters or
// more overflowed the row; PostgreSQL rejects that (SQLite does not notice),
// and the row is written after the file is stored, so the upload was kept
// and then answered 500. pp_ingest_audit() cuts the name to the column, and
// the hourly limit has to count rows under that same cut name or such a
// token would have no limit at all. The 201 is the PostgreSQL job's
// assertion; the stored length and the 429 hold on both engines.
$longName = 'authtest-' . str_repeat('n', 109);   // 118 characters
$longNamed = $mint($longName, 'prairiedispatch', '', 1, 0);
[$code, $j] = $endpoints['/api/ingest-media']['send']("Bearer $longNamed");
$path = is_array($j) ? (string) ($j['path'] ?? '') : '';
ok($code === 201 && $path !== '' && is_file($root . $path), "a token with a 118-character name uploads: 201, not 500 (got $code)");
$storedFiles[] = $path;
$a = one("SELECT user_name FROM audit_log WHERE action = 'ingest-media' AND target = ?", [$path]);
ok($a && $a['user_name'] === substr('hermes:' . $longName, 0, 120) && strlen($a['user_name']) === 120,
   'its audit row is signed with the name cut to the column (got ' . ($a ? strlen((string) $a['user_name']) . ' characters' : 'no row') . ')');
// 199 more rows under exactly the name that row was stored with: the 201st
// upload of the hour must be refused (the default limit is 200), which it
// is only if the limit counts under the stored name.
$maint = pp_db_connect();
$ins = $maint->prepare("INSERT INTO audit_log (site_id, user_id, user_name, action, target, detail, ip, created_at) VALUES (0, 0, ?, 'ingest-media', ?, 'fixture', '', ?)");
for ($i = 0; $a && $i < 199; $i++) {
    $ins->execute([$a['user_name'], '/uploads/fixture/' . $i, now()]);
}
$ins = null;
$maint = null;
[$code, $j] = $endpoints['/api/ingest-media']['send']("Bearer $longNamed");
ok($code === 429 && $j === ['ok' => false, 'error' => 'rate limit: at most 200 uploads per hour for this token'],
   "and its 201st upload of the hour is refused: the limit counts under the stored name (got $code)");
if ($code === 201 && is_array($j)) {
    $storedFiles[] = (string) ($j['path'] ?? '');   // only when the assertion above has failed
}

/* ---- 6. A standard token: the same four requests succeed ------------------- */
// So every refusal above was about the credential, not the request.
[$code, $j, , $type] = $endpoints['/api/ingest-media']['send']("Bearer $standard");
$path = is_array($j) ? (string) ($j['path'] ?? '') : '';
ok($code === 201 && $j === ['ok' => true, 'path' => $path, 'bytes' => strlen($png)] && $type === $json && is_file($root . $path),
   "a standard token uploads: 201 {ok, path, bytes} (got $code)");
$storedFiles[] = $path;

[$code, $j, , $type] = api($port, 'POST', '/api/ingest', "Bearer $standard", $askForEverything('Standard token asks for everything'));
$id = is_array($j) ? (int) ($j['id'] ?? 0) : 0;
ok($code === 201 && $type === $json && $id > 0 && $j === [
    'ok' => true, 'id' => $id, 'slug' => 'standard-token-asks-for-everything', 'status' => 'published',
    'url' => 'https://paper.test/story/standard-token-asks-for-everything', 'image' => $art,
], "a standard token's identical filing is published at once, with its url and no reason (got $code " . json_encode($j) . ')');
$p = post('standard-token-asks-for-everything');
ok($p && $p['status'] === 'published' && $p['published_at'] !== null && $p['filed_by'] === 'authtest-standard', 'the row is published, under the token\'s name');

[$code, $j, , $type] = $endpoints['/api/ingest-queue']['send']("Bearer $standard");
ok($code === 200 && $type === $json && is_array($j) && array_keys($j) === ['ok', 'stories'] && $j['ok'] === true
   && count($j['stories']) === 1 && $j['stories'][0]['slug'] === $waitSlug
   && array_keys($j['stories'][0]) === ['id', 'slug', 'site', 'desk', 'title', 'lede', 'dateline', 'filed_by', 'filed_at'],
   "a standard token reads the queue: this paper's one waiting story, every documented field (got $code)");

[$code, $j, , $type] = $endpoints['/api/ingest-publish']['send']("Bearer $standard");
ok($code === 200 && $type === $json && $j === [
    'ok' => true, 'id' => $waitId, 'slug' => $waitSlug, 'status' => 'published',
    'url' => 'https://paper.test/story/' . $waitSlug, 'image' => $art,
], "a standard token publishes the story the draft-only token was refused (got $code " . json_encode($j) . ')');
$p = post($waitSlug);
ok($p && $p['status'] === 'published' && (int) $p['awaiting_image'] === 0 && $p['image'] === $art && $p['published_at'] !== null,
   'the row is published with the art attached');

[$code, $j, , $type] = $endpoints['/api/ingest/lookup']['send']("Bearer $standard");
ok($code === 200 && $type === $json && $j === ['ok' => true, 'result' => 'not_found'],
   "a standard token with the grant looks up an uncovered headline: 200 not_found (got $code " . json_encode($j) . ')');

[$code, $j, , $type] = $endpoints['/api/ingest/update']['send']("Bearer $standard");
ok($code === 200 && $type === $json && is_array($j) && ($j['ok'] ?? false) === true
   && ($j['updated'] ?? null) === ['title'] && ($j['status'] ?? '') === 'published'
   && ($j['url'] ?? '') === 'https://paper.test/story/' . $waitSlug,
   "a standard token with the grant retitles the now-published story: 200, only the title changed, the URL kept (got $code " . json_encode($j) . ')');
$p = one('SELECT title, slug, status FROM posts WHERE slug = ?', [$waitSlug]);
ok($p && $p['title'] === 'Retitled by the auth suite' && $p['status'] === 'published', 'the live row carries the new headline under the same slug');

[$code, $j, , $type] = $endpoints['/api/ingest/drafts/{ref}']['send']("Bearer $standard");
ok($code === 200 && $type === $json && is_array($j) && ($j['ok'] ?? false) === true
   && ($j['updated'] ?? null) === ['image', 'image_alt'] && ($j['status'] ?? '') === 'draft'
   && ($j['ref'] ?? '') === refOf($plainId) && !isset($j['url']),
   "a standard token with the grant adds a cover to the newsroom draft: 200, still a draft, no url (got $code " . json_encode($j) . ')');
$p = one('SELECT image, image_alt, status, published_at FROM posts WHERE id = ?', [$plainId]);
ok($p && $p['image'] === $art && $p['image_alt'] === 'A test pattern' && $p['status'] === 'draft' && $p['published_at'] === null,
   'the draft carries the cover and is still an unpublished draft');

[$code, $j, , $type] = $endpoints['/api/ingest/stories']['send']("Bearer $standard");
$titles = is_array($j) ? array_column((array) ($j['stories'] ?? []), 'title') : [];
ok($code === 200 && $type === $json && ($j['ok'] ?? false) === true && in_array('Retitled by the auth suite', $titles, true)
   && in_array('An ordinary newsroom draft', $titles, true),
   "a standard token with the read grant lists the paper's stories, published and draft alike (got $code " . json_encode($titles) . ')');

[$code, $j, , $type] = $endpoints['/api/ingest/notes']['send']("Bearer $standard");
ok($code === 201 && $type === $json && is_array($j) && ($j['note']['origin'] ?? '') === 'agent' && ($j['note']['posted_by'] ?? '') === 'authtest-standard',
   "a standard token with the notes grant pins a note, signed with its name (got $code " . json_encode($j) . ')');

[$code, $j, , $type] = $endpoints['/api/ingest/notes/{ref}']['send']("Bearer $standard");
ok($code === 200 && $type === $json && is_array($j) && ($j['updated'] ?? null) === ['status'] && ($j['note']['status'] ?? '') === 'checking',
   "a standard token with the notes grant moves its own note's status (got $code " . json_encode($j) . ')');

/* ---- 7. Invariants ---------------------------------------------------------- */
ok(scalar("SELECT COUNT(*) FROM posts WHERE filed_by IN ('authtest-revoked', 'authtest-revoked-draft-only')") === 0,
   'no revoked token filed anything');
ok(scalar("SELECT COUNT(*) FROM posts WHERE status = 'published' AND filed_by = 'authtest-draft-only'") === 0,
   'nothing the draft-only token filed is published');
ok(scalar("SELECT COUNT(*) FROM ingest_agents WHERE name IN ('authtest-standard', 'authtest-draft-only', 'authtest-elsewhere', 'authtest-desk-bound') AND last_used_at IS NOT NULL") === 4,
   'each token that stored something is recorded as used');
ok(max($codes) < 500, 'no call answered 5xx (max status ' . max($codes) . ')');

if ($fails === 0) {
    echo "ingest-auth: all checks pass\n";
    exit(0);
}
exit(1);
