# Brief — roll the network to 8421a9aee5d6: the whiteboard's agent lane, and the four PRs that never rolled

**For: the VPS agent** (root SSH; server work only). Written 30 Nov 2026.

> **Owner, before you hand this over:** the four earlier PRs change
> what readers see in ways nobody has signed off. "What changes for
> readers", at the end, lists them. Hand this brief over only once
> you're content with them, and fill in Step G's key name if you want
> the VPS agent to grant the whiteboard lane.

Production is on `f07735dd1e3d`, schema 26. Its report never reached the
repository, but on 30 Nov, from outside, `/favicon.ico` answered 200 on
Edmonton and Prairie Dispatch, which only that roll's #108 does, and
`/privacy` still 404'd on Prairie Dispatch, which nothing later than
#109 has changed. A3 checks this on the box.

This roll takes the network to `8421a9aee5d6`, at **schema 29**. It is
**forward only from the moment step 27 commits**. It carries five PRs,
four of which another agent merged on 28 Nov without a brief:

| PR | What | Schema |
| --- | --- | --- |
| #111 | core audit fixes 1–6 | — |
| #112 | Sprint 1: each paper's own story placement, paper memberships for accounts, slug redirects | step 27 |
| #114 | Sprint 2: `/privacy` and `/standards` pages, `/ads.txt`, publishing-principles fields in every front's JSON-LD, IndexNow, an AI-use line for articles (off by default) | — |
| #115 | Sprint 3: a view beacon on articles, PostgreSQL full-text search, WebP image sizes, a parallel watch fetch, a newsletter outbox | step 28 |
| #120 | the whiteboard's agent lane, `GET`/`POST /api/ingest/notes` and `PATCH /api/ingest/notes/{id}`; and a fix to #115's WebP sizes, which came out sideways for phone photos and were written past `pp_image_clean()` | step 29 |

No new cron line, no config key without a default, and no nginx edit.
The newsletter outbox drains on the existing `fetch` job, and the watch
job keeps its schedule. IndexNow sends nothing while a paper's
`indexing_enabled` is off, and needs a key that only an administrator's
action in Settings creates. D13 checks both.

`docs/MIGRATION-COMPAT.md` has a row for each step. Step 27 backfills
two new columns: each story's per-paper placement from its network-wide
one, and `users.is_network_admin = 1` on every account whose role is
`admin`. No existing column changes, and step 28 and 29 are purely
additive.

Do not enable indexing. Every front stays `noindex`. Leave every
`indexing_enabled` as it is.

## The pin

```
8421a9aee5d6f1b5fff8d4f60e4663799f74d6f5
```

It is #120's last code commit. The commit after it adds this brief and
nothing that is served. The release directory prefix is
`8421a9aee5d6`.

The upgrader at this pin, and only this hash:

```
06e1c2680b940d65206393746637086f5a459d0abd980372d1bbf070f42a6633
```

That is the same file the `f07735dd1e3d` roll ran: nothing since has
changed `tools/vps/`. A mismatch: STOP.

## What the roll does to the blocks

Nothing, from `f07735dd1e3d`. Every block already carries the
upgrader's three markers (`pp-front-controller` on the blocks that were
hand-written, `pp-tips-unlogged` and `pp-icon-routes` on every block
with a PHP handler), so it prints no block edit lines.

The notes lane needs no routes pass. Its paths reach `router.php`
through the hand-written blocks' fallback (`pp_front_controller()`,
since `117c158`), and through the generated blocks' own. On 30 Nov,
from outside, `GET /api/ingest/notes`, `POST /api/ingest/notes` and
`PATCH /api/ingest/notes/1` already reached the application's 404 page
on Prairie Dispatch, Edmonton Echo and Kermode Chronicle (hand-written)
and Portage Press (generated). After the roll the same requests answer
the lane's JSON `401`.

## Ground rules

- **Server work only.** You hold no ingest token. Don't file, edit or
  publish stories, don't use any token stored on the box, and don't
  mint, revoke or re-mint a key. The one change to a key is Step G, and
  only for the key the owner names there.
- **No manual database edits.** Don't run `tools/migrate.php --apply`
  yourself; the upgrader runs the migration. Step G changes a grant
  through `tools/make-agent.php`, never SQL. The read-only queries below
  go through `php -r` with the app's own connection, and write nothing.
- **No config edits.** Leave `config.php` and `app/config.site.php`
  untouched in every release. The only file you may change by hand is
  the cron file C1 names, if it names one.
