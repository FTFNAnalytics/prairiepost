<?php
/**
 * The ingest endpoints' shared ground: who is calling, what they may do,
 * and how they are answered.
 *
 * Ten endpoints answer the ingest bearer token —
 *
 *   POST /api/ingest          ingest.php          file one story
 *   POST /api/ingest-media    ingest-media.php    upload a featured image
 *   GET  /api/ingest-queue    ingest-queue.php    stories waiting for art
 *   POST /api/ingest-publish  ingest-publish.php  attach the art and publish
 *   POST /api/ingest/lookup   ingest-lookup.php   read-only: has this story
 *                                                 already been filed?
 *   POST /api/ingest/update   ingest-update.php   change the headline, lede,
 *                                                 body or image of a story
 *                                                 that is already PUBLISHED
 *   GET  /api/ingest/stories  ingest-stories.php  read a paper's stories:
 *                                                 a list, or one in full
 *   PATCH /api/ingest/drafts/{ref}  ingest-drafts.php  edit an existing
 *                                                 DRAFT: cover, text,
 *                                                 tags, sources, SEO
 *   GET|POST /api/ingest/notes  ingest-notes.php  read the paper's
 *                                                 whiteboard; pin a note
 *   PATCH /api/ingest/notes/{id}  ingest-note.php  edit a note this key
 *                                                 pinned
 *
 * — and each used to carry its own copy of the token check, its own reading
 * of the token's papers, desks and draft_only flag, and its own JSON
 * emitter. A rule added to three copies and not the fourth is how the
 * publish queue went on answering draft-only tokens until review. The
 * token is turned into an agent HERE and nowhere else:
 *
 *   pp_ingest_authenticate()     bearer token -> agent, or 401
 *   pp_ingest_require_publish()  403 for an agent that may not publish
 *   pp_ingest_respond()          the one JSON emitter
 *   pp_ingest_audit()            the one audit row: bounded, and unable to
 *                                change an answer
 *   pp_ingest_hourly_limit()     how many filings, uploads, edits or note
 *                                writes a token may make in a rolling hour
 *
 * What stays in each endpoint is what is its own: the method it accepts,
 * its payload rules, the order of its checks and the wording of its
 * answers. tests/ingest-auth.test.php holds every endpoint to the same
 * credential rules and fails when an endpoint exists that it has no row
 * for.
 *
 * Loaded by the ingest endpoints only — not from app/bootstrap.php, so no page
 * request pays for it. Two neighbours deliberately do not use it, because
 * they authenticate differently: monitor-ingest.php (one network token held
 * in the hub's settings; it has its own emitter, named pp_ingest_out, which
 * is why the one here is not) and media-gateway.php (the media_clients
 * table, with operation scopes).
 */

