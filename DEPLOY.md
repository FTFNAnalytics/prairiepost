# Taking The Prairie Dispatch live — deployment handoff

This file walks a deployment operator (human or agent) through putting
**prairiedispatch.ca** live from this repository. Follow the steps in order;
each stage ends with a verification you must pass before moving on. Nothing
here requires editing application code.

**The one rule:** credentials never enter this repository. `config.php` is
gitignored and lives only on the server. Do not commit it, do not paste
secrets into logs, issues, or commit messages.

---

## 0 · What you are deploying

- Branch: `claude/prairie-post-news-site-hiffgl` (also the repo default) —
  deploy its HEAD.
- Stack: PHP 8.1+, no framework, no build step, no Composer. Apache with
  `mod_rewrite` (standard shared hosting) or the PHP built-in server for
  smoke tests.
- Database: a shared Supabase Postgres instance (the content network).
  The app **installs its own tables and seed content on first connection** —
  you do not need to run any SQL by hand. (`supabase/schema.sql` exists for
  reference/manual setup only; never run it against a database the app has
  already initialized.)
- **Namespace isolation:** the app creates and lives entirely inside its own
  Postgres schema (default `prairiedispatch`), never `public`. Other
  applications already in the same Supabase project — their `settings`,
  `sites`, `users`, or anything else — are untouched and invisible to it.
- Required PHP extensions: `pdo_pgsql`, `mbstring`, `simplexml`, `curl`,
  `fileinfo`, `gd` (and `openssl`, normally built in, for SMTP TLS).
  Debian/Ubuntu package names: `php8.3-pgsql php8.3-mbstring php8.3-xml
  php8.3-curl php8.3-gd` (`fileinfo` ships in the core package).
  Check with: `php -m | grep -E 'pdo_pgsql|mbstring|simplexml|curl|fileinfo|gd'`
  — all six must print **before** first boot.

## 1 · Rotate the database password FIRST

The current Supabase database password has been shared over insecure
channels and must be considered burned.

1. Supabase Dashboard → Project Settings → Database → **Reset database
   password**. Generate a strong one; store it in your secrets manager.
2. Use only the new password from here on.

## 2 · Get the connection details (session pooler — not the direct host)

From Supabase Dashboard → **Connect** → **Session pooler**:

- Host: `aws-0-ca-central-1.pooler.supabase.com`
- Port: `5432`
- Database: `postgres`
- User: `postgres.uggnjfladcgzqolfherx`
- Password: the rotated one from step 1

**Do not use `db.uggnjfladcgzqolfherx.supabase.co`.** That direct host is
IPv6-only and unreachable from most hosting; the session pooler is the
supported path. The app already handles pooler quirks (prepared-statement
emulation, TLS) — no tuning needed.

## 3 · Upload the code

Clone or upload the repository contents to the web root for
prairiedispatch.ca (e.g. `public_html/`). Keep the directory layout exactly —
the `.htaccess` files in the root, `uploads/`, and `data/` are load-bearing.

Then make the runtime directories writable by PHP:

```bash
chmod 775 data uploads     # or whatever your host's writable convention is
```

### 3a · If the server is nginx (VPS), not Apache

`.htaccess` files do nothing under nginx — the pretty URLs **and the
protection rules** must be replicated in the server block, or `/app/` and
`/data/` are exposed and uploaded files could execute. Use this as the
baseline (adjust root and the php-fpm socket):