- **Discover server facts; don't take them from this brief.** Paths,
  counts and release names below are what was true when it was written,
  given so you can recognise a match.
- **Foreign tenants are out of scope.** That's the Institute
  (`/var/www/cies-*`) and Calgary Dispatch (`/srv/calgarydispatch/`).
  Never require anything of them. One shared fact applies: a broken
  block anywhere fails the global `nginx -t`.
- **Check through this box, never through DNS.** Every HTTP check below
  connects here directly, as the upgrader's own probes do, and still
  verifies each certificate against its hostname.
- **Hard stops:** a verification item that fails twice; any `nginx -t`
  failure; the upgrader exiting non-zero or printing `FATAL`; any STOP
  below. On a stop, leave the box as it is, report exactly, and wait.

Work in `/root/roll-8421a9aee5d6/` (`mkdir -m 700`). Save every output
you're asked to report there as you go. Define these functions once in
your shell. The first four are `roll-acb508aa4fd0.md`'s, unchanged;
`notes` is new.

    W=/root/roll-8421a9aee5d6

    get() {  # $1: host; the rest: curl's own arguments. Connects to this box, never to DNS.
      local h="$1"; shift
      curl -s -m 20 --resolve "$h:443:127.0.0.1" "$@"
    }

    snap() {  # $1: output file — block, host, status, title, stylesheets
      : > "$1"
      for f in /etc/nginx/sites-enabled/*; do
        vh=$(readlink -f "$f"); [ -f "$vh" ] || continue
        root=$(sed 's/#.*//' "$vh" | grep -Eo 'root[[:space:]]+/var/www/prairiepost-[A-Za-z0-9._-]+' | head -1 | awk '{print $2}')
        [ -n "$root" ] || continue
        host=$(sed 's/#.*//' "$vh" | grep -Eo 'server_name[[:space:]]+[^;]+' | head -1 | awk '{print $2}')
        code=$(get "$host" -o /tmp/pp-front.html -w '%{http_code}' "https://$host/")
        meta=$(php -r '$d = new DOMDocument(); @$d->loadHTMLFile($argv[1]); $t = $d->getElementsByTagName("title")->item(0); $css = []; foreach ($d->getElementsByTagName("link") as $l) { if (preg_match("/\\bstylesheet\\b/i", $l->getAttribute("rel"))) { $css[] = $l->getAttribute("href"); } } sort($css); echo trim($t ? $t->textContent : ""), "\t", implode(" ", $css);' /tmp/pp-front.html)
        printf '%s\t%s\t%s\t%s\n' "$(basename "$f")" "$host" "$code" "$meta" >> "$1"
      done
    }

    canon() {  # $1: host from before.tsv, $2: its front-page status — the host that serves pages
      if [ "$2" = 301 ]; then  # a redirect alias: the host it forwards to
        get "$1" -o /dev/null -w '%{redirect_url}' "https://$1/" | sed -E 's#^https?://([^/:]+).*#\1#'
      else
        echo "$1"
      fi
    }

    apis() {  # $1: output file — each domain's answer to the eight ingest routes and to a 1.5 MB body
      local out="$1" block H code rest m p r line
      : > "$out"
      head -c 1572864 /dev/zero > /tmp/pp-1m5.bin
      while IFS=$'\t' read -r block H code rest; do
        H=$(canon "$H" "$code")
        line="$block"$'\t'"$H"
        for r in "POST /api/ingest" "POST /api/ingest/lookup" "POST /api/ingest/update" \
                 "GET /api/ingest/stories" "PATCH /api/ingest/drafts/roll-check" \
                 "POST /api/ingest-media" "GET /api/ingest-queue" "POST /api/ingest-publish"; do
          read -r m p <<< "$r"
          line="$line"$'\t'"$m $p $(get "$H" -X "$m" -o /dev/null -w '%{http_code}' "https://$H$p")"
        done
        line="$line"$'\t'"1.5MB $(get "$H" -X POST -H 'Content-Type: application/octet-stream' \
          --data-binary @/tmp/pp-1m5.bin -o /dev/null -w '%{http_code}' "https://$H/api/ingest-media")"
        printf '%s\n' "$line" >> "$out"
      done < "$W/before.tsv"
    }

    notes() {  # $1: output file — each domain's answer on the whiteboard lane, with no token
      local out="$1" block H code rest m p r line
      : > "$out"
      while IFS=$'\t' read -r block H code rest; do
        H=$(canon "$H" "$code")
        line="$block"$'\t'"$H"
        for r in "GET /api/ingest/notes" "POST /api/ingest/notes" "PATCH /api/ingest/notes/roll-check" "DELETE /api/ingest/notes"; do
          read -r m p <<< "$r"
          line="$line"$'\t'"$m $p $(get "$H" -X "$m" -o /dev/null -w '%{http_code} %{content_type}' "https://$H$p")"
        done
        printf '%s\n' "$line" >> "$out"
      done < "$W/before.tsv"
    }

