<?php
/**
 * GET  /api/ingest/notes — read this paper's whiteboard.
 * POST /api/ingest/notes — pin one note to it.
 *
 * Owner-ordered (30 Nov 2026): the newsroom's agent reads the board and
 * pins leads, rumours, facts and tips of its own. The rules live in
 * app/ingest-notes.php: the notes grant on the key (read lists, write pins
 * too), one paper per request (the one this hostname serves), a switch on
 * the paper and on the network, and no tipster's name or contact ever in an
 * answer. Editing a pinned note is PATCH /api/ingest/notes/{id}
 * (ingest-note.php). Nothing here deletes.
 *
 * Request:  Authorization: Bearer <token>
 *   List:   GET /api/ingest/notes[?site=<slug>][&status=<status>]
 *               [&note_type=<type>][&q=<text>][&since=<YYYY-MM-DD HH:MM:SS>]
 *               [&limit=1..200][&cursor=<next>]
 *   Pin:    POST /api/ingest/notes  {body, source_url?, note_type?, status?,
 *                                    follow_up_date?, site?}
 * Response: 200 {ok, site, notes: [note…], next?}
 *           201 {ok, id, note}
 *           409 {ok: false, error, id, matched}  a live note already has that
 *               source_url or that text; nothing was pinned
 *           401/403/405/422/429 {ok: false, error, …}
 *   note: {id, body, source_url, note_type, status, origin, posted_by,
 *          follow_up_date, editable, created_at, updated_at}
 *
 * The list WRITES NOTHING, not an audit row, not last_used_at. A pin writes
 * the note, one audit row naming the key, and last_used_at.
 */
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/ingest.php';
require __DIR__ . '/app/ingest-notes.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? '');
if ($method !== 'GET' && $method !== 'POST') {
    pp_ingest_respond(405, ['ok' => false, 'error' => 'GET to read the board, POST to pin one note']);
}

/* --- Authentication: token -> agent, fail closed (app/ingest.php) --------- */
$agent = pp_ingest_authenticate();

/* --- Capability: after authentication, before any read ------------------- */
pp_ingest_notes_require($agent, $method === 'POST' ? 'write' : 'read');

/* --- The list ---------------------------------------------------------------- */
if ($method === 'GET') {
    $q = static fn (string $k): string => is_string($_GET[$k] ?? null) ? trim((string) $_GET[$k]) : '';
    [$siteId, $siteSlug] = pp_ingest_notes_paper($agent, $q('site'));

    $sql = 'SELECT * FROM whiteboard_notes WHERE site_id = ?';
    $args = [$siteId];
    if (($status = $q('status')) !== '' && $status !== 'all') {
        if (!isset(PP_WB_STATUSES[$status])) {
            pp_ingest_respond(422, ['ok' => false, 'error' => 'status must be one of: ' . implode(', ', array_keys(PP_WB_STATUSES)) . ', or all']);
        }
        $sql .= ' AND status = ?';
        $args[] = $status;
    }
    if (($type = $q('note_type')) !== '' && $type !== 'all') {
        if (!isset(PP_WB_TYPES[$type])) {
            pp_ingest_respond(422, ['ok' => false, 'error' => 'note_type must be one of: ' . implode(', ', array_keys(PP_WB_TYPES)) . ', or all']);
        }
        $sql .= ' AND note_type = ?';
        $args[] = $type;
    }
    if (($text = $q('q')) !== '') {
        if (mb_strlen($text) > 200) {
            pp_ingest_respond(422, ['ok' => false, 'error' => 'q holds at most 200 characters']);
        }
        // Matched as written: % and _ are ordinary characters here.
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text) . '%';
        $op = pp_like();
        $sql .= " AND (body $op ? ESCAPE '!' OR source_url $op ? ESCAPE '!')";
        $args[] = $like;
        $args[] = $like;
    }
    if (($since = $q('since')) !== '') {
        $ts = strtotime($since);
        if ($ts === false) {
            pp_ingest_respond(422, ['ok' => false, 'error' => 'since must be a date or a date-time, e.g. 2026-11-30 09:00:00']);
        }
        $sql .= ' AND updated_at >= ?';
        $args[] = date('Y-m-d H:i:s', $ts);
    }
    if (($cursor = $q('cursor')) !== '') {
        if (preg_match('/^c_(\d{1,12})$/', $cursor, $cm) !== 1) {
            pp_ingest_respond(422, ['ok' => false, 'error' => 'cursor must be the `next` value from a previous page']);
        }
        $sql .= ' AND id < ?';
        $args[] = (int) $cm[1];
    }
    $limit = $q('limit') !== '' ? (preg_match('/^\d{1,4}$/', $q('limit')) === 1 ? (int) $q('limit') : 0) : 50;
    if ($limit < 1 || $limit > 200) {
        pp_ingest_respond(422, ['ok' => false, 'error' => 'limit must be 1 to 200']);
    }
    $stmt = db()->prepare($sql . ' ORDER BY id DESC LIMIT ' . ($limit + 1));
    $stmt->execute($args);
    $rows = $stmt->fetchAll();
    $stmt->closeCursor();

    $more = count($rows) > $limit;
    $rows = array_slice($rows, 0, $limit);
    $out = ['ok' => true, 'site' => $siteSlug, 'notes' => array_map(static fn (array $n): array => pp_ingest_notes_out($n, $agent), $rows)];
    if ($more && $rows) {
        $out['next'] = 'c_' . (int) end($rows)['id'];
    }
    pp_ingest_respond(200, $out);
}

