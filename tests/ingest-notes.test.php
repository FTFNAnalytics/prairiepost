<?php
/**
 * The whiteboard's agent lane (GET/POST /api/ingest/notes,
 * PATCH /api/ingest/notes/{id}) over real HTTP on a disposable database.
 *
 * - The credential: no key, a revoked key and an unknown key are 401; a key
 *   without the notes grant is 403 on all three calls; a read-only grant
 *   lists but cannot pin or edit. Other grants (read all, edit drafts…)
 *   imply nothing here.
 * - The paper: one per request, the one the hostname serves. Another
 *   paper's key, a `site` naming another paper and an unknown hostname are
 *   the three-word 403; a note on another paper is 404 by id.
 * - Privacy: a reader tip's name and contact, and staff names, never appear
 *   in an answer, raw bytes included.
 * - The duplicate guard: a live note with the same source_url, or the same
 *   text, answers 409 with its id, whoever pinned it; a debunked one does
 *   not count, and another paper's board is its own.
 * - Edits: only the key's own notes, only body, status and follow_up_date;
 *   the newsroom's notes, readers' tips and another key's notes are 403 and
 *   untouched; an edit that changes nothing writes nothing. No DELETE.
 * - The switches: a paper's own, and the network's, each answer 403.
 * - The hourly limit: 120 pins and edits per key on each paper by default.
 * - Six identical pins sent at once, to a server with six workers, pin one
 *   note: the duplicate check runs under the paper's lock.
 * - Reads write nothing.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require __DIR__ . '/lib/fixture.php';
$fx = pp_fixture_create('ingestnotes');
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
$pdo = db();
$driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
ok($driver === $fx['engine'], "the app is connected to the engine the fixture built ({$fx['engine']}, got $driver)");
echo "engine: $driver server " . ((string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) ?: 'n/a') . " ({$fx['id']})\n";

/* ---- Fixtures: two papers on two hostnames, the newsroom's and a reader's notes ---- */
$pdo->prepare('INSERT INTO sites (name, slug, created_at) VALUES (?,?,?)')->execute(['Other Paper', 'other-paper', now()]);
$ins = $pdo->prepare('INSERT INTO domains (hostname, site_slug, created_at) VALUES (?,?,?)');
$ins->execute(['paper.test', 'prairiedispatch', now()]);
$ins->execute(['other.test', 'other-paper', now()]);
$A = (int) $pdo->query("SELECT id FROM sites WHERE slug = 'prairiedispatch'")->fetchColumn();
$B = (int) $pdo->query("SELECT id FROM sites WHERE slug = 'other-paper'")->fetchColumn();

$note = $pdo->prepare('INSERT INTO whiteboard_notes (site_id, body, source_url, note_type, status, origin, posted_by, contact, user_id, created_at, updated_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?)');
$at = date('Y-m-d H:i:s', time() - 7200);
$note->execute([$A, 'Council clerk says the vote moves to Thursday', '', 'lead', 'checking', 'staff', 'Ed Editor', '', 3, $at, $at]);
$staffId = pp_last_id('whiteboard_notes');
$note->execute([$A, 'Reader says the arena roof leaks after every storm', 'https://example.test/arena', 'tip', 'unverified', 'reader', 'Tess Tipster', 'tess@example.test', null, $at, $at]);
$tipId = pp_last_id('whiteboard_notes');
$note->execute([$B, 'Other paper: ferry schedule rumour', '', 'rumour', 'unverified', 'staff', 'Olive Other', '', 4, $at, $at]);
$otherId = pp_last_id('whiteboard_notes');