## Step A — Before anything changes (read-only; report before Step B)

A1. **No other brief is mid-run.** If you hold any brief you have not
    finished, STOP and say so. Report how many prairiepost blocks are
    enabled; there were 27 when this was written. The upgrader rolls
    whatever blocks exist.

A2. **No roll is running.** `fuser /run/lock/prairiepost-upgrade.lock`
    must name no process. If one holds it, STOP.

A3. **Releases in service.** For every file in `/etc/nginx/sites-enabled/`:
    `readlink -f` it, strip inline comments, and read its `root`. Report
    each distinct `/var/www/prairiepost-*` root and the blocks that serve
    it. Expect two groups, `-shared` (the papers) and `-civismedia` (the
    hub), on `prairiepost-f07735dd1e3d-*`. **`$REL` is the papers'
    release root, and `$HUBREL` the hub's.**

    This roll must only move production **forward**. For each distinct
    release commit (the 12 characters in the directory name), ask GitHub
    whether the pin descends from it:

        curl -fsSL "https://api.github.com/repos/FTFNAnalytics/prairiepost/compare/<those 12 characters>...8421a9aee5d6f1b5fff8d4f60e4663799f74d6f5" \
          | php -r '$c = json_decode(stream_get_contents(STDIN), true); echo ($c["status"] ?? "?"), " ahead_by=", ($c["ahead_by"] ?? "?"), " behind_by=", ($c["behind_by"] ?? "?"), "\n";'

    Expect `ahead ahead_by=19 behind_by=0` from `f07735dd1e3d`. From
    `117c158a545b` it reads `ahead_by=24`: the `f07735dd1e3d` roll never
    ran, and this roll also carries #103 and #108, so Step B adds the
    icon routes to the five hand-written blocks
    (`roll-f07735dd1e3d.md` says what that prints). Another release the
    pin descends from is acceptable; report it. `identical`: production
    is already on this commit, STOP and say so. Anything else
    (`behind`, `diverged`, an error, or a directory name that isn't a
    commit): STOP.

A4. **No stopped roll.** In each root from A3: if `.pp-roll-baseline`
    exists and neither `.pp-roll-complete` nor `.pp-roll-held` does, a
    roll stopped there. STOP and report. Finishing that one is a
    decision for the owner.

A5. **The pin, and the upgrader at the pin.** The pin must be an
    ancestor of (or equal to) the release branch's head. It becomes one
    when #120 is merged, so until then this check STOPs you, by design:

        PIN=8421a9aee5d6f1b5fff8d4f60e4663799f74d6f5
        HEAD=$(curl -fsSL https://api.github.com/repos/FTFNAnalytics/prairiepost/branches/claude%2Fmaster-dashboard-control-room-nr3mp4 \
          | php -r 'echo json_decode(stream_get_contents(STDIN), true)["commit"]["sha"] ?? "";')
        curl -fsSL "https://api.github.com/repos/FTFNAnalytics/prairiepost/compare/$PIN...$HEAD" \
          | php -r '$c = json_decode(stream_get_contents(STDIN), true); echo ($c["status"] ?? "?"), " behind_by=", ($c["behind_by"] ?? "?"), "\n";'

    Expect `ahead behind_by=0` or `identical behind_by=0`. Anything
    else: STOP, and say #120 may not be merged yet. Then fetch the
    upgrader **at the pin**, and check its hash:

        curl -fsSL -o "$W/upgrade-papers.sh" \
          "https://raw.githubusercontent.com/FTFNAnalytics/prairiepost/$PIN/tools/vps/upgrade-papers.sh"
        sha256sum "$W/upgrade-papers.sh"

    It must be
    `06e1c2680b940d65206393746637086f5a459d0abd980372d1bbf070f42a6633`.
    A mismatch: STOP.

A6. **Schema ready.** `cd "$REL" && php tools/migrate.php --status`.
    Report it verbatim. Expect
    `state:   ready (stored version 26, target 26)`. The pin's code is
    built for 29, so the roll runs steps 27, 28 and 29. Any state other
    than `ready`, or any other version: STOP.