/* --- A pin ------------------------------------------------------------------- */
$in = pp_ingest_notes_json();
[$siteId] = pp_ingest_notes_paper($agent, pp_ingest_notes_site_field($in));
unset($in['site']);
$f = pp_ingest_notes_fields($in, true);
pp_ingest_notes_limit($agent, $siteId);

$pdo = db();
pp_ingest_notes_begin($pdo, $siteId);
try {
    // One live note per source link, and per text: a debunked note does not
    // count, so a story can come back after it was knocked down.
    $dup = $pdo->prepare("SELECT id, source_url FROM whiteboard_notes
        WHERE site_id = ? AND status <> 'debunked' AND ((source_url <> '' AND source_url = ?) OR body = ?)
        ORDER BY id LIMIT 1");
    $dup->execute([$siteId, $f['source_url'], $f['body']]);
    $hit = $dup->fetch();
    $dup->closeCursor();
    if ($hit) {
        pp_ingest_notes_rollback($pdo);
        $byUrl = (string) $f['source_url'] !== '' && (string) $hit['source_url'] === (string) $f['source_url'];
        pp_ingest_respond(409, [
            'ok' => false,
            'error' => $byUrl ? 'a note with that source_url is already on this board' : 'a note with that text is already on this board',
            'id' => (int) $hit['id'],
            'matched' => $byUrl ? 'source_url' : 'body',
        ]);
    }
    $now = now();
    $pdo->prepare('INSERT INTO whiteboard_notes (site_id, body, source_url, note_type, status, origin, posted_by, contact, user_id, agent_id, follow_up_date, created_at, updated_at)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$siteId, $f['body'], $f['source_url'], $f['note_type'], $f['status'], 'agent',
                   mb_substr($agent['name'], 0, 120), '', null, $agent['id'], $f['follow_up_date'], $now, $now]);
    $id = pp_last_id('whiteboard_notes');
    pp_ingest_notes_commit($pdo);
} catch (Throwable $e) {
    pp_ingest_notes_rollback($pdo);
    throw $e;
}

pp_ingest_audit($siteId, $agent['name'], 'ingest-note', 'note:' . $id,
    $f['note_type'] . ', ' . $f['status'] . ($f['follow_up_date'] !== null ? ', follow up ' . $f['follow_up_date'] : ''));
db()->prepare('UPDATE ingest_agents SET last_used_at = ? WHERE id = ?')->execute([now(), (int) $agent['id']]);

$note = pp_ingest_notes_load($siteId, $id);
pp_ingest_respond(201, ['ok' => true, 'id' => $id, 'note' => $note !== null ? pp_ingest_notes_out($note, $agent) : null]);