/** Emit one JSON answer and stop. Every ingest answer leaves through here. */
function pp_ingest_respond(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Each lane's hourly limit per token: the environment variable that sets
 * it, and its default. Sized so one publishing key can file, illustrate and
 * correct a full news round across the network inside an hour. Until 26 Nov
 * 2026 every lane stopped at 60.
 */
const PP_INGEST_HOURLY_LIMITS = [
    'story' => ['PP_INGEST_STORY_LIMIT_PER_HOUR', 200],   // POST /api/ingest
    'media' => ['PP_INGEST_MEDIA_LIMIT_PER_HOUR', 200],   // POST /api/ingest-media
    'edit'  => ['PP_INGEST_EDIT_LIMIT_PER_HOUR', 120],    // the update lane and the draft lane, each
    'note'  => ['PP_INGEST_NOTE_LIMIT_PER_HOUR', 120],    // whiteboard pins and edits together, on each paper
];

/**
 * How many filings, uploads, edits or note writes ('story', 'media',
 * 'edit', 'note') one token may make in a rolling hour. In order:
 *
 *   - the lane's environment variable (PP_INGEST_MEDIA_LIMIT_PER_HOUR …),
 *     as PHP-FPM passes it from the pool's env[] or nginx's fastcgi_param;
 *   - the same name in the config, lower case and without "PP_"
 *     ('ingest_media_limit_per_hour' …);
 *   - the default in PP_INGEST_HOURLY_LIMITS.
 *
 * Only a whole number from 1 to 100000 counts. Anything else (a typo, a
 * zero, a negative) is skipped, so a mistaken setting can neither shut a
 * lane nor lift its limit. Each endpoint still counts against it the way it
 * always has; this only says where the number comes from.
 */
function pp_ingest_hourly_limit(string $lane): int
{
    [$env, $default] = PP_INGEST_HOURLY_LIMITS[$lane];
    return pp_ingest_limit_value(getenv($env))
        ?? pp_ingest_limit_value(pp_config(strtolower(substr($env, 3))))
        ?? $default;
}

/** A limit as set somewhere, or null unless it is a whole number from 1 to 100000. */
function pp_ingest_limit_value(mixed $raw): ?int
{
    $raw = is_int($raw) ? (string) $raw : (is_string($raw) ? trim($raw) : '');
    return preg_match('/^[1-9][0-9]{0,5}$/', $raw) === 1 && (int) $raw <= 100000 ? (int) $raw : null;
}

/**
 * Authenticate the request's bearer token, failing closed: no usable
 * Authorization header, a token in no row, or a row that is not enabled
 * each end the request with 401 before the endpoint does anything else.
 *
 * The agent that comes back is everything an endpoint may know about the
 * credential:
 *
 *   id           ingest_agents.id
 *   name         the token's name — it signs filings (posts.filed_by) and
 *                audit rows
 *   sites        slugs of the papers it may write to; empty means none
 *   desks        slugs of the desks it is held to; empty means any desk
 *   may_publish  false for a draft-only token
 *   lookup       the token's article-lookup grant: '' (none — the
 *                default), 'own' (its own filings, plus published
 *                stories), or 'all' (the full editorial queue within its
 *                papers and desks). Read from the token row and nowhere
 *                else, and stated as the GRANTED value so code that
 *                misreads it fails closed: a missing or misspelt key is
 *                not a grant.
 *   may_update_published  true only for a key minted with the
 *                update_published grant: it may change the headline,
 *                lede, body and image of a PUBLISHED story through
 *                /api/ingest/update. Independent of may_publish — a
 *                draft-only key can hold it, and then edits what is
 *                already live while still never publishing anything new.
 *                Stated positively so a misread fails closed.
 *   may_edit_drafts  true only for a key minted with the edit_drafts
 *                grant: PATCH /api/ingest/drafts/{ref} may change an
 *                existing story whose status is exactly 'draft' — never its
 *                status. Stated positively so a misread fails closed.
 *   read         the token's story-read grant: '' (none — the default),
 *                'published' (the paper's live stories) or 'all' (every
 *                story in the editorial queue too: drafts, review and
 *                scheduled, whoever made them). Like lookup, stated as
 *                the GRANTED value so a misread fails closed.
 *   notes        the token's whiteboard grant: '' (none — the default),
 *                'read' (list the paper's board) or 'write' (list it, pin
 *                notes, and edit the notes this token pinned). Stated as
 *                the GRANTED value so a misread fails closed.
 *
 * may_publish is read from the token row and nowhere else: a request can
 * neither claim the capability nor shed the restriction. It is stated
 * positively so that code which misreads it fails closed — a key that is
 * missing or misspelt is not `true`.
 *
 * @return array{id: int, name: string, sites: list<string>, desks: list<string>, may_publish: bool, lookup: string, may_update_published: bool, read: string, may_edit_drafts: bool, notes: string}
 */
function pp_ingest_authenticate(): array
{
    $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (!preg_match('/^Bearer\s+(\S{20,200})$/i', $auth, $m)) {
        pp_ingest_respond(401, ['ok' => false, 'error' => 'missing bearer token']);
    }
    $stmt = db()->prepare('SELECT * FROM ingest_agents WHERE token_hash = ?');
    $stmt->execute([hash('sha256', $m[1])]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['enabled'] !== 1) {
        // A revoked agent and an unknown token answer identically.
        pp_ingest_respond(401, ['ok' => false, 'error' => 'unknown or revoked token']);
    }
    $list = static fn (string $csv): array => array_values(array_filter(array_map('trim', explode(',', $csv))));
    $lookup = (string) ($row['lookup_scope'] ?? '');
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'sites' => $list((string) $row['sites']),
        'desks' => $list((string) $row['desks']),
        'may_publish' => (int) ($row['draft_only'] ?? 0) !== 1,
        'lookup' => in_array($lookup, ['own', 'all'], true) ? $lookup : '',
        'may_update_published' => (int) ($row['update_published'] ?? 0) === 1,
        'read' => in_array((string) ($row['read_scope'] ?? ''), ['published', 'all'], true) ? (string) $row['read_scope'] : '',
        'may_edit_drafts' => (int) ($row['edit_drafts'] ?? 0) === 1,
        'notes' => in_array((string) ($row['notes_scope'] ?? ''), ['read', 'write'], true) ? (string) $row['notes_scope'] : '',
    ];
}