A7. **A fresh recovery point.** The upgrader refuses to run without one,
    and once step 27 commits it is the only way back:

        php -r '$s = json_decode(file_get_contents($argv[1]), true); exit(($s["ok"] ?? false) === true && (time() - (int)($s["finished_epoch"] ?? 0)) < 26*3600 ? 0 : 1);' /var/backups/civis/state.json && echo FRESH || echo STALE

    If STALE, run `PP_BACKUP_DEST=/var/backups/civis bash "$REL/tools/backup.sh"`
    and check again. If the backup fails or is still STALE, STOP. Report
    the set id from `state.json` and `ls -l /var/backups/civis/sets/<set id>/`.

A8. **Baseline, and what DNS says.** Record every enabled prairiepost
    block's first `server_name`, the HTTPS front page's status, its
    `<title>` and the sorted list of stylesheets it links:

        snap "$W/before.tsv"

    Expect `200` with the paper's own masthead in the title, or `301`
    for a redirect alias such as `grandeprairiegazette.ca`'s apex.
    Anything else: STOP. Don't roll onto a box that is already
    unhealthy. Then, for information only, what public DNS returns:

        cut -f2 "$W/before.tsv" | while read -r h; do
          printf '%s\t%s\n' "$h" "$(getent ahosts "$h" | awk '{print $1}' | sort -u | tr '\n' ' ')"
        done > "$W/dns.tsv"

    Report every host whose addresses include one that isn't this box's
    (`hostname -I`). Expect none.

A9. **The ingest routes and the upload limit, before.** Run
    `apis "$W/apis-before.tsv"`. Expect every route and the 1.5 MB body
    to answer `401` on every domain. A non-`401` here predates this
    roll: report it, don't fix it, and carry on.

A10. **The whiteboard lane, before.** Run `notes "$W/notes-before.tsv"`.
    On every domain, expect all four requests to answer
    `404 text/html; charset=UTF-8`: the application's own 404 page,
    because the old code has no such route. A `404` with another
    content type is nginx's own, which means that block does not reach
    `router.php` for this path. That is not a stop here, but D6 will
    fail on it: report the block.

A11. **The keys, before** (read-only). The tool prints each key's name,
    papers, desks, grants and last use. It never prints a token.

        (cd "$REL" && php tools/make-agent.php list) > "$W/keys-before.txt"; cat "$W/keys-before.txt"

    The old code's list has no `notes=` column. Report it verbatim.

