<?php
/**
 * The whiteboard's agent lane: an ingest key reads its paper's board and
 * pins notes of its own (owner-ordered, 30 Nov 2026).
 *
 *   GET   /api/ingest/notes        ingest-notes.php  list the board
 *   POST  /api/ingest/notes        ingest-notes.php  pin one note
 *   PATCH /api/ingest/notes/{id}   ingest-note.php   change the text, status
 *                                                    or follow-up date of a
 *                                                    note this key pinned
 *
 * There is no DELETE: removing a note stays with the newsroom.
 *
 * Who may: a key holding the notes grant (ingest_agents.notes_scope, set
 * on the hub's API keys page or with tools/make-agent.php): 'read' lists
 * the board, 'write' lists it, pins and edits the key's own notes. A key
 * without the grant is refused before anything is read.
 *
 * Where: one paper per request, the paper THIS hostname serves, and only
 * when the key is scoped to it. An optional `site` must name that same
 * paper. Anything else is the three-word 403 the other ingest reads give.
 * Notes have no desk, so a desk-bound key reaches the whole board.
 *
 * When: while the lane is on. Each paper's administrators can switch it
 * off in Settings, and the hub's can switch it off for the whole network
 * (the agent_notes_enabled setting on the paper, and on site 0). Off
 * answers 403 and touches nothing.
 *
 * What it never shows: a tipster's name or contact. A reader's tip keeps
 * them in posted_by and contact; the API returns posted_by only for notes
 * an agent pinned, and never returns contact. Staff names stay in the
 * newsroom too, as on GET /api/ingest/stories.
 */

/** The fields an agent may send when it pins a note. */
const PP_INGEST_NOTE_FIELDS = ['body', 'source_url', 'note_type', 'status', 'follow_up_date'];

/** The fields an agent may change on a note it pinned. */
const PP_INGEST_NOTE_EDITABLE = ['body', 'status', 'follow_up_date'];

/**
 * Refuse a key without the grant the request needs: 'read' for the list,
 * 'write' for a pin or an edit. Called straight after authentication,
 * before anything is read.
 */
function pp_ingest_notes_require(array $agent, string $need): void
{
    if (($agent['notes'] ?? '') === '') {
        pp_ingest_respond(403, [
            'ok' => false,
            'error' => 'this token has no notes permission',
            'reason' => 'the whiteboard lane is granted per key (notes_scope read|write); without it this surface answers nothing',
        ]);
    }
    if ($need === 'write' && $agent['notes'] !== 'write') {
        pp_ingest_respond(403, [
            'ok' => false,
            'error' => 'this token may read the board but not write to it',
            'reason' => 'pinning and editing notes needs notes_scope write',
        ]);
    }
}

/** Is the lane on for this paper: on for the network, and on for the paper? Both default to on. */
function pp_ingest_notes_enabled(int $siteId): bool
{
    return pp_setting_for_site(0, 'agent_notes_enabled', '1') !== '0'
        && pp_setting_for_site($siteId, 'agent_notes_enabled', '1') !== '0';
}

/**
 * The paper this request writes to or reads: the one this hostname serves,
 * when the key is scoped to it and $siteParam (optional) names it too, and
 * the lane is on there. Returns [site id, slug]; ends the request with 403
 * otherwise.
 *
 * @return array{0: int, 1: string}
 */
