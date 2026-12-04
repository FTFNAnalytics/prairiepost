<?php
/**
 * The Prairie Dispatch — schema install and migrations.
 * Drivers: sqlite (default), pgsql (shared network database, e.g. Supabase),
 * mysql. The canonical Postgres DDL also ships as supabase/schema.sql.
 */

function pp_schema_installed(PDO $pdo, string $driver): bool
{
    try {
        if ($driver === 'pgsql') {
            // Scope the check to OUR namespace, and to a table only this app
            // creates. A shared database may carry another application's
            // "settings" table in public — that must never read as ours.
            $stmt = $pdo->prepare('SELECT 1 FROM pg_tables WHERE schemaname = ? AND tablename = ?');
            $stmt->execute([pp_pg_schema(), 'post_sites']);
            return $stmt->fetch() !== false;
        }
        $sql = $driver === 'mysql'
            ? "SHOW TABLES LIKE 'settings'"
            : "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'settings'";
        $stmt = $pdo->query($sql);
        return $stmt !== false && $stmt->fetch() !== false;
    } catch (PDOException) {
        return false;
    }
}

/** DDL statements for the current schema version, per driver. */
function pp_schema_ddl(string $driver): array
{
    $mysql = $driver === 'mysql';
    $pgsql = $driver === 'pgsql';

    $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
        : ($pgsql ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    $dt = $pgsql ? 'TIMESTAMP' : 'DATETIME';
    $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $stmts = [
        "CREATE TABLE sites (
            id $id,
            name VARCHAR(160) NOT NULL,
            slug VARCHAR(191) NOT NULL UNIQUE,
            domain VARCHAR(255) NOT NULL DEFAULT '',
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE domains (
            id $id,
            hostname VARCHAR(255) NOT NULL UNIQUE,
            site_slug VARCHAR(191) NOT NULL,
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE ingest_agents (
            id $id,
            name VARCHAR(120) NOT NULL UNIQUE,
            token_hash VARCHAR(64) NOT NULL UNIQUE,
            sites TEXT NOT NULL,
            desks TEXT NOT NULL DEFAULT '',
            enabled INTEGER NOT NULL DEFAULT 1,
            draft_only INTEGER NOT NULL DEFAULT 0,
            lookup_scope VARCHAR(10) NOT NULL DEFAULT '',
            update_published INTEGER NOT NULL DEFAULT 0,
            read_scope VARCHAR(10) NOT NULL DEFAULT '',
            edit_drafts INTEGER NOT NULL DEFAULT 0,
            notes_scope VARCHAR(10) NOT NULL DEFAULT '',
            created_at $dt NOT NULL,
            last_used_at $dt
        )$suffix",

        "CREATE TABLE ingest_receipts (
            id $id,
            site_id INTEGER NOT NULL,
            source_story_id VARCHAR(120) NOT NULL,
            post_id INTEGER NOT NULL,
            slug VARCHAR(191) NOT NULL DEFAULT '',
            payload_hash VARCHAR(64) NOT NULL,
            filed_by VARCHAR(120) NOT NULL DEFAULT '',
            created_at $dt NOT NULL,
            CONSTRAINT uq_ingest_receipt UNIQUE (site_id, source_story_id)
        )$suffix",

        "CREATE TABLE media_clients (
            id $id,
            name VARCHAR(120) NOT NULL UNIQUE,
            token_hash VARCHAR(64) NOT NULL UNIQUE,
            scopes VARCHAR(255) NOT NULL,
            enabled INTEGER NOT NULL DEFAULT 1,
            created_at $dt NOT NULL,
            last_used_at $dt
        )$suffix",

        "CREATE TABLE story_sources (
            id $id,
            post_id INTEGER NOT NULL,
            url VARCHAR(600) NOT NULL,
            title VARCHAR(255) NOT NULL DEFAULT '',
            retrieved_at $dt,
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE social_shares (
            id $id,
            post_id INTEGER NOT NULL,
            platform VARCHAR(20) NOT NULL,
            post_title VARCHAR(255) NOT NULL DEFAULT '',
            post_content TEXT,
            image_url VARCHAR(500) NOT NULL DEFAULT '',
            is_posted INTEGER NOT NULL DEFAULT 0,
            posted_at $dt,
            created_at $dt NOT NULL,
            updated_at $dt NOT NULL,
            CONSTRAINT uq_social_share UNIQUE (post_id, platform)
        )$suffix",

        "CREATE TABLE users (
            id $id,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(191) NOT NULL UNIQUE,
            pass_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'author',
            slug VARCHAR(191) NOT NULL DEFAULT '',
            title VARCHAR(120) NOT NULL DEFAULT '',
            bio TEXT,
            photo VARCHAR(255) NOT NULL DEFAULT '',
            totp_secret VARCHAR(64) NOT NULL DEFAULT '',
            totp_enabled INTEGER NOT NULL DEFAULT 0,
            session_epoch INTEGER NOT NULL DEFAULT 0,
            created_at $dt NOT NULL,
            is_network_admin INTEGER NOT NULL DEFAULT 0
        )$suffix",

        "CREATE TABLE site_memberships (
            id $id,
            user_id INTEGER NOT NULL,
            site_id INTEGER NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'author',
            can_publish INTEGER NOT NULL DEFAULT 0,
            created_at $dt NOT NULL,
            CONSTRAINT uq_site_membership UNIQUE (user_id, site_id)
        )$suffix",

        "CREATE TABLE categories (
            id $id,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(191) NOT NULL UNIQUE,
            color VARCHAR(20) NOT NULL DEFAULT '#17301C',
            color_is_fill INTEGER NOT NULL DEFAULT 0,
            description TEXT,
            sort INTEGER NOT NULL DEFAULT 0
        )$suffix",

        "CREATE TABLE posts (
            id $id,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(191) NOT NULL UNIQUE,
            category_id INTEGER,
            author_id INTEGER,
            byline VARCHAR(120) NOT NULL DEFAULT '',
            dateline VARCHAR(120) NOT NULL DEFAULT '',
            lede TEXT,
            body TEXT,
            image VARCHAR(255) NOT NULL DEFAULT '',
            image_alt VARCHAR(255) NOT NULL DEFAULT '',
            image_caption VARCHAR(255) NOT NULL DEFAULT '',
            image_credit VARCHAR(120) NOT NULL DEFAULT '',
            meta_description VARCHAR(255) NOT NULL DEFAULT '',
            source_url VARCHAR(500) NOT NULL DEFAULT '',
            source_name VARCHAR(160) NOT NULL DEFAULT '',
            post_type VARCHAR(20) NOT NULL DEFAULT 'story',
            region VARCHAR(40) NOT NULL DEFAULT '',
            origin VARCHAR(20) NOT NULL DEFAULT '',
            canonical_site_id INTEGER,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            awaiting_image INTEGER NOT NULL DEFAULT 0,
            review_note TEXT,
            is_featured INTEGER NOT NULL DEFAULT 0,
            placement VARCHAR(20) NOT NULL DEFAULT '',
            views INTEGER NOT NULL DEFAULT 0,
            correction TEXT,
            corrected_at $dt,
            published_at $dt,
            filed_by VARCHAR(120) NOT NULL DEFAULT '',
            content_hash VARCHAR(64) NOT NULL DEFAULT '',
            lang VARCHAR(10) NOT NULL DEFAULT 'en',
            translation_group VARCHAR(64) NOT NULL DEFAULT '',
            created_at $dt NOT NULL,
            updated_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE post_sites (
            post_id INTEGER NOT NULL,
            site_id INTEGER NOT NULL,
            placement VARCHAR(20) NOT NULL DEFAULT '',
            PRIMARY KEY (post_id, site_id)
        )$suffix",

        "CREATE TABLE slug_redirects (
            id $id,
            site_id INTEGER NOT NULL,
            old_slug VARCHAR(191) NOT NULL,
            post_id INTEGER NOT NULL,
            created_at $dt NOT NULL,
            CONSTRAINT uq_slug_redirect UNIQUE (site_id, old_slug)
        )$suffix",

        "CREATE TABLE tags (
            id $id,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(191) NOT NULL UNIQUE
        )$suffix",

        "CREATE TABLE post_tags (
            post_id INTEGER NOT NULL,
            tag_id INTEGER NOT NULL,
            PRIMARY KEY (post_id, tag_id)
        )$suffix",

        "CREATE TABLE sources (
            id $id,
            name VARCHAR(160) NOT NULL,
            url VARCHAR(500) NOT NULL,
            region VARCHAR(40) NOT NULL,
            enabled INTEGER NOT NULL DEFAULT 1,
            last_fetched_at $dt,
            last_status VARCHAR(255) NOT NULL DEFAULT ''
        )$suffix",

        "CREATE TABLE news_items (
            id $id,
            source_id INTEGER NOT NULL,
            region VARCHAR(40) NOT NULL,
            title VARCHAR(500) NOT NULL,
            url VARCHAR(600) NOT NULL,
            url_hash CHAR(40) NOT NULL UNIQUE,
            summary TEXT,
            published_at $dt,
            fetched_at $dt NOT NULL,
            used INTEGER NOT NULL DEFAULT 0
        )$suffix",

        "CREATE TABLE subscribers (
            id $id,
            site_id INTEGER NOT NULL DEFAULT 1,
            email VARCHAR(191) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            token VARCHAR(64) NOT NULL DEFAULT '',
            confirmed_at $dt,
            consent_note VARCHAR(255) NOT NULL DEFAULT '',
            created_at $dt NOT NULL,
            CONSTRAINT uq_sub UNIQUE (site_id, email)
        )$suffix",

        "CREATE TABLE newsletters (
            id $id,
            site_id INTEGER NOT NULL,
            edition_date VARCHAR(10) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            html TEXT,
            status VARCHAR(20) NOT NULL DEFAULT 'sent',
            recipients INTEGER NOT NULL DEFAULT 0,
            sent_at $dt,
            created_at $dt NOT NULL,
            CONSTRAINT uq_edition UNIQUE (site_id, edition_date)
        )$suffix",

        "CREATE TABLE newsletter_deliveries (
            id $id,
            newsletter_id INTEGER NOT NULL,
            subscriber_id INTEGER NOT NULL,
            email VARCHAR(191) NOT NULL,
            token VARCHAR(64) NOT NULL DEFAULT '',
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            error VARCHAR(255) NOT NULL DEFAULT '',
            attempts INTEGER NOT NULL DEFAULT 0,
            sent_at $dt,
            created_at $dt NOT NULL,
            CONSTRAINT uq_newsletter_delivery UNIQUE (newsletter_id, subscriber_id)
        )$suffix",

        "CREATE TABLE settings (
            site_id INTEGER NOT NULL,
            skey VARCHAR(100) NOT NULL,
            svalue TEXT,
            PRIMARY KEY (site_id, skey)
        )$suffix",

        "CREATE TABLE ads (
            id $id,
            site_id INTEGER NOT NULL,
            name VARCHAR(160) NOT NULL,
            placement VARCHAR(20) NOT NULL DEFAULT 'rail',
            kind VARCHAR(20) NOT NULL DEFAULT 'house',
            image VARCHAR(255) NOT NULL DEFAULT '',
            link_url VARCHAR(500) NOT NULL DEFAULT '',
            html TEXT,
            kicker VARCHAR(80) NOT NULL DEFAULT '',
            heading VARCHAR(160) NOT NULL DEFAULT '',
            body_text VARCHAR(255) NOT NULL DEFAULT '',
            button_label VARCHAR(60) NOT NULL DEFAULT '',
            start_at $dt,
            end_at $dt,
            enabled INTEGER NOT NULL DEFAULT 1,
            impressions INTEGER NOT NULL DEFAULT 0,
            clicks INTEGER NOT NULL DEFAULT 0,
            campaign_id INTEGER,
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE campaigns (
            id $id,
            name VARCHAR(160) NOT NULL,
            advertiser VARCHAR(160) NOT NULL DEFAULT '',
            notes TEXT,
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE inquiries (
            id $id,
            site_id INTEGER NOT NULL,
            name VARCHAR(120) NOT NULL DEFAULT '',
            email VARCHAR(191) NOT NULL DEFAULT '',
            organization VARCHAR(160) NOT NULL DEFAULT '',
            message TEXT,
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            ip VARCHAR(64) NOT NULL DEFAULT '',
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE whiteboard_notes (
            id $id,
            site_id INTEGER NOT NULL,
            body TEXT NOT NULL,
            source_url VARCHAR(1000) NOT NULL DEFAULT '',
            note_type VARCHAR(20) NOT NULL DEFAULT 'lead',
            status VARCHAR(20) NOT NULL DEFAULT 'unverified',
            origin VARCHAR(20) NOT NULL DEFAULT 'staff',
            posted_by VARCHAR(120) NOT NULL DEFAULT '',
            contact VARCHAR(255) NOT NULL DEFAULT '',
            user_id INTEGER,
            post_id INTEGER,
            agent_id INTEGER,
            follow_up_date DATE,
            created_at $dt NOT NULL,
            updated_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE roadmap_items (
            id $id,
            kind VARCHAR(20) NOT NULL DEFAULT 'note',
            title VARCHAR(255) NOT NULL,
            body TEXT,
            status VARCHAR(20) NOT NULL DEFAULT '',
            sort INTEGER NOT NULL DEFAULT 0,
            updated_by VARCHAR(120) NOT NULL DEFAULT '',
            created_at $dt NOT NULL,
            updated_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE monitor_feeds (
            id $id,
            name VARCHAR(160) NOT NULL,
            url VARCHAR(600) NOT NULL,
            level VARCHAR(20) NOT NULL DEFAULT 'agency',
            region VARCHAR(40) NOT NULL DEFAULT '',
            doc_type VARCHAR(30) NOT NULL DEFAULT 'release',
            enabled INTEGER NOT NULL DEFAULT 1,
            last_fetched_at $dt,
            last_status VARCHAR(255) NOT NULL DEFAULT ''
        )$suffix",

        "CREATE TABLE monitor_items (
            id $id,
            feed_id INTEGER,
            source_name VARCHAR(160) NOT NULL DEFAULT '',
            level VARCHAR(20) NOT NULL DEFAULT 'agency',
            region VARCHAR(40) NOT NULL DEFAULT '',
            doc_type VARCHAR(30) NOT NULL DEFAULT 'other',
            title VARCHAR(255) NOT NULL,
            url VARCHAR(600) NOT NULL,
            url_hash VARCHAR(40) NOT NULL UNIQUE,
            summary TEXT,
            body_excerpt TEXT,
            published_at $dt,
            fetched_at $dt NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            flagged_by VARCHAR(120) NOT NULL DEFAULT '',
            claimed_by VARCHAR(120) NOT NULL DEFAULT ''
        )$suffix",

        "CREATE TABLE story_ideas (
            id $id,
            monitor_item_id INTEGER,
            site_id INTEGER,
            title VARCHAR(255) NOT NULL,
            angle TEXT,
            rationale TEXT,
            region VARCHAR(40) NOT NULL DEFAULT '',
            origin VARCHAR(20) NOT NULL DEFAULT 'newsroom',
            status VARCHAR(20) NOT NULL DEFAULT 'open',
            claimed_by VARCHAR(120) NOT NULL DEFAULT '',
            created_by VARCHAR(120) NOT NULL DEFAULT '',
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE media_requests (
            id $id,
            public_ref VARCHAR(64) NOT NULL UNIQUE,
            client_id INTEGER NOT NULL,
            idempotency_key VARCHAR(191) NOT NULL,
            pantheon_request_id VARCHAR(80) NOT NULL,
            pantheon_brief_id VARCHAR(80) NOT NULL,
            schema_version VARCHAR(20) NOT NULL,
            request_kind VARCHAR(30) NOT NULL,
            title VARCHAR(255) NOT NULL,
            advertiser VARCHAR(160),
            sponsor VARCHAR(160),
            disclosure TEXT,
            landing_url VARCHAR(600),
            desired_start VARCHAR(10),
            desired_end VARCHAR(10),
            max_budget DECIMAL(14,2),
            currency VARCHAR(3) NOT NULL DEFAULT 'CAD',
            target_json TEXT,
            content_json TEXT,
            notes TEXT,
            state VARCHAR(30) NOT NULL DEFAULT 'received',
            review_note TEXT,
            quote_ref VARCHAR(80),
            quote_amount DECIMAL(14,2),
            quote_currency VARCHAR(3),
            quote_valid_until $dt,
            quote_terms TEXT,
            reviewed_by VARCHAR(120) NOT NULL DEFAULT '',
            created_at $dt NOT NULL,
            updated_at $dt NOT NULL,
            CONSTRAINT uq_media_request_idempotency UNIQUE (client_id, idempotency_key),
            CONSTRAINT uq_media_request_pantheon UNIQUE (client_id, pantheon_request_id)
        )$suffix",

        "CREATE TABLE media_request_sites (
            request_id INTEGER NOT NULL,
            site_id INTEGER NOT NULL,
            product_ref VARCHAR(191) NOT NULL,
            budget_cap DECIMAL(14,2),
            creative_json TEXT,
            state VARCHAR(30) NOT NULL DEFAULT 'requested',
            PRIMARY KEY (request_id, site_id)
        )$suffix",

        "CREATE TABLE media_request_outputs (
            request_id INTEGER NOT NULL,
            site_id INTEGER NOT NULL DEFAULT 0,
            output_kind VARCHAR(30) NOT NULL,
            output_id INTEGER NOT NULL,
            created_at $dt NOT NULL,
            CONSTRAINT uq_media_request_output UNIQUE (request_id, site_id, output_kind, output_id)
        )$suffix",

        "CREATE TABLE media_request_events (
            id $id,
            request_id INTEGER NOT NULL,
            event_type VARCHAR(40) NOT NULL,
            actor VARCHAR(120) NOT NULL,
            payload TEXT,
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE media_orders (
            id $id,
            order_ref VARCHAR(64) NOT NULL UNIQUE,
            request_id INTEGER NOT NULL,
            client_id INTEGER NOT NULL,
            idempotency_key VARCHAR(191) NOT NULL,
            pantheon_order_id VARCHAR(80) NOT NULL,
            quote_ref VARCHAR(80) NOT NULL,
            approval_ref VARCHAR(160) NOT NULL,
            amount_cap DECIMAL(14,2) NOT NULL,
            currency VARCHAR(3) NOT NULL,
            desired_start VARCHAR(10),
            desired_end VARCHAR(10),
            state VARCHAR(30) NOT NULL DEFAULT 'booked',
            state_note TEXT,
            created_at $dt NOT NULL,
            updated_at $dt NOT NULL,
            CONSTRAINT uq_media_order_idempotency UNIQUE (client_id, idempotency_key),
            CONSTRAINT uq_media_order_pantheon UNIQUE (client_id, pantheon_order_id)
        )$suffix",

        "CREATE TABLE site_metrics_daily (
            id $id,
            site_id INTEGER NOT NULL,
            day DATE NOT NULL,
            sessions INTEGER NOT NULL DEFAULT 0,
            users INTEGER NOT NULL DEFAULT 0,
            pageviews INTEGER NOT NULL DEFAULT 0,
            engaged_sessions INTEGER NOT NULL DEFAULT 0,
            engagement_secs INTEGER NOT NULL DEFAULT 0,
            channels_json TEXT,
            top_pages_json TEXT
        )$suffix",

        "CREATE TABLE gsc_daily (
            id $id,
            site_id INTEGER NOT NULL,
            day DATE NOT NULL,
            dim VARCHAR(10) NOT NULL,
            dkey VARCHAR(255) NOT NULL,
            clicks INTEGER NOT NULL DEFAULT 0,
            impressions INTEGER NOT NULL DEFAULT 0,
            position REAL NOT NULL DEFAULT 0
        )$suffix",

        "CREATE TABLE entities (
            id $id,
            name VARCHAR(160) NOT NULL,
            slug VARCHAR(191) NOT NULL UNIQUE,
            kind VARCHAR(40) NOT NULL DEFAULT 'politician',
            url VARCHAR(600) NOT NULL DEFAULT '',
            aliases TEXT,
            enabled INTEGER NOT NULL DEFAULT 1,
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE agent_tasks (
            id $id,
            kind VARCHAR(40) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'queued',
            post_id INTEGER,
            site_id INTEGER,
            payload TEXT,
            result TEXT,
            log TEXT,
            created_by VARCHAR(120) NOT NULL DEFAULT '',
            created_at $dt NOT NULL,
            started_at $dt,
            finished_at $dt,
            reviewed_by VARCHAR(120) NOT NULL DEFAULT '',
            reviewed_at $dt
        )$suffix",

        "CREATE TABLE login_attempts (
            id $id,
            email VARCHAR(191) NOT NULL DEFAULT '',
            ip VARCHAR(64) NOT NULL DEFAULT '',
            succeeded INTEGER NOT NULL DEFAULT 0,
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE audit_log (
            id $id,
            site_id INTEGER NOT NULL DEFAULT 0,
            user_id INTEGER NOT NULL DEFAULT 0,
            user_name VARCHAR(120) NOT NULL DEFAULT '',
            action VARCHAR(60) NOT NULL,
            target VARCHAR(160) NOT NULL DEFAULT '',
            detail TEXT,
            ip VARCHAR(64) NOT NULL DEFAULT '',
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE post_revisions (
            id $id,
            post_id INTEGER NOT NULL,
            title VARCHAR(255) NOT NULL DEFAULT '',
            lede TEXT,
            body TEXT,
            meta_description VARCHAR(255) NOT NULL DEFAULT '',
            correction TEXT,
            image VARCHAR(255) NOT NULL DEFAULT '',
            image_caption VARCHAR(255) NOT NULL DEFAULT '',
            image_credit VARCHAR(120),
            image_alt VARCHAR(255),
            saved_by VARCHAR(120) NOT NULL DEFAULT '',
            reason VARCHAR(40) NOT NULL DEFAULT 'edit',
            created_at $dt NOT NULL
        )$suffix",

        "CREATE TABLE ops_runs (
            id $id,
            job VARCHAR(40) NOT NULL,
            site_id INTEGER NOT NULL DEFAULT 0,
            ok INTEGER NOT NULL DEFAULT 1,
            note VARCHAR(500) NOT NULL DEFAULT '',
            started_at $dt NOT NULL,
            finished_at $dt
        )$suffix",

        'CREATE INDEX idx_posts_status ON posts (status, published_at)',
        // Parity note: migration step 18 creates this; the fresh DDL was
        // missing it — caught by the fresh-vs-upgraded catalog comparison.
        'CREATE INDEX idx_social_shares_post ON social_shares (post_id)',
        // v20 (integrity pass): supporting indexes for real lookups that had none.
        'CREATE INDEX idx_post_tags_tag ON post_tags (tag_id)',
        'CREATE INDEX idx_news_items_source ON news_items (source_id)',
        'CREATE INDEX idx_audit_log_site ON audit_log (site_id, id)',
        'CREATE INDEX idx_agent_tasks ON agent_tasks (status, created_at)',
        'CREATE INDEX idx_agent_tasks_post ON agent_tasks (post_id, kind)',
        'CREATE UNIQUE INDEX uq_metrics_site_day ON site_metrics_daily (site_id, day)',
        'CREATE UNIQUE INDEX uq_gsc_row ON gsc_daily (site_id, day, dim, dkey)',
        'CREATE INDEX idx_gsc_site_dim ON gsc_daily (site_id, dim, day)',
        'CREATE INDEX idx_posts_category ON posts (category_id)',
        'CREATE INDEX idx_posts_author ON posts (author_id)',
        'CREATE INDEX idx_posts_region ON posts (region)',
        'CREATE INDEX idx_news_region ON news_items (region, fetched_at)',
        'CREATE INDEX idx_monitor_items ON monitor_items (level, region, fetched_at)',
        'CREATE INDEX idx_monitor_status ON monitor_items (status, fetched_at)',
        'CREATE INDEX idx_ideas_status ON story_ideas (status, created_at)',
        'CREATE INDEX idx_post_sites_site ON post_sites (site_id)',
        'CREATE INDEX idx_domains_site ON domains (site_slug)',
        'CREATE INDEX idx_story_sources_post ON story_sources (post_id)',
        'CREATE INDEX idx_posts_content_hash ON posts (content_hash)',
        'CREATE INDEX idx_ads_site_placement ON ads (site_id, placement)',
        'CREATE INDEX idx_ads_campaign ON ads (campaign_id)',
        'CREATE INDEX idx_inquiries_site ON inquiries (site_id, created_at)',
        'CREATE INDEX idx_whiteboard_site ON whiteboard_notes (site_id, created_at)',
        'CREATE INDEX idx_login_attempts_email ON login_attempts (email, created_at)',
        'CREATE INDEX idx_login_attempts_ip ON login_attempts (ip, created_at)',
        'CREATE INDEX idx_audit_created ON audit_log (created_at)',
        'CREATE INDEX idx_revisions_post ON post_revisions (post_id, id)',
        'CREATE INDEX idx_ops_runs_job ON ops_runs (job, id)',
        'CREATE INDEX idx_media_requests_state ON media_requests (state, request_kind, updated_at)',
        'CREATE INDEX idx_media_requests_client ON media_requests (client_id, created_at)',
        'CREATE INDEX idx_media_request_sites_site ON media_request_sites (site_id, state)',
        'CREATE INDEX idx_media_request_outputs_request ON media_request_outputs (request_id)',
        'CREATE INDEX idx_media_request_events_request ON media_request_events (request_id, id)',
        'CREATE INDEX idx_media_orders_request ON media_orders (request_id, state)',
        'CREATE INDEX idx_post_sites_site_placement ON post_sites (site_id, placement)',
        'CREATE INDEX idx_site_memberships_user ON site_memberships (user_id)',
        'CREATE INDEX idx_site_memberships_site ON site_memberships (site_id)',
        'CREATE INDEX idx_posts_lang ON posts (status, lang, published_at)',
        'CREATE INDEX idx_posts_tgroup ON posts (translation_group)',
        'CREATE INDEX idx_slug_redirects_post ON slug_redirects (post_id)',
        'CREATE INDEX idx_newsletter_deliveries_queue ON newsletter_deliveries (newsletter_id, status, id)',
    ];
    if ($pgsql) {
        $stmts[] = "CREATE INDEX idx_posts_search_fts ON posts USING GIN (to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(lede, '') || ' ' || coalesce(body, '') || ' ' || coalesce(dateline, '')))";
    }
    return $stmts;
}