A12. **Step 28 can build its search index** (read-only). On
    PostgreSQL, step 28 builds a full-text index over every story's
    title, lede, body and dateline. If that build fails, it fails
    **after step 27 has committed**, and then the old release and the
    new one both answer 503 until a fixed roll. So evaluate the index's
    expression over every story first. It reads only (the `\x27`s are
    the expression's quotes, written so the line pastes as one command):

        (cd "$REL" && php -r 'require "app/bootstrap.php"; $pdo = db(); if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== "pgsql") { echo "not PostgreSQL: step 28 builds no search index\n"; exit; } $e = "to_tsvector(\x27simple\x27, coalesce(title, \x27\x27) || \x27 \x27 || coalesce(lede, \x27\x27) || \x27 \x27 || coalesce(body, \x27\x27) || \x27 \x27 || coalesce(dateline, \x27\x27))"; $t = microtime(true); $r = $pdo->query("SELECT COUNT(*) AS n, COALESCE(MAX(length($e)), 0) AS longest FROM posts")->fetch(); printf("posts=%d longest=%d lexemes, %.1f s\n", $r["n"], $r["longest"], microtime(true) - $t);')

    Expect one `posts=… longest=… lexemes, … s` line. Any error, such
    as `string is too long for tsvector`: STOP and report it verbatim.
    The time is roughly how long the index build will hold writes to
    `posts` during Step B.

A13. **Can PHP write WebP?** (information, not a gate). #115 adds
    480- and 960-pixel WebP sizes beside each new upload when GD can
    write WebP, and skips them when it can't:

        php -r 'echo function_exists("imagewebp") ? "cli: webp yes" : "cli: webp no", "\n";'
        "$(command -v php-fpm8.3 || ls /usr/sbin/php-fpm* | head -1)" -i | grep -i 'WebP Support'

    Report both lines. `no`, or no `WebP Support => enabled` line,
    only means new uploads get no WebP sizes.

A14. **Nothing is set up for IndexNow** (read-only):

        (cd "$REL" && php -r 'require "app/bootstrap.php"; $n = function (string $sql, array $a = []): int { $s = db()->prepare($sql); $s->execute($a); return (int) $s->fetchColumn(); }; printf("indexnow_keys=%d indexnow_audits=%d\n", $n("SELECT COUNT(*) FROM settings WHERE skey = ?", ["indexnow_key"]), $n("SELECT COUNT(*) FROM audit_log WHERE action LIKE ?", ["indexnow.%"]));')

    Expect `indexnow_keys=0 indexnow_audits=0`. The old code has no
    IndexNow, so anything else is unexplained: report it, and carry on.

**When to run Step B.** Step 27 alters `post_sites` and `users`, and
step 28 builds the index A12 measured. While they run, the old release
is still serving, and queries on those tables wait for them, up to the
runner's 20-second lock timeout. Step 27 also copies each story's
placement once. An editor who changes a front's placement in the
seconds the steps run can lose that change. Run Step B at a quiet
hour, not during a news round.

## Step B — The roll

`$PIN` is A5's. `systemd-run` does not keep your working directory, so
the script is named by its full path:

    systemd-run --unit=pp-roll-$(date +%s) --wait --pipe \
      env PP_UPGRADE_SHA=$PIN bash "$W/upgrade-papers.sh"

What you should see, in order:

- Every enabled prairiepost block is mapped (27 when this was written).
  Foreign tenants are skipped.
- The titles and stylesheet sets are captured.
- `extracted tree … it is the pinned commit`.
- The preflight passes: `recovery point: <set id> (fresh, ok)`.
- New directories `/var/www/prairiepost-8421a9aee5d6-shared` and
  `-civismedia` are built.
- No block edit lines from `f07735dd1e3d`. (From `117c158a545b`, one
  `<block>: icon and manifest URLs beat the static-file regex` per
  block with a top-level PHP handler, as `roll-f07735dd1e3d.md`
  describes.)
- The stored version is read as 26, and the migration runs steps 27, 28
  and 29: `stored schema version after the step: 29 — ROSE from 26. The
  old release is no longer a fallback for this schema.` The scheduled
  jobs are paused around the step and resumed after. Every paper
  answers 503 from the moment step 27 commits until nginx reloads,
  which takes seconds: the readiness gate on the old code, by design.
- nginx is tested and reloaded.
- Every domain is verified against the saved baseline: 200, its own
  title, and the same stylesheet set. This was checked before the
  brief was written: against `f07735dd1e3d`'s code, no front of the 28
  this repository renders changes its title or its stylesheet set.
  Every front's JSON-LD gains three fields, and articles gain the view
  beacon; neither is something the guard compares.
- `Done`. The version rose, so the closing text offers **no** repoint:
  pointing a group back at its old directory would make every paper
  answer 503.

The script writes its whole output to
`/var/log/prairiepost-upgrade/roll-<stamp>.log`, and a dropped SSH
connection does not stop `systemd-run`. If your session drops,
reconnect and read the log; never start a second run while A2's lock
is held. If the run was **interrupted** before `Done`, run the identical
command once more: the upgrader finishes a stopped roll at its own
commit. If it **fails** (`FATAL`, or a domain failing verification),
STOP and report. Before step 27 commits, the upgrader puts a failed
group back by itself. After it commits, nothing goes back, and the
upgrader says what is serving. Don't repoint anything yourself.

## After the roll

`$NEW` is the papers' new root, `/var/www/prairiepost-8421a9aee5d6-shared`,
and `$HUBNEW` the hub's (`-civismedia`). Take both from the enabled
blocks after `Done`, as in A3. There is no Step C: nothing needs a cron
line, a package or a file edit.

## Step D — Verification (two-failure hard stop)

D1. **The upgrader finished.** Its log ends with `Done`, and every
    domain passed its masthead and stylesheet check. Report the log
    path.

D2. **Schema.** `cd "$NEW" && php tools/migrate.php --status` must show
    `state:   ready (stored version 29, target 29)`.

D3. **Everything points at the new release.** Every enabled prairiepost
    block's root names `/var/www/prairiepost-8421a9aee5d6-<label>`. Every
    file in `/etc/cron.d` that names a prairiepost release names the new
    one, and none is left `.paused`.

D4. **Front pages unchanged.** Run `snap "$W/after.tsv"` and `diff` it
    against `before.tsv`. Every domain must show the same status, the
    same title and the same stylesheets.

D5. **Ingest routes and the upload limit unchanged.** Run
    `apis "$W/apis-after.tsv"` and `diff` it against `apis-before.tsv`.
    They must be identical. A value that was `401` before and isn't now
    is this roll's failure.

D6. **The whiteboard lane answers everywhere.** Run
    `notes "$W/notes-after.tsv"`. On every domain, the hub included:

    | Request | Expect | Why |
    | --- | --- | --- |
    | `GET /api/ingest/notes` | `401 application/json; charset=utf-8` | no token: refused before anything is read |
    | `POST /api/ingest/notes` | `401 application/json; charset=utf-8` | the same |
    | `PATCH /api/ingest/notes/roll-check` | `401 application/json; charset=utf-8` | the token is checked before the note's id |
    | `DELETE /api/ingest/notes` | `405 application/json; charset=utf-8` | agents never delete notes; the method is refused before the token is read |

    Anything else is a failure, and a `404 text/html` means that block
    does not reach `router.php` for this path. Then read one answer in
    full:

        get prairiedispatch.ca https://prairiedispatch.ca/api/ingest/notes; echo

    Expect `{"ok":false,"error":"missing bearer token"}`.

D7. **Still nothing open to search engines.** Every front asks search
    engines to stay away:

        while IFS=$'\t' read -r block H code rest; do
          H=$(canon "$H" "$code")
          printf '%-28s %s\n' "$H" "$(get "$H" "https://$H/" | grep -c '<meta name="robots" content="noindex, nofollow">')"
        done < "$W/before.tsv"

    Expect `1` on every line. A `0` is a failure. Report it, and change
    nothing.

D8. **Admin accounts kept their access** (step 27; read-only):

        (cd "$NEW" && php -r 'require "app/bootstrap.php"; $n = function (string $sql, array $a = []): int { $s = db()->prepare($sql); $s->execute($a); return (int) $s->fetchColumn(); }; printf("admins=%d network_admins=%d other_network_admins=%d memberships=%d\n", $n("SELECT COUNT(*) FROM users WHERE role = ?", ["admin"]), $n("SELECT COUNT(*) FROM users WHERE role = ? AND is_network_admin = 1", ["admin"]), $n("SELECT COUNT(*) FROM users WHERE role <> ? AND is_network_admin = 1", ["admin"]), $n("SELECT COUNT(*) FROM site_memberships"));')

    Expect `admins` and `network_admins` to be the same number,
    `other_network_admins=0` and `memberships=0`. Step 27 marks every
    administrator a network administrator, and no account is limited to
    particular papers until someone sets that in Users. An account
    without memberships keeps exactly the access its role gave it
    before.

D9. **The keys, after.** No key has the whiteboard grant yet:

        (cd "$NEW" && php tools/make-agent.php list) > "$W/keys-after.txt"; cat "$W/keys-after.txt"
        grep -c 'notes=none' "$W/keys-after.txt"; grep -cE 'notes=(read|write)' "$W/keys-after.txt"

    Expect the same keys as A11, each now with a `notes=` column reading
    `notes=none`: the first count equals the number of keys, and the
    second is `0`.

D10. **The new code is in place,** in both roots:

        for r in "$NEW" "$HUBNEW"; do
          printf '%s' "$r"
          for f in ingest-notes.php ingest-note.php app/ingest-notes.php privacy.php standards.php ads-txt.php; do
            printf ' %s=%s' "$f" "$(test -f "$r/$f" && echo yes || echo no)"
          done
          printf ' schema=%s\n' "$(grep -oE "PP_SCHEMA_VERSION', [0-9]+" "$r/app/bootstrap.php" | grep -oE '[0-9]+$')"
        done

    Expect every file `yes` and `schema=29` for both roots.

D11. **The newsroom's whiteboard is still behind sign-in.**

        get kermodechronicle.ca -o /dev/null -w '%{http_code} %{redirect_url}\n' https://kermodechronicle.ca/admin/whiteboard.php

    Expect `302` to `https://kermodechronicle.ca/admin/login.php`.

D12. **The new reader pages answer everywhere** (#114):

        while IFS=$'\t' read -r block H code rest; do
          H=$(canon "$H" "$code")
          printf '%s\t%s' "$block" "$H"
          for p in /privacy /standards /corrections /ads.txt; do
            printf '\t%s %s' "$p" "$(get "$H" -o /dev/null -w '%{http_code} %{content_type}' "https://$H$p")"
          done
          echo
        done < "$W/before.tsv" > "$W/pages-after.tsv"; cat "$W/pages-after.tsv"

    On every domain, the hub included, expect `/privacy`, `/standards`
    and `/corrections` to be `200 text/html; charset=UTF-8`, and
    `/ads.txt` to be `404 text/plain; charset=utf-8`. That 404 is the
    application's, because no paper has an ads.txt yet; its body is
    `Not found`. A `404` with an HTML type on `/ads.txt` means a block's
    static-file rule caught the `.txt` path before `router.php` could:
    report the block. It is not a failure of this roll, because no paper
    sells programmatic ads.

D13. **IndexNow sends nothing.** Run A14's command again, from `$NEW`:

        (cd "$NEW" && php -r 'require "app/bootstrap.php"; $n = function (string $sql, array $a = []): int { $s = db()->prepare($sql); $s->execute($a); return (int) $s->fetchColumn(); }; printf("indexnow_keys=%d indexnow_audits=%d\n", $n("SELECT COUNT(*) FROM settings WHERE skey = ?", ["indexnow_key"]), $n("SELECT COUNT(*) FROM audit_log WHERE action LIKE ?", ["indexnow.%"]));')

    Expect `indexnow_keys=0 indexnow_audits=0`. IndexNow pings only for
    a paper whose `indexing_enabled` is on and which has a key, and
    only an administrator's action in Settings makes one.

## Step G — The whiteboard grant (only for the key the owner names)

No key can use the lane until it holds the grant, and nothing in the
roll gives one. The owner names the key here before handing over this
brief:

    NOTES_KEY=

That is the name, as `make-agent.php list` prints it, of the key the
news agent holds as `HERMES_PUBLISH_KEY`. **If the line above is still
empty, skip this step** and say so: the owner can set it instead in
the key's row on the hub's API keys page (Whiteboard: "read + pin").
Otherwise, after D1–D13 pass:

    grep -c "^$NOTES_KEY " "$W/keys-after.txt"

Expect `1`. Any other count: STOP, the name is wrong. Then:

    cd "$NEW" && php tools/make-agent.php notes --name "$NOTES_KEY" --scope write
    php tools/make-agent.php list > "$W/keys-granted.txt"
    diff <(sed -E 's/ last_used=[^ ]*$//' "$W/keys-after.txt") <(sed -E 's/ last_used=[^ ]*$//' "$W/keys-granted.txt")

Expect it to print `Agent '<name>' whiteboard access: read and pin —
effective on its next request. Its token is unchanged.`, and the diff
to show exactly one changed line, that key's, with `notes=write` in
place of `notes=none`. (The comparison leaves out `last_used`, which
moves whenever an agent files.) Nothing else may differ. Don't use the
key, and don't test it: the news agent does that, once you report.

## If something fails

- **The upgrader fails before step 27 commits:** it puts the failing
  group back on its old release by itself. Report its output and STOP.
- **It fails after step 27 commits:** nothing goes back. Each step
  commits on its own, so a failure in step 28 or 29 leaves the schema at
  27 or 28, where the old release (built for 26) and the new one (built
  for 29) both answer 503 on every paper. Report the upgrader's output,
  `migrate.php --status` from `$NEW` verbatim, and STOP. The recovery is
  forward: a fixed commit and a new roll, or the owner's decision to
  restore the A7 set (`docs/MIGRATION-COMPAT.md`, rule 2). A12 is there
  to make this unlikely.
- **D fails:** STOP and report. Don't edit a config or a block to make a
  check pass.
- **G's name matches no key, or more than one line changes:** STOP and
  report the diff. Don't try another name.

## Out of scope

- Any edit to `config.php` or `app/config.site.php`, in any release.
- Minting, revoking or re-minting ingest keys, any grant but Step G's,
  and any use of a stored token.
- Sending anything to `/api/ingest/notes` with a token, pinning a note,
  or sending a tip through `/tips`.
- Any backup set, old or new: don't delete or change one.
- System packages.
- Indexing, newsletters, any launch, deleting old release directories,
  the catch-all `default_server`, and the test residue on Surrey (#315,
  #316).
- Anything in a foreign tenant's vhost, root or cron.

## Report

1. **Step A:** A1–A14 results, including the releases in service, both
   compare outputs, the upgrader's sha256, `migrate.php --status`
   verbatim, the backup set id, `before.tsv`, the DNS lines A8 asks
   for, `apis-before.tsv` (or "all 401"), `notes-before.tsv`,
   `keys-before.txt`, A12's line and A13's two lines, and the hour you
   ran Step B.
2. **Step B:** the exact command and the log path, the groups and
   directories built, every block edit line (or that there were none),
   the stored version before and after, each domain's verification
   line, and `Done`.
3. **Step D:** a table of item, result and evidence for every D item,
   with `notes-after.tsv` and `pages-after.tsv` in full.
4. **Step G:** the name used and the diff, or "skipped: no key named".
5. **The `f07735dd1e3d` roll's report,** if you hold it: it never
   reached the repository.
6. **Anything unexpected,** and anything you chose not to do and why.

Once you report Step G done, the owner hands the news agent
`docs/briefs/hermes-notes-check.md`: one read of a paper's board with
the granted key.

## What changes for readers (for the owner; nothing here is a check)

These come with #111–#115, which were merged without a brief. Each is
live from Step B on every paper.

- **Bylines.** A story with no byline, or with "Automated report" (what
  agent filings carried), now reads "Newsroom Staff" ("La rédaction" in
  French), on stories already published too (`pp_normalize_byline()`).
  The AI-use line under articles (`ai_disclosure`) stays off on every
  paper until a paper sets it, so an agent's story carries no sign of
  where it came from.
- **`/privacy` and `/standards`** answer on every paper with default
  text, and every front's JSON-LD now names them:
  - the privacy page names the paper's `contact_email` as its privacy
    contact. In 22 of the 24 papers that published a tips address, that
    address is on a domain with no mail server (PLAN.md 9.10);
  - the standards page says every published story is subject to
    newsroom editorial oversight, on the papers whose launch stories
    are invented too (CLAUDE.md, debt item 1).

  PLAN.md 10.5 makes the privacy, ownership and funding text the
  owner's decision.
- **Article reads** are counted only when the 1×1 image at
  `/ad?v=<id>` under each article loads.
- **Search** on PostgreSQL matches whole words, not parts of words.
- **The newsroom:**
  - editors can no longer create, edit, pause or delete raw-HTML ads;
    administrators still can;
  - a blank AI-model setting now means `claude-sonnet-4-6`, where it
    meant `claude-opus-5`;
  - each site gets 50 AI calls a day unless its `ai_daily_limit`
    setting says otherwise. The hub's research desk and agents stop at
    50.

## How this brief was checked

On 30 Nov, before it was merged, on nginx 1.24 and php-fpm 8.3 over
verified TLS (a local CA). The release tree was built from the pin, and
the database was a seeded schema-26 one copied from a `f07735dd1e3d`
release. That harness serves six hosts, the Grande Prairie redirect
alias and the hub included.

- **Before** (A10): `notes` gave `404 text/html; charset=UTF-8` for all
  four requests on every host. A12's script ran, and took its
  not-PostgreSQL branch; its query ran on PostgreSQL 16 against a copy
  of the `posts` columns. A14 gave `indexnow_keys=0 indexnow_audits=0`.
- **The migration:** `tools/migrate.php --apply` from the pin's tree
  ran steps 27, 28 and 29, and reported
  `ready (stored version 29, target 29)`. `tests/migrate.test.php` runs
  the same steps on PostgreSQL 16 in CI.
- **After:**
  - D6 gave three `401 application/json; charset=utf-8` and one `405`
    on every host, and `{"ok":false,"error":"missing bearer token"}`;
  - D12 gave `/privacy`, `/standards` and `/corrections` `200` and
    `/ads.txt` `404 text/plain; charset=utf-8` everywhere;
  - D8 and D13 ran against that database.
- **Step G,** with a key minted on that harness only:
  - before the command, `GET /api/ingest/notes` answered
    `403 this token has no notes permission`;
  - the command printed the line G expects, and the diff showed the one
    line;
  - after it, the key got `200 {"ok":true,"site":"prairiedispatch","notes":[]}`
    and `200` on its second paper, and `403 out of scope` on a paper it
    does not hold;
  - a pin, the duplicate guard's `409` and an edit worked through the
    same blocks.
- **The WebP fix:** a 1600×1200 phone photo (EXIF orientation 6, with
  GPS) sent to `/api/ingest-media` through those blocks produced 480×640
  and 960×1280 sizes, turned the right way, served as `image/webp`.

On the live network, on 30 Nov, `GET /api/ingest/notes` answered the
application's `404 text/html; charset=UTF-8` on all 27 hosts: every
block, hand-written and generated, already passes the path to
`router.php`. `snap` and `apis` are unchanged from
`roll-acb508aa4fd0.md`, which ran in production.