$mint = function (string $name, string $sites, string $notes, int $enabled = 1, string $read = '', int $editDrafts = 0) use ($pdo): string {
    $t = 'hermes_' . bin2hex(random_bytes(28));
    $pdo->prepare('INSERT INTO ingest_agents (name, token_hash, sites, desks, enabled, draft_only, lookup_scope, update_published, read_scope, edit_drafts, notes_scope, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$name, hash('sha256', $t), $sites, '', $enabled, 0, '', 0, $read, $editDrafts, $notes, now()]);
    return $t;
};
$writer    = $mint('notes-writer', 'prairiedispatch,other-paper', 'write');
$writer2   = $mint('notes-writer-two', 'prairiedispatch', 'write');
$readOnly  = $mint('notes-reader', 'prairiedispatch', 'read');
// Every other grant, and no notes grant: none of them implies this lane.
$noGrant   = $mint('notes-none', 'prairiedispatch', '', 1, 'all', 1);
$elsewhere = $mint('notes-elsewhere', 'other-paper', 'write');
$revoked   = $mint('notes-revoked', 'prairiedispatch', 'write', 0);
$writerId  = (int) $pdo->query("SELECT id FROM ingest_agents WHERE name = 'notes-writer'")->fetchColumn();

$port = 9200 + random_int(0, 80);
$cmd = 'PP_CONFIG=' . escapeshellarg($config) . ' ' . escapeshellarg(PHP_BINARY)
     . ' -S 127.0.0.1:' . $port . ' router.php >' . escapeshellarg("$work/server.log") . ' 2>&1 & echo $!';
$serverPid = (int) trim((string) shell_exec('cd ' . escapeshellarg($root) . ' && ' . $cmd));
usleep(700000);
register_shutdown_function(function () use ($serverPid, $fx) {
    if ($serverPid) {
        @posix_kill($serverPid, 15);
    }
    pp_fixture_destroy($fx);
});

$codes = [];
/** One request: [status, decoded body, raw body]. $body: array → JSON, string → sent as is. */
function api(int $port, string $method, string $path, ?string $token, $body = null, string $host = 'paper.test'): array
{
    global $codes;
    $ch = curl_init('http://127.0.0.1:' . $port . $path);
    $headers = ['Host: ' . $host];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CUSTOMREQUEST => $method]);
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $codes[] = $code;
    return [$code, json_decode($raw, true), $raw];
}
function fresh(): PDO
{
    global $config, $pdo;
    $cfg = require $config;
    if (($cfg['db']['driver'] ?? '') !== 'sqlite') {
        return $pdo;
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
$notes = fn (): int => scalar('SELECT COUNT(*) FROM whiteboard_notes');
$audits = fn (): int => scalar('SELECT COUNT(*) FROM audit_log');
$row = fn (int $id): array|false => one('SELECT * FROM whiteboard_notes WHERE id = ?', [$id]);
$keys = ['id', 'body', 'source_url', 'note_type', 'status', 'origin', 'posted_by', 'follow_up_date', 'editable', 'created_at', 'updated_at'];

/* ---- 1. Methods: checked before the token, and no DELETE ---------------------- */
[$code, $j] = api($port, 'PUT', '/api/ingest/notes', null);
ok($code === 405 && $j === ['ok' => false, 'error' => 'GET to read the board, POST to pin one note'], "PUT /api/ingest/notes is 405 (got $code)");
[$code, $j] = api($port, 'DELETE', '/api/ingest/notes/' . $staffId, $writer);
ok($code === 405 && $j === ['ok' => false, 'error' => 'PATCH one of your own notes, at /api/ingest/notes/{id}; agents cannot delete notes']
   && $row($staffId) !== false, "DELETE is 405 even with a writing key, and the note stays (got $code)");
[$code] = api($port, 'DELETE', '/api/ingest/notes', $writer);
ok($code === 405, "DELETE on the board is 405 too (got $code)");

/* ---- 2. No agent: 401, identically ------------------------------------------- */
$neverIssued = 'hermes_' . bin2hex(random_bytes(28));
foreach (['GET /api/ingest/notes' => ['GET', '/api/ingest/notes', null],
          'POST /api/ingest/notes' => ['POST', '/api/ingest/notes', ['body' => 'Should never land']],
          'PATCH /api/ingest/notes/{id}' => ['PATCH', '/api/ingest/notes/' . $staffId, ['status' => 'debunked']]] as $label => [$m, $p, $b]) {
    [$code, $j] = api($port, $m, $p, null, $b);
    ok($code === 401 && $j === ['ok' => false, 'error' => 'missing bearer token'], "$label without a key: 401 (got $code)");
    [$c1, , $r1] = api($port, $m, $p, $neverIssued, $b);
    [$c2, , $r2] = api($port, $m, $p, $revoked, $b);
    ok($c1 === 401 && $c2 === 401 && $r1 === $r2, "$label: a revoked key answers exactly as one never issued ($c1, $c2)");
}
ok(scalar("SELECT COUNT(*) FROM whiteboard_notes WHERE body = 'Should never land'") === 0 && (string) $row($staffId)['status'] === 'checking',
   'the 401s pinned and changed nothing');

/* ---- 3. Grants ---------------------------------------------------------------- */
$noPermission = ['ok' => false, 'error' => 'this token has no notes permission',
    'reason' => 'the whiteboard lane is granted per key (notes_scope read|write); without it this surface answers nothing'];
foreach ([['GET', '/api/ingest/notes', null], ['POST', '/api/ingest/notes', ['body' => 'No grant, no note']],
          ['PATCH', '/api/ingest/notes/' . $staffId, ['status' => 'debunked']]] as [$m, $p, $b]) {
    [$code, $j, $raw] = api($port, $m, $p, $noGrant, $b);
    ok($code === 403 && $j === $noPermission && !str_contains($raw, 'Council clerk'),
       "$m by a key with every other grant but this one: 403, nothing shown (got $code)");
}
[$code, $j] = api($port, 'GET', '/api/ingest/notes', $readOnly);
ok($code === 200 && ($j['ok'] ?? false) === true && count($j['notes'] ?? []) === 2, "a read grant lists the board (got $code)");
$readOnlyRefusal = ['ok' => false, 'error' => 'this token may read the board but not write to it', 'reason' => 'pinning and editing notes needs notes_scope write'];
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $readOnly, ['body' => 'A reader key tries to pin']);
ok($code === 403 && $j === $readOnlyRefusal, "a read grant cannot pin (got $code)");
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $staffId, $readOnly, ['status' => 'debunked']);
ok($code === 403 && $j === $readOnlyRefusal, "a read grant cannot edit (got $code)");