function pp_install(PDO $pdo, string $driver): void
{
    foreach (pp_schema_ddl($driver) as $sql) {
        $pdo->exec($sql);
    }
    $pdo->prepare('INSERT INTO settings (site_id, skey, svalue) VALUES (0, ?, ?)')
        ->execute(['schema_version', (string) PP_SCHEMA_VERSION]);
    // The per-install key behind the lookup lane's opaque article
    // references (step 23 mints it on upgrades): the read-only endpoint
    // must never write, so the key exists before its first request.
    $pdo->prepare('INSERT INTO settings (site_id, skey, svalue) VALUES (0, ?, ?)')
        ->execute(['ingest_ref_key', bin2hex(random_bytes(32))]);
    // The key that signs the tips form's timing token (step 26 mints it on
    // upgrades), so the public form never writes a setting.
    $pdo->prepare('INSERT INTO settings (site_id, skey, svalue) VALUES (0, ?, ?)')
        ->execute(['tips_form_key', bin2hex(random_bytes(32))]);
}

/** Current stored schema version; 1 = the pre-network schema. */
function pp_schema_version(PDO $pdo): int
{
    try {
        $stmt = $pdo->query("SELECT svalue FROM settings WHERE site_id = 0 AND skey = 'schema_version'");
        $row = $stmt->fetch();
        return $row ? (int) $row['svalue'] : 1;
    } catch (PDOException) {
        return 1; // settings has no site_id column — v1 schema
    }
}