function pp_ingest_notes_paper(array $agent, string $siteParam): array
{
    $outOfScope = static fn (): never => pp_ingest_respond(403, ['ok' => false, 'error' => 'out of scope']);
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $stmt = db()->prepare('SELECT site_slug FROM domains WHERE hostname = ?');
    $stmt->execute([$host]);
    $served = (string) ($stmt->fetchColumn() ?: '');
    $stmt->closeCursor();
    if ($served === '' || !in_array($served, $agent['sites'], true)) {
        $outOfScope();
    }
    if ($siteParam !== '' && slugify($siteParam) !== $served) {
        $outOfScope();
    }
    $stmt = db()->prepare('SELECT id FROM sites WHERE slug = ?');
    $stmt->execute([$served]);
    $siteId = (int) ($stmt->fetchColumn() ?: 0);
    $stmt->closeCursor();
    if ($siteId === 0) {
        $outOfScope();
    }
    if (!pp_ingest_notes_enabled($siteId)) {
        pp_ingest_respond(403, [
            'ok' => false,
            'error' => 'agent notes are switched off on this paper',
            'reason' => 'its administrators, or the network\'s, turned the whiteboard lane off in Settings',
        ]);
    }
    return [$siteId, $served];
}

/** The request body as a JSON object, or a 422. */
function pp_ingest_notes_json(): array
{
    $raw = (string) file_get_contents('php://input');
    $in = json_decode($raw, true);
    if (!is_array($in) || ($in !== [] && array_is_list($in))) {
        pp_ingest_respond(422, ['ok' => false, 'error' => 'send one JSON object']);
    }
    return $in;
}

/** The `site` field of a JSON body: '' when absent, a 422 when it is not a string. */
function pp_ingest_notes_site_field(array $in): string
{
    if (!array_key_exists('site', $in)) {
        return '';
    }
    if (!is_string($in['site'])) {
        pp_ingest_respond(422, ['ok' => false, 'error' => 'site must be a paper\'s slug']);
    }
    return $in['site'];
}

/**
 * Check the note fields of a pin or an edit. $in holds only note fields
 * (no `site`). For a pin every field is optional except body; for an edit
 * only the fields sent are checked. Returns the cleaned fields, or ends the
 * request with 422 naming the first problem.
 *
 * @return array<string, string|null>
 */
function pp_ingest_notes_fields(array $in, bool $pin): array
{
    $allowed = $pin ? PP_INGEST_NOTE_FIELDS : PP_INGEST_NOTE_EDITABLE;
    foreach (array_keys($in) as $k) {
        if (!in_array($k, $allowed, true)) {
            pp_ingest_respond(422, ['ok' => false, 'error' => $pin
                ? "unknown field '{$k}': a note takes " . implode(', ', PP_INGEST_NOTE_FIELDS)
                : "'{$k}' cannot be changed here: an agent edits only " . implode(', ', PP_INGEST_NOTE_EDITABLE)]);
        }
    }
    if (!$pin && $in === []) {
        pp_ingest_respond(422, ['ok' => false, 'error' => 'send at least one of ' . implode(', ', PP_INGEST_NOTE_EDITABLE)]);
    }
    $bad = static fn (string $why): never => pp_ingest_respond(422, ['ok' => false, 'error' => $why]);
    $out = [];
    if ($pin || array_key_exists('body', $in)) {
        if (!is_string($in['body'] ?? null)) {
            $bad('body is required: the note\'s text');
        }
        $body = pp_wb_text($in['body']);
        if ($body === '') {
            $bad('body is required: the note\'s text');
        }
        if (mb_strlen($body) > PP_WB_MAX_TEXT) {
            $bad('body holds at most ' . PP_WB_MAX_TEXT . ' characters');
        }
        $out['body'] = $body;
    }
    if ($pin) {
        $raw = $in['source_url'] ?? null;
        $url = $raw === null ? '' : (is_string($raw) ? pp_wb_url($raw) : null);
        if ($url === null) {
            $bad('source_url must be an absolute http:// or https:// address of at most 1000 characters');
        }
        $out['source_url'] = $url;
        $type = $in['note_type'] ?? 'lead';
        if (!is_string($type) || !isset(PP_WB_TYPES[$type])) {
            $bad('note_type must be one of: ' . implode(', ', array_keys(PP_WB_TYPES)));
        }
        $out['note_type'] = $type;
    }
    if ($pin || array_key_exists('status', $in)) {
        $status = $in['status'] ?? 'unverified';
        if (!is_string($status) || !isset(PP_WB_STATUSES[$status])) {
            $bad('status must be one of: ' . implode(', ', array_keys(PP_WB_STATUSES)));
        }
        $out['status'] = $status;
    }
    if ($pin || array_key_exists('follow_up_date', $in)) {
        $raw = $in['follow_up_date'] ?? null;
        $date = $raw === null ? '' : (is_string($raw) ? pp_wb_date($raw) : null);
        if ($date === null) {
            $bad('follow_up_date must be a date, YYYY-MM-DD, or null');
        }
        $out['follow_up_date'] = $date === '' ? null : $date;
    }
    return $out;
}