/* ---- 4. One paper per request -------------------------------------------------- */
$outOfScope = ['ok' => false, 'error' => 'out of scope'];
[$code, $j] = api($port, 'GET', '/api/ingest/notes', $elsewhere);
ok($code === 403 && $j === $outOfScope, "another paper's key cannot read this board (got $code)");
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $elsewhere, ['body' => 'Across the fence']);
ok($code === 403 && $j === $outOfScope, "…nor pin to it (got $code)");
[$code, $j] = api($port, 'GET', '/api/ingest/notes?site=other-paper', $writer);
ok($code === 403 && $j === $outOfScope, "a site that is not this hostname's paper is out of scope, even for a key scoped to both (got $code)");
[$code, $j] = api($port, 'GET', '/api/ingest/notes', $writer, null, 'nowhere.test');
ok($code === 403 && $j === $outOfScope, "an unknown hostname is out of scope (got $code)");
[$code, $j] = api($port, 'GET', '/api/ingest/notes', $elsewhere, null, 'other.test');
ok($code === 200 && array_column($j['notes'] ?? [], 'id') === [$otherId] && ($j['site'] ?? '') === 'other-paper',
   "on its own hostname the other paper's key reads its own board, one note (got $code)");

/* ---- 5. The list, and what it never shows -------------------------------------- */
[$code, $j, $raw] = api($port, 'GET', '/api/ingest/notes?site=prairiedispatch', $writer);
$list = $j['notes'] ?? [];
ok($code === 200 && array_keys($j) === ['ok', 'site', 'notes'] && $j['site'] === 'prairiedispatch'
   && array_column($list, 'id') === [$tipId, $staffId], "this paper's board, newest first, and no other paper's note (got $code " . json_encode(array_column($list, 'id')) . ')');
ok($list && array_keys($list[0]) === $keys, 'each note carries exactly the documented fields: ' . json_encode($list ? array_keys($list[0]) : []));
$tip = $list[0] ?? [];
ok(($tip['origin'] ?? '') === 'reader' && $tip['posted_by'] === null && $tip['editable'] === false && $tip['source_url'] === 'https://example.test/arena',
   'a reader tip: origin reader, no name, not editable');
