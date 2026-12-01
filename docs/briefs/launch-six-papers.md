# Brief — launch six papers: Terminal City Times, Citadel Courier, The Easterly, Le Memphré, Les Chutes and Borealis Bulletin

**For: the VPS agent** (root SSH; server work only). Written 1 Dec 2026.

**Run this only after `roll-e73f99ec90c9.md` has finished,** and its
Step D has passed and been reported. This brief is launch-only: it runs
from the release the enabled nginx blocks serve, and A3 checks that the
release carries all six papers in launch form. It needs no pin and no
roll.

Each paper goes live only once its domain points at this box. A9 checks
DNS. **A paper whose DNS isn't ready is skipped, not a stop.** Run this
brief again later for it: A8 and A9 tell you which papers are still to
do.

| # | Paper | Slug | Template | Hostnames | Stories | The lead headline, as served |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | Terminal City Times | `terminal-city-times` | `terminalcity` | `terminalcitytimes.ca`, `www.terminalcitytimes.ca` | 6 | `A broadsheet for the end of steel` |
| 2 | Citadel Courier | `citadel-courier` | `citadel` | `citadelcourier.ca`, `www.citadelcourier.ca` | 6 | `A newspaper for Halifax and Nova Scotia` |
| 3 | The Easterly | `easterly` | `easterly` | `easterly.ca`, `www.easterly.ca` | 7 | `Four provinces, one paper` |
| 4 | Le Memphré | `memphre` | `memphre` | `lememphre.ca`, `www.lememphre.ca` | 6 | `Un journal pour Sherbrooke et les Cantons-de-l’Est` |
| 5 | Les Chutes | `chutes` | `chutes` | `leschutes.com`, `www.leschutes.com` | 6 | `Un journal pour l’est du Québec` |
| 6 | Borealis Bulletin | `borealis-bulletin` | `borealis` | `borealisbulletin.ca`, `www.borealisbulletin.ca` | 6 | `Above the 60th. On the record.` |

The French headlines use the typographic apostrophe (’, U+2019), as
served. Each paper's `DEPLOY-*.md` in the release (`-TERMINALCITY`,
`-CITADEL`, `-EASTERLY`, `-MEMPHRE`, `-CHUTES`, `-BOREALIS`) holds its
pre-seed expectation table. Where a runbook and this brief differ, the
brief wins.

## Ground rules

- **Server work only.** You hold no ingest token, and you file, edit
  and publish no stories.
- **No manual database edits.** The seeder writes everything.
- **No config edits.** Tenant resolution is database-first, and the
  seeder writes each paper's hostnames. Leave `config.php` and
  `app/config.site.php` untouched in every release.
- **Touch no other paper's block, cron file or config.** The only nginx
  changes in this brief are the new blocks it creates, one per paper.
- Don't run `tools/vps/upgrade-papers.sh` or `tools/migrate.php --apply`.
- **Foreign tenants are out of scope.** That's the Institute
  (`/var/www/cies-*`) and Calgary Dispatch (`/srv/calgarydispatch/`).
  Never require anything of them. One shared fact applies: a broken
  block anywhere fails the global `nginx -t`.
- **Discover server facts; don't take them from this brief.** Paths,
  sockets, releases and addresses below are what was true when it was
  written, given so you can recognise a match.
- **Check through this box, never through DNS,** except where A9 reads
  DNS itself. Every HTTP check connects here directly and still
  verifies each certificate against its hostname.
- **Hard stops:** a verification item that fails twice; any `nginx -t`
  failure; any STOP below.
- **On a hard stop during a paper:**
  - roll back that paper only: remove its `sites-enabled` link, run
    `nginx -t`, and reload;
  - leave its seeded rows in place (no manual database edits);
  - report exactly, and **start no further paper**.

