<?php
/** The Prairie Dispatch — query layer. All access goes through prepared statements. */

/* --- Posts -------------------------------------------------------------- */

const PP_POST_COLS = "p.*, c.name AS category_name, c.slug AS category_slug,
    c.color AS category_color, c.color_is_fill AS category_color_is_fill,
    u.slug AS author_slug";

const PP_POST_JOINS = ' LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN users u ON u.id = p.author_id';

function pp_published_where(): string
{
    $w = "p.status = 'published' AND p.published_at <= ?";
    if (function_exists('pp_is_multilingual') && pp_is_multilingual()) {
        $lang = pp_lang();
        if (preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $lang)) {
            $w .= " AND p.lang = '{$lang}'";
        }
    }
    return $w;
}

/** Return [lang => slug] for published counterparts in a translation group on this site. */
function post_translations(string $translationGroup): array
{
    $translationGroup = trim($translationGroup);
    if ($translationGroup === '') {
        return [];
    }
    $sql = "SELECT p.lang, p.slug FROM posts p" . pp_site_join() . "
            WHERE p.translation_group = ? AND p.status = 'published' AND p.published_at <= ?";
    $stmt = db()->prepare($sql);
    $stmt->execute([$translationGroup, now()]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $l = (string) ($row['lang'] ?? 'en');
        if ($l !== '' && !isset($out[$l])) {
            $out[$l] = (string) $row['slug'];
        }
    }
    return $out;
}

/** Scope a public query to the current site's published mapping. */
function pp_site_join(): string
{
    return ' JOIN post_sites ps ON ps.post_id = p.id AND ps.site_id = ' . current_site_id();
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function pp_normalize_public_post(?array $post): ?array
{
    if ($post === null) {
        return null;
    }
    if (array_key_exists('byline', $post)) {
        $post['byline'] = pp_normalize_byline((string) ($post['byline'] ?? ''), (string) ($post['post_type'] ?? 'story'));
    }
    return $post;
}

function pp_normalize_public_posts(array $posts): array
{
    foreach ($posts as &$post) {
        if (is_array($post) && array_key_exists('byline', $post)) {
            $post['byline'] = pp_normalize_byline((string) ($post['byline'] ?? ''), (string) ($post['post_type'] ?? 'story'));
        }
    }
    unset($post);
    return $posts;
}

function featured_post(): ?array
{
    // A dated pin yields to a newer eligible story without rewriting the
    // editor's placement. A paper can opt into an indefinite pin with 0.
    $policy = pp_config('paper_watch_policy', [])[pp_current_site_slug()] ?? [];
    $hours = max(0, (int) ($policy['lead_hours'] ?? 24));
    $params = [now()];
    $priority = "ps.placement = 'hero'";
    if ($hours > 0) {
        $priority .= ' AND p.published_at >= ?';
        $params[] = date('Y-m-d H:i:s', time() - $hours * 3600);
    }
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . "
            ORDER BY CASE WHEN $priority THEN 0 ELSE 1 END, p.published_at DESC, p.id DESC LIMIT 1";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return pp_normalize_public_post($stmt->fetch() ?: null);
}

/** The front-featured band: up to four stories an editor placed there. */
function front_featured_posts(array $excludeIds = [], int $limit = 4): array
{
    $params = [now()];
    $not = '';
    if ($excludeIds) {
        $not = ' AND p.id NOT IN (' . implode(',', array_fill(0, count($excludeIds), '?')) . ')';
        $params = array_merge($params, array_map('intval', $excludeIds));
    }
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . " AND ps.placement = 'featured'" . $not . '
            ORDER BY p.published_at DESC LIMIT ' . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return pp_normalize_public_posts($stmt->fetchAll());
}

function latest_posts(int $limit, array $excludeIds = [], int $offset = 0): array
{
    $params = [now()];
    $not = '';
    if ($excludeIds) {
        $not = ' AND p.id NOT IN (' . implode(',', array_fill(0, count($excludeIds), '?')) . ')';
        $params = array_merge($params, array_map('intval', $excludeIds));
    }
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . $not . '
            ORDER BY p.published_at DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return pp_normalize_public_posts($stmt->fetchAll());
}

function posts_in_category(int $categoryId, int $limit, array $excludeIds = [], int $offset = 0): array
{
    $params = [now(), $categoryId];
    $not = '';
    if ($excludeIds) {
        $not = ' AND p.id NOT IN (' . implode(',', array_fill(0, count($excludeIds), '?')) . ')';
        $params = array_merge($params, array_map('intval', $excludeIds));
    }
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . ' AND p.category_id = ?' . $not . "
            ORDER BY CASE WHEN ps.placement = 'desk_lead' THEN 0 ELSE 1 END, p.published_at DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return pp_normalize_public_posts($stmt->fetchAll());
}

function count_posts_in_category(int $categoryId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) AS n FROM posts p' . pp_site_join()
        . ' WHERE ' . pp_published_where() . ' AND p.category_id = ?');
    $stmt->execute([now(), $categoryId]);
    return (int) $stmt->fetch()['n'];
}

function post_by_slug(string $slug): ?array
{
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE p.slug = ? AND ' . pp_published_where() . ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([$slug, now()]);
    return pp_normalize_public_post($stmt->fetch() ?: null);
}

/** PostgreSQL GIN-indexed FTS expression matching idx_posts_search_fts. */
function pp_posts_fts_expr(): string
{
    return "to_tsvector('simple', coalesce(p.title, '') || ' ' || coalesce(p.lede, '') || ' ' || coalesce(p.body, '') || ' ' || coalesce(p.dateline, ''))";
}

function search_posts(string $q, int $limit, int $offset = 0): array
{
    $q = trim($q);
    if ($q === '') {
        return [];
    }
    if (db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' && preg_match('/[\p{L}\p{N}]/u', $q) === 1) {
        $tsv = pp_posts_fts_expr();
        $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
                WHERE ' . pp_published_where() . " AND $tsv @@ plainto_tsquery('simple', ?)
                ORDER BY ts_rank($tsv, plainto_tsquery('simple', ?)) DESC, p.published_at DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = db()->prepare($sql);
        $stmt->execute([now(), $q, $q]);
        return pp_normalize_public_posts($stmt->fetchAll());
    }
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $op = pp_like();
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . " AND (p.title $op ? OR p.lede $op ? OR p.body $op ? OR p.dateline $op ?)
            ORDER BY p.published_at DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
    $stmt = db()->prepare($sql);
    $stmt->execute([now(), $like, $like, $like, $like]);
    return pp_normalize_public_posts($stmt->fetchAll());
}

function count_search_posts(string $q): int
{
    $q = trim($q);
    if ($q === '') {
        return 0;
    }
    if (db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' && preg_match('/[\p{L}\p{N}]/u', $q) === 1) {
        $tsv = pp_posts_fts_expr();
        $stmt = db()->prepare('SELECT COUNT(*) AS n FROM posts p' . pp_site_join()
            . ' WHERE ' . pp_published_where() . " AND $tsv @@ plainto_tsquery('simple', ?)");
        $stmt->execute([now(), $q]);
        return (int) $stmt->fetch()['n'];
    }
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $op = pp_like();
    $stmt = db()->prepare('SELECT COUNT(*) AS n FROM posts p' . pp_site_join()
        . ' WHERE ' . pp_published_where() . " AND (p.title $op ? OR p.lede $op ? OR p.body $op ? OR p.dateline $op ?)");
    $stmt->execute([now(), $like, $like, $like, $like]);
    return (int) $stmt->fetch()['n'];
}

function related_posts(?int $categoryId, int $excludeId, int $limit = 3): array
{
    if ($categoryId) {
        $posts = posts_in_category($categoryId, $limit, [$excludeId]);
        if (count($posts) >= $limit) {
            return $posts;
        }
        $more = latest_posts($limit - count($posts), array_merge([$excludeId], array_column($posts, 'id')));
        return array_merge($posts, $more);
    }
    return latest_posts($limit, [$excludeId]);
}

function posts_by_author(int $authorId, int $limit, int $offset = 0): array
{
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . ' AND p.author_id = ?
            ORDER BY p.published_at DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    $stmt = db()->prepare($sql);
    $stmt->execute([now(), $authorId]);
    return pp_normalize_public_posts($stmt->fetchAll());
}