ok(!str_contains($raw, 'Tess Tipster') && !str_contains($raw, 'tess@example.test') && !str_contains($raw, 'Ed Editor') && !str_contains($raw, 'contact'),
   "the tipster's name and contact, and the editor's name, appear nowhere in the answer");
ok(($list[1]['origin'] ?? '') === 'staff' && $list[1]['posted_by'] === null, 'a staff note: origin staff, no name');

/* ---- 6. A pin ------------------------------------------------------------------- */
$auditsBefore = $audits();
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => "  Transit board meets Monday on the bus contract  \r\n"]);
$pinId = (int) ($j['id'] ?? 0);
$n = $j['note'] ?? [];
ok($code === 201 && $pinId > 0 && array_keys($j) === ['ok', 'id', 'note'] && array_keys($n) === $keys
   && $n['body'] === 'Transit board meets Monday on the bus contract' && $n['note_type'] === 'lead' && $n['status'] === 'unverified'
   && $n['origin'] === 'agent' && $n['posted_by'] === 'notes-writer' && $n['editable'] === true && $n['follow_up_date'] === null && $n['source_url'] === '',
   "a pin: 201, trimmed text, lead and unverified by default, signed with the key's name (got $code " . json_encode($j) . ')');
$r = $row($pinId);
ok($r && (int) $r['site_id'] === $A && $r['origin'] === 'agent' && (int) $r['agent_id'] === $writerId && $r['contact'] === '' && $r['user_id'] === null,
   'the row: this paper, origin agent, the key\'s id, no contact, no user');
$a = one("SELECT site_id, user_name, target, detail FROM audit_log WHERE action = 'ingest-note' ORDER BY id DESC");
ok($audits() === $auditsBefore + 1 && $a && (int) $a['site_id'] === $A && $a['user_name'] === 'hermes:notes-writer'
   && $a['target'] === 'note:' . $pinId && $a['detail'] === 'lead, unverified', 'one audit row: the paper, the key, the note, never its words (got ' . json_encode($a) . ')');
ok(one("SELECT last_used_at FROM ingest_agents WHERE name = 'notes-writer'")['last_used_at'] !== null, 'the pin marks the key used');
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'Rumour: the mill is up for sale', 'source_url' => 'https://example.test/mill',
    'note_type' => 'rumour', 'status' => 'checking', 'follow_up_date' => '2026-12-03', 'site' => 'prairiedispatch']);
$millId = (int) ($j['id'] ?? 0);
ok($code === 201 && ($j['note']['note_type'] ?? '') === 'rumour' && ($j['note']['status'] ?? '') === 'checking'
   && ($j['note']['follow_up_date'] ?? '') === '2026-12-03' && ($j['note']['source_url'] ?? '') === 'https://example.test/mill',
   "every field, follow-up date included (got $code " . json_encode($j) . ')');

/* ---- 7. Bad pins: 422, nothing pinned -------------------------------------------- */
$before = $notes();
foreach ([
    'no body'               => [['source_url' => 'https://example.test/x'], 'body is required: the note\'s text'],
    'a blank body'          => [['body' => "   \n "], 'body is required: the note\'s text'],
    'a body that is a number' => [['body' => 42], 'body is required: the note\'s text'],
    'a body over 4000'      => [['body' => str_repeat('x', 4001)], 'body holds at most 4000 characters'],
    'an ftp link'           => [['body' => 'x1', 'source_url' => 'ftp://example.test/f'], 'source_url must be an absolute http:// or https:// address of at most 1000 characters'],
    'a relative link'       => [['body' => 'x2', 'source_url' => 'example.test/page'], 'source_url must be an absolute http:// or https:// address of at most 1000 characters'],
    'a script link'         => [['body' => 'x3', 'source_url' => 'javascript:alert(1)'], 'source_url must be an absolute http:// or https:// address of at most 1000 characters'],
    'an unknown type'       => [['body' => 'x4', 'note_type' => 'gossip'], 'note_type must be one of: tip, lead, rumour, fact'],
    'an unknown status'     => [['body' => 'x5', 'status' => 'maybe'], 'status must be one of: unverified, checking, confirmed, debunked'],
    'an impossible date'    => [['body' => 'x6', 'follow_up_date' => '2026-02-30'], 'follow_up_date must be a date, YYYY-MM-DD, or null'],
    'a date the other way'  => [['body' => 'x7', 'follow_up_date' => '30/11/2026'], 'follow_up_date must be a date, YYYY-MM-DD, or null'],
    'an unknown field'      => [['body' => 'x8', 'priority' => 'high'], 'unknown field \'priority\': a note takes body, source_url, note_type, status, follow_up_date'],
    'a site that is a number' => [['body' => 'x9', 'site' => 7], 'site must be a paper\'s slug'],
    'a JSON list'           => ['[1, 2]', 'send one JSON object'],
    'not JSON'              => ['body=hello', 'send one JSON object'],
] as $label => [$payload, $error]) {
    [$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer, $payload);
    ok($code === 422 && $j === ['ok' => false, 'error' => $error], "$label: 422 \"$error\" (got $code " . json_encode($j) . ')');
}
ok($notes() === $before, 'no bad pin landed');