Work in `/root/launch-six/` (`mkdir -m 700`). Save every output you're
asked to report there. Define these functions once in your shell:

    W=/root/launch-six

    get() {  # $1: host; the rest: curl's own arguments. Connects to this box, never to DNS.
      local h="$1"; shift
      curl -s -m 20 --resolve "$h:443:127.0.0.1" "$@"
    }

    ready() {  # $1: apex — "ready", or why not: both names must resolve to this box's IPv4 only, with no AAAA
      local apex="$1" n a v6
      for n in "$apex" "www.$apex"; do
        a=$(dig @1.1.1.1 +short "$n" A | grep -E '^[0-9.]+$' | sort -u | tr '\n' ' ')
        v6=$(dig @1.1.1.1 +short "$n" AAAA | grep -E '^[0-9a-fA-F:]+$' | tr '\n' ' ')
        [ "$a" = "$BOXIP " ] || { echo "not ready: $n resolves to '${a% }'"; return 1; }
        [ -z "$v6" ] || { echo "not ready: $n has AAAA ${v6% }"; return 1; }
      done
      echo ready
    }

    state() {  # $1 slug, $2 apex — blocks naming the paper's hosts, its site row, its domains rows
      local re="server_name[^;]*[[:space:]](www\\.)?${2//./\\.}[[:space:];]"
      printf 'blocks=%s ' "$(grep -lE "$re" /etc/nginx/sites-enabled/* 2>/dev/null | wc -l)"
      (cd "$REL" && php -r 'require "app/bootstrap.php"; $n = function (string $sql, array $a): int { $s = db()->prepare($sql); $s->execute($a); return (int) $s->fetchColumn(); }; printf("site=%d domains=%d\n", $n("SELECT COUNT(*) FROM sites WHERE slug = ?", [$argv[1]]), $n("SELECT COUNT(*) FROM domains WHERE hostname IN (?, ?)", [$argv[2], "www." . $argv[2]]));' "$1" "$2")
    }

    papercheck() {  # $1 apex, $2 slug, $3 template, $4 lead headline — one line per check
      local H="$1" slug="$2" tpl="$3" lead="$4" f="$W/$1-front.html" d s
      printf 'front %s\n' "$(get "$H" -o "$f" -w '%{http_code}' "https://$H/")"
      printf 'title %s\n' "$(php -r '$d = new DOMDocument(); @$d->loadHTMLFile($argv[1]); $t = $d->getElementsByTagName("title")->item(0); echo trim($t ? $t->textContent : "");' "$f")"
      printf 'template %s %s\n' "$(grep -c "<body class=\"t-$tpl" "$f")" "$(grep -c "/assets/css/$tpl.css" "$f")"
      printf 'noindex %s\n' "$(grep -c '<meta name="robots" content="noindex, nofollow">' "$f")"
      printf 'canonical %s\n' "$(grep -o '<link rel="canonical" href="[^"]*"' "$f" | head -1 | sed -E 's/.*href="([^"]*)"/\1/')"
      printf 'lead %s\n' "$(grep -c -F "$lead" "$f")"
      printf 'www %s\n' "$(get "www.$H" -o /dev/null -w '%{http_code}' "https://www.$H/")"
      for d in $(cd "$REL" && php -r '$p = require $argv[1]; echo implode(" ", array_column($p["desks"], "slug"));' "assets/sites/$slug/launch.php"); do
        printf 'desk %s %s\n' "$d" "$(get "$H" -o /dev/null -w '%{http_code}' "https://$H/desk/$d")"
      done
      for s in $(cd "$REL" && php -r '$p = require $argv[1]; echo implode(" ", array_column($p["stories"], "slug"));' "assets/sites/$slug/launch.php"); do
        printf 'story %s %s\n' "$s" "$(get "$H" -o /dev/null -w '%{http_code}' "https://$H/story/$s")"
      done
      for p in /tips /corrections /search /favicon.ico /apple-touch-icon.png /site.webmanifest; do
        printf 'page %s %s\n' "$p" "$(get "$H" -o /dev/null -w '%{http_code}' "https://$H$p")"
      done
      printf 'admin %s\n' "$(get "$H" -o /dev/null -w '%{http_code}' "https://$H/admin/")"
      printf 'ingest %s\n' "$(get "$H" -X POST -o /dev/null -w '%{http_code}' "https://$H/api/ingest")"
      head -c 1572864 /dev/zero > /tmp/pp-1m5.bin
      printf 'upload-1.5MB %s\n' "$(get "$H" -X POST -H 'Content-Type: application/octet-stream' --data-binary @/tmp/pp-1m5.bin -o /dev/null -w '%{http_code}' "https://$H/api/ingest-media")"
    }