/* --- The migration journal (owned by tools/migrate.php) ------------------ */

/**
 * The journal is created by the RUNNER under its lock, not by a numbered
 * migration — adoption of an existing database has to record itself before
 * any step can run. Rows: one 'adopted'/'installed' baseline, then one row
 * per step, written 'started' before the step and finished after it (on
 * engines with transactional DDL, in the same transaction as the DDL).
 */
function pp_journal_ddl(string $driver): string
{
    $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
    $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    return "CREATE TABLE schema_migrations (
        version INTEGER NOT NULL PRIMARY KEY,
        name VARCHAR(190) NOT NULL DEFAULT '',
        checksum VARCHAR(64) NOT NULL DEFAULT '',
        status VARCHAR(16) NOT NULL,
        started_at $dt NOT NULL,
        finished_at $dt
    )$suffix";
}

function pp_journal_exists(PDO $pdo, string $driver): bool
{
    try {
        if ($driver === 'pgsql') {
            $stmt = $pdo->prepare('SELECT 1 FROM pg_tables WHERE schemaname = ? AND tablename = ?');
            $stmt->execute([pp_pg_schema(), 'schema_migrations']);
            return $stmt->fetch() !== false;
        }
        $sql = $driver === 'mysql'
            ? "SHOW TABLES LIKE 'schema_migrations'"
            : "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'schema_migrations'";
        $stmt = $pdo->query($sql);
        return $stmt !== false && $stmt->fetch() !== false;
    } catch (PDOException) {
        return false;
    }
}