```nginx
server {
    server_name prairiedispatch.ca;
    root /var/www/current;          # the active release
    index index.php;

    # Protection — the .htaccess equivalents. Order matters: these regex
    # locations must appear before the PHP handler.
    location ~ ^/(app|data)/            { deny all; }
    location ~ ^/uploads/.+\.(php|phtml|phar)$ { deny all; }
    location ~ ^/(config\.php|config\.example\.php|router\.php)$ { deny all; }

    # Pretty URLs — the .htaccess rewrites.
    rewrite ^/story/([a-z0-9-]+)/?$   /article.php?slug=$1  last;
    rewrite ^/desk/([a-z0-9-]+)/?$    /section.php?slug=$1  last;
    rewrite ^/author/([a-z0-9-]+)/?$  /author.php?slug=$1   last;
    rewrite ^/card/([a-z0-9-]+)\.png$ /card.php?slug=$1     last;
    rewrite ^/newsletter(/.*)?$       /newsletter.php?path=$1 last;
    rewrite ^/search/?$               /search.php            last;
    rewrite ^/feed/?$                 /feed.php              last;
    rewrite ^/sitemap\.xml$           /sitemap.php           last;
    rewrite ^/robots\.txt$            /robots-txt.php        last;
    rewrite ^/subscribe/?$            /subscribe.php         last;
    rewrite ^/ad/?$                   /ad.php                last;
    rewrite ^/corrections/?$          /corrections.php       last;

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location / { try_files $uri $uri/ =404; }
}
```

After enabling, re-run the step-5 verification — especially the check that
`/app/bootstrap.php` is denied.

## 4 · Create config.php on the server

Copy `config.example.php` to `config.php` and set:

```php
return [
    'db' => [
        'driver' => 'pgsql',
        'sqlite_path' => __DIR__ . '/data/prairiedispatch.sqlite',   // unused with pgsql
        'pgsql' => [
            'host'    => 'aws-0-ca-central-1.pooler.supabase.com',
            'port'    => 5432,
            'name'    => 'postgres',
            'user'    => 'postgres.uggnjfladcgzqolfherx',
            'pass'    => 'THE-ROTATED-PASSWORD',
            'sslmode' => 'require',
            'schema'  => 'prairiedispatch',   // the app's own namespace in the
                                              // shared database; created
                                              // automatically, must match on
                                              // every network site
        ],
        'mysql' => [ /* leave as-is, unused */ ],
    ],
    'site_slug' => 'prairiedispatch',   // the site's permanent identity in the
                                        // shared database. Pick once, never change:
                                        // changing it later creates a second,
                                        // empty site.
    'site_url' => 'https://prairiedispatch.ca',
    'timezone' => 'America/Edmonton',
    'debug'    => false,
];
```

**Verify** before going further, from the server's shell:

```bash
php -r '$c=(require "config.php")["db"]["pgsql"];
$p=new PDO("pgsql:host={$c["host"]};port={$c["port"]};dbname={$c["name"]};sslmode=require",$c["user"],$c["pass"]);
echo "DB CONNECTION OK\n";'
```

If this fails with a connection error, outbound port 5432 is blocked on the
host — ask hosting support to open outbound TCP 5432. That is the only
network requirement this stack adds.

## 5 · First boot

1. Request `https://prairiedispatch.ca/` once. The first request against an
   empty database installs the schema and seeds the desks, settings, wire
   sources, and sample stories. Expect the front page to render fully.
2. **Immediately** open `https://prairiedispatch.ca/admin/`. With no accounts
   in the database, the sign-in page is a one-time "create the founding
   administrator" form — whoever submits it first owns the paper. Create the
   real admin account now; don't leave a fresh install unclaimed.

**Verify:**
- `/` renders with the masthead THE PRAIRIE DISPATCH and sample stories
- `/story/canola-contracts-move-early-as-growers-watch-a-dry-june` renders
- `/desk/agriculture`, `/search?q=canola`, `/feed/`, `/sitemap.xml` all 200
- `/card/canola-contracts-move-early-as-growers-watch-a-dry-june.png`
  returns a 1200×630 PNG (proves GD + fonts work)
- `/admin/` shows the dashboard after sign-in, wire tabs present
- `https://prairiedispatch.ca/app/bootstrap.php` returns **403** (protection
  rules active — if it returns code or 200, `.htaccess` isn't being honoured;
  fix before continuing)

## 6 · Cron

Hosting panel → Cron Jobs. One job, daily at **06:00 America/Edmonton**:

```
php /path/to/webroot/cron/fetch-news.php
```

It fetches all wire feeds, de-duplicates, prunes stale items, publishes
scheduled stories, and sends the day's newsletter (once enabled). Hourly is
also fine — the newsletter still sends at most once per day, after the
configured hour.