## Step A — Production state (read-only; report before changing anything)

A1. **No roll is running.** `fuser /run/lock/prairiepost-upgrade.lock`
    must name no process. If one holds it, STOP.

A2. **Releases in service.** For every enabled block in
    `/etc/nginx/sites-enabled/`, strip inline comments, `readlink -f` the
    file, and read its `root`. Report each distinct prairiepost release
    root and how many blocks serve it.
    - **`$REL` is the papers' release root:** the one `rideaureview.ca`'s
      block serves. That block is a generated block, the kind this brief
      creates.
    - **`$SOCKET`** is the bare path after `unix:` in that block's
      `fastcgi_pass`.
    - **Name each new block** the way the existing generated blocks are
      named in `/etc/nginx/sites-available/` (see `rideaureview.ca`'s).

    Define `REL` and `SOCKET` in your shell. Expect `$REL` to be
    `/var/www/prairiepost-e73f99ec90c9-shared`, the roll's.

A3. **`$REL` carries the six papers in launch form.**

        cd "$REL" && for x in terminal-city-times:terminalcity:6 citadel-courier:citadel:6 easterly:easterly:7 memphre:memphre:6 chutes:chutes:6 borealis-bulletin:borealis:6; do
          IFS=: read -r slug tpl n <<< "$x"
          printf '%s front=%s stories=%s (want %s)\n' "$slug" "$(test -f "app/views/front-$tpl.php" && echo yes || echo no)" "$(php -r '$p = require $argv[1]; echo count($p["stories"]);' "assets/sites/$slug/launch.php")" "$n"
        done; printf 'telegraph-build=%s\n' "$(grep -c 'class="tc-hero' app/views/front-terminalcity.php)"

    Expect `front=yes` and the wanted count on every line, and
    `telegraph-build=2`. Anything else: STOP. The roll has not put the
    launch form in service, and Terminal City's old heritage front
    (`telegraph-build=0`, no stories) would launch empty.

A4. **No stopped roll.** In every root from A2: if `.pp-roll-baseline`
    exists and neither `.pp-roll-complete` nor `.pp-roll-held` does, a
    roll stopped there. STOP and report.

A5. **Schema ready.** `cd "$REL" && php tools/migrate.php --status` must
    read `state:   ready (stored version 29, target 29)`. Anything else:
    STOP.

A6. **A fresh recovery point.** The seeds write to the shared database:

        php -r '$s = json_decode(file_get_contents($argv[1]), true); exit(($s["ok"] ?? false) === true && (time() - (int)($s["finished_epoch"] ?? 0)) < 26*3600 ? 0 : 1);' /var/backups/civis/state.json && echo FRESH || echo STALE

    If STALE, run `PP_BACKUP_DEST=/var/backups/civis bash "$REL/tools/backup.sh"`
    and check again. If the backup fails or is still STALE, STOP.

A7. **Baseline.** For every enabled prairiepost block, take its first
    `server_name`, and record the HTTPS front page's status and `<title>`
    in `$W/baseline.tsv`. Expect 200 with the paper's own masthead, or a
    301 for a redirect alias such as `grandeprairiegazette.ca`'s apex.
    Anything else: STOP. You will compare against this in Step C.

A8. **Which papers are still to launch.** For each paper in the table:

        for x in terminal-city-times:terminalcitytimes.ca citadel-courier:citadelcourier.ca easterly:easterly.ca memphre:lememphre.ca chutes:leschutes.com borealis-bulletin:borealisbulletin.ca; do
          printf '%-20s ' "${x%%:*}"; state "${x%%:*}" "${x##*:}"
        done

    - `blocks=0 site=0 domains=0`: not launched. It goes on to A9.
    - `blocks=1 site=1 domains=2`: already live (an earlier run of this
      brief). Skip it.
    - Anything else (rows without a block, or a block without rows): STOP
      for that paper, and report the line. Don't repair it.

A9. **DNS, per paper.** `BOXIP` is this box's public IPv4, the address
    the live papers resolve to:

        BOXIP=$(dig @1.1.1.1 +short rideaureview.ca A | grep -E '^[0-9.]+$' | head -1); echo "$BOXIP"; hostname -I
        for apex in terminalcitytimes.ca citadelcourier.ca easterly.ca lememphre.ca leschutes.com borealisbulletin.ca; do
          printf '%-22s %s\n' "$apex" "$(ready "$apex")"
        done

    `BOXIP` must be one of `hostname -I`'s addresses (168.231.74.70 when
    this was written). Otherwise STOP. A `www` that is a CNAME to its
    apex is fine: `ready` follows it to the address. Every paper from A8
    that reads `ready` launches in Step B, in the table's order. The rest
    are skipped: report each one's reason.