/**
 * The exact source text of one migration step, for checksumming: a journal
 * row records the sha256 of the step AS APPLIED, so a later edit to an
 * already-applied step is detectable instead of silent.
 */
function pp_migration_source(int $version): string
{
    $fn = pp_migrations()[$version] ?? null;
    if ($fn === null) {
        return '';
    }
    $r = new ReflectionFunction($fn);
    $lines = file($r->getFileName()) ?: [];
    return implode('', array_slice($lines, $r->getStartLine() - 1, $r->getEndLine() - $r->getStartLine() + 1));
}

function pp_migration_checksum(int $version): string
{
    return hash('sha256', pp_migration_source($version));
}

/** A short human label for a step: its first comment line, if it has one. */
function pp_migration_label(int $version): string
{
    if (preg_match('#//\s*(.+)#', pp_migration_source($version), $m)) {
        return mb_substr(trim($m[1]), 0, 180);
    }
    return 'schema step ' . $version;
}

/**
 * Non-mutating readiness classification for a connected target.
 *   ready    installed, at exactly PP_SCHEMA_VERSION, no step mid-flight
 *   empty    the app schema is not installed here at all
 *   behind   installed at an older version — run the migration runner
 *   ahead    installed at a NEWER version than this code understands
 *   partial  a journal row says a step started and never finished
 */
function pp_schema_status(PDO $pdo, string $driver): array
{
    if (!pp_schema_installed($pdo, $driver)) {
        return ['state' => 'empty', 'version' => null, 'target' => PP_SCHEMA_VERSION];
    }
    $v = pp_schema_version($pdo);
    if (pp_journal_exists($pdo, $driver)) {
        $open = (int) $pdo->query("SELECT COUNT(*) FROM schema_migrations WHERE status = 'started'")->fetchColumn();
        if ($open > 0) {
            return ['state' => 'partial', 'version' => $v, 'target' => PP_SCHEMA_VERSION];
        }
    }
    if ($v < PP_SCHEMA_VERSION) {
        return ['state' => 'behind', 'version' => $v, 'target' => PP_SCHEMA_VERSION];
    }
    if ($v > PP_SCHEMA_VERSION) {
        return ['state' => 'ahead', 'version' => $v, 'target' => PP_SCHEMA_VERSION];
    }
    return ['state' => 'ready', 'version' => $v, 'target' => PP_SCHEMA_VERSION];
}

/**
 * Every schema migration, one entry per target version, in order. The
 * bodies are the former pp_migrate() ladder blocks, moved verbatim —
 * each still writes its own settings version bump as its final act, so
 * the stored version always reflects the last COMPLETED step. The
 * runner (tools/migrate.php) executes these one at a time under a lock
 * and journals each step; nothing in the request path calls them.
 */