/* ---- 8. The duplicate guard ------------------------------------------------------ */
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer2, ['body' => 'Another take on the mill', 'source_url' => 'https://example.test/mill']);
ok($code === 409 && $j === ['ok' => false, 'error' => 'a note with that source_url is already on this board', 'id' => $millId, 'matched' => 'source_url'],
   "the same link from another key: 409 with the live note's id (got $code " . json_encode($j) . ')');
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'Arena roof again', 'source_url' => 'https://example.test/arena']);
ok($code === 409 && ($j['id'] ?? 0) === $tipId && ($j['matched'] ?? '') === 'source_url', "a reader's tip with that link counts too (got $code)");
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'Council clerk says the vote moves to Thursday']);
ok($code === 409 && $j === ['ok' => false, 'error' => 'a note with that text is already on this board', 'id' => $staffId, 'matched' => 'body'],
   "the same words as a staff note: 409, matched on the text (got $code " . json_encode($j) . ')');
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'Rumour: the mill is up for sale', 'source_url' => 'https://example.test/other']);
ok($code === 409 && ($j['id'] ?? 0) === $millId && ($j['matched'] ?? '') === 'body', "the same words under a new link: 409 on the text (got $code)");
[$code] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'Mill sale, the other paper\'s angle', 'source_url' => 'https://example.test/mill'], 'other.test');
ok($code === 201, "the other paper's board is its own: the same link pins there (got $code)");
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $millId, $writer, ['status' => 'debunked']);
ok($code === 200 && ($j['updated'] ?? null) === ['status'], "the agent debunks its own note (got $code)");
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer2, ['body' => 'Mill sale confirmed by the owner', 'source_url' => 'https://example.test/mill']);
$mill2 = (int) ($j['id'] ?? 0);
ok($code === 201 && $mill2 > 0, "a debunked note does not block the link coming back (got $code)");
ok(scalar("SELECT COUNT(*) FROM whiteboard_notes WHERE site_id = ? AND source_url = 'https://example.test/mill' AND status <> 'debunked'", [$A]) === 1,
   'one live note per link on this paper');

/* ---- 9. Edits: own notes only, three fields only ------------------------------------- */
$auditsBefore = $audits();
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $pinId, $writer, ['status' => 'checking']);
ok($code === 200 && array_keys($j) === ['ok', 'id', 'updated', 'note'] && $j['updated'] === ['status'] && ($j['note']['status'] ?? '') === 'checking',
   "the key moves its own note's status (got $code " . json_encode($j) . ')');
$a = one("SELECT user_name, target, detail FROM audit_log WHERE action = 'ingest-note-edit' ORDER BY id DESC");
ok($a && $a['target'] === 'note:' . $pinId && $a['detail'] === 'status (unverified → checking)' && $a['user_name'] === 'hermes:notes-writer',
   'the edit is audited with the fields and the move (got ' . json_encode($a) . ')');
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $pinId . '/', $writer, ['body' => 'Transit board meets Monday: bus contract is item 4', 'follow_up_date' => '2026-12-07']);
ok($code === 200 && ($j['updated'] ?? null) === ['body', 'follow_up_date'] && ($j['note']['follow_up_date'] ?? '') === '2026-12-07',
   "text and follow-up date, trailing slash allowed (got $code " . json_encode($j) . ')');
