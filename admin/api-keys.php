<?php
/**
 * Agent API keys — the control room's counter for the ingest API.
 *
 * Mints, lists and revokes the bearer tokens that authenticate
 * POST /api/ingest (stories, filed as drafts) and POST /api/ingest-media
 * (featured images). Same table and hashing as tools/make-agent.php on
 * the server — the two stay interchangeable. The database stores only
 * the SHA-256; the raw key is shown exactly once, on the page that
 * created it, and never logged.
 *
 * Hub only, admins only. Everything an agent files with one of these
 * keys lands as a DRAFT behind each paper's publish gate (a desk listed
 * in a site's wire_desks setting is the one exception, and that is a
 * per-paper editorial setting, not a property of the key). A key minted
 * "draft-only" (ingest_agents.draft_only) loses even that exception and
 * the publish_on_image lane: it can file and upload, never publish —
 * the credential an external evidence feed holds (NEWS1).
 *
 * The whiteboard grant (notes_scope, /api/ingest/notes) is the one grant
 * that can also be changed on an existing key, so a key already in an
 * agent's hands can be given its papers' boards without being re-minted.
 * The change is audited.
 */
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/_layout.php';
$user = require_network_admin();
if (!pp_is_hub()) {
    http_response_code(404);
    exit('Not found.');
}