## Step B — One paper at a time, in the table's order

For each paper that A8 left to launch and A9 found `ready`, in order:

B1. **The block.** Generate it, never copy one:

        bash "$REL/tools/vps/make-vhost.sh" "$REL" "$SOCKET" <apex> www.<apex> > /etc/nginx/sites-available/<the name A2 settled>
        grep -c 'client_max_body_size 10m;' /etc/nginx/sites-available/<name>
        grep -c 'pp-tips-unlogged' /etc/nginx/sites-available/<name>

    Expect `1` and `1`: the template carries the upload limit and the
    unlogged tips location. Link it into `sites-enabled`, run
    `nginx -t`, and reload. If `nginx -t` fails: remove the link, run
    `nginx -t` again to confirm the box is green, reload, and STOP.

    Until B3 seeds the paper, its host answers with the flagship's front
    page: nothing in the database names the host yet. That is expected
    for the minutes between B1 and B3, and is not a check.

B2. **TLS.** `certbot --nginx -d <apex> -d www.<apex>`. Then confirm the
    block carries both `listen 443 ssl` and `listen [::]:443 ssl`, and
    still carries `client_max_body_size 10m;`. `nginx -t`, and reload.
    Report the certificate's expiry.

B3. **The seed.**

        cd "$REL" && PP_SITE=<slug> php tools/seed-launch.php

    Report the output verbatim. Expect:
    - `site created: <slug>`, then `Launch package: <slug> (site #…)`;
    - the pack's `setting:` lines, and a `site name:` line on some;
    - `domain: <apex>` and `domain: www.<apex>`;
    - one `story:` line per story, then `Done — <n> stories added.`
    - `source added:` lines for the pack's wire feeds.
    - Desks: every desk the six packs use already exists network-wide
      except Borealis Bulletin's `arctic-north`, which prints
      `desk added: Arctic & North`. Any other `desk added` line means
      the network lacked a desk. Report it; it is not a stop.

B4. **Verify,** from the served bytes:

        papercheck <apex> <slug> <template> '<the lead headline from the table>' | tee "$W/check-<apex>.txt"

    | Line | Expect |
    | --- | --- |
    | `front` | `200` |
    | `title` | the paper's title, ` — `, its tagline (for example `Terminal City Times — News from the end of steel`) |
    | `template` | `1 1`: the body class and the paper's own stylesheet |
    | `noindex` | `1` |
    | `canonical` | `https://<apex>/`. **`https://prairiedispatch.ca/` is a STOP:** the paper is printing the flagship's address, the failure #101 fixed |
    | `lead` | `1` or more: the editorial leads the front |
    | `www` | `200` |
    | `desk …` | `200` for every desk |
    | `story …` | `200` for every story |
    | `page …` | `200` for `/tips`, `/corrections`, `/search`, `/favicon.ico`, `/apple-touch-icon.png` and `/site.webmanifest` |
    | `admin` | `302` (to the sign-in page) |
    | `ingest` | `401` |
    | `upload-1.5MB` | `401`: the body reached the app, so nginx's 10 MB limit is in force |

    For the two French papers, Le Memphré and Les Chutes, also:

        get <apex> https://<apex>/corrections | grep -c '<h1>Les corrections</h1>'

    Expect `1`. Then go on to the next paper.