/**
 * The per-install key behind opaque article references, or '' when the
 * schema has not provisioned it. Minted by the migration and by a fresh
 * install — never by a request.
 */
function pp_ingest_ref_key(): string
{
    $k = db()->prepare("SELECT svalue FROM settings WHERE site_id = 0 AND skey = 'ingest_ref_key'");
    $k->execute();
    return (string) ($k->fetchColumn() ?: '');
}

/**
 * An article's opaque reference on one paper: stable, resolvable only by
 * this server, meaningless anywhere else. /api/ingest/lookup hands it out;
 * /api/ingest/update accepts it back.
 */
function pp_ingest_article_ref(int $siteId, int $postId, string $refKey): string
{
    return 'ar_' . substr(hash_hmac('sha256', $siteId . '/' . $postId, $refKey), 0, 24);
}

/**
 * A story's version: changes whenever anything an agent may read or edit
 * moves — its status, desk, text, cover fields, SEO description, tags or
 * sources, or its updated_at. GET /api/ingest/stories hands it out; the
 * two edit endpoints REQUIRE it back (if_version) and recheck it under
 * the write lock, so an edit never lands on a story that changed since
 * the agent read it.
 *
 * $post needs: id, updated_at, status, category_id, title, lede, body,
 * image, image_alt, image_caption, image_credit, meta_description.
 * $tags: tag names; $sources: [{url, title}] in stored order.
 */