$sites = db()->query('SELECT slug, name FROM sites ORDER BY name')->fetchAll();
$freshToken = null;   // set only on the request that created it
$freshName = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = slugify((string) ($_POST['name'] ?? ''));
        $picked = array_values(array_intersect(
            array_map('slugify', (array) ($_POST['sites'] ?? [])),
            array_column($sites, 'slug')
        ));
        // Trim-and-filter BEFORE slugify: slugify('') returns its 'story'
        // fallback, which would turn an empty field into a desk lookup.
        $desks = array_map('slugify', array_filter(array_map('trim', explode(',', (string) ($_POST['desks'] ?? '')))));
        $bad = null;
        if ($name === '') {
            $bad = 'The key needs a name (letters, digits, hyphens) — name it after the agent that will hold it.';
        } elseif (!$picked) {
            $bad = 'Pick at least one paper — a key only writes to the papers it is scoped to.';
        } else {
            $selD = db()->prepare('SELECT 1 FROM categories WHERE slug = ?');
            foreach ($desks as $d) {
                $selD->execute([$d]);
                if (!$selD->fetch()) {
                    $bad = "There is no desk '{$d}'. Desks are created at launch; leave the field empty for any desk.";
                    break;
                }
            }
            $dup = db()->prepare('SELECT 1 FROM ingest_agents WHERE name = ?');
            $dup->execute([$name]);
            if ($bad === null && $dup->fetch()) {
                $bad = "A key named '{$name}' already exists. Revoke it, or pick a new name.";
            }
        }
        if ($bad !== null) {
            flash_set($bad, true);
            redirect('api-keys.php');
        }
        $draftOnly = !empty($_POST['draft_only']) ? 1 : 0;
        // The lookup grant is a closed list: anything else mints NO lookup.
        $lookup = (string) ($_POST['lookup_scope'] ?? '');
        if (!in_array($lookup, ['', 'own', 'all'], true)) {
            $lookup = '';
        }
        $updatePublished = !empty($_POST['update_published']) ? 1 : 0;
        $editDrafts = !empty($_POST['edit_drafts']) ? 1 : 0;
        // The read grant is a closed list: anything else mints NO reading.
        $read = (string) ($_POST['read_scope'] ?? '');
        if (!in_array($read, ['', 'published', 'all'], true)) {
            $read = '';
        }
        // The whiteboard grant is a closed list too: anything else mints none.
        $notes = (string) ($_POST['notes_scope'] ?? '');
        if (!in_array($notes, ['', 'read', 'write'], true)) {
            $notes = '';
        }
        $token = 'hermes_' . bin2hex(random_bytes(28));
        db()->prepare('INSERT INTO ingest_agents (name, token_hash, sites, desks, enabled, draft_only, lookup_scope, update_published, read_scope, edit_drafts, notes_scope, created_at)
            VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$name, hash('sha256', $token), implode(',', $picked), implode(',', $desks), $draftOnly, $lookup, $updatePublished, $read, $editDrafts, $notes, now()]);
        pp_audit('apikey.created', $name, 'sites: ' . implode(', ', $picked) . ($desks ? ' · desks: ' . implode(', ', $desks) : '')
            . ($draftOnly ? ' · draft-only' : '') . ($lookup !== '' ? ' · lookup: ' . $lookup : '')
            . ($updatePublished ? ' · may update published stories' : '') . ($editDrafts ? ' · may edit drafts' : '')
            . ($read !== '' ? ' · reads: ' . $read : '') . ($notes !== '' ? ' · whiteboard: ' . $notes : ''));
        // No redirect on purpose: the raw key exists only in this response.
        $freshToken = $token;
        $freshName = $name;
    }

    if ($action === 'notes_scope') {
        $id = (int) ($_POST['id'] ?? 0);
        $notes = (string) ($_POST['notes_scope'] ?? '');
        $stmt = db()->prepare('SELECT * FROM ingest_agents WHERE id = ?');
        $stmt->execute([$id]);
        if (in_array($notes, ['', 'read', 'write'], true) && ($row = $stmt->fetch())) {
            $was = (string) ($row['notes_scope'] ?? '');
            if ($was !== $notes) {
                db()->prepare('UPDATE ingest_agents SET notes_scope = ? WHERE id = ?')->execute([$notes, $id]);
                pp_audit('apikey.notes_scope', (string) $row['name'], ($was !== '' ? $was : 'none') . ' → ' . ($notes !== '' ? $notes : 'none'));
            }
            flash_set("'{$row['name']}' whiteboard access: " . ($notes === 'write' ? 'read and pin' : ($notes === 'read' ? 'read only' : 'none')) . ', from its next request.');
        }
        redirect('api-keys.php');
    }

    if ($action === 'revoke' || $action === 'enable') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM ingest_agents WHERE id = ?');
        $stmt->execute([$id]);
        if ($row = $stmt->fetch()) {
            db()->prepare('UPDATE ingest_agents SET enabled = ? WHERE id = ?')
                ->execute([$action === 'enable' ? 1 : 0, $id]);
            pp_audit('apikey.' . ($action === 'enable' ? 'enabled' : 'revoked'), (string) $row['name']);
            flash_set($action === 'enable'
                ? "'{$row['name']}' is active again — its existing key works on the next request."
                : "'{$row['name']}' is revoked — the key answers 401 from the next request on.");
        }
        redirect('api-keys.php');
    }
}

$keys = db()->query('SELECT * FROM ingest_agents ORDER BY enabled DESC, name')->fetchAll();

admin_header('Agent API keys', 'apikeys');
flash_show();
?>

<h1 class="pagetitle">Agent API keys</h1>
<p class="pagesub">Each key lets one uploading agent file <strong>drafts</strong> to the papers it is scoped to — stories through <code>POST /api/ingest</code>, featured images through <code>POST /api/ingest-media</code>. One exception, chosen per story by the filer, never by the key: a filing flagged <code>publish_on_image</code> publishes the moment its featured image arrives through <code>POST /api/ingest-publish</code> (the two-agent workflow — <code>docs/agent-workflow.md</code>). A key minted <strong>draft-only</strong> has no exceptions at all: neither a paper's wire desks nor the ready flag publish for it, and the attach call refuses it — everything it files waits for the newsroom. The database keeps only a hash: a key is shown once, here, when it is minted. Revocation takes effect on the key's next request.</p>