function pp_migrations(): array
{
    return [
        2 => function (PDO $pdo, string $driver): void {
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            // New tables.
            $pdo->exec("CREATE TABLE sites (
                id $id,
                name VARCHAR(160) NOT NULL,
                slug VARCHAR(191) NOT NULL UNIQUE,
                domain VARCHAR(255) NOT NULL DEFAULT '',
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE TABLE post_sites (
                post_id INTEGER NOT NULL,
                site_id INTEGER NOT NULL,
                PRIMARY KEY (post_id, site_id)
            )');
            $pdo->exec('CREATE INDEX idx_post_sites_site ON post_sites (site_id)');
    
            // New columns.
            foreach ([
                "ALTER TABLE posts ADD COLUMN review_note TEXT",
                "ALTER TABLE users ADD COLUMN slug VARCHAR(191) NOT NULL DEFAULT ''",
                "ALTER TABLE users ADD COLUMN title VARCHAR(120) NOT NULL DEFAULT ''",
                'ALTER TABLE users ADD COLUMN bio TEXT',
                "ALTER TABLE users ADD COLUMN photo VARCHAR(255) NOT NULL DEFAULT ''",
                'ALTER TABLE subscribers ADD COLUMN site_id INTEGER NOT NULL DEFAULT 1',
            ] as $sql) {
                $pdo->exec($sql);
            }
            $pdo->exec('CREATE INDEX idx_posts_author ON posts (author_id)');
    
            // The founding site inherits the existing single-site content.
            $slug = slugify((string) pp_config('site_slug', 'prairiedispatch'));
            $titleRow = $pdo->query("SELECT svalue FROM settings WHERE skey = 'site_title'")->fetch();
            $pdo->prepare('INSERT INTO sites (name, slug, created_at) VALUES (?, ?, ?)')
                ->execute([$titleRow['svalue'] ?? 'The Prairie Dispatch', $slug, date('Y-m-d H:i:s')]);
            $siteId = $driver === 'pgsql' ? (int) $pdo->lastInsertId('sites_id_seq') : (int) $pdo->lastInsertId();
    
            $pdo->exec("INSERT INTO post_sites (post_id, site_id) SELECT id, $siteId FROM posts");
            $pdo->exec("UPDATE subscribers SET site_id = $siteId");
    
            // Rebuild settings with a per-site key.
            $old = $pdo->query('SELECT skey, svalue FROM settings')->fetchAll();
            $pdo->exec('DROP TABLE settings');
            $pdo->exec('CREATE TABLE settings (
                site_id INTEGER NOT NULL,
                skey VARCHAR(100) NOT NULL,
                svalue TEXT,
                PRIMARY KEY (site_id, skey)
            )');
            $ins = $pdo->prepare('INSERT INTO settings (site_id, skey, svalue) VALUES (?, ?, ?)');
            foreach ($old as $row) {
                $ins->execute([$siteId, $row['skey'], $row['svalue']]);
            }
            $ins->execute([0, 'schema_version', '2']);
        },

        3 => function (PDO $pdo, string $driver): void {
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
            $pdo->exec("CREATE TABLE ads (
                id $id,
                site_id INTEGER NOT NULL,
                name VARCHAR(160) NOT NULL,
                placement VARCHAR(20) NOT NULL DEFAULT 'rail',
                kind VARCHAR(20) NOT NULL DEFAULT 'house',
                image VARCHAR(255) NOT NULL DEFAULT '',
                link_url VARCHAR(500) NOT NULL DEFAULT '',
                html TEXT,
                kicker VARCHAR(80) NOT NULL DEFAULT '',
                heading VARCHAR(160) NOT NULL DEFAULT '',
                body_text VARCHAR(255) NOT NULL DEFAULT '',
                button_label VARCHAR(60) NOT NULL DEFAULT '',
                start_at $dt,
                end_at $dt,
                enabled INTEGER NOT NULL DEFAULT 1,
                impressions INTEGER NOT NULL DEFAULT 0,
                clicks INTEGER NOT NULL DEFAULT 0,
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_ads_site_placement ON ads (site_id, placement)');
            $pdo->exec("UPDATE settings SET svalue = '3' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        4 => function (PDO $pdo, string $driver): void {
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            foreach ([
                "ALTER TABLE posts ADD COLUMN placement VARCHAR(20) NOT NULL DEFAULT ''",
                'ALTER TABLE posts ADD COLUMN correction TEXT',
                "ALTER TABLE posts ADD COLUMN corrected_at $dt",
                "ALTER TABLE subscribers ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active'",
                "ALTER TABLE subscribers ADD COLUMN token VARCHAR(64) NOT NULL DEFAULT ''",
                "ALTER TABLE subscribers ADD COLUMN confirmed_at $dt",
                "ALTER TABLE subscribers ADD COLUMN consent_note VARCHAR(255) NOT NULL DEFAULT ''",
            ] as $sql) {
                $pdo->exec($sql);
            }
    
            $pdo->exec("CREATE TABLE newsletters (
                id $id,
                site_id INTEGER NOT NULL,
                edition_date VARCHAR(10) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                html TEXT,
                status VARCHAR(20) NOT NULL DEFAULT 'sent',
                recipients INTEGER NOT NULL DEFAULT 0,
                sent_at $dt,
                created_at $dt NOT NULL,
                CONSTRAINT uq_edition UNIQUE (site_id, edition_date)
            )");
    
            // The old single pin becomes the hero placement.
            $pdo->exec("UPDATE posts SET placement = 'hero' WHERE is_featured = 1");
    
            // Existing subscribers predate the token system: grandfather them in
            // as active with a consent note, and give each an unsubscribe token.
            $rows = $pdo->query('SELECT id FROM subscribers')->fetchAll();
            $upd = $pdo->prepare("UPDATE subscribers SET token = ?, consent_note = 'web form (pre-token import)' WHERE id = ?");
            foreach ($rows as $row) {
                $upd->execute([bin2hex(random_bytes(16)), $row['id']]);
            }
    
            $pdo->exec("UPDATE settings SET svalue = '4' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        5 => function (PDO $pdo, string $driver): void {
            // The paper renamed: The Prairie Post → The Prairie Dispatch.
            // Only values still carrying the old default are touched; anything an
            // editor customised stays exactly as they wrote it.
            $rows = $pdo->query("SELECT site_id, skey, svalue FROM settings WHERE svalue LIKE '%Prairie Post%'")->fetchAll();
            $upd = $pdo->prepare('UPDATE settings SET svalue = ? WHERE site_id = ? AND skey = ?');
            foreach ($rows as $row) {
                $upd->execute([str_replace(['The Prairie Post', 'Prairie Post'], ['The Prairie Dispatch', 'Prairie Dispatch'], $row['svalue']), $row['site_id'], $row['skey']]);
            }
            $sites = $pdo->query("SELECT id, name FROM sites WHERE name LIKE '%Prairie Post%'")->fetchAll();
            $updSite = $pdo->prepare('UPDATE sites SET name = ? WHERE id = ?');
            foreach ($sites as $site) {
                $updSite->execute([str_replace(['The Prairie Post', 'Prairie Post'], ['The Prairie Dispatch', 'Prairie Dispatch'], $site['name']), $site['id']]);
            }
            $pdo->exec("UPDATE settings SET svalue = '5' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        6 => function (PDO $pdo, string $driver): void {
            // Read counts, for the Trending panel and the newsroom's own numbers.
            $pdo->exec('ALTER TABLE posts ADD COLUMN views INTEGER NOT NULL DEFAULT 0');
            $pdo->exec("UPDATE settings SET svalue = '6' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        7 => function (PDO $pdo, string $driver): void {
            // The aggregator: a post can be an outbound wire link — its headline
            // links to the outlet that reported it — and carries the outlet's
            // name and a region so aggregator fronts can group by province.
            foreach ([
                "ALTER TABLE posts ADD COLUMN source_name VARCHAR(160) NOT NULL DEFAULT ''",
                "ALTER TABLE posts ADD COLUMN post_type VARCHAR(20) NOT NULL DEFAULT 'story'",
                "ALTER TABLE posts ADD COLUMN region VARCHAR(40) NOT NULL DEFAULT ''",
            ] as $sql) {
                $pdo->exec($sql);
            }
            $pdo->exec('CREATE INDEX idx_posts_region ON posts (region)');
            $pdo->exec("UPDATE settings SET svalue = '7' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        8 => function (PDO $pdo, string $driver): void {
            // The Civis Media control room: provenance on every story ('' newsroom,
            // 'wire' started from the pull, 'ai' machine-assisted — always
            // human-finished), the hub's contact-form inquiries, and the roadmap —
            // the project's living document, kept in the database so the whole
            // newsroom works from one copy.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec("ALTER TABLE posts ADD COLUMN origin VARCHAR(20) NOT NULL DEFAULT ''");
    
            $pdo->exec("CREATE TABLE inquiries (
                id $id,
                site_id INTEGER NOT NULL,
                name VARCHAR(120) NOT NULL DEFAULT '',
                email VARCHAR(191) NOT NULL DEFAULT '',
                organization VARCHAR(160) NOT NULL DEFAULT '',
                message TEXT,
                status VARCHAR(20) NOT NULL DEFAULT 'new',
                ip VARCHAR(64) NOT NULL DEFAULT '',
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_inquiries_site ON inquiries (site_id, created_at)');
    
            $pdo->exec("CREATE TABLE roadmap_items (
                id $id,
                kind VARCHAR(20) NOT NULL DEFAULT 'note',
                title VARCHAR(255) NOT NULL,
                body TEXT,
                status VARCHAR(20) NOT NULL DEFAULT '',
                sort INTEGER NOT NULL DEFAULT 0,
                updated_by VARCHAR(120) NOT NULL DEFAULT '',
                created_at $dt NOT NULL,
                updated_at $dt NOT NULL
            )");
    
            require_once PP_ROOT . '/app/seed.php';
            pp_seed_roadmap($pdo);
    
            $pdo->exec("UPDATE settings SET svalue = '8' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        9 => function (PDO $pdo, string $driver): void {
            // Network advertising: a campaign is filed once on the hub and fans
            // out to one ads row per chosen paper — per-site serving, rotation
            // and counters stay exactly as they are; the campaign_id stamp is
            // what ties the rows together for reporting and protects them from
            // local edits.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec('ALTER TABLE ads ADD COLUMN campaign_id INTEGER');
            $pdo->exec('CREATE INDEX idx_ads_campaign ON ads (campaign_id)');
    
            $pdo->exec("CREATE TABLE campaigns (
                id $id,
                name VARCHAR(160) NOT NULL,
                advertiser VARCHAR(160) NOT NULL DEFAULT '',
                notes TEXT,
                created_at $dt NOT NULL
            )");
    
            $pdo->exec("UPDATE settings SET svalue = '9' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        10 => function (PDO $pdo, string $driver): void {
            // The media monitoring desk: government publications and press
            // releases, streamed in by the external scraping agent through
            // /api/monitor or polled from the desk's own feed list — kept apart
            // from the newspaper wire so releases never pollute the morning
            // pull — plus the story ideas they generate. Journalists triage by
            // region and jurisdiction on the hub's board.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec("CREATE TABLE monitor_feeds (
                id $id,
                name VARCHAR(160) NOT NULL,
                url VARCHAR(600) NOT NULL,
                level VARCHAR(20) NOT NULL DEFAULT 'agency',
                region VARCHAR(40) NOT NULL DEFAULT '',
                doc_type VARCHAR(30) NOT NULL DEFAULT 'release',
                enabled INTEGER NOT NULL DEFAULT 1,
                last_fetched_at $dt,
                last_status VARCHAR(255) NOT NULL DEFAULT ''
            )");
    
            $pdo->exec("CREATE TABLE monitor_items (
                id $id,
                feed_id INTEGER,
                source_name VARCHAR(160) NOT NULL DEFAULT '',
                level VARCHAR(20) NOT NULL DEFAULT 'agency',
                region VARCHAR(40) NOT NULL DEFAULT '',
                doc_type VARCHAR(30) NOT NULL DEFAULT 'other',
                title VARCHAR(255) NOT NULL,
                url VARCHAR(600) NOT NULL,
                url_hash VARCHAR(40) NOT NULL UNIQUE,
                summary TEXT,
                body_excerpt TEXT,
                published_at $dt,
                fetched_at $dt NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'new',
                flagged_by VARCHAR(120) NOT NULL DEFAULT '',
                claimed_by VARCHAR(120) NOT NULL DEFAULT ''
            )");
            $pdo->exec('CREATE INDEX idx_monitor_items ON monitor_items (level, region, fetched_at)');
            $pdo->exec('CREATE INDEX idx_monitor_status ON monitor_items (status, fetched_at)');
    
            $pdo->exec("CREATE TABLE story_ideas (
                id $id,
                monitor_item_id INTEGER,
                site_id INTEGER,
                title VARCHAR(255) NOT NULL,
                angle TEXT,
                rationale TEXT,
                region VARCHAR(40) NOT NULL DEFAULT '',
                origin VARCHAR(20) NOT NULL DEFAULT 'newsroom',
                status VARCHAR(20) NOT NULL DEFAULT 'open',
                claimed_by VARCHAR(120) NOT NULL DEFAULT '',
                created_by VARCHAR(120) NOT NULL DEFAULT '',
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_ideas_status ON story_ideas (status, created_at)');
    
            $pdo->exec("UPDATE settings SET svalue = '10' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        11 => function (PDO $pdo, string $driver): void {
            // Analytics & Search Console: one nightly pull into our own tables —
            // GA4 daily traffic per site and Search Console rows by query and
            // page — plus the canonical decision: a widely-syndicated story can
            // name one paper its home, and the others point rel=canonical there
            // so a single paper accrues the ranking.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec("CREATE TABLE site_metrics_daily (
                id $id,
                site_id INTEGER NOT NULL,
                day DATE NOT NULL,
                sessions INTEGER NOT NULL DEFAULT 0,
                users INTEGER NOT NULL DEFAULT 0,
                pageviews INTEGER NOT NULL DEFAULT 0,
                engaged_sessions INTEGER NOT NULL DEFAULT 0,
                engagement_secs INTEGER NOT NULL DEFAULT 0,
                channels_json TEXT,
                top_pages_json TEXT
            )");
            $pdo->exec('CREATE UNIQUE INDEX uq_metrics_site_day ON site_metrics_daily (site_id, day)');
    
            $pdo->exec("CREATE TABLE gsc_daily (
                id $id,
                site_id INTEGER NOT NULL,
                day DATE NOT NULL,
                dim VARCHAR(10) NOT NULL,
                dkey VARCHAR(255) NOT NULL,
                clicks INTEGER NOT NULL DEFAULT 0,
                impressions INTEGER NOT NULL DEFAULT 0,
                position REAL NOT NULL DEFAULT 0
            )");
            $pdo->exec('CREATE UNIQUE INDEX uq_gsc_row ON gsc_daily (site_id, day, dim, dkey)');
            $pdo->exec('CREATE INDEX idx_gsc_site_dim ON gsc_daily (site_id, dim, day)');
    
            $pdo->exec('ALTER TABLE posts ADD COLUMN canonical_site_id INTEGER');
    
            // The papers' public domains, for cross-site canonicals. Fills the
            // long-empty sites.domain only where it is still blank — a value an
            // admin set by hand always wins.
            $domains = [
                'prairiedispatch'        => 'prairiedispatch.ca',
                'edmonton-echo'          => 'edmontonecho.com',
                'grande-prairie-gazette' => 'www.grandeprairiegazette.ca',
                'kelowna-current'        => 'kelownacurrent.ca',
                'kermode-chronicle'      => 'kermodechronicle.ca',
                'pacific-post'           => 'thepacificpost.com',
                'westernwire'            => 'westernwire.ca',
                'brampton-bulletin'      => 'bramptonbulletin.com',
                'civismedia'             => 'civismedia.ca',
            ];
            $upd = $pdo->prepare("UPDATE sites SET domain = ? WHERE slug = ? AND (domain = '' OR domain IS NULL)");
            foreach ($domains as $slug => $domain) {
                $upd->execute([$domain, $slug]);
            }
    
            $pdo->exec("UPDATE settings SET svalue = '11' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        12 => function (PDO $pdo, string $driver): void {
            // The agent control room: a task queue where agents do the tedious
            // passes — linkifier, SEO meta writer, tagger — and editors keep the
            // pen. Every result is a proposal (needs_review) until a person
            // approves it; nothing applies itself. Plus the entity directory the
            // linkifier reads: politicians and organizations with bio URLs,
            // admin-curated, seedable from the Represent API.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec("CREATE TABLE entities (
                id $id,
                name VARCHAR(160) NOT NULL,
                slug VARCHAR(191) NOT NULL UNIQUE,
                kind VARCHAR(40) NOT NULL DEFAULT 'politician',
                url VARCHAR(600) NOT NULL DEFAULT '',
                aliases TEXT,
                enabled INTEGER NOT NULL DEFAULT 1,
                created_at $dt NOT NULL
            )");
    
            $pdo->exec("CREATE TABLE agent_tasks (
                id $id,
                kind VARCHAR(40) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'queued',
                post_id INTEGER,
                site_id INTEGER,
                payload TEXT,
                result TEXT,
                log TEXT,
                created_by VARCHAR(120) NOT NULL DEFAULT '',
                created_at $dt NOT NULL,
                started_at $dt,
                finished_at $dt,
                reviewed_by VARCHAR(120) NOT NULL DEFAULT '',
                reviewed_at $dt
            )");
            $pdo->exec('CREATE INDEX idx_agent_tasks ON agent_tasks (status, created_at)');
            $pdo->exec('CREATE INDEX idx_agent_tasks_post ON agent_tasks (post_id, kind)');
    
            $pdo->exec("UPDATE settings SET svalue = '12' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        13 => function (PDO $pdo, string $driver): void {
            // Hardening: TOTP two-factor on accounts, a sliding-window ledger of
            // sign-in attempts (throttling reads it, cron prunes it), and an
            // append-only audit trail of the actions that shape the network.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec("ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) NOT NULL DEFAULT ''");
            $pdo->exec('ALTER TABLE users ADD COLUMN totp_enabled INTEGER NOT NULL DEFAULT 0');
    
            $pdo->exec("CREATE TABLE login_attempts (
                id $id,
                email VARCHAR(191) NOT NULL DEFAULT '',
                ip VARCHAR(64) NOT NULL DEFAULT '',
                succeeded INTEGER NOT NULL DEFAULT 0,
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_login_attempts_email ON login_attempts (email, created_at)');
            $pdo->exec('CREATE INDEX idx_login_attempts_ip ON login_attempts (ip, created_at)');
    
            $pdo->exec("CREATE TABLE audit_log (
                id $id,
                site_id INTEGER NOT NULL DEFAULT 0,
                user_id INTEGER NOT NULL DEFAULT 0,
                user_name VARCHAR(120) NOT NULL DEFAULT '',
                action VARCHAR(60) NOT NULL,
                target VARCHAR(160) NOT NULL DEFAULT '',
                detail TEXT,
                ip VARCHAR(64) NOT NULL DEFAULT '',
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_audit_created ON audit_log (created_at)');
    
            $pdo->exec("UPDATE settings SET svalue = '13' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        14 => function (PDO $pdo, string $driver): void {
            // Resilience: a capped revision history per story (what was live,
            // when — corrections and libel defence both need it), a session
            // epoch on accounts so sign-out-everywhere is one integer bump,
            // and a ledger of cron runs so silent failures stop being silent.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec('ALTER TABLE users ADD COLUMN session_epoch INTEGER NOT NULL DEFAULT 0');
    
            $pdo->exec("CREATE TABLE post_revisions (
                id $id,
                post_id INTEGER NOT NULL,
                title VARCHAR(255) NOT NULL DEFAULT '',
                lede TEXT,
                body TEXT,
                meta_description VARCHAR(255) NOT NULL DEFAULT '',
                correction TEXT,
                image VARCHAR(255) NOT NULL DEFAULT '',
                image_caption VARCHAR(255) NOT NULL DEFAULT '',
                saved_by VARCHAR(120) NOT NULL DEFAULT '',
                reason VARCHAR(40) NOT NULL DEFAULT 'edit',
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_revisions_post ON post_revisions (post_id, id)');
    
            $pdo->exec("CREATE TABLE ops_runs (
                id $id,
                job VARCHAR(40) NOT NULL,
                site_id INTEGER NOT NULL DEFAULT 0,
                ok INTEGER NOT NULL DEFAULT 1,
                note VARCHAR(500) NOT NULL DEFAULT '',
                started_at $dt NOT NULL,
                finished_at $dt
            )");
            $pdo->exec('CREATE INDEX idx_ops_runs_job ON ops_runs (job, id)');
    
            $pdo->exec("UPDATE settings SET svalue = '14' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        15 => function (PDO $pdo, string $driver): void {
            // Tenant resolution moves into the database: every public hostname a
            // paper answers on becomes a row, and bootstrap resolves the request
            // host here first, falling back to the config selector. Rows are
            // written only by the seeder from launch packs — once every live
            // hostname has one, the config file's tenant arms can retire and a
            // launch stops needing a guarded config edit at all. The canonical
            // hostname stays where it has always lived, in sites.domain.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec("CREATE TABLE domains (
                id $id,
                hostname VARCHAR(255) NOT NULL UNIQUE,
                site_slug VARCHAR(191) NOT NULL,
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_domains_site ON domains (site_slug)');
    
            $pdo->exec("UPDATE settings SET svalue = '15' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        16 => function (PDO $pdo, string $driver): void {
            // The Hermes ingest pipeline. External agents file stories through
            // /api/ingest with a scoped bearer token; everything lands as a
            // draft behind the newsroom's existing publish gate (wire desks
            // excepted, labelled). Tokens are hashed at rest; a story carries
            // its provenance — which agent, which sources, retrieved when.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            $pdo->exec("CREATE TABLE ingest_agents (
                id $id,
                name VARCHAR(120) NOT NULL UNIQUE,
                token_hash VARCHAR(64) NOT NULL UNIQUE,
                sites TEXT NOT NULL,
                desks TEXT NOT NULL DEFAULT '',
                enabled INTEGER NOT NULL DEFAULT 1,
                created_at $dt NOT NULL,
                last_used_at $dt
            )");
    
            $pdo->exec("CREATE TABLE story_sources (
                id $id,
                post_id INTEGER NOT NULL,
                url VARCHAR(600) NOT NULL,
                title VARCHAR(255) NOT NULL DEFAULT '',
                retrieved_at $dt,
                created_at $dt NOT NULL
            )");
            $pdo->exec('CREATE INDEX idx_story_sources_post ON story_sources (post_id)');
    
            $pdo->exec("ALTER TABLE posts ADD COLUMN filed_by VARCHAR(120) NOT NULL DEFAULT ''");
            $pdo->exec("ALTER TABLE posts ADD COLUMN content_hash VARCHAR(64) NOT NULL DEFAULT ''");
            $pdo->exec('CREATE INDEX idx_posts_content_hash ON posts (content_hash)');
    
            $pdo->exec("UPDATE settings SET svalue = '16' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        17 => function (PDO $pdo, string $driver): void {
            // Provider-neutral media gateway for Pantheon. These credentials are
            // separate from Hermes ingest tokens and scope to catalog/request
            // operations. Every inbound item is a proposal; editorial pitches
            // can become story ideas only, and paid lanes stop at quote/review.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
            $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    
            $pdo->exec("CREATE TABLE media_clients (
                id $id,
                name VARCHAR(120) NOT NULL UNIQUE,
                token_hash VARCHAR(64) NOT NULL UNIQUE,
                scopes VARCHAR(255) NOT NULL,
                enabled INTEGER NOT NULL DEFAULT 1,
                created_at $dt NOT NULL,
                last_used_at $dt
            )$suffix");
    
            $pdo->exec("CREATE TABLE media_requests (
                id $id,
                public_ref VARCHAR(64) NOT NULL UNIQUE,
                client_id INTEGER NOT NULL,
                idempotency_key VARCHAR(191) NOT NULL,
                pantheon_request_id VARCHAR(80) NOT NULL,
                pantheon_brief_id VARCHAR(80) NOT NULL,
                schema_version VARCHAR(20) NOT NULL,
                request_kind VARCHAR(30) NOT NULL,
                title VARCHAR(255) NOT NULL,
                advertiser VARCHAR(160),
                sponsor VARCHAR(160),
                disclosure TEXT,
                landing_url VARCHAR(600),
                desired_start VARCHAR(10),
                desired_end VARCHAR(10),
                max_budget DECIMAL(14,2),
                currency VARCHAR(3) NOT NULL DEFAULT 'CAD',
                target_json TEXT,
                content_json TEXT,
                notes TEXT,
                state VARCHAR(30) NOT NULL DEFAULT 'received',
                review_note TEXT,
                quote_ref VARCHAR(80),
                quote_amount DECIMAL(14,2),
                quote_currency VARCHAR(3),
                quote_valid_until $dt,
                quote_terms TEXT,
                reviewed_by VARCHAR(120) NOT NULL DEFAULT '',
                created_at $dt NOT NULL,
                updated_at $dt NOT NULL,
                CONSTRAINT uq_media_request_idempotency UNIQUE (client_id, idempotency_key),
                CONSTRAINT uq_media_request_pantheon UNIQUE (client_id, pantheon_request_id)
            )$suffix");
            $pdo->exec('CREATE INDEX idx_media_requests_state ON media_requests (state, request_kind, updated_at)');
            $pdo->exec('CREATE INDEX idx_media_requests_client ON media_requests (client_id, created_at)');
    
            $pdo->exec("CREATE TABLE media_request_sites (
                request_id INTEGER NOT NULL,
                site_id INTEGER NOT NULL,
                product_ref VARCHAR(191) NOT NULL,
                budget_cap DECIMAL(14,2),
                creative_json TEXT,
                state VARCHAR(30) NOT NULL DEFAULT 'requested',
                PRIMARY KEY (request_id, site_id)
            )$suffix");
            $pdo->exec('CREATE INDEX idx_media_request_sites_site ON media_request_sites (site_id, state)');
    
            $pdo->exec("CREATE TABLE media_request_outputs (
                request_id INTEGER NOT NULL,
                site_id INTEGER NOT NULL DEFAULT 0,
                output_kind VARCHAR(30) NOT NULL,
                output_id INTEGER NOT NULL,
                created_at $dt NOT NULL,
                CONSTRAINT uq_media_request_output UNIQUE (request_id, site_id, output_kind, output_id)
            )$suffix");
            $pdo->exec('CREATE INDEX idx_media_request_outputs_request ON media_request_outputs (request_id)');
    
            $pdo->exec("CREATE TABLE media_request_events (
                id $id,
                request_id INTEGER NOT NULL,
                event_type VARCHAR(40) NOT NULL,
                actor VARCHAR(120) NOT NULL,
                payload TEXT,
                created_at $dt NOT NULL
            )$suffix");
            $pdo->exec('CREATE INDEX idx_media_request_events_request ON media_request_events (request_id, id)');
    
            $pdo->exec("UPDATE settings SET svalue = '17' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        18 => function (PDO $pdo, string $driver): void {
            // v18 — the social desk. One row per story and platform: the drafted
            // post, its image, and whether a person has confirmed it was posted.
            // The desk never posts on the network's behalf; it prepares, opens
            // the platform, and records what a human says happened.
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
            $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    
            $pdo->exec("CREATE TABLE social_shares (
                id $id,
                post_id INTEGER NOT NULL,
                platform VARCHAR(20) NOT NULL,
                post_title VARCHAR(255) NOT NULL DEFAULT '',
                post_content TEXT,
                image_url VARCHAR(500) NOT NULL DEFAULT '',
                is_posted INTEGER NOT NULL DEFAULT 0,
                posted_at $dt,
                created_at $dt NOT NULL,
                updated_at $dt NOT NULL,
                CONSTRAINT uq_social_share UNIQUE (post_id, platform)
            )$suffix");
            $pdo->exec('CREATE INDEX idx_social_shares_post ON social_shares (post_id)');
            $pdo->exec("UPDATE settings SET svalue = '18' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        19 => function (PDO $pdo, string $driver): void {
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
    
            // The Pantheon order lane: a booked authorization against a quoted
            // request. Booking never launches anything; launch stays human.
            $pdo->exec("CREATE TABLE media_orders (
                id $id,
                order_ref VARCHAR(64) NOT NULL UNIQUE,
                request_id INTEGER NOT NULL,
                client_id INTEGER NOT NULL,
                idempotency_key VARCHAR(191) NOT NULL,
                pantheon_order_id VARCHAR(80) NOT NULL,
                quote_ref VARCHAR(80) NOT NULL,
                approval_ref VARCHAR(160) NOT NULL,
                amount_cap DECIMAL(14,2) NOT NULL,
                currency VARCHAR(3) NOT NULL,
                desired_start VARCHAR(10),
                desired_end VARCHAR(10),
                state VARCHAR(30) NOT NULL DEFAULT 'booked',
                state_note TEXT,
                created_at $dt NOT NULL,
                updated_at $dt NOT NULL,
                CONSTRAINT uq_media_order_idempotency UNIQUE (client_id, idempotency_key),
                CONSTRAINT uq_media_order_pantheon UNIQUE (client_id, pantheon_order_id)
            )");
            $pdo->exec('CREATE INDEX idx_media_orders_request ON media_orders (request_id, state)');
            $pdo->exec("UPDATE settings SET svalue = '19' WHERE site_id = 0 AND skey = 'schema_version'");
        },
        20 => function (PDO $pdo, string $driver): void {
            // Integrity pass (Phase 2): supporting indexes for lookups the
            // read-only report found uncovered — tag pages read post_tags by
            // tag, the wire reads news_items by source, and the audit screen
            // filters by site. Additive only; no constraint changes (those
            // stay an owner decision — see tools/integrity-report.php).
            $pdo->exec('CREATE INDEX idx_post_tags_tag ON post_tags (tag_id)');
            $pdo->exec('CREATE INDEX idx_news_items_source ON news_items (source_id)');
            $pdo->exec('CREATE INDEX idx_audit_log_site ON audit_log (site_id, id)');
            $pdo->exec("UPDATE settings SET svalue = '20' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        21 => function (PDO $pdo, string $driver): void {
            // The publish-on-image lane: a filing agent may flag a story so
            // it publishes the moment its featured image arrives through
            // /api/ingest-publish. The flag lives on the row, never on the
            // token — no image, no publish; no flag, no publish.
            $pdo->exec('ALTER TABLE posts ADD COLUMN awaiting_image INTEGER NOT NULL DEFAULT 0');
            $pdo->exec("UPDATE settings SET svalue = '21' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        22 => function (PDO $pdo, string $driver): void {
            // Draft-only ingest tokens (NEWS1): a credential that files but can
            // never publish. With draft_only = 1 the wire-desk exception and the
            // publish_on_image flag are both withheld server-side on every path
            // that can set status = 'published' (/api/ingest, /api/ingest-publish),
            // so the newsroom is the only publisher of what such a token files.
            $pdo->exec('ALTER TABLE ingest_agents ADD COLUMN draft_only INTEGER NOT NULL DEFAULT 0');
            $pdo->exec("UPDATE settings SET svalue = '22' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        23 => function (PDO $pdo, string $driver): void {
            // The story-lookup lane: an optional, stable source_story_id on
            // POST /api/ingest with uniqueness ENFORCED by the database on
            // (site_id, source_story_id) — two simultaneous submissions
            // cannot create two articles — and a read-only
            // POST /api/ingest/lookup behind a separate, fail-closed
            // lookup permission (ingest_agents.lookup_scope: '' none,
            // 'own' the token's own filings plus published stories,
            // 'all' the full editorial queue within the token's papers
            // and desks). The receipt row remembers which article a
            // source story became, so an identical retry is answered with
            // the original receipt and a different payload under the same
            // id is a 409, never an overwrite of editorial edits.
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
            $pdo->exec("CREATE TABLE ingest_receipts (
                id $id,
                site_id INTEGER NOT NULL,
                source_story_id VARCHAR(120) NOT NULL,
                post_id INTEGER NOT NULL,
                slug VARCHAR(191) NOT NULL DEFAULT '',
                payload_hash VARCHAR(64) NOT NULL,
                filed_by VARCHAR(120) NOT NULL DEFAULT '',
                created_at $dt NOT NULL,
                CONSTRAINT uq_ingest_receipt UNIQUE (site_id, source_story_id)
            )$suffix");
            $pdo->exec("ALTER TABLE ingest_agents ADD COLUMN lookup_scope VARCHAR(10) NOT NULL DEFAULT ''");
            // The per-install key that makes lookup's article references
            // opaque. Minted HERE so the read-only endpoint never writes.
            $pdo->prepare('INSERT INTO settings (site_id, skey, svalue) VALUES (0, ?, ?)')
                ->execute(['ingest_ref_key', bin2hex(random_bytes(32))]);
            $pdo->exec("UPDATE settings SET svalue = '23' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        24 => function (PDO $pdo, string $driver): void {
            // The published-story update lane (owner-ordered, Nov 2026): a
            // key minted with update_published = 1 may change the headline,
            // lede, body and featured image of a PUBLISHED story through
            // POST /api/ingest/update — the one exception to "published
            // stories change only at an editor's desk". Default 0: no key
            // gains the power by this step.
            //
            // post_revisions.image_credit makes that exception reversible
            // exactly: revision history recorded the image and caption but
            // not the credit, so restoring a pre-swap revision would have
            // put the old photo back under the new photographer's name.
            // NULL on every existing row means "not recorded" — a restore
            // of such a row leaves the current credit alone, as before.
            //
            // ingest_agents.read_scope is the read grant behind
            // GET /api/ingest/stories: '' none (default), 'published' the
            // paper's live stories, 'all' every story in the editorial
            // queue too — drafts, review and scheduled, whoever made them.
            $pdo->exec('ALTER TABLE ingest_agents ADD COLUMN update_published INTEGER NOT NULL DEFAULT 0');
            $pdo->exec("ALTER TABLE ingest_agents ADD COLUMN read_scope VARCHAR(10) NOT NULL DEFAULT ''");
            $pdo->exec('ALTER TABLE post_revisions ADD COLUMN image_credit VARCHAR(120)');
            $pdo->exec("UPDATE settings SET svalue = '24' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        25 => function (PDO $pdo, string $driver): void {
            // The article-editing API (owner-ordered, Nov 2026).
            //
            // posts.image_alt: a cover's alternative text, separate from its
            // caption. '' on every existing story, and the templates fall
            // back to caption, then title, exactly as they rendered before —
            // so nothing a reader sees changes by this step.
            //
            // ingest_agents.edit_drafts: the draft-edit grant behind
            // PATCH /api/ingest/drafts/{ref}. Default 0 — no key gains it.
            //
            // post_revisions.image_alt: nullable like image_credit; NULL on
            // every existing revision means "not recorded", and a restore of
            // such a row leaves the current alt text alone.
            $pdo->exec("ALTER TABLE posts ADD COLUMN image_alt VARCHAR(255) NOT NULL DEFAULT ''");
            $pdo->exec('ALTER TABLE ingest_agents ADD COLUMN edit_drafts INTEGER NOT NULL DEFAULT 0');
            $pdo->exec('ALTER TABLE post_revisions ADD COLUMN image_alt VARCHAR(255)');
            $pdo->exec("UPDATE settings SET svalue = '25' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        26 => function (PDO $pdo, string $driver): void {
            // The whiteboard (25 Nov 2026): one private board per paper for
            // reader tips, leads, rumours and facts, modelled on Calgary
            // Dispatch's. Each paper's /tips form pins reader tips to it in
            // place of the tips mailto links, whose domains mostly had no
            // mail server. A new table: no existing row changes.
            //
            // tips_form_key signs the tips form's timing token. Minted here,
            // like ingest_ref_key in step 23, so the public form never
            // writes a setting.
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
            $pdo->exec("CREATE TABLE whiteboard_notes (
                id $id,
                site_id INTEGER NOT NULL,
                body TEXT NOT NULL,
                source_url VARCHAR(1000) NOT NULL DEFAULT '',
                note_type VARCHAR(20) NOT NULL DEFAULT 'lead',
                status VARCHAR(20) NOT NULL DEFAULT 'unverified',
                origin VARCHAR(20) NOT NULL DEFAULT 'staff',
                posted_by VARCHAR(120) NOT NULL DEFAULT '',
                contact VARCHAR(255) NOT NULL DEFAULT '',
                user_id INTEGER,
                post_id INTEGER,
                created_at $dt NOT NULL,
                updated_at $dt NOT NULL
            )$suffix");
            $pdo->exec('CREATE INDEX idx_whiteboard_site ON whiteboard_notes (site_id, created_at)');
            $pdo->prepare('INSERT INTO settings (site_id, skey, svalue) VALUES (0, ?, ?)')
                ->execute(['tips_form_key', bin2hex(random_bytes(32))]);
            $pdo->exec("UPDATE settings SET svalue = '26' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        27 => function (PDO $pdo, string $driver): void {
            // Multi-tenant scaling foundation (Sprint 1):
            // 1. post_sites.placement lets syndicated stories carry independent
            //    hero / featured / desk_lead placement per paper without clobbering
            //    sibling papers. Backfilled from posts.placement so existing fronts
            //    remain byte-identical.
            // 2. users.is_network_admin + site_memberships allow tenant-scoped
            //    editors and authors restricted to specific papers while preserving
            //    existing admin accounts as network admins.
            // 3. slug_redirects stores per-site 301 redirect mappings whenever an
            //    editor intentionally changes a published story's slug.
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

            $pdo->exec("ALTER TABLE post_sites ADD COLUMN placement VARCHAR(20) NOT NULL DEFAULT ''");
            $pdo->exec('CREATE INDEX idx_post_sites_site_placement ON post_sites (site_id, placement)');
            $pdo->exec("UPDATE post_sites
                SET placement = COALESCE((SELECT p.placement FROM posts p WHERE p.id = post_sites.post_id), '')
                WHERE EXISTS (SELECT 1 FROM posts p WHERE p.id = post_sites.post_id AND p.placement != '')");

            $pdo->exec('ALTER TABLE users ADD COLUMN is_network_admin INTEGER NOT NULL DEFAULT 0');
            $pdo->exec("UPDATE users SET is_network_admin = 1 WHERE role = 'admin'");

            $pdo->exec("CREATE TABLE site_memberships (
                id $id,
                user_id INTEGER NOT NULL,
                site_id INTEGER NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'author',
                can_publish INTEGER NOT NULL DEFAULT 0,
                created_at $dt NOT NULL,
                CONSTRAINT uq_site_membership UNIQUE (user_id, site_id)
            )$suffix");
            $pdo->exec('CREATE INDEX idx_site_memberships_user ON site_memberships (user_id)');
            $pdo->exec('CREATE INDEX idx_site_memberships_site ON site_memberships (site_id)');

            $pdo->exec("CREATE TABLE slug_redirects (
                id $id,
                site_id INTEGER NOT NULL,
                old_slug VARCHAR(191) NOT NULL,
                post_id INTEGER NOT NULL,
                created_at $dt NOT NULL,
                CONSTRAINT uq_slug_redirect UNIQUE (site_id, old_slug)
            )$suffix");
            $pdo->exec('CREATE INDEX idx_slug_redirects_post ON slug_redirects (post_id)');

            $pdo->exec("UPDATE settings SET svalue = '27' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        28 => function (PDO $pdo, string $driver): void {
            // Performance & scale at 50+ papers (Sprint 3):
            // 1. newsletter_deliveries provides a resumable, duplicate-free
            //    per-subscriber outbox processed in bounded batches per cron tick.
            // 2. On PostgreSQL, idx_posts_search_fts indexes full-text search
            //    across title, lede, body, and dateline using a functional GIN
            //    tsvector index (zero triggers, zero extra column bloat).
            $id = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                : ($driver === 'pgsql' ? 'INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT');
            $dt = $driver === 'pgsql' ? 'TIMESTAMP' : 'DATETIME';
            $suffix = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

            $pdo->exec("CREATE TABLE newsletter_deliveries (
                id $id,
                newsletter_id INTEGER NOT NULL,
                subscriber_id INTEGER NOT NULL,
                email VARCHAR(191) NOT NULL,
                token VARCHAR(64) NOT NULL DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                error VARCHAR(255) NOT NULL DEFAULT '',
                attempts INTEGER NOT NULL DEFAULT 0,
                sent_at $dt,
                created_at $dt NOT NULL,
                CONSTRAINT uq_newsletter_delivery UNIQUE (newsletter_id, subscriber_id)
            )$suffix");
            $pdo->exec('CREATE INDEX idx_newsletter_deliveries_queue ON newsletter_deliveries (newsletter_id, status, id)');

            if ($driver === 'pgsql') {
                $pdo->exec("CREATE INDEX idx_posts_search_fts ON posts USING GIN (to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(lede, '') || ' ' || coalesce(body, '') || ' ' || coalesce(dateline, '')))");
            }

            $pdo->exec("UPDATE settings SET svalue = '28' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        29 => function (PDO $pdo, string $driver): void {
            // The whiteboard's agent lane (owner-ordered, 30 Nov 2026): an
            // ingest key may read its paper's board and pin notes of its
            // own (GET/POST /api/ingest/notes, PATCH /api/ingest/notes/{id}).
            //
            // ingest_agents.notes_scope is the grant behind it: '' none (the
            // default), 'read' list the board, 'write' list it, pin notes and
            // edit the notes the key pinned. No existing key gains it.
            //
            // whiteboard_notes.agent_id is the key that pinned a note whose
            // origin is 'agent' — the lane lets a key edit only those. NULL
            // on every existing note.
            //
            // whiteboard_notes.follow_up_date is an optional check-back date,
            // set by the newsroom or the agent, shown and sortable on the
            // board. NULL on every existing note.
            $pdo->exec("ALTER TABLE ingest_agents ADD COLUMN notes_scope VARCHAR(10) NOT NULL DEFAULT ''");
            $pdo->exec('ALTER TABLE whiteboard_notes ADD COLUMN agent_id INTEGER');
            $pdo->exec('ALTER TABLE whiteboard_notes ADD COLUMN follow_up_date DATE');
            $pdo->exec("UPDATE settings SET svalue = '29' WHERE site_id = 0 AND skey = 'schema_version'");
        },

        30 => function (PDO $pdo, string $driver): void {
            // Multilingual editions (Punjabi, Chinese, Korean, etc.):
            // posts.lang tags each story's language (defaults to 'en' so every
            // existing story remains on the default edition untouched).
            // posts.translation_group links translated counterparts of the same
            // story for direct article-to-article language switching and hreflang.
            $pdo->exec("ALTER TABLE posts ADD COLUMN lang VARCHAR(10) NOT NULL DEFAULT 'en'");
            $pdo->exec("ALTER TABLE posts ADD COLUMN translation_group VARCHAR(64) NOT NULL DEFAULT ''");
            $pdo->exec('CREATE INDEX idx_posts_lang ON posts (status, lang, published_at)');
            $pdo->exec('CREATE INDEX idx_posts_tgroup ON posts (translation_group)');
            $pdo->exec("UPDATE settings SET svalue = '30' WHERE site_id = 0 AND skey = 'schema_version'");
        },

    ];
}