$auditsMid = $audits();
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $pinId, $writer, ['status' => 'checking', 'follow_up_date' => '2026-12-07']);
ok($code === 200 && ($j['updated'] ?? null) === [] && $audits() === $auditsMid, "an edit that changes nothing: 200, updated [], nothing written (got $code)");
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $pinId, $writer, ['follow_up_date' => null]);
ok($code === 200 && ($j['updated'] ?? null) === ['follow_up_date'] && array_key_exists('follow_up_date', $j['note'] ?? [])
   && $j['note']['follow_up_date'] === null && $row($pinId)['follow_up_date'] === null,
   "null clears the follow-up date (got $code)");

$notYours = ['ok' => false, 'error' => 'this note is not yours to edit',
    'reason' => 'an agent edits only the notes it pinned; the newsroom\'s notes and readers\' tips stay theirs'];
$staffBefore = $row($staffId);
$tipBefore = $row($tipId);
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $staffId, $writer, ['status' => 'debunked']);
ok($code === 403 && $j === $notYours && $row($staffId) == $staffBefore, "a staff note: 403, untouched (got $code)");
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $tipId, $writer, ['body' => 'Overwritten by an agent', 'status' => 'confirmed']);
ok($code === 403 && $j === $notYours && $row($tipId) == $tipBefore && $row($tipId)['contact'] === 'tess@example.test', "a reader's tip: 403, untouched, contact intact (got $code)");
[$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $mill2, $writer, ['status' => 'confirmed']);
ok($code === 403 && $j === $notYours && $row($mill2)['status'] === 'unverified', "another key's note: 403, untouched (got $code)");
foreach ([
    'the type'        => [['note_type' => 'fact'], '\'note_type\' cannot be changed here: an agent edits only body, status, follow_up_date'],
    'the link'        => [['source_url' => 'https://example.test/new'], '\'source_url\' cannot be changed here: an agent edits only body, status, follow_up_date'],
    'nothing'         => [[], 'send at least one of body, status, follow_up_date'],
    'a bad status'    => [['status' => 'verified'], 'status must be one of: unverified, checking, confirmed, debunked'],
    'an empty body'   => [['body' => ''], 'body is required: the note\'s text'],
] as $label => [$payload, $error]) {
    [$code, $j] = api($port, 'PATCH', '/api/ingest/notes/' . $pinId, $writer, $payload === [] ? '{}' : $payload);
    ok($code === 422 && $j === ['ok' => false, 'error' => $error], "an edit of $label: 422 \"$error\" (got $code " . json_encode($j) . ')');
}
$gone = ['ok' => false, 'error' => 'no note with that id on this paper'];
foreach (['/api/ingest/notes/999999' => 'paper.test', '/api/ingest/notes/' . $otherId => 'paper.test', '/api/ingest/notes/abc' => 'paper.test',
          '/api/ingest/notes/' . $pinId => 'other.test'] as $path => $host) {
    [$code, $j] = api($port, 'PATCH', $path, $writer, ['status' => 'confirmed'], $host);
    ok($code === 404 && $j === $gone, "$path on $host: 404 (got $code)");
}
ok($row($otherId)['status'] === 'unverified', "the other paper's note was never reached");

/* ---- 10. Filters ------------------------------------------------------------------ */
$ids = fn (string $query): array => array_column(api($GLOBALS['port'], 'GET', '/api/ingest/notes' . $query, $GLOBALS['writer'])[1]['notes'] ?? [], 'id');
ok($ids('?status=checking') === [$pinId, $staffId], 'status filters: ' . json_encode($ids('?status=checking')));
ok($ids('?note_type=tip') === [$tipId], 'note_type filters');
ok($ids('?q=ARENA') === [$tipId] && $ids('?q=example.test%2Farena') === [$tipId], 'q searches the text and the link, in any case');
ok($ids('?q=100%25') === [] && $ids('?q=_') === [], 'q matches % and _ as written, not as wildcards');
[, $j] = api($port, 'GET', '/api/ingest/notes?limit=2', $writer);
[, $j2] = api($port, 'GET', '/api/ingest/notes?limit=2&cursor=' . urlencode((string) ($j['next'] ?? '')), $writer);
$all = $ids('?limit=200');
ok(count($j['notes'] ?? []) === 2 && isset($j['next']) && array_merge(array_column($j['notes'], 'id'), array_column($j2['notes'] ?? [], 'id')) === array_slice($all, 0, 4),
   'limit and the next cursor page through the board');