<?php if ($freshToken !== null): ?>
<div class="panel" style="border-color:#0a7d33">
  <h2>The key for <?= e((string) $freshName) ?> — copy it now</h2>
  <p><code style="font-size:15px;word-break:break-all;user-select:all"><?= e($freshToken) ?></code></p>
  <p class="pagesub">This is the only time it will ever be shown. Hand it to exactly one agent; if it leaks, revoke it below and mint a fresh one.</p>
</div>
<?php endif; ?>

<div class="panel">
  <h2>Mint a key</h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div class="formrow">
      <label>Key name <input type="text" name="name" placeholder="uploader-ottawa" required></label>
      <label>Desks (optional, comma-separated slugs; empty = any desk) <input type="text" name="desks" placeholder="local-news, culture"></label>
    </div>
    <div class="formrow">
      <label style="font-weight:400"><input type="checkbox" name="draft_only" value="1"> <strong>Draft-only</strong> — this key can never publish: wire desks and <code>publish_on_image</code> are withheld for it, and <code>/api/ingest-publish</code> refuses it. Required for an external evidence feed.</label>
    </div>
    <div class="formrow">
      <label style="font-weight:400"><input type="checkbox" name="update_published" value="1"> <strong>May update published stories</strong> — <code>POST /api/ingest/update</code> can change the headline, lede, body, cover image (with its alt text, caption and credit), tags, sources, SEO description and desk of a story that is already live on its papers and desks — never its URL, publication date, status, byline or correction note. Every change is kept in the story's history, where an editor can restore it, and in the audit log. Leave unticked unless this agent should edit live pages.</label>
    </div>
    <div class="formrow">
      <label style="font-weight:400"><input type="checkbox" name="edit_drafts" value="1"> <strong>May edit drafts</strong> — <code>PATCH /api/ingest/drafts/{ref}</code> can add or replace the cover of an existing draft and change its text, tags, sources and SEO description, editors' drafts included. It never publishes, schedules or approves anything, and never moves a draft between desks. To find drafts the key also needs <em>Read stories: All</em>.</label>
    </div>
    <div class="formrow">
      <label>Read stories (<code>GET /api/ingest/stories</code>)
        <select name="read_scope">
          <option value="">None — the read endpoint refuses this key (default)</option>
          <option value="published">Published — live stories on its papers and desks</option>
          <option value="all">All — published stories AND every draft, review and scheduled story, editors' included</option>
        </select>
      </label>
    </div>
    <div class="formrow">
      <label>Whiteboard (<code>/api/ingest/notes</code>)
        <select name="notes_scope">
          <option value="">None — the notes endpoints refuse this key (default)</option>
          <option value="read">Read — list its papers' whiteboards (never a tipster's name or contact)</option>
          <option value="write">Read and pin — list them, pin notes, and edit the notes this key pinned</option>
        </select>
      </label>
    </div>
    <div class="formrow">
      <label>Story lookup (<code>POST /api/ingest/lookup</code>, read-only)
        <select name="lookup_scope">
          <option value="">None — the lookup endpoint refuses this key (default)</option>
          <option value="own">Own — this key's own filings, plus published stories</option>
          <option value="all">All — the full editorial queue within its papers and desks (sees editor-created and other filers' drafts)</option>
        </select>
      </label>
    </div>
    <fieldset style="border:0;padding:0;margin:12px 0">
      <legend style="font-weight:600;margin-bottom:6px">Papers this key may file to</legend>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:4px 16px">
        <?php foreach ($sites as $s): ?>
        <label style="font-weight:400"><input type="checkbox" name="sites[]" value="<?= e($s['slug']) ?>"> <?= e($s['name']) ?></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <button class="btn" type="submit">Mint the key</button>
  </form>
</div>

<div class="panel">
  <h2>Existing keys</h2>
  <?php if (!$keys): ?><p class="pagesub">No keys yet.</p><?php else: ?>
  <table class="tbl">
    <tr><th>Name</th><th>Papers</th><th>Desks</th><th>Publishes</th><th>Lookup</th><th>Reads</th><th>Updates live</th><th>Edits drafts</th><th>Whiteboard</th><th>Status</th><th>Created</th><th>Last used</th><th></th></tr>
    <?php foreach ($keys as $k): ?>
    <tr>
      <td><?= e($k['name']) ?></td>
      <td><?= e(str_replace(',', ', ', (string) $k['sites'])) ?></td>
      <td><?= e($k['desks'] !== '' ? str_replace(',', ', ', (string) $k['desks']) : 'any') ?></td>
      <td><?= (int) ($k['draft_only'] ?? 0) === 1 ? '<strong>never</strong> (draft-only)' : 'wire desks + ready flag' ?></td>
      <td><?= e((string) ($k['lookup_scope'] ?? '') !== '' ? (string) $k['lookup_scope'] : 'none') ?></td>
      <td><?= e((string) ($k['read_scope'] ?? '') !== '' ? (string) $k['read_scope'] : 'none') ?></td>
      <td><?= (int) ($k['update_published'] ?? 0) === 1 ? '<strong>yes</strong>' : 'no' ?></td>
      <td><?= (int) ($k['edit_drafts'] ?? 0) === 1 ? '<strong>yes</strong>' : 'no' ?></td>
      <td>
        <form method="post" class="inline"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><input type="hidden" name="action" value="notes_scope">
          <?php $ns = (string) ($k['notes_scope'] ?? ''); ?>
          <select name="notes_scope" aria-label="Whiteboard access for <?= e($k['name']) ?>" onchange="this.form.submit()">
            <option value=""<?= $ns === '' ? ' selected' : '' ?>>none</option>
            <option value="read"<?= $ns === 'read' ? ' selected' : '' ?>>read</option>
            <option value="write"<?= $ns === 'write' ? ' selected' : '' ?>>read + pin</option>
          </select>
          <noscript><button class="btn btn--ghost btn--small" type="submit">Set</button></noscript>
        </form>
      </td>
      <td><?= (int) $k['enabled'] === 1 ? 'active' : '<strong>revoked</strong>' ?></td>
      <td><?= e(substr((string) $k['created_at'], 0, 10)) ?></td>
      <td><?= e($k['last_used_at'] ? substr((string) $k['last_used_at'], 0, 16) : 'never') ?></td>
      <td>
        <form method="post" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
          <input type="hidden" name="action" value="<?= (int) $k['enabled'] === 1 ? 'revoke' : 'enable' ?>">
          <button class="btn btn--ghost btn--small" type="submit"><?= (int) $k['enabled'] === 1 ? 'Revoke' : 'Re-enable' ?></button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>

<div class="panel">
  <h2>How an agent uses a key</h2>
  <p class="pagesub">Upload the graphic first, then file the story with the returned path. Everything lands as a draft in that paper's newsroom. Full contract: <code>docs/api-ingest.md</code> in the repository.</p>
  <pre style="overflow-x:auto;font-size:13px">curl -X POST https://&lt;paper-domain&gt;/api/ingest-media \
  -H "Authorization: Bearer $KEY" \
  -H "Content-Type: image/png" --data-binary @featured.png
# → {"ok":true,"path":"/uploads/2026/09/featured-a1b2c3.png"}

curl -X POST https://&lt;paper-domain&gt;/api/ingest \
  -H "Authorization: Bearer $KEY" -H "Content-Type: application/json" \
  -d '{"site":"&lt;site-slug&gt;","desk":"local-news","title":"…","lede":"…",
       "body":"&lt;p&gt;…&lt;/p&gt;","image":"/uploads/2026/09/featured-a1b2c3.png",
       "image_caption":"…","image_credit":"…"}'
# → {"ok":true,"id":123,"slug":"…","status":"draft"}</pre>
</div>

<?php admin_footer(); ?>
