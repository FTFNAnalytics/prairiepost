<?php
/**
 * PATCH /api/ingest/notes/{id} — change a note this key pinned.
 *
 * Owner-ordered (30 Nov 2026): the agent keeps its own notes current. It
 * may change their text, status and follow-up date, and only on notes it
 * pinned (origin 'agent', pinned by this key). The newsroom's notes and
 * readers' tips answer 403 and stay as they are; a note on another paper,
 * or no note at all, answers 404. There is no DELETE: removing a note
 * stays with the newsroom. The grant, the paper and the switch are checked
 * as on GET/POST /api/ingest/notes (app/ingest-notes.php).
 *
 * Request:  Authorization: Bearer <token>
 *           PATCH /api/ingest/notes/{id}  {body?, status?, follow_up_date?, site?}
 *           (at least one of the three; follow_up_date null clears it)
 * Response: 200 {ok, id, updated: [fields that changed], note}
 *           — an edit that changes nothing answers 200 with updated: [] and
 *           writes nothing, so a retried edit is safe.
 *           401/403/404/405/422/429 {ok: false, error, …}
 *
 * A change writes the note, one audit row naming the key and the fields
 * (never the text), and last_used_at.
 */
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/ingest.php';
require __DIR__ . '/app/ingest-notes.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PATCH') {
    pp_ingest_respond(405, ['ok' => false, 'error' => 'PATCH one of your own notes, at /api/ingest/notes/{id}; agents cannot delete notes']);
}

/* --- Authentication: token -> agent, fail closed (app/ingest.php) --------- */
$agent = pp_ingest_authenticate();

// The note's id is the last segment of the path the client asked for — read
// from the original request line, so no query string can stand in for it,
// whichever server rewrote the route here.
$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
if (preg_match('#^/api/ingest/notes/([^/]+)/?$#', $path, $m) !== 1) {
    pp_ingest_respond(404, ['ok' => false, 'error' => 'edit a note at PATCH /api/ingest/notes/{id}']);
}

/* --- Capability: after authentication, before any read ------------------- */
pp_ingest_notes_require($agent, 'write');

if (preg_match('/^[1-9][0-9]{0,9}$/', $m[1]) !== 1) {
    pp_ingest_respond(404, ['ok' => false, 'error' => 'no note with that id on this paper']);
}
$id = (int) $m[1];

$in = pp_ingest_notes_json();
[$siteId] = pp_ingest_notes_paper($agent, pp_ingest_notes_site_field($in));
unset($in['site']);
$f = pp_ingest_notes_fields($in, false);

$note = pp_ingest_notes_load($siteId, $id);
if ($note === null) {
    pp_ingest_respond(404, ['ok' => false, 'error' => 'no note with that id on this paper']);
}
if ((string) $note['origin'] !== 'agent' || (int) ($note['agent_id'] ?? 0) !== (int) $agent['id']) {
    pp_ingest_respond(403, [
        'ok' => false,
        'error' => 'this note is not yours to edit',
        'reason' => 'an agent edits only the notes it pinned; the newsroom\'s notes and readers\' tips stay theirs',
    ]);
}

// Only what actually changes is written; an edit that changes nothing writes nothing.
$current = [
    'body' => (string) $note['body'],
    'status' => (string) $note['status'],
    'follow_up_date' => (string) ($note['follow_up_date'] ?? '') !== '' ? substr((string) $note['follow_up_date'], 0, 10) : null,
];
$changes = array_filter($f, static fn ($v, string $k): bool => $v !== $current[$k], ARRAY_FILTER_USE_BOTH);
if ($changes === []) {
    pp_ingest_respond(200, ['ok' => true, 'id' => $id, 'updated' => [], 'note' => pp_ingest_notes_out($note, $agent)]);
}
pp_ingest_notes_limit($agent, $siteId);

$sets = implode(', ', array_map(static fn (string $k): string => "$k = ?", array_keys($changes)));
$stmt = db()->prepare("UPDATE whiteboard_notes SET $sets, updated_at = ?
    WHERE id = ? AND site_id = ? AND origin = 'agent' AND agent_id = ?");
$stmt->execute([...array_values($changes), now(), $id, $siteId, (int) $agent['id']]);
if ($stmt->rowCount() === 0) {
    // Deleted by the newsroom between the read and the write.
    pp_ingest_respond(404, ['ok' => false, 'error' => 'no note with that id on this paper']);
}

$detail = implode(', ', array_keys($changes));
if (isset($changes['status'])) {
    $detail .= ' (' . $current['status'] . ' → ' . $changes['status'] . ')';
}
pp_ingest_audit($siteId, $agent['name'], 'ingest-note-edit', 'note:' . $id, $detail);
db()->prepare('UPDATE ingest_agents SET last_used_at = ? WHERE id = ?')->execute([now(), (int) $agent['id']]);

$note = pp_ingest_notes_load($siteId, $id);
pp_ingest_respond(200, ['ok' => true, 'id' => $id, 'updated' => array_keys($changes), 'note' => $note !== null ? pp_ingest_notes_out($note, $agent) : null]);