ok($ids('?since=' . urlencode(date('Y-m-d H:i:s', time() + 3600))) === [] && in_array($pinId, $ids('?since=' . urlencode(date('Y-m-d H:i:s', time() - 600))), true)
   && !in_array($staffId, $ids('?since=' . urlencode(date('Y-m-d H:i:s', time() - 600))), true), 'since keeps notes changed since then');
foreach (['?status=maybe', '?note_type=gossip', '?limit=0', '?limit=201', '?limit=ten', '?cursor=next', '?since=not-a-date', '?q=' . str_repeat('x', 201)] as $bad) {
    [$code, $j] = api($port, 'GET', '/api/ingest/notes' . $bad, $writer);
    ok($code === 422 && ($j['ok'] ?? true) === false, "$bad: 422 (got $code)");
}

/* ---- 11. The switches --------------------------------------------------------------- */
$off = ['ok' => false, 'error' => 'agent notes are switched off on this paper',
    'reason' => 'its administrators, or the network\'s, turned the whiteboard lane off in Settings'];
set_setting('agent_notes_enabled', '0', $A);
$before = $notes();
foreach ([['GET', '/api/ingest/notes', null], ['POST', '/api/ingest/notes', ['body' => 'While switched off']], ['PATCH', '/api/ingest/notes/' . $pinId, ['status' => 'confirmed']]] as [$m, $p, $b]) {
    [$code, $j] = api($port, $m, $p, $writer, $b);
    ok($code === 403 && $j === $off, "$m with the paper's switch off: 403 (got $code)");
}
[$code] = api($port, 'GET', '/api/ingest/notes', $writer, null, 'other.test');
ok($code === 200 && $notes() === $before && $row($pinId)['status'] === 'checking', "the other paper's lane stays open, and nothing was written here (got $code)");
set_setting('agent_notes_enabled', '1', $A);
set_setting('agent_notes_enabled', '0', 0);
[$code, $j] = api($port, 'GET', '/api/ingest/notes', $writer, null, 'other.test');
ok($code === 403 && $j === $off, "the network's switch closes every paper (got $code)");
set_setting('agent_notes_enabled', '1', 0);
[$code] = api($port, 'GET', '/api/ingest/notes', $writer);
ok($code === 200, "switched back on (got $code)");

/* ---- 12. The hourly limit: 120 writes per key on each paper -------------------------- */
ok(pp_ingest_hourly_limit('note') === 120, 'the default is 120');
$writes = scalar("SELECT COUNT(*) FROM audit_log WHERE user_name = 'hermes:notes-writer' AND site_id = ? AND action IN ('ingest-note', 'ingest-note-edit')", [$A]);
$maint = pp_db_connect();
$fill = $maint->prepare("INSERT INTO audit_log (site_id, user_id, user_name, action, target, detail, ip, created_at) VALUES (?, 0, 'hermes:notes-writer', 'ingest-note', ?, 'fixture', '', ?)");
for ($i = $writes; $i < 119; $i++) {
    $fill->execute([$A, 'note:fixture-' . $i, now()]);
}
$fill = null;
$maint = null;
[$code] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'The hundred and twentieth write of the hour']);
ok($code === 201, "the 120th write of the hour lands (got $code)");
[$code, $j] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'One write too many']);
ok($code === 429 && $j === ['ok' => false, 'error' => 'rate limit: at most 120 note writes per hour for this token on this paper'], "the 121st is refused (got $code)");
[$code] = api($port, 'PATCH', '/api/ingest/notes/' . $pinId, $writer, ['status' => 'confirmed']);
ok($code === 429 && $row($pinId)['status'] === 'checking', "edits count against the same limit (got $code)");
[$code] = api($port, 'PATCH', '/api/ingest/notes/' . $pinId, $writer, ['status' => 'checking']);
ok($code === 200, "an edit that changes nothing is still answered: it writes nothing (got $code)");
[$code] = api($port, 'POST', '/api/ingest/notes', $writer, ['body' => 'Same key, the other paper'], 'other.test');
ok($code === 201, "the limit is per paper: the same key still pins on the other one (got $code)");
[$code] = api($port, 'POST', '/api/ingest/notes', $writer2, ['body' => 'Another key on this paper']);
ok($code === 201, "…and per key: another key still pins here (got $code)");