function count_posts_by_author(int $authorId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) AS n FROM posts p' . pp_site_join()
        . ' WHERE ' . pp_published_where() . ' AND p.author_id = ?');
    $stmt->execute([now(), $authorId]);
    return (int) $stmt->fetch()['n'];
}

/** Unique slug for a new/updated post. */
function unique_post_slug(string $title, int $ignoreId = 0): string
{
    $base = slugify($title);
    $slug = $base;
    $n = 2;
    while (true) {
        $stmt = db()->prepare('SELECT id FROM posts WHERE slug = ? AND id != ?');
        $stmt->execute([$slug, $ignoreId]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $n++;
    }
}

/* --- Regions (the aggregator's provinces) -------------------------------- */

function posts_in_region(string $region, int $limit, array $excludeIds = [], int $offset = 0): array
{
    $params = [now(), $region];
    $not = '';
    if ($excludeIds) {
        $not = ' AND p.id NOT IN (' . implode(',', array_fill(0, count($excludeIds), '?')) . ')';
        $params = array_merge($params, array_map('intval', $excludeIds));
    }
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . ' AND p.region = ?' . $not . '
            ORDER BY p.published_at DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return pp_normalize_public_posts($stmt->fetchAll());
}

function count_posts_in_region(string $region): int
{
    $stmt = db()->prepare('SELECT COUNT(*) AS n FROM posts p' . pp_site_join()
        . ' WHERE ' . pp_published_where() . ' AND p.region = ?');
    $stmt->execute([now(), $region]);
    return (int) $stmt->fetch()['n'];
}

/** The site's most-used tags on published stories — the Topics rail. */
function top_tags(int $limit = 8): array
{
    $sql = 'SELECT t.name, t.slug, COUNT(*) AS n FROM tags t
            JOIN post_tags pt ON pt.tag_id = t.id
            JOIN posts p ON p.id = pt.post_id' . pp_site_join() . '
            WHERE ' . pp_published_where() . '
            GROUP BY t.id, t.name, t.slug ORDER BY n DESC, t.name LIMIT ' . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute([now()]);
    return $stmt->fetchAll();
}

/** The outlets on this site's wire — distinct link-post credits with counts. */
function wire_newsrooms(int $limit = 8): array
{
    $sql = 'SELECT p.source_name AS name, COUNT(*) AS n FROM posts p' . pp_site_join() . '
            WHERE ' . pp_published_where() . " AND p.post_type = 'link' AND p.source_name != ''
            GROUP BY p.source_name ORDER BY n DESC, p.source_name LIMIT " . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute([now()]);
    return $stmt->fetchAll();
}

/* --- Sites & syndication ------------------------------------------------- */

function sites_all(): array
{
    return db()->query('SELECT * FROM sites ORDER BY name')->fetchAll();
}

/** The sites that are papers — everything except the control-room hub. */
function pp_paper_sites(): array
{
    $hub = slugify((string) pp_config('hub_slug', ''));
    return array_values(array_filter(sites_all(), fn ($s) => $s['slug'] !== $hub));
}

function site_ids_for_post(int $postId): array
{
    $stmt = db()->prepare('SELECT site_id FROM post_sites WHERE post_id = ?');
    $stmt->execute([$postId]);
    return array_map('intval', array_column($stmt->fetchAll(), 'site_id'));
}

/** Per-site placement map for a post: [site_id => ''|'hero'|'featured'|'desk_lead']. */
function pp_post_site_placements(int $postId): array
{
    $stmt = db()->prepare('SELECT site_id, placement FROM post_sites WHERE post_id = ?');
    $stmt->execute([$postId]);
    $out = [];
    foreach ($stmt as $row) {
        $out[(int) $row['site_id']] = (string) ($row['placement'] ?? '');
    }
    return $out;
}

function pp_valid_placement(string $placement): string
{
    return in_array($placement, ['', 'hero', 'featured', 'desk_lead'], true) ? $placement : '';
}

/**
 * Sync the deprecated posts.placement mirror column from post_sites.placement
 * so legacy readers/tests stay consistent with per-site placements.
 */
function pp_sync_legacy_post_placement(int $postId): void
{
    $placements = pp_post_site_placements($postId);
    $cur = null;
    if (!pp_is_hub()) {
        $site = pp_current_site_or_null();
        if ($site && array_key_exists((int) $site['id'], $placements)) {
            $cur = $placements[(int) $site['id']];
        }
    }
    if ($cur === null) {
        if (in_array('hero', $placements, true)) {
            $cur = 'hero';
        } elseif (in_array('featured', $placements, true)) {
            $cur = 'featured';
        } elseif (in_array('desk_lead', $placements, true)) {
            $cur = 'desk_lead';
        } else {
            $cur = '';
        }
    }
    db()->prepare('UPDATE posts SET placement = ? WHERE id = ?')->execute([$cur, $postId]);
}

/**
 * Replace a post's site mapping while preserving existing per-site placements.
 * When $placements is provided as [site_id => placement], those values rule for
 * the named sites; when omitted, newly added sites inherit posts.placement so
 * legacy single-placement callers keep working unchanged.
 */
function set_post_sites(int $postId, array $siteIds, ?array $placements = null): void
{
    $pdo = db();
    $existing = pp_post_site_placements($postId);
    $fallback = '';
    if ($placements === null) {
        $s = $pdo->prepare('SELECT placement FROM posts WHERE id = ?');
        $s->execute([$postId]);
        $fallback = pp_valid_placement((string) ($s->fetchColumn() ?: ''));
    }

    $pdo->prepare('DELETE FROM post_sites WHERE post_id = ?')->execute([$postId]);
    $ins = $pdo->prepare('INSERT INTO post_sites (post_id, site_id, placement) VALUES (?, ?, ?)');
    foreach (array_unique(array_map('intval', $siteIds)) as $siteId) {
        if ($siteId <= 0) {
            continue;
        }
        if ($placements !== null && array_key_exists($siteId, $placements)) {
            $pl = pp_valid_placement((string) $placements[$siteId]);
        } elseif (array_key_exists($siteId, $existing)) {
            $pl = pp_valid_placement($existing[$siteId]);
        } else {
            $pl = $fallback;
        }
        $ins->execute([$postId, $siteId, $pl]);
    }
}

/** Set a post's placement on a single site, clearing only that site's prior hero. */
function pp_set_site_placement(int $postId, int $siteId, string $placement): void
{
    $placement = pp_valid_placement($placement);
    if ($siteId <= 0) {
        return;
    }
    if ($placement === 'hero') {
        pp_clear_hero_for_sites([$siteId], $postId);
    }
    $pdo = db();
    $upd = $pdo->prepare('UPDATE post_sites SET placement = ? WHERE post_id = ? AND site_id = ?');
    $upd->execute([$placement, $postId, $siteId]);
    if ($upd->rowCount() === 0) {
        // Check existence (MySQL rowCount can be 0 when value is unchanged).
        $chk = $pdo->prepare('SELECT 1 FROM post_sites WHERE post_id = ? AND site_id = ?');
        $chk->execute([$postId, $siteId]);
        if (!$chk->fetch()) {
            $pdo->prepare('INSERT INTO post_sites (post_id, site_id, placement) VALUES (?, ?, ?)')
                ->execute([$postId, $siteId, $placement]);
        }
    }
    pp_sync_legacy_post_placement($postId);
}

/**
 * Clear existing hero placement ONLY on the given site(s), leaving every other
 * paper's front-page hero — and a syndicated story's hero status on sibling
 * papers — completely untouched.
 */
function pp_clear_hero_for_sites(array $siteIds, int $excludePostId = 0): void
{
    $siteIds = array_values(array_unique(array_filter(array_map('intval', $siteIds), fn ($id) => $id > 0)));
    if (!$siteIds) {
        return;
    }
    $pdo = db();
    $marks = implode(',', array_fill(0, count($siteIds), '?'));
    $find = $pdo->prepare("SELECT DISTINCT post_id FROM post_sites WHERE placement = 'hero' AND post_id != ? AND site_id IN ($marks)");
    $find->execute([$excludePostId, ...$siteIds]);
    $affected = array_map('intval', array_column($find->fetchAll(), 'post_id'));

    $pdo->prepare("UPDATE post_sites SET placement = '' WHERE placement = 'hero' AND post_id != ? AND site_id IN ($marks)")
        ->execute([$excludePostId, ...$siteIds]);

    // Keep deprecated posts.placement synced: clear posts.placement = 'hero'
    // on affected posts that are no longer hero on any site (and also catch any
    // legacy rows that had posts.placement = 'hero' with an empty ps.placement).
    $pdo->prepare("UPDATE posts SET placement = '' WHERE placement = 'hero' AND id != ? "
        . "AND id IN (SELECT post_id FROM post_sites WHERE site_id IN ($marks)) "
        . "AND NOT EXISTS (SELECT 1 FROM post_sites ps2 WHERE ps2.post_id = posts.id AND ps2.placement = 'hero')")
        ->execute([$excludePostId, ...$siteIds]);
    foreach ($affected as $pid) {
        $still = $pdo->prepare("SELECT 1 FROM post_sites WHERE post_id = ? AND placement = 'hero' LIMIT 1");
        $still->execute([$pid]);
        if (!$still->fetch()) {
            $pdo->prepare("UPDATE posts SET placement = '' WHERE id = ? AND placement = 'hero'")->execute([$pid]);
        }
    }
}

/* --- Slug redirects (301) ------------------------------------------------ */

/**
 * Record an old slug -> post_id 301 redirect for the given site(s), removing
 * any conflicting reverse redirect for $newSlug so loops can never form.
 */
function pp_record_slug_redirect(int $postId, string $oldSlug, array $siteIds, string $newSlug = ''): void
{
    $oldSlug = trim($oldSlug);
    $newSlug = trim($newSlug);
    if ($postId <= 0 || $oldSlug === '' || $oldSlug === $newSlug) {
        return;
    }
    $siteIds = array_values(array_unique(array_filter(array_map('intval', $siteIds), fn ($id) => $id > 0)));
    if (!$siteIds) {
        return;
    }
    $pdo = db();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $sql = $driver === 'mysql'
        ? 'INSERT INTO slug_redirects (site_id, old_slug, post_id, created_at) VALUES (?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE post_id = VALUES(post_id), created_at = VALUES(created_at)'
        : 'INSERT INTO slug_redirects (site_id, old_slug, post_id, created_at) VALUES (?, ?, ?, ?)
           ON CONFLICT(site_id, old_slug) DO UPDATE SET post_id = excluded.post_id, created_at = excluded.created_at';
    $upsert = $pdo->prepare($sql);
    $delLoop = $pdo->prepare('DELETE FROM slug_redirects WHERE site_id = ? AND old_slug = ?');
    $ts = now();
    foreach ($siteIds as $sid) {
        if ($newSlug !== '') {
            $delLoop->execute([$sid, $newSlug]);
        }
        $upsert->execute([$sid, $oldSlug, $postId, $ts]);
    }
}

/** Resolve an old slug on the current (or given) site to a live published post. */
function pp_slug_redirect_target(string $oldSlug, ?int $siteId = null): ?array
{
    $oldSlug = trim($oldSlug);
    if ($oldSlug === '') {
        return null;
    }
    $sid = $siteId ?? current_site_id();
    $stmt = db()->prepare('SELECT p.id, p.slug FROM slug_redirects sr
        JOIN posts p ON p.id = sr.post_id
        JOIN post_sites ps ON ps.post_id = p.id AND ps.site_id = sr.site_id
        WHERE sr.site_id = ? AND sr.old_slug = ? AND ' . pp_published_where() . '
        LIMIT 1');
    $stmt->execute([$sid, $oldSlug, now()]);
    $row = $stmt->fetch();
    if (!$row || (string) $row['slug'] === '' || (string) $row['slug'] === $oldSlug) {
        return null;
    }
    return $row;
}

/** List distinct old slugs currently redirecting to a post. */
function pp_slug_redirects_for_post(int $postId): array
{
    if ($postId <= 0) {
        return [];
    }
    if (!pp_is_hub()) {
        $stmt = db()->prepare('SELECT DISTINCT old_slug FROM slug_redirects WHERE post_id = ? AND site_id = ? ORDER BY old_slug');
        $stmt->execute([$postId, current_site_id()]);
    } else {
        $stmt = db()->prepare('SELECT DISTINCT old_slug FROM slug_redirects WHERE post_id = ? ORDER BY old_slug');
        $stmt->execute([$postId]);
    }
    return array_column($stmt->fetchAll(), 'old_slug');
}

/* --- Tenant-scoped memberships (RBAC) ------------------------------------ */

/**
 * Per-site memberships for a user: [site_id => ['site_id' => int, 'role' => string, 'can_publish' => int]].
 * An empty array means the user is an unscoped legacy account (governed by users.role).
 */
function pp_user_memberships(int $userId, bool $fresh = false): array
{
    if ($userId <= 0) {
        return [];
    }
    if ($fresh) {
        unset($GLOBALS['pp_memberships_cache'][$userId]);
    }
    if (!isset($GLOBALS['pp_memberships_cache'][$userId])) {
        $stmt = db()->prepare('SELECT site_id, role, can_publish FROM site_memberships WHERE user_id = ? ORDER BY site_id');
        $stmt->execute([$userId]);
        $map = [];
        foreach ($stmt as $row) {
            $sid = (int) $row['site_id'];
            $map[$sid] = [
                'site_id'     => $sid,
                'role'        => (string) $row['role'],
                'can_publish' => (int) $row['can_publish'],
            ];
        }
        $GLOBALS['pp_memberships_cache'][$userId] = $map;
    }
    return $GLOBALS['pp_memberships_cache'][$userId];
}

/**
 * Replace all site memberships for a user.
 * $memberships: [site_id => ['role' => 'admin'|'editor'|'author', 'can_publish' => 0|1]].
 */
function pp_set_user_memberships(int $userId, array $memberships): void
{
    if ($userId <= 0) {
        return;
    }
    $pdo = db();
    $pdo->prepare('DELETE FROM site_memberships WHERE user_id = ?')->execute([$userId]);
    $ins = $pdo->prepare('INSERT INTO site_memberships (user_id, site_id, role, can_publish, created_at) VALUES (?, ?, ?, ?, ?)');
    $ts = now();
    foreach ($memberships as $siteId => $cfg) {
        $sid = (int) $siteId;
        $role = (string) ($cfg['role'] ?? '');
        if ($sid <= 0 || !in_array($role, ['admin', 'editor', 'author'], true)) {
            continue;
        }
        $canPub = !empty($cfg['can_publish']) ? 1 : 0;
        $ins->execute([$userId, $sid, $role, $canPub, $ts]);
    }
    unset($GLOBALS['pp_memberships_cache'][$userId]);
}

/**
 * Site IDs this user is allowed to operate on, or null when unrestricted
 * (network admin or unscoped legacy account with zero memberships).
 * Optional $roles filters memberships to those roles (e.g. ['admin', 'editor']).
 */
function pp_user_allowed_site_ids(array $user, ?array $roles = null): ?array
{
    if (pp_is_network_admin($user)) {
        return null;
    }
    $memberships = pp_user_memberships((int) ($user['id'] ?? 0));
    if ($memberships === []) {
        return null;
    }
    $ids = [];
    foreach ($memberships as $sid => $m) {
        if ($roles === null || in_array($m['role'], $roles, true)) {
            $ids[] = (int) $sid;
        }
    }
    return $ids;
}

/* --- Categories ---------------------------------------------------------- */

function categories_all(): array
{
    return db()->query('SELECT * FROM categories ORDER BY sort, name')->fetchAll();
}

function category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = ?');
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

/* --- Tags ---------------------------------------------------------------- */

function tags_for_post(int $postId): array
{
    $stmt = db()->prepare('SELECT t.* FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name');
    $stmt->execute([$postId]);
    return $stmt->fetchAll();
}

function set_post_tags(int $postId, string $commaList): void
{
    $pdo = db();
    $pdo->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$postId]);
    foreach (array_filter(array_map('trim', explode(',', $commaList))) as $name) {
        $slug = slugify($name);
        $stmt = $pdo->prepare('SELECT id FROM tags WHERE slug = ?');
        $stmt->execute([$slug]);
        $tag = $stmt->fetch();
        if (!$tag) {
            $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
            $tagId = pp_last_id('tags');
        } else {
            $tagId = (int) $tag['id'];
        }
        $pdo->prepare('INSERT INTO post_tags (post_id, tag_id) VALUES (?, ?)')->execute([$postId, $tagId]);
    }
}