## Step C — Regression across the network

Repeat A7 into `$W/after.tsv` and compare it with `baseline.tsv`. Every
domain from the baseline must show the same status and the same
`<title>`. A difference is a hard stop: report it at once. The new
blocks are the only change, so removing their `sites-enabled` links and
reloading reverts them.

## Out of scope

- Indexing: every new front stays `noindex`. Opening a paper is its
  newsroom's decision, made with the Search engines button in Settings.
- Minting, revoking or granting ingest keys, newsletters, and any roll or
  migration.
- AAAA records, the papers' `.com` names, and any block but the new
  ones.
- The test residue on Surrey (#315, #316), and foreign tenants.

## Report

1. **Step A:** A1–A9, including `$REL` and `$SOCKET`, A3's seven lines,
   `migrate.php --status` verbatim, the backup check, the baseline, A8's
   six lines, `BOXIP`, and A9's six lines: which papers launch now and
   why the rest wait.
2. **For each paper launched:** the block's path, both `grep` counts, the
   `nginx -t` output at each step, the certbot result and certificate
   expiry, the seed output verbatim, the `papercheck` output in full, and
   the French check where it applies.
3. **Step C:** the comparison, and the new papers' lines.
4. **Anything unexpected,** and anything you chose not to do and why.

## How this brief was checked

On 1 Dec, before it was merged, on nginx 1.24.0 and php-fpm 8.3.6 over
verified TLS (a local CA):
- **The setup.** The release tree was built from the pin's code with
  `git archive`. The database was a schema-29 SQLite one, seeded by
  `8421a9aee5d6`'s own tools with the flagship, five live papers and the
  hub. It also had a domains row claiming `prairiedispatch.ca`, as
  production's database has: production's papers without a config arm
  name themselves (Toronto, Steeltown and Portage did, checked from
  outside that day), which needs the flagship's host claimed.
- **B1.** Each paper's block was generated with the release's own
  `make-vhost.sh`. Only the HTTPS lines certbot would add were
  substituted, on loopback.
- **A3** printed the six `front=yes` lines with the wanted counts and
  `telegraph-build=2`. On `871ccd573b90`'s tree, the old heritage front,
  the same `grep` printed `0`.
- **A8** read `blocks=0 site=0 domains=0` for the papers on a database
  that had never seen them, and `blocks=1 site=1 domains=2` after their
  launch.
- **B3**, the seed, printed the lines above for all six.
- **B4**, `papercheck`, gave the expected line everywhere for all six:
  200 fronts, desks, stories and pages; `302`; `401` and `401`;
  `noindex 1`; and each paper's own canonical. Without the flagship's
  domains row, the canonical line printed `https://prairiedispatch.ca/`
  on all six, which is the failure the STOP in that row catches.
- **`ready`** was run with a stand-in `dig` giving fixed answers. It
  read `ready` for clean A records and for a `www` that is a CNAME to its
  apex. It read `not ready` for:
  - a parked address;
  - a stray second A record (the Pacific Post case of 24 Nov);
  - an AAAA record;
  - a missing `www`;
  - a name that doesn't exist.
- **DNS from outside (Google's resolver), 1 Dec:**
  - `terminalcitytimes.ca`, `citadelcourier.ca`, `easterly.ca`,
    `lememphre.ca` and `leschutes.com` were registered and still parked
    at Hostinger (`2.57.91.91`);
  - `borealisbulletin.ca` did not exist (NXDOMAIN).

  So A9 reads `not ready` for all six until the owner's A records are
  in.