/* ---- 13. Identical pins sent at once pin one note ------------------------------------ */
// A server with several workers, so the requests really overlap, and a key
// with no writes yet this hour.
$racer = $mint('notes-racer', 'prairiedispatch', 'write');
$racePort = $port + 100;
$cmd = 'PHP_CLI_SERVER_WORKERS=6 PP_CONFIG=' . escapeshellarg($config) . ' ' . escapeshellarg(PHP_BINARY)
     . ' -S 127.0.0.1:' . $racePort . ' router.php >' . escapeshellarg("$work/race-server.log") . ' 2>&1 & echo $!';
$racePid = (int) trim((string) shell_exec('cd ' . escapeshellarg($root) . ' && ' . $cmd));
register_shutdown_function(function () use ($racePid) {
    if ($racePid) {
        shell_exec('pkill -TERM -P ' . $racePid . ' 2>/dev/null');
        @posix_kill($racePid, 15);
    }
});
usleep(900000);
$raceBody = json_encode(['body' => 'Six desks heard the same rumour at once', 'source_url' => 'https://example.test/race']);
$mh = curl_multi_init();
$handles = [];
for ($i = 0; $i < 6; $i++) {
    $ch = curl_init('http://127.0.0.1:' . $racePort . '/api/ingest/notes');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $raceBody,
        CURLOPT_HTTPHEADER => ['Host: paper.test', 'Authorization: Bearer ' . $racer, 'Content-Type: application/json']]);
    curl_multi_add_handle($mh, $ch);
    $handles[] = $ch;
}
do {
    $status = curl_multi_exec($mh, $running);
    if ($running) {
        curl_multi_select($mh, 1.0);
    }
} while ($running && $status === CURLM_OK);
$race = [];
foreach ($handles as $ch) {
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $codes[] = $code;
    $race[] = [$code, json_decode((string) curl_multi_getcontent($ch), true)];
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
}
curl_multi_close($mh);
$won = array_values(array_filter($race, static fn (array $r): bool => $r[0] === 201));
$lost = array_values(array_filter($race, static fn (array $r): bool => $r[0] === 409));
$wonId = (int) ($won[0][1]['id'] ?? 0);
ok(count($won) === 1 && count($lost) === 5, 'six identical pins at once: one 201 and five 409 (got ' . implode(',', array_column($race, 0)) . ')');
ok($wonId > 0 && array_unique(array_map(static fn (array $r): int => (int) ($r[1]['id'] ?? 0), $lost)) === [$wonId],
   'every 409 names the one note that landed');
ok(scalar("SELECT COUNT(*) FROM whiteboard_notes WHERE site_id = ? AND source_url = 'https://example.test/race'", [$A]) === 1,
   'one row on the board');

/* ---- 14. Reads write nothing, and nothing answered 5xx ----------------------------- */
$auditsBefore = $audits();
api($port, 'GET', '/api/ingest/notes', $readOnly);
api($port, 'GET', '/api/ingest/notes?q=arena', $readOnly);
ok($audits() === $auditsBefore && one("SELECT last_used_at FROM ingest_agents WHERE name = 'notes-reader'")['last_used_at'] === null,
   'listing the board wrote no audit row and did not mark the key used');
ok(max($codes) < 500, 'no call answered 5xx (max status ' . max($codes) . ')');

if ($fails === 0) {
    echo "ingest-notes: all checks pass\n";
    exit(0);
}
exit(1);