/* --- Users ---------------------------------------------------------------- */

function user_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([mb_strtolower(trim($email))]);
    return $stmt->fetch() ?: null;
}

function user_by_slug(string $slug): ?array
{
    $stmt = db()->prepare("SELECT * FROM users WHERE slug = ? AND slug != ''");
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

function users_count(): int
{
    return (int) db()->query('SELECT COUNT(*) AS n FROM users')->fetch()['n'];
}

/** Unique profile slug for an account. */
function unique_user_slug(string $name, int $ignoreId = 0): string
{
    $base = slugify($name);
    $slug = $base;
    $n = 2;
    while (true) {
        $stmt = db()->prepare('SELECT id FROM users WHERE slug = ? AND id != ?');
        $stmt->execute([$slug, $ignoreId]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $n++;
    }
}

/* --- News pull ------------------------------------------------------------ */

function news_items_for_region(string $region, int $limit = 40, bool $includeUsed = true): array
{
    $sql = 'SELECT n.*, s.name AS source_name FROM news_items n
            JOIN sources s ON s.id = n.source_id
            WHERE n.region = ?' . ($includeUsed ? '' : ' AND n.used = 0') . '
            ORDER BY COALESCE(n.published_at, n.fetched_at) DESC LIMIT ' . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute([$region]);
    return $stmt->fetchAll();
}

function sources_all(): array
{
    return db()->query('SELECT * FROM sources ORDER BY region, name')->fetchAll();
}

/* --- Trending ---------------------------------------------------------------- */

/** Most-read published stories of the past 48 hours; latest fill the gaps. */
function trending_posts(int $limit = 5): array
{
    $since = date('Y-m-d H:i:s', strtotime('-48 hours'));
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . ' AND p.published_at >= ? AND p.views > 0
            ORDER BY p.views DESC, p.published_at DESC LIMIT ' . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute([now(), $since]);
    $posts = pp_normalize_public_posts($stmt->fetchAll());
    if (count($posts) < $limit) {
        $posts = array_merge($posts, latest_posts($limit - count($posts), array_map('intval', array_column($posts, 'id'))));
    }
    return $posts;
}

/* --- Corrections ------------------------------------------------------------ */

/** Published stories carrying a correction, newest correction first. */
function corrected_posts(int $limit = 50): array
{
    $sql = 'SELECT ' . PP_POST_COLS . ' FROM posts p' . pp_site_join() . PP_POST_JOINS . '
            WHERE ' . pp_published_where() . " AND p.correction IS NOT NULL AND p.correction != ''
            ORDER BY p.corrected_at DESC LIMIT " . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute([now()]);
    return pp_normalize_public_posts($stmt->fetchAll());
}

/* --- Subscribers & newsletters ---------------------------------------------- */

function subscriber_by_token(string $token): ?array
{
    if ($token === '') {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM subscribers WHERE token = ? AND site_id = ?');
    $stmt->execute([$token, current_site_id()]);
    return $stmt->fetch() ?: null;
}

function active_subscribers(): array
{
    $stmt = db()->prepare("SELECT * FROM subscribers WHERE site_id = ? AND status = 'active' ORDER BY id");
    $stmt->execute([current_site_id()]);
    return $stmt->fetchAll();
}

function newsletter_by_date(string $date): ?array
{
    $stmt = db()->prepare('SELECT * FROM newsletters WHERE site_id = ? AND edition_date = ?');
    $stmt->execute([current_site_id(), $date]);
    return $stmt->fetch() ?: null;
}

function newsletters_recent(int $limit = 30): array
{
    $stmt = db()->prepare('SELECT id, edition_date, subject, status, recipients, sent_at FROM newsletters
        WHERE site_id = ? ORDER BY edition_date DESC LIMIT ' . (int) $limit);
    $stmt->execute([current_site_id()]);
    return $stmt->fetchAll();
}

/* --- Advertising ----------------------------------------------------------- */

/** All ads for this site, newest first. */
function ads_all(): array
{
    $stmt = db()->prepare('SELECT * FROM ads WHERE site_id = ? ORDER BY placement, name');
    $stmt->execute([current_site_id()]);
    return $stmt->fetchAll();
}

function ad_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM ads WHERE id = ? AND site_id = ?');
    $stmt->execute([$id, current_site_id()]);
    return $stmt->fetch() ?: null;
}

/** Whether an ad is inside its schedule window right now. */
function ad_is_live(array $ad): bool
{
    if (!$ad['enabled']) {
        return false;
    }
    $now = now();
    if (!empty($ad['start_at']) && $ad['start_at'] > $now) {
        return false;
    }
    if (!empty($ad['end_at']) && $ad['end_at'] < $now) {
        return false;
    }
    return true;
}

/**
 * Pick one live ad for a placement — round-robin by fewest impressions.
 * The impression itself is NOT counted here: rendered pages may be served
 * from the nginx microcache, where PHP never runs. The page footer prints
 * a beacon (`/ad?imp=…`, never cached) listing the ads it showed, and that
 * endpoint does the counting — every cached view still counts.
 */
function ad_for_placement(string $placement): ?array
{
    $stmt = db()->prepare('SELECT * FROM ads WHERE site_id = ? AND placement = ? AND enabled = 1');
    $stmt->execute([current_site_id(), $placement]);
    $live = array_values(array_filter($stmt->fetchAll(), 'ad_is_live'));
    if (!$live) {
        return null;
    }
    usort($live, fn ($a, $b) => $a['impressions'] <=> $b['impressions']);
    $ad = $live[0];
    $GLOBALS['pp_ads_shown'][] = (int) $ad['id'];
    return $ad;
}

/** The ads this request rendered — the footer beacon reports them. */
function pp_ads_shown(): array
{
    return array_values(array_unique($GLOBALS['pp_ads_shown'] ?? []));
}

/** Count impressions reported by the footer beacon (site-scoped ids). */
function pp_ads_count_impressions(array $ids): void
{
    $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, 10);
    if (!$ids) {
        return;
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("UPDATE ads SET impressions = impressions + 1 WHERE site_id = ? AND id IN ($marks)");
    $stmt->execute([current_site_id(), ...$ids]);
}

/* --- Network campaigns (the hub's advertising) ---------------------------- */

/**
 * Campaigns with their fleet aggregated: papers carried, served, clicks,
 * and one exemplar ads row's slot/schedule/enabled state (the rows are
 * identical by construction; only site_id and the counters differ).
 */
function campaigns_with_stats(): array
{
    $sql = 'SELECT c.*, COUNT(a.id) AS papers, COALESCE(SUM(a.impressions), 0) AS impressions,
                   COALESCE(SUM(a.clicks), 0) AS clicks,
                   MAX(a.placement) AS placement, MAX(a.kind) AS kind,
                   MAX(a.start_at) AS start_at, MAX(a.end_at) AS end_at,
                   COALESCE(MAX(a.enabled), 0) AS any_enabled
            FROM campaigns c LEFT JOIN ads a ON a.campaign_id = c.id
            GROUP BY c.id, c.name, c.advertiser, c.notes, c.created_at
            ORDER BY c.created_at DESC';
    return db()->query($sql)->fetchAll();
}

function campaign_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM campaigns WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** A campaign's ads rows with their paper names, for the breakdown table. */
function campaign_ads(int $campaignId): array
{
    $stmt = db()->prepare('SELECT a.*, s.name AS site_name, s.slug AS site_slug
                           FROM ads a JOIN sites s ON s.id = a.site_id
                           WHERE a.campaign_id = ? ORDER BY s.name');
    $stmt->execute([$campaignId]);
    return $stmt->fetchAll();
}

/**
 * Fan a campaign out to its papers: one ads row per selected site, all
 * carrying the same creative and schedule. Existing rows are updated in
 * place (their counters survive), newly-ticked papers get a fresh row,
 * and deselected papers' rows are removed — their served/click counts
 * leave the campaign's totals with them. Serving never changes: each row
 * is an ordinary per-site ad that happens to carry the campaign's stamp.
 * Returns [added, updated, removed].
 */
function pp_sync_campaign_ads(int $campaignId, array $siteIds, array $fields): array
{
    $pdo = db();
    $existing = [];
    $stmt = $pdo->prepare('SELECT id, site_id FROM ads WHERE campaign_id = ?');
    $stmt->execute([$campaignId]);
    foreach ($stmt as $row) {
        $existing[(int) $row['site_id']] = (int) $row['id'];
    }
    $siteIds = array_values(array_unique(array_map('intval', $siteIds)));
    $added = $updated = $removed = 0;

    foreach ($siteIds as $siteId) {
        if (isset($existing[$siteId])) {
            $set = implode(', ', array_map(fn ($k) => "$k = ?", array_keys($fields)));
            $pdo->prepare("UPDATE ads SET $set WHERE id = ?")
                ->execute([...array_values($fields), $existing[$siteId]]);
            $updated++;
        } else {
            $ins = $fields + ['site_id' => $siteId, 'campaign_id' => $campaignId, 'created_at' => now()];
            $cols = implode(', ', array_keys($ins));
            $marks = implode(', ', array_fill(0, count($ins), '?'));
            $pdo->prepare("INSERT INTO ads ($cols) VALUES ($marks)")->execute(array_values($ins));
            $added++;
        }
    }
    foreach ($existing as $siteId => $adId) {
        if (!in_array($siteId, $siteIds, true)) {
            $pdo->prepare('DELETE FROM ads WHERE id = ?')->execute([$adId]);
            $removed++;
        }
    }
    return [$added, $updated, $removed];
}

/* --- Stats for the dashboard ---------------------------------------------- */

function pp_counts(): array
{
    $db = db();
    $siteId = current_site_id();
    $sub = $db->prepare('SELECT COUNT(*) AS n FROM subscribers WHERE site_id = ?');
    $sub->execute([$siteId]);
    $countStatus = static function (string $status) use ($db, $siteId): int {
        if (pp_is_hub()) {
            $stmt = $db->prepare('SELECT COUNT(*) AS n FROM posts WHERE status = ?');
            $stmt->execute([$status]);
        } else {
            $stmt = $db->prepare('SELECT COUNT(*) AS n FROM posts p WHERE p.status = ? AND (EXISTS (SELECT 1 FROM post_sites ps WHERE ps.post_id = p.id AND ps.site_id = ?) OR NOT EXISTS (SELECT 1 FROM post_sites ps WHERE ps.post_id = p.id))');
            $stmt->execute([$status, $siteId]);
        }
        return (int) $stmt->fetch()['n'];
    };
    return [
        'published'   => $countStatus('published'),
        'drafts'      => $countStatus('draft'),
        'in_review'   => $countStatus('in_review'),
        'scheduled'   => $countStatus('scheduled'),
        'subscribers' => (int) $sub->fetch()['n'],
        'sources'     => (int) $db->query('SELECT COUNT(*) AS n FROM sources WHERE enabled = 1')->fetch()['n'],
    ];
}

/** Stories waiting for an editor, oldest submission first. */
function review_queue(int $limit = 20): array
{
    $siteClause = '';
    $params = [];
    if (!pp_is_hub()) {
        $siteClause = ' AND (EXISTS (SELECT 1 FROM post_sites ps WHERE ps.post_id = p.id AND ps.site_id = ?) OR NOT EXISTS (SELECT 1 FROM post_sites ps WHERE ps.post_id = p.id))';
        $params[] = current_site_id();
    }
    $sql = "SELECT p.*, c.name AS category_name, u.name AS author_name
            FROM posts p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN users u ON u.id = p.author_id
            WHERE p.status = 'in_review'" . $siteClause . '
            ORDER BY p.updated_at ASC LIMIT ' . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/* --- The media monitoring desk ------------------------------------------ */

/** Jurisdiction vocabulary — the ingest contract validates against this. */
function pp_monitor_levels(): array
{
    return [
        'federal'    => 'Federal',
        'provincial' => 'Provincial',
        'municipal'  => 'Municipal',
        'agency'     => 'Agency',
    ];
}

/** Document-type vocabulary — small on purpose; 'other' catches the rest. */
function pp_monitor_doctypes(): array
{
    return [
        'release'          => 'Press release',
        'gazette'          => 'Gazette',
        'order-in-council' => 'Order in council',
        'hansard'          => 'Hansard',
        'bill'             => 'Bill',
        'tender'           => 'Tender',
        'agenda'           => 'Agenda',
        'minutes'          => 'Minutes',
        'decision'         => 'Decision',
        'report'           => 'Report',
        'other'            => 'Other',
    ];
}

/** Region key → label, merged from every site's regions setting. */
function pp_region_labels(): array
{
    $labels = [];
    foreach (db()->query("SELECT svalue FROM settings WHERE skey = 'regions'") as $row) {
        $decoded = json_decode((string) $row['svalue'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $k => $v) {
                $labels[$k] = $labels[$k] ?? (string) $v;
            }
        }
    }
    return $labels;
}

/**
 * Insert one monitoring item, de-duplicated on url_hash — the one write path
 * shared by the ingest API, the feed poller, and the capture form.
 * Returns 'added' or 'duplicate'.
 */
function pp_monitor_add_item(array $item): string
{
    $db = db();
    $hash = sha1((string) $item['url']);
    $seen = $db->prepare('SELECT 1 FROM monitor_items WHERE url_hash = ?');
    $seen->execute([$hash]);
    if ($seen->fetch()) {
        return 'duplicate';
    }
    try {
        $db->prepare('INSERT INTO monitor_items
                (feed_id, source_name, level, region, doc_type, title, url, url_hash,
                 summary, body_excerpt, published_at, fetched_at, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
           ->execute([
               $item['feed_id'] ?? null,
               mb_substr(trim((string) ($item['source'] ?? '')), 0, 160),
               $item['level'],
               mb_substr(slugify((string) ($item['region'] ?? '')), 0, 40),
               $item['doc_type'],
               mb_substr(trim((string) $item['title']), 0, 255),
               mb_substr(trim((string) $item['url']), 0, 600),
               $hash,
               mb_substr(trim((string) ($item['summary'] ?? '')), 0, 2000),
               mb_substr(trim((string) ($item['body_excerpt'] ?? '')), 0, 8000),
               $item['published_at'] ?? null,
               now(),
               'new',
           ]);
    } catch (PDOException $e) {
        // A concurrent insert of the same URL is a duplicate, not an error.
        if (str_contains(strtolower($e->getMessage()), 'unique')) {
            return 'duplicate';
        }
        throw $e;
    }
    return 'added';
}

/** Poll one monitoring feed into monitor_items. Returns [addedCount, errorOrNull]. */
function pp_monitor_poll_feed(array $feed): array
{
    [$xml, $err] = http_get($feed['url'], 20);
    $db = db();
    $stamp = $db->prepare('UPDATE monitor_feeds SET last_fetched_at = ?, last_status = ? WHERE id = ?');
    if ($xml === null) {
        $stamp->execute([now(), 'error: ' . mb_substr($err, 0, 240), (int) $feed['id']]);
        return [0, $err];
    }
    [$items, $perr] = parse_feed($xml);
    if ($perr !== null) {
        $stamp->execute([now(), 'error: ' . mb_substr($perr, 0, 240), (int) $feed['id']]);
        return [0, $perr];
    }
    $new = 0;
    foreach ($items as $item) {
        if (trim((string) ($item['title'] ?? '')) === '' || !preg_match('#^https?://#i', (string) ($item['url'] ?? ''))) {
            continue;
        }
        $result = pp_monitor_add_item([
            'feed_id'      => (int) $feed['id'],
            'source'       => $feed['name'],
            'level'        => $feed['level'],
            'region'       => $feed['region'],
            'doc_type'     => $feed['doc_type'],
            'title'        => $item['title'],
            'url'          => $item['url'],
            'summary'      => (string) ($item['summary'] ?? ''),
            'published_at' => !empty($item['published_at']) ? $item['published_at'] : null,
        ]);
        if ($result === 'added') {
            $new++;
        }
    }
    $stamp->execute([now(), 'ok: ' . $new . ' new', (int) $feed['id']]);
    return [$new, null];
}

/* --- Analytics & Search Console ------------------------------------------ */

/** Read another site's setting straight from the shared table. */
function pp_setting_for_site(int $siteId, string $key, string $default = ''): string
{
    $stmt = db()->prepare('SELECT svalue FROM settings WHERE site_id = ? AND skey = ?');
    $stmt->execute([$siteId, $key]);
    $row = $stmt->fetch();
    return $row !== false ? (string) $row['svalue'] : $default;
}

/** A site's public domain (sites.domain), '' when unknown. */
function pp_site_domain(int $siteId): string
{
    $stmt = db()->prepare('SELECT slug, domain FROM sites WHERE id = ?');
    $stmt->execute([$siteId]);
    $paper = $stmt->fetch();
    return $paper ? pp_site_canonical_host($paper['slug'], (string) $paper['domain']) : '';
}

/* --- Hardening: sign-in throttle, audit trail, IP allowlist -------------- */

/** The address nginx saw. We sit directly behind nginx, so no header trust. */
function pp_client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

/** Record a sign-in attempt; the throttle window reads these. */
function pp_login_record(string $email, bool $succeeded): void
{
    try {
        db()->prepare('INSERT INTO login_attempts (email, ip, succeeded, created_at) VALUES (?, ?, ?, ?)')
            ->execute([mb_substr(mb_strtolower(trim($email)), 0, 191), mb_substr(pp_client_ip(), 0, 64), $succeeded ? 1 : 0, now()]);
    } catch (PDOException) {
        // A full disk or racing migration must never turn into a login fatal.
    }
}

/**
 * Too many recent failures for this email or this address? Sliding window:
 * 6 failed tries per account or 20 per address inside 15 minutes locks the
 * form (a "try later" message, no account state touched). Successes never
 * count against anyone; the window simply expires.
 */
function pp_login_blocked(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - 900);
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE succeeded = 0 AND email = ? AND created_at > ?');
        $stmt->execute([mb_substr(mb_strtolower(trim($email)), 0, 191), $since]);
        if ((int) $stmt->fetchColumn() >= 6) {
            return true;
        }
        $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE succeeded = 0 AND ip = ? AND created_at > ?');
        $stmt->execute([mb_substr(pp_client_ip(), 0, 64), $since]);
        return (int) $stmt->fetchColumn() >= 20;
    } catch (PDOException) {
        return false;
    }
}

/**
 * Forget this account's recent failures, lifting the throttle at once
 * instead of waiting out the 15-minute window. Only the command-line
 * recovery tool calls this: from a browser the wait *is* the defence.
 * Returns how many attempts were cleared.
 */
function pp_login_clear(string $email): int
{
    try {
        $stmt = db()->prepare('DELETE FROM login_attempts WHERE succeeded = 0 AND email = ?');
        $stmt->execute([mb_substr(mb_strtolower(trim($email)), 0, 191)]);
        return $stmt->rowCount();
    } catch (PDOException) {
        return 0;
    }
}

/**
 * Append to the audit trail. Best-effort by design: the recorded action has
 * already happened, so a logging hiccup must never roll it back or 500 the
 * page. Pass $asUser when the session user isn't set yet (the sign-in itself).
 */
function pp_audit(string $action, string $target = '', string $detail = '', ?array $asUser = null): void
{
    try {
        $user = $asUser ?? (function_exists('current_user') ? current_user() : null);
        // Site 0 is the global sentinel: an action taken before any site row
        // exists (founding the first admin on a fresh install) still audits.
        $siteId = function_exists('pp_current_site_or_null')
            ? (int) (pp_current_site_or_null()['id'] ?? 0)
            : current_site_id();
        db()->prepare('INSERT INTO audit_log (site_id, user_id, user_name, action, target, detail, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $siteId,
                (int) ($user['id'] ?? 0),
                mb_substr((string) ($user['name'] ?? ''), 0, 120),
                mb_substr($action, 0, 60),
                mb_substr($target, 0, 160),
                $detail,
                mb_substr(pp_client_ip(), 0, 64),
                now(),
            ]);
    } catch (Throwable) {
        // Auditing observes; it never interferes.
    }
}

/** Is this a plausible allowlist entry — an IP, or an IP with /bits? */
function pp_cidr_valid(string $entry): bool
{
    [$net, $bits] = array_pad(explode('/', trim($entry), 2), 2, null);
    $bin = @inet_pton((string) $net);
    if ($bin === false) {
        return false;
    }
    if ($bits === null || $bits === '') {
        return true;
    }
    return ctype_digit((string) $bits) && (int) $bits <= strlen($bin) * 8;
}

/** Does $ip fall inside $cidr ("203.0.113.7", "10.0.0.0/8", v6 alike)? */
function pp_ip_in_cidr(string $ip, string $cidr): bool
{
    [$net, $bits] = array_pad(explode('/', trim($cidr), 2), 2, null);
    $ipBin = @inet_pton($ip);
    $netBin = @inet_pton((string) $net);
    if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
        return false;
    }
    $max = strlen($netBin) * 8;
    $bits = $bits === null || $bits === '' ? $max : (int) $bits;
    if ($bits < 0 || $bits > $max) {
        return false;
    }
    $bytes = intdiv($bits, 8);
    if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($netBin, 0, $bytes)) {
        return false;
    }
    $rem = $bits % 8;
    if ($rem > 0) {
        $mask = (0xFF << (8 - $rem)) & 0xFF;
        if ((ord($ipBin[$bytes]) & $mask) !== (ord($netBin[$bytes]) & $mask)) {
            return false;
        }
    }
    return true;
}

/**
 * Hub admin IP allowlist. Empty setting = open (the default). Entries are
 * IPs or CIDR ranges separated by newlines, commas or spaces. Evaluated
 * only on the hub; a mistake locks out /admin there, never the papers —
 * and the papers' shared settings page can clear it again.
 */
function pp_ip_allowlisted(): bool
{
    $raw = trim(setting('admin_ip_allowlist', ''));
    if ($raw === '') {
        return true;
    }
    $ip = pp_client_ip();
    foreach (preg_split('/[\s,]+/', $raw) ?: [] as $entry) {
        if ($entry !== '' && pp_ip_in_cidr($ip, $entry)) {
            return true;
        }
    }
    return false;
}

/* --- The social desk ------------------------------------------------------- */

/** The desk's platforms, in display order. Keys are what social_shares stores. */
function pp_social_platforms(): array
{
    return ['x' => 'X (Twitter)', 'threads' => 'Threads', 'instagram' => 'Instagram', 'facebook' => 'Facebook'];
}

/** Every share row for one story, keyed by platform. */
function pp_social_shares(int $postId): array
{
    $stmt = db()->prepare('SELECT * FROM social_shares WHERE post_id = ?');
    $stmt->execute([$postId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['platform']] = $row;
    }
    return $out;
}

/**
 * Insert-or-update one platform's share row. posted_at follows the checkbox:
 * first confirmation stamps it, unticking clears it, re-saving an already
 * confirmed row keeps the original stamp — the tracker reads it as "when did
 * this actually go out", not "when was this row last touched".
 */
function pp_social_save(int $postId, string $platform, array $f): void
{
    if (!isset(pp_social_platforms()[$platform])) {
        return;
    }
    $stmt = db()->prepare('SELECT id, posted_at FROM social_shares WHERE post_id = ? AND platform = ?');
    $stmt->execute([$postId, $platform]);
    $row = $stmt->fetch();
    $isPosted = (int) !empty($f['is_posted']);
    $postedAt = $isPosted ? (($row['posted_at'] ?? null) ?: now()) : null;
    $vals = [
        mb_substr(trim((string) ($f['post_title'] ?? '')), 0, 255),
        (string) ($f['post_content'] ?? ''),
        mb_substr(trim((string) ($f['image_url'] ?? '')), 0, 500),
        $isPosted,
        $postedAt,
        now(),
    ];
    if ($row) {
        db()->prepare('UPDATE social_shares SET post_title = ?, post_content = ?, image_url = ?, is_posted = ?, posted_at = ?, updated_at = ? WHERE id = ?')
            ->execute([...$vals, (int) $row['id']]);
    } else {
        db()->prepare('INSERT INTO social_shares (post_title, post_content, image_url, is_posted, posted_at, updated_at, post_id, platform, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([...$vals, $postId, $platform, now()]);
    }
}

/**
 * The public URL a story is shared under. A story can run on several papers;
 * the share always points at ONE of them — the canonical paper where set,
 * otherwise the first paper it runs on. The hostname comes from the same two
 * places the watch reads: sites.domain for the founding papers, the domains
 * table (shortest form, so bare beats www) for everything since.
 */
/**
 * A paper's canonical public hostname: its `sites.domain` when set, else
 * the shortest hostname the `domains` table maps to it (the bare domain
 * over www; every launch pack lists the canonical one first), else ''.
 * The one rule for both of a paper's absolute addresses: its own
 * (site_url()) and a story's (pp_post_public_url()).
 */
function pp_site_canonical_host(string $slug, string $domain = ''): string
{
    $host = trim($domain);
    if ($host === '' && $slug !== '') {
        $stmt = db()->prepare('SELECT hostname FROM domains WHERE site_slug = ? ORDER BY LENGTH(hostname), hostname LIMIT 1');
        $stmt->execute([$slug]);
        $host = trim((string) ($stmt->fetchColumn() ?: ''));
    }
    return $host;
}

/** The slugs of every site that claims a hostname, by either record. */
function pp_host_claimants(string $host): array
{
    $stmt = db()->prepare('SELECT site_slug FROM domains WHERE hostname = ?');
    $stmt->execute([$host]);
    $slugs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $stmt = db()->prepare('SELECT slug FROM sites WHERE LOWER(domain) = ?');
    $stmt->execute([$host]);
    return array_values(array_unique(array_map('strval', array_merge($slugs, $stmt->fetchAll(PDO::FETCH_COLUMN)))));
}

function pp_post_public_url(array $post): string
{
    $siteId = (int) ($post['canonical_site_id'] ?? 0);
    if ($siteId === 0) {
        $stmt = db()->prepare('SELECT site_id FROM post_sites WHERE post_id = ? ORDER BY site_id LIMIT 1');
        $stmt->execute([(int) ($post['id'] ?? 0)]);
        $siteId = (int) ($stmt->fetchColumn() ?: current_site_id());
    }
    $stmt = db()->prepare('SELECT slug, domain FROM sites WHERE id = ?');
    $stmt->execute([$siteId]);
    $site = $stmt->fetch() ?: ['slug' => '', 'domain' => ''];
    $host = pp_site_canonical_host((string) $site['slug'], (string) $site['domain']);
    if ($host === '') {
        return rtrim(site_url(), '/') . '/story/' . rawurlencode((string) ($post['slug'] ?? ''));
    }
    return 'https://' . $host . '/story/' . rawurlencode((string) ($post['slug'] ?? ''));
}

/* --- Revision history: what was live, when --------------------------------- */

/**
 * Update a post's fields, conditionally on its CURRENT status still being
 * one of $requireStatus — the write and the state check are one atomic
 * statement, so a request that read the post as a draft cannot land its
 * write after another request published it. Pass null to skip the state
 * condition (editor writes, which are authorized in any state). Returns
 * whether a row was actually written; a false return means the post is
 * gone or its state moved on, and the caller must not proceed with
 * dependent writes (tags, sites, snapshots).
 *
 * Row counts: Postgres and SQLite count MATCHED rows even when the new
 * values equal the old, so a false return means the row is gone or its
 * state moved on; pp_guarded_update_failure() names which, for the
 * error message only — the atomic UPDATE above stays the enforcement.
 * On the legacy MySQL driver rowCount() reports CHANGED rows, so an
 * identical re-save misreports as a conflict there — a known defect,
 * deferred outside this build (production runs Postgres).
 */
function pp_guarded_post_update(int $postId, array $fields, ?array $requireStatus): bool
{
    if (!$fields) {
        return false;
    }
    $set = implode(', ', array_map(fn ($k) => "$k = ?", array_keys($fields)));
    $sql = "UPDATE posts SET $set WHERE id = ?";
    $params = [...array_values($fields), $postId];
    if ($requireStatus !== null) {
        $marks = implode(',', array_fill(0, count($requireStatus), '?'));
        $sql .= " AND status IN ($marks)";
        $params = [...$params, ...$requireStatus];
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount() > 0;
}

/**
 * Why did a guarded update land nowhere? 'missing' (the post is gone) or
 * 'state' (it exists but its current status refused the write). This is a
 * fresh read AFTER the atomic refusal, used only to phrase the message —
 * never to decide whether a write succeeded.
 */
function pp_guarded_update_failure(int $postId): string
{
    $stmt = db()->prepare('SELECT 1 FROM posts WHERE id = ?');
    $stmt->execute([$postId]);
    return $stmt->fetch() === false ? 'missing' : 'state';
}

/** Most stories one bulk action may touch (the list shows 25 a page). */
const PP_BULK_STATUS_LIMIT = 100;

/**
 * The Stories list's bulk bar: move many stories to one status at once.
 *
 * $seen maps each ticked story's id to the status the list SHOWED for it,
 * and that status is the compare-and-swap condition: a story whose status
 * moved on after the page loaded (another editor published it, say) is
 * skipped as 'changed' and left alone, never acted on from a stale view.
 * Otherwise each story passes exactly the checks a single save does: the
 * write policy runs against its PERSISTED row (pp_post_write_denied:
 * authors only reshape their own draft and in-review work, and never
 * publish), and the write lands only while the status is still the one
 * seen.
 *
 * Publishing means live now: published_at is stamped when it is empty or
 * still in the future, and kept when it is already in the past (a story
 * returning from draft keeps its original date). It also clears the
 * publish-on-image flag, because a person has now published the story
 * and the image lane must not publish it again if it later returns to
 * draft. Then the editor's follow-ups run: on a paper's admin an
 * unassigned story is mapped to that paper, and the agent desk's
 * auto-queue fires. Status is not revision content, so no snapshot is
 * taken; the audit trail records the change.
 *
 * Returns ['changed' => int[], 'skipped' => [reason => count],
 * 'unmapped' => int[]]. Reasons: already, denied, missing, changed,
 * limit. 'unmapped' lists stories published from the hub that run on no
 * paper yet.
 */
function pp_bulk_set_status(array $user, array $seen, string $target): array
{
    $result = ['changed' => [], 'skipped' => [], 'unmapped' => []];
    $skip = function (string $why, int $n = 1) use (&$result): void {
        $result['skipped'][$why] = ($result['skipped'][$why] ?? 0) + $n;
    };

    $picks = [];
    foreach ($seen as $id => $status) {
        if ((int) $id > 0 && in_array($status, ['draft', 'in_review', 'published', 'scheduled'], true)) {
            $picks[(int) $id] = $status;
        }
    }
    $allowed = is_editor($user) ? ['published', 'in_review', 'draft'] : ['in_review', 'draft'];
    if (!in_array($target, $allowed, true)) {
        if ($picks) {
            $skip('denied', count($picks));
        }
        return $result;
    }
    if (count($picks) > PP_BULK_STATUS_LIMIT) {
        $skip('limit', count($picks) - PP_BULK_STATUS_LIMIT);
        $picks = array_slice($picks, 0, PP_BULK_STATUS_LIMIT, true);
    }

    $read = db()->prepare('SELECT id, status, author_id, published_at FROM posts WHERE id = ?');
    foreach ($picks as $id => $wasStatus) {
        $read->execute([$id]);
        $post = $read->fetch();
        if (!$post) {
            $skip('missing');
            continue;
        }
        if ($post['status'] === $target) {
            $skip('already');
            continue;
        }
        if ($post['status'] !== $wasStatus) {
            $skip('changed');
            continue;
        }
        if (pp_post_write_denied($user, $post, 'status') !== null) {
            $skip('denied');
            continue;
        }
        $fields = ['status' => $target, 'updated_at' => now()];
        if ($target === 'published') {
            $at = (string) ($post['published_at'] ?? '');
            if ($at === '' || strtotime($at) > time()) {
                $fields['published_at'] = now();
            }
            $fields['awaiting_image'] = 0;
        }
        if (!pp_guarded_post_update($id, $fields, [$wasStatus])) {
            $skip(pp_guarded_update_failure($id) === 'missing' ? 'missing' : 'changed');
            continue;
        }
        $result['changed'][] = $id;

        if ($target === 'published') {
            if (!site_ids_for_post($id)) {
                if (pp_is_hub()) {
                    $result['unmapped'][] = $id;
                } else {
                    set_post_sites($id, [current_site_id()]);
                }
            }
            require_once PP_ROOT . '/app/agents.php';
            pp_agent_auto_enqueue($id);
            pp_indexnow_notify_post($id);
        }
    }

    if ($result['changed']) {
        $skipped = [];
        foreach ($result['skipped'] as $why => $n) {
            $skipped[] = "$why $n";
        }
        pp_audit(
            'stories.bulk_status',
            count($result['changed']) . ' → ' . $target,
            'ids ' . implode(',', $result['changed']) . ($skipped ? '; skipped ' . implode(', ', $skipped) : ''),
            $user
        );
    }
    return $result;
}

/**
 * The flash line for a pp_bulk_set_status() result: what changed, what
 * was skipped and why, and what still needs a person (stories published
 * from the hub that run on no paper yet).
 */
function pp_bulk_status_summary(array $r, string $target): string
{
    $n = count($r['changed']);
    $was = fn (int $k): string => $k === 1 ? 'was' : 'were';
    $parts = [];
    if ($n) {
        $done = ['published' => 'published', 'in_review' => 'sent to review', 'draft' => 'moved to draft'][$target] ?? "set to $target";
        $parts[] = $n . ' ' . ($n === 1 ? 'story' : 'stories') . " $done.";
    }
    $why = [];
    foreach ($r['skipped'] as $reason => $k) {
        $why[] = match ($reason) {
            'already' => "$k " . $was($k) . ' already ' . match ($target) {
                'published' => 'published',
                'in_review' => 'in review',
                default     => $k === 1 ? 'a draft' : 'drafts',
            },
            'denied'  => "$k " . ($k === 1 ? "isn't" : "aren't") . " yours to change (another author's, or published or scheduled by an editor)",
            'missing' => "$k no longer " . ($k === 1 ? 'exists' : 'exist'),
            'changed' => "$k " . $was($k) . ' changed by someone else after this list loaded (reload to see ' . ($k === 1 ? 'it' : 'them') . ')',
            'limit'   => "$k " . $was($k) . ' over the ' . PP_BULK_STATUS_LIMIT . '-story limit for one action',
            default   => "$k for another reason",
        };
    }
    if ($why) {
        $parts[] = ($n ? 'Skipped ' : 'Nothing changed. Skipped ') . array_sum($r['skipped']) . ': ' . implode('; ', $why) . '.';
    }
    if ($r['unmapped']) {
        $u = count($r['unmapped']);
        $who = $u === $n ? ($u === 1 ? 'It runs' : 'They run') : ($u === 1 ? '1 of them runs' : "$u of them run");
        $parts[] = "$who on no paper yet: choose " . ($u === 1 ? 'its' : 'their') . ' papers on the Network desk to put '
                 . ($u === 1 ? 'it' : 'them') . ' on a front page.';
    }
    return implode(' ', $parts);
}

/**
 * Snapshot a story's current text into its revision history. Called after
 * every content-changing write (create, save, agent approval, restore), so
 * each row answers "what did the story say from this moment on". History is
 * capped per story; autosaves pass $minIntervalSec so a typing session
 * collapses to one snapshot per half hour instead of hundreds.
 */
function pp_post_snapshot(int $postId, string $reason, string $by = '', int $minIntervalSec = 0): void
{
    try {
        $stmt = db()->prepare('SELECT title, lede, body, meta_description, correction, image, image_caption, image_credit, image_alt FROM posts WHERE id = ?');
        $stmt->execute([$postId]);
        $post = $stmt->fetch();
        if (!$post) {
            return;
        }
        if ($minIntervalSec > 0) {
            $stmt = db()->prepare('SELECT created_at FROM post_revisions WHERE post_id = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$postId]);
            $last = (string) ($stmt->fetchColumn() ?: '');
            if ($last !== '' && strtotime($last) > time() - $minIntervalSec) {
                return;
            }
        }
        db()->prepare('INSERT INTO post_revisions (post_id, title, lede, body, meta_description, correction, image, image_caption, image_credit, image_alt, saved_by, reason, created_at)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $postId,
                (string) $post['title'],
                (string) ($post['lede'] ?? ''),
                (string) ($post['body'] ?? ''),
                (string) $post['meta_description'],
                (string) ($post['correction'] ?? ''),
                (string) $post['image'],
                (string) $post['image_caption'],
                (string) ($post['image_credit'] ?? ''),
                (string) ($post['image_alt'] ?? ''),
                mb_substr($by, 0, 120),
                mb_substr($reason, 0, 40),
                now(),
            ]);
        // Cap the history: find the oldest id still worth keeping, drop the rest.
        $stmt = db()->prepare('SELECT id FROM post_revisions WHERE post_id = ? ORDER BY id DESC LIMIT 1 OFFSET 39');
        $stmt->execute([$postId]);
        $cutoff = (int) ($stmt->fetchColumn() ?: 0);
        if ($cutoff > 0) {
            db()->prepare('DELETE FROM post_revisions WHERE post_id = ? AND id < ?')->execute([$postId, $cutoff]);
        }
    } catch (PDOException) {
        // History observes the save; it must never break it.
    }
}

function pp_post_revisions(int $postId, int $limit = 12): array
{
    $stmt = db()->prepare('SELECT id, saved_by, reason, created_at FROM post_revisions WHERE post_id = ? ORDER BY id DESC LIMIT ' . max(1, $limit));
    $stmt->execute([$postId]);
    return $stmt->fetchAll();
}

function pp_revision_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM post_revisions WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/* --- Ops: the cron ledger and the watch snapshot ---------------------------- */

/** Record one cron run; the dashboard and the watch read these. */
function pp_ops_record(string $job, bool $ok, string $note, string $startedAt): void
{
    try {
        db()->prepare('INSERT INTO ops_runs (job, site_id, ok, note, started_at, finished_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([mb_substr($job, 0, 40), current_site_id(), $ok ? 1 : 0, mb_substr($note, 0, 500), $startedAt, now()]);
    } catch (PDOException) {
        // The ledger must never take the job down with it.
    }
}

/** The latest run per job, newest first. */
function pp_ops_latest(): array
{
    $latest = [];
    foreach (db()->query('SELECT * FROM ops_runs ORDER BY id DESC LIMIT 400') as $run) {
        $latest[$run['job']] = $latest[$run['job']] ?? $run;
    }
    return $latest;
}

/**
 * The public URL of a story on a given site, for API responses that
 * hand a published address to a caller outside any one paper's request
 * context (the ingest lane). Built from the domains table — the first
 * hostname mapped to the site — and falling back to a relative path
 * when the site has no domain yet (pre-launch fixtures).
 */
function pp_story_public_url(string $siteSlug, string $storySlug, ?string $lang = null): string
{
    $stmt = db()->prepare('SELECT hostname FROM domains WHERE site_slug = ? ORDER BY id LIMIT 1');
    $stmt->execute([$siteSlug]);
    $host = (string) ($stmt->fetchColumn() ?: '');
    if ($lang === null) {
        $lStmt = db()->prepare('SELECT lang FROM posts WHERE slug = ? LIMIT 1');
        $lStmt->execute([$storySlug]);
        $lang = (string) ($lStmt->fetchColumn() ?: '');
    }
    $defLang = function_exists('pp_site_default_lang_for') ? pp_site_default_lang_for($siteSlug) : 'en';
    $allowed = function_exists('pp_site_languages_for') ? pp_site_languages_for($siteSlug) : [$defLang];
    $useLang = ($lang !== '' && in_array($lang, $allowed, true)) ? $lang : $defLang;
    $path = ($useLang !== $defLang) ? '/' . $useLang . '/story/' . $storySlug : '/story/' . $storySlug;
    return ($host !== '' ? 'https://' . $host : '') . $path;
}