No shell cron available? Use the authenticated URL shown in the admin under
**Settings → The cron job** with any external cron pinger. Treat the secret
in that URL as a credential.

**Verify:** run it once by hand; expect per-feed `ok` lines and a summary.
Two or three publishers may show `error` (CTV and some Postmedia titles block
automated readers — known, documented in the README).

## 7 · Mail — before enabling The 6 a.m.

1. Create the sending mailbox at the host, e.g. `sixam@prairiedispatch.ca`.
2. DNS for `prairiedispatch.ca`: add the host's **SPF** record and enable
   **DKIM** signing (hosting panel → Email → DKIM, or add the provided TXT
   records). Without these, editions land in spam. Add DMARC
   (`v=DMARC1; p=quarantine;`) once SPF/DKIM pass.
3. In the newsroom: **The 6 a.m.** → fill in SMTP host/port/user/password
   (from the hosting panel's email section), From address
   `sixam@prairiedispatch.ca`, From name `The Prairie Dispatch`, and the
   paper's **postal mailing address** — Canada's anti-spam law (CASL)
   requires it in every edition, and the footer template prints it.
4. Click **Send me a test**. Check it arrives in a real inbox (not spam) at
   Gmail and one other provider.
5. Only then tick **Send daily** and save.

Signups on the site are double-opt-in automatically once mail is configured.

## 8 · Post-launch housekeeping (same day)

- Supabase: enable **point-in-time recovery / backups** (Dashboard →
  Database → Backups).
- Confirm HTTPS is forced on prairiedispatch.ca (host panel; add a
  redirect if the host doesn't force it).
- Replace the seeded sample stories with real ones, or unpublish them
  (Newsroom → Stories). The desks, wire sources and settings are meant to
  keep.
- In **Settings**, confirm the site title, tagline, and search description;
  in **Desks**, adjust names if the launch lineup differs.
- Delete this deployment's shell history if the DB password was ever typed
  into a command line.

## 9 · What NOT to do

- Don't commit `config.php`, or any file containing the database password,
  SMTP password, or cron secret.
- Don't run `supabase/schema.sql` after the app has installed itself —
  it will error on existing tables; it's for empty-database manual setup only.
- Don't change `site_slug` after first boot (it creates a second empty site).
  The display name is a Setting; the slug is identity.
- Don't "fix" the direct `db.*.supabase.co` host into the config — it's
  IPv6-only and will fail from the host. Pooler only.
- Don't grant the admin URL to anyone before the founding account exists.

## 10 · Adding the next paper to the network

Each additional site is the **same codebase and the same release** — never a
fork. On the docket: Edmonton Echo (`edmonton-echo`), Grande Prairie Gazette
(`grande-prairie-gazette`), Pacific Post (`pacific-post`), Burrard Bulletin
(`burrard-bulletin`), Kermode Chronicle (`kermode-chronicle`). Brand lockups
for the first two are already committed under `assets/sites/`.

Per new paper:

1. **Brand** (if not already in the repo): a site's whole identity lives in
   `assets/sites/<slug>/` —
   `python3 tools/make-brand.py <slug> "The Paper Name" --ink "#14263B" --paper "#F2F4F6" --board "#C2C9D1"`
   generates the lockups in the paper's own ink; `palette.json` sets the
   colours for social cards, the newsletter and per-site **desk accent
   colours** (`"desks": {...}` — desks are shared data, colours are per
   paper); `brand.css` overrides the `--pp-*` tokens for the site chrome.
   Anything absent falls back to the network default. Edmonton Echo (blue &
   orange) and Grande Prairie Gazette (aurora purple) are complete worked
   examples. Commit, release.
2. **Deploy**: new nginx server block (§3a pattern) + TLS for the new
   domain. The document root can be the **same release directory** — put the
   per-site choice in `config.php` by mapping the host, e.g.:
   ```php
   'site_slug' => match (true) {
       str_contains($_SERVER['HTTP_HOST'] ?? '', 'edmontonecho')  => 'edmonton-echo',
       str_contains($_SERVER['HTTP_HOST'] ?? '', 'gpgazette')     => 'grande-prairie-gazette',
       default => 'prairiedispatch',
   },
   ```
   (Separate per-site directories with their own `config.php` also work —
   but then **share one `uploads/` directory via symlink**, or images on
   syndicated stories 404 on the other papers.)
3. **First boot joins, not installs**: the site row and its default settings
   self-provision; no sample stories are seeded; nothing else in the database
   is touched. There is **no founding-account step** — newsroom accounts are
   network-wide, so existing admins sign in to the new `/admin` immediately.
4. **Launch content**: if the paper has a committed launch package —
   `assets/sites/<slug>/launch.php`; **the Edmonton Echo and the Grande
   Prairie Gazette both ship one** — run, from the web root, after first
   boot:
   ```
   PP_SITE=edmonton-echo php tools/seed-launch.php
   ```
   It fills the paper so it looks finished on day one: launch desks, settings
   (title, regions, weather/traffic/events rails, contact email), wire
   sources, and demonstration stories with commissioned art. Safe to re-run:
   stories are matched by slug, sources by URL, and settings the newsroom has
   already changed are never overwritten. The demonstration stories are
   clearly-voiced launch content meant to be replaced by real reporting.
5. **In the new site's admin**: whatever the launch package didn't cover —
   title/tagline, wire **region tabs** (Settings → regions JSON; the Echo's
   package already adds an `edmonton` region and three Edmonton feeds),
   newsletter identity + SMTP, **SPF/DKIM on the new domain** (per-domain,
   never inherited), CASL postal address, markets/weather, ads.
6. **Cron**: one job per site. With the domain-mapped single directory, the
   CLI has no host to map, so set the site explicitly per job:
   `PP_SITE=edmonton-echo php cron/fetch-news.php`. Feed fetching is shared
   and de-duplicated, so overlap between sites' crons is harmless — each
   site's job matters for its own newsletter and scheduled stories.
7. Syndication: editors tick "Runs on" per story.

## 11 · Draft-only ingest credentials (evidence feeds — milestone NEWS1)

An external evidence feed (AugurWell's regulatory decisions, Veritas's
sourced claims) reaches a newsroom desk through the same
`POST /api/ingest` the Hermes agents use. Before any such feed delivers
to a desk, its credential must be **incapable of publishing**. That is
what a *draft-only* token is: minted with `--draft-only`
(`ingest_agents.draft_only = 1`, schema step 22), and then held to a
draft server-side on every path that can publish, and kept out of the
publish queue —

- the paper's `wire_desks` exception files a **draft**, not a live story;
- the `publish_on_image` flag is **not honoured** (the story is never
  queued for the image agent, so no other token can publish it later);
- `POST /api/ingest-publish` is **refused** with 403: the story is left
  untouched and the refusal is recorded in the paper's audit log (a
  malformed request, an unknown or off-scope story, or one that is not
  waiting answers 422, 404, 403 or 409 first, as for any token);
- `GET /api/ingest-queue` is **refused** with 403 and returns no rows:
  the queue lists other filers' unpublished headlines and ledes for
  the agent that publishes them, and this token is not that agent.

Every such answer says so: `{"status":"draft","reason":"draft_only
token: …"}`. The token still uploads art through `/api/ingest-media`
(an upload publishes nothing). Scope (`--sites`, `--desks`), 401 on
revocation and 403 off-scope are unchanged. Only the paper's newsroom
publishes what a draft-only token files.

### Issuing the Kermode Chronicle credential

Run from the **live release directory** — the one the enabled nginx
blocks point at; discover it, never assume it (CLAUDE.md) — and only
after the roll that carries schema version 22: the app refuses to
serve a schema behind its code, and a release that predates step 22
does not know the flag.

That roll is the one that runs schema step 22. Read its row and the
"Step 22: before you run the roll" section in
`docs/MIGRATION-COMPAT.md` first: the step is additive and existing
tokens keep their behaviour, but once it has run the old release is
not a fallback — it answers 503 — so recovery is a second roll
forward, never a repoint.

Start every roll detached from the SSH session, pinned to the full
commit id, and read its log rather than the terminal — the script
ignores a lost connection, but a session that is killed outright takes
whatever it started with it:

    systemd-run --unit=pp-roll-$(date +%s) --wait --pipe \
      env PP_UPGRADE_SHA=<full 40-character sha> bash /root/upgrade-papers.sh

(or `tmux` / `nohup`, as the box has). The log is
`/var/log/prairiepost-upgrade/roll-<stamp>.log`. If the roll stops
after the migration, fix what stopped it and run it again at the same
pin: it finishes the roll instead of starting over. If its migration
cannot succeed at that commit, the fix is another commit, and a stopped
roll blocks every other one until it is named:
`PP_UPGRADE_ABANDON=<the stopped roll's full sha>` beside the fix's
`PP_UPGRADE_SHA`. If the roll ends "NOT done", it held a group on the
new release: send the output back; a roll of the fix is not refused,
and `docs/MIGRATION-COMPAT.md`, "When a roll that raised the schema
version fails", gives the moves. To mend the domain that failed, hold
the fix to the record the held roll saved: the closing text prints the
`PP_UPGRADE_BASELINE=…` line ("The recovery baseline").

    cd "$REL" && php tools/make-agent.php create --name evidence-kermode --sites kermode-chronicle --draft-only

Expected output: `Agent:  evidence-kermode`, `Sites:  kermode-chronicle`,
`Desks:  (any existing desk)`, `Mode:   DRAFT-ONLY — files drafts; …`,
then the token, shown exactly once. Store it root-only beside the
Hermes tokens (`/root/hermes-tokens/`) and hand it to exactly one feed.
To confine the feed to desks, add `--desks` with any of Kermode's
desk slugs — `environment, wildlife, climate, resources, communities,
coast, interior, culture` — e.g. `--desks environment,resources,climate`.

The tool is strict about its arguments: anything it does not recognise
(a mistyped `--draft_only`, `--draft-only=1`, a misspelt subcommand)
stops it with exit code 2 and mints nothing, so a typo cannot fall
through to a standard, publish-capable token. All the same, read the
`Mode:` line — it must say `DRAFT-ONLY` — before the token is handed
over.

Hub admins can mint the same credential on `/admin/api-keys.php` by
ticking **Draft-only**; the two paths write the same row.

### Verify before the feed is switched on

1. `php tools/make-agent.php list` shows
   `evidence-kermode  active  draft-only  sites=kermode-chronicle …`.
2. One test filing with the token against a desk the paper lists in
   `wire_desks` (or, with `"publish_on_image": true` and an uploaded
   image) answers `201` with `"status":"draft"` and a `reason`; the
   story appears in the Kermode newsroom as a draft and
   `https://kermodechronicle.ca/story/<slug>` is 404. Remove the test
   draft from the admin UI afterwards — never by SQL.
3. `GET /api/ingest-queue` with the token answers `403` with a
   `reason` and no `stories`.
4. `php tools/make-agent.php revoke --name evidence-kermode` is the
   kill switch, identical to every other token: 401 on the next request.

The flag is a property of the credential. It is never readable or
settable through the ingest API, and `tools/wire-map.php` exports show
it beside each token's scope.

---

## 12 · Ingest rate limits (since 26 Nov 2026)

Each ingest token has three hourly limits, counted over a rolling hour,
not per clock hour. They are sized so one publishing key can file,
illustrate and correct a full news round across the network in an hour.
Before 26 Nov every lane stopped at 60.

| Lane | Default | Counted from | Setting |
| --- | --- | --- | --- |
| Filings, `POST /api/ingest` | **200** | the stories the token filed, on every paper | `PP_INGEST_STORY_LIMIT_PER_HOUR` |
| Uploads, `POST /api/ingest-media` | **200** | the token's `ingest-media` audit rows | `PP_INGEST_MEDIA_LIMIT_PER_HOUR` |
| Edits, `POST /api/ingest/update` and `PATCH /api/ingest/drafts/{ref}` | **120** on each lane | the token's audit rows for that lane | `PP_INGEST_EDIT_LIMIT_PER_HOUR` |

**The defaults need no setting.** Rolling a release that carries them
is the whole deployment. To change one, `pp_ingest_hourly_limit()`
(`app/ingest.php`) reads, in order:

1. the environment variable, as PHP-FPM receives it (the pool's
   `env[…]`, or nginx's `fastcgi_param`);
2. the same name in the tenant config, lower case and without `PP_`
   (`ingest_media_limit_per_hour`), in `app/config.site.php`, which every
   roll carries forward;
3. the default above.

Only a whole number from 1 to 100000 counts. Anything else (a typo, `0`,
a negative) is skipped, so a mistaken setting can neither shut a lane
nor lift its limit. Filings check one thing before all three: the target
paper's own `ingest_hourly_limit` setting, when it holds such a number.
No Settings field sets it; a launch pack's `settings` can.

Prefer the config key to the environment. The web and the command line
read the same file, so the check below shows what the papers enforce.
An environment variable set in a pool or a block is invisible to the
command line; look for it there instead. Editing `app/config.site.php`
is the guarded config step (CLAUDE.md, lessons 2 and 6): one semantic
entry per lane, behind a root-only backup.

**What the papers enforce,** from a release root:

    cd "$REL" && php -r 'require "app/bootstrap.php"; require "app/ingest.php";
      foreach (["story", "media", "edit"] as $l) { echo $l, " ", pp_ingest_hourly_limit($l), "\n"; }'
    grep -rn 'PP_INGEST_' /etc/php/*/fpm/pool.d/ /etc/nginx/ 2>/dev/null   # environment overrides, if any

With nothing set, that prints `story 200`, `media 200` and `edit 120`,
and the `grep` prints nothing. A token over a limit gets
`429 {"ok":false,"error":"rate limit: at most 200 uploads per hour for this token"}`,
naming the limit in force.

---

## Troubleshooting quick table

| Symptom | Cause → fix |
|---|---|
| Every paper answers 503 "This site is being updated" after a roll | The database is at a newer schema than the release nginx is serving (`php tools/migrate.php --status` from that release prints `ahead`). The roll never puts a group back once a step has raised the version, so one of two things happened. (1) The roll stopped before nginx loaded the new release — a failed `nginx -t` after the migration, a migration that failed part-way, a failed reload, or a stopped run; its output and `/var/log/prairiepost-upgrade/roll-<stamp>.log` say which. Fix that, then run the roll again at the same release (`PP_UPGRADE_SHA=<the same full sha>`): a release the vhosts already name but no run finished is finished, not skipped, and its domains are judged against the baseline the first run saved, not against the 503 they answer now. (2) Someone copied the `.bak` vhost files back → roll again onto the release built for the stored version with `PP_UPGRADE_BASELINE=<file>` naming the record kept by the roll that raised the version (`.pp-roll-baseline.<stamp>` in the release directory it built), or point those vhosts at that release by hand and reload. An ordinary roll will not do it: it holds each domain to the 503 it answered when it started, puts the group back, and says so before it changes anything, naming the record to use (the one in which the most of those domains answered 200, the newest if several tie). Unset `PP_UPGRADE_BASELINE` once the recovery is done. See `docs/MIGRATION-COMPAT.md`, "The recovery baseline" |
| `SQLSTATE[08006]` on connect | Outbound 5432 blocked → hosting support opens it; or wrong host (use the pooler) |
| Front page 500s on first boot | Check `debug => true` temporarily; usually a missing PHP extension (`pdo_pgsql`, `gd`) |
| Pretty URLs 404 but `/index.php` works | `mod_rewrite`/`.htaccess` not honoured → enable AllowOverride |
| Cards return the default image only | `gd`/FreeType missing, or `assets/fonts/` didn't upload |
| Newsletter test lands in spam | SPF/DKIM not set for prairiedispatch.ca |
| A feed shows `error` on every fetch | Publisher blocks bots (CTV, Postmedia) — expected; pause the source |
| `/app/` files download as source | PHP not executing / handler misconfigured → hosting support |
| Installer "sees" another app's tables / crashes on missing `posts` | Running a pre-schema build, or `schema` missing from config → pull latest code, set `db.pgsql.schema`, retry — the app never touches `public` |