/**
 * Refuse a pin or an edit past the key's hourly limit on this paper. Pins
 * and edits count together, from the key's audit rows on the paper.
 */
function pp_ingest_notes_limit(array $agent, int $siteId): void
{
    $limit = pp_ingest_hourly_limit('note');
    $stmt = db()->prepare("SELECT COUNT(*) FROM audit_log WHERE user_name = ? AND site_id = ?
        AND action IN ('ingest-note', 'ingest-note-edit') AND created_at > ?");
    $stmt->execute([mb_substr('hermes:' . $agent['name'], 0, 120), $siteId, date('Y-m-d H:i:s', time() - 3600)]);
    $count = (int) $stmt->fetchColumn();
    $stmt->closeCursor();
    if ($count >= $limit) {
        pp_ingest_respond(429, ['ok' => false, 'error' => "rate limit: at most {$limit} note writes per hour for this token on this paper"]);
    }
}

/**
 * A note as the API shows it. posted_by is the pinning key's name on an
 * agent's note and null on the newsroom's and readers' notes; contact and
 * the user and draft ids are never included. `editable` says whether THIS
 * key may PATCH it.
 */
function pp_ingest_notes_out(array $n, array $agent): array
{
    $mine = (string) $n['origin'] === 'agent' && (int) ($n['agent_id'] ?? 0) === (int) $agent['id'];
    $follow = (string) ($n['follow_up_date'] ?? '');
    return [
        'id' => (int) $n['id'],
        'body' => (string) $n['body'],
        'source_url' => (string) $n['source_url'],
        'note_type' => (string) $n['note_type'],
        'status' => (string) $n['status'],
        'origin' => (string) $n['origin'],
        'posted_by' => (string) $n['origin'] === 'agent' ? (string) $n['posted_by'] : null,
        'follow_up_date' => $follow !== '' ? substr($follow, 0, 10) : null,
        'editable' => $mine && ($agent['notes'] ?? '') === 'write',
        'created_at' => (string) $n['created_at'],
        'updated_at' => (string) $n['updated_at'],
    ];
}

/**
 * Begin a write with the paper's row locked, so two pins arriving together
 * meet the duplicate check one after the other (all three engines).
 */
function pp_ingest_notes_begin(PDO $pdo, int $siteId): void
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        // PDO cannot ask SQLite for the immediate lock (see app/ingest-edit.php).
        $pdo->exec('BEGIN IMMEDIATE');
        return;
    }
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT id FROM sites WHERE id = ? FOR UPDATE');
    $lock->execute([$siteId]);
    $lock->fetchAll();
}

function pp_ingest_notes_commit(PDO $pdo): void
{
    $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? $pdo->exec('COMMIT') : $pdo->commit();
}

function pp_ingest_notes_rollback(PDO $pdo): void
{
    try {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('ROLLBACK');
        } elseif ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    } catch (Throwable) {
        // Nothing was open; nothing to undo.
    }
}

/** One note on one paper, or null. */
function pp_ingest_notes_load(int $siteId, int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM whiteboard_notes WHERE id = ? AND site_id = ?');
    $stmt->execute([$id, $siteId]);
    $row = $stmt->fetch();
    $stmt->closeCursor();
    return $row ?: null;
}