function pp_ingest_story_version(array $post, array $tags, array $sources): string
{
    sort($tags, SORT_STRING);
    return 'v_' . substr(hash('sha256', json_encode([
        (int) $post['id'], (string) $post['updated_at'], (string) $post['status'], (int) ($post['category_id'] ?? 0),
        (string) $post['title'], (string) ($post['lede'] ?? ''), (string) ($post['body'] ?? ''),
        (string) $post['image'], (string) ($post['image_alt'] ?? ''), (string) $post['image_caption'],
        (string) ($post['image_credit'] ?? ''), (string) ($post['meta_description'] ?? ''),
        array_values($tags), array_values($sources),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), 0, 16);
}

/**
 * Tag names and sources for many stories at once (the reader's list,
 * one query each): [post_id => list<string>], [post_id => list<{url,title}>].
 */
function pp_ingest_tags_and_sources(array $postIds): array
{
    $tags = $sources = [];
    foreach ($postIds as $id) {
        $tags[(int) $id] = [];
        $sources[(int) $id] = [];
    }
    if (!$postIds) {
        return [$tags, $sources];
    }
    $marks = implode(',', array_fill(0, count($postIds), '?'));
    $t = db()->prepare("SELECT pt.post_id, t.name FROM post_tags pt JOIN tags t ON t.id = pt.tag_id
        WHERE pt.post_id IN ($marks) ORDER BY t.name");
    $t->execute(array_values($postIds));
    foreach ($t->fetchAll() as $r) {
        $tags[(int) $r['post_id']][] = (string) $r['name'];
    }
    $src = db()->prepare("SELECT post_id, url, title FROM story_sources WHERE post_id IN ($marks) ORDER BY id");
    $src->execute(array_values($postIds));
    foreach ($src->fetchAll() as $r) {
        $sources[(int) $r['post_id']][] = ['url' => (string) $r['url'], 'title' => (string) $r['title']];
    }
    return [$tags, $sources];
}

/**
 * Refuse a publishing step to an agent that may not publish; return
 * normally for one that may.
 *
 * Where an endpoint calls this is the endpoint's decision and part of its
 * contract: the queue refuses straight after authentication, while
 * attach-and-publish refuses only once the request is known to name a
 * waiting story in the token's scope, so that its 422, 404, 403 and 409
 * answers come first for every token alike. (POST /api/ingest never calls
 * it: a draft-only token is not refused there, its filing is kept as a
 * draft.)
 *
 * $refusal is the endpoint's own 403 body — `error`, `reason`, and
 * whatever identifies the story — sent with `ok: false` in front.
 *
 * $audit, when given, is written first:
 * ['site_id' => int, 'action' => string, 'target' => string,
 *  'detail' => string, 'post_id' => int]. The row goes through
 * pp_ingest_audit(), which cannot throw, so it can never turn the 403 into
 * something else.
 */
function pp_ingest_require_publish(array $agent, array $refusal, ?array $audit = null): void
{
    if (($agent['may_publish'] ?? false) === true) {
        return;
    }
    if ($audit !== null) {
        pp_ingest_audit((int) $audit['site_id'], (string) $agent['name'], (string) $audit['action'],
            (string) $audit['target'], (string) $audit['detail'], (int) ($audit['post_id'] ?? 0));
    }
    pp_ingest_respond(403, ['ok' => false] + $refusal);
}

/**
 * The ingest endpoints' audit row. It is written AFTER the work it records
 * has committed (a stored filing, a published story), or as the only side
 * effect of a refusal — so, like pp_audit(), it must never change the
 * answer. Every bounded column is cut to its width, and a write that still
 * fails is logged for the operator and reported as false, never thrown.
 *
 * The case that bit: audit_log.target is VARCHAR(160) while a story slug
 * runs to 180-odd characters. PostgreSQL rejects the overflow (SQLite does
 * not notice), which stored a filing and then answered 500, and turned a
 * 403 refusal into a 500 with no audit row at all.
 *
 * When the slug had to be cut, the post id goes into the detail so the row
 * still names exactly one story.
 */
function pp_ingest_audit(int $siteId, string $agentName, string $action, string $target, string $detail, int $postId = 0, ?string $at = null): bool
{
    if ($postId > 0 && mb_strlen($target) > 160) {
        $detail .= ' [target cut to 160 characters; post #' . $postId . ']';
    }
    try {
        db()->prepare('INSERT INTO audit_log (site_id, user_id, user_name, action, target, detail, ip, created_at)
            VALUES (?, 0, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $siteId,
                mb_substr('hermes:' . $agentName, 0, 120),
                mb_substr($action, 0, 60),
                mb_substr($target, 0, 160),
                $detail,
                mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64),
                $at ?? now(),
            ]);
        return true;
    } catch (Throwable $e) {
        error_log('prairiepost: ingest audit row not written (' . $action . ' ' . mb_substr($target, 0, 160) . '): ' . $e->getMessage());
        return false;
    }
}
