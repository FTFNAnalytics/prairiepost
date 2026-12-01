# Brief — roll the network to e73f99ec90c9: six new papers' code, the shared pages in French, and #121

**For: the VPS agent** (root SSH; server work only). Written 30 Nov 2026.

> **Owner, before you hand this over:** "What changes for readers", at
> the end, lists everything a reader or an editor will notice. The one
> change on a live paper's pages is Le Bleuet Blanc's search,
> corrections and newsletter pages, which turn French. This roll
> launches none of the six new papers: `launch-six-papers.md` does, once each
> paper's domain points at the VPS.

Production is on `8421a9aee5d6`, schema 29. Its report never reached the
repository. On 30 Nov, from outside, `GET /api/ingest/notes` answered
`401 missing bearer token` on Prairie Dispatch, Kermode, Toronto and
Portage, and `/privacy` answered 200. Only that roll does both. A3 checks
this on the box.

This roll takes the network to `e73f99ec90c9`. It is **code-only**: no
schema step, no cron line, no config key and no nginx edit. The schema
stays at 29, so the old release remains a real fallback (the upgrader's
closing text says how). It carries:

| PR | What | Served? |
| --- | --- | --- |
| #121 | `.htaccess` routes for #114's pages (Apache only); Settings stores the About, privacy and standards HTML sanitized; the Search engines panel's privacy note; the IndexNow key file answered by a script of its own, `indexnow-key.php` | yes |
| #122 | the pages every paper shares (search, corrections, the newsletter and its signup, the bylines on shared lists) in a French paper's language. On the live network that is Le Bleuet Blanc | yes |
| #110, #113, #116–#119, via #122 | five new papers in launch form: Citadel Courier, The Easterly, Le Memphré, Les Chutes and Borealis Bulletin. Their templates, stylesheets, marks and launch packs | **no**: no block names their hosts, and nothing seeds them |
| #124 | Terminal City Times on Toronto Telegraph's design, with its six-story launch pack. Its old heritage foundation has been in every release since September, never launched | **no**: the same |

Do not enable indexing. Every front stays `noindex`. Leave every
`indexing_enabled` as it is.

## The pin

```
e73f99ec90c95814fd5ed76ba04e70c533198420
```

It is the merge of #124, which followed #121's and #122's. The commit
after it adds this brief and nothing that is served. The release
directory prefix is `e73f99ec90c9`.

The upgrader at this pin, and only this hash:

```
06e1c2680b940d65206393746637086f5a459d0abd980372d1bbf070f42a6633
```

That is the same file the `8421a9aee5d6` roll ran: nothing since has
changed `tools/vps/`. A mismatch: STOP.

## What the roll does to the blocks

Nothing. Every block already carries the upgrader's three markers
(`pp-front-controller` on the blocks that were hand-written,
`pp-tips-unlogged` and `pp-icon-routes` on every block with a PHP
handler), so it prints no block edit lines. No new route needs a block:
#121's key file was already sent to `router.php` (no block's static-file
rule names `.txt`), and `router.php` now hands it to `indexnow-key.php`.

## Ground rules

- **Server work only.** You hold no ingest token. Don't file, edit or
  publish stories, don't use any token stored on the box, and don't
  mint, revoke, re-mint or re-grant a key.
- **Launch nothing.** No `make-vhost.sh`, no certbot and no
  `seed-launch.php` for any paper, the six new ones above all. They
  launch from `launch-six-papers.md`, after this roll.
- **No manual database edits.** Don't run `tools/migrate.php --apply`.
  The read-only queries below go through `php -r` with the app's own
  connection, and write nothing.
- **No config edits.** Leave `config.php` and `app/config.site.php`
  untouched in every release.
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

Work in `/root/roll-e73f99ec90c9/` (`mkdir -m 700`). Save every output
you're asked to report there as you go. Define these functions once in
your shell. The first five are `roll-8421a9aee5d6.md`'s, unchanged;
`shared` and `unlaunched` are new.

    W=/root/roll-e73f99ec90c9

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

    shared() {  # $1: output file — every domain's kicker and heading on search, corrections and the newsletter, and its IndexNow answer to a wrong key
      local out="$1" block H code rest p
      : > "$out"
      while IFS=$'\t' read -r block H code rest; do
        H=$(canon "$H" "$code")
        printf '%s\t%s' "$block" "$H" >> "$out"
        for p in "/search?q=conseil" /corrections /newsletter/; do
          printf '\t%s %s' "$p" "$(get "$H" "https://$H$p" | tr '\n' ' ' \
            | grep -oE '<span class="pp-meta"[^>]*>[^<]*</span>[[:space:]]*<h1>[^<]*</h1>' | head -1 \
            | sed -E 's#<span[^>]*>([^<]*)</span>[[:space:]]*<h1>([^<]*)</h1>#\1 | \2#')" >> "$out"
        done
        printf '\tkey %s\n' "$(get "$H" -o /dev/null -w '%{http_code} %{content_type}' "https://$H/ffffffffffffffffffffffffffffffff.txt")" >> "$out"
      done < "$W/before.tsv"
    }

    unlaunched() {  # $1: release root — the six new papers: blocks naming their hosts, and rows the seeder would write
      printf 'blocks=%s ' "$(grep -lE 'server_name[^;]*(citadelcourier\.ca|easterly\.ca|lememphre\.ca|leschutes\.com|borealisbulletin\.ca|terminalcitytimes\.ca)' /etc/nginx/sites-enabled/* 2>/dev/null | wc -l)"
      (cd "$1" && php -r 'require "app/bootstrap.php"; $n = function (string $sql, array $a): int { $s = db()->prepare($sql); $s->execute($a); return (int) $s->fetchColumn(); }; printf("sites=%d domains=%d\n", $n("SELECT COUNT(*) FROM sites WHERE slug IN (?,?,?,?,?,?)", ["citadel-courier", "easterly", "memphre", "chutes", "borealis-bulletin", "terminal-city-times"]), $n("SELECT COUNT(*) FROM domains WHERE hostname IN (?,?,?,?,?,?,?,?,?,?,?,?)", ["citadelcourier.ca", "www.citadelcourier.ca", "easterly.ca", "www.easterly.ca", "lememphre.ca", "www.lememphre.ca", "leschutes.com", "www.leschutes.com", "borealisbulletin.ca", "www.borealisbulletin.ca", "terminalcitytimes.ca", "www.terminalcitytimes.ca"]));')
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
    hub), on `prairiepost-8421a9aee5d6-*`. **`$REL` is the papers'
    release root, and `$HUBREL` the hub's.**

    This roll must only move production **forward**, and only from a
    release at schema 29. For each distinct release commit (the 12
    characters in the directory name), ask GitHub whether the pin
    descends from it:

        curl -fsSL "https://api.github.com/repos/FTFNAnalytics/prairiepost/compare/<those 12 characters>...e73f99ec90c95814fd5ed76ba04e70c533198420" \
          | php -r '$c = json_decode(stream_get_contents(STDIN), true); echo ($c["status"] ?? "?"), " ahead_by=", ($c["ahead_by"] ?? "?"), " behind_by=", ($c["behind_by"] ?? "?"), "\n";'

    Expect `ahead ahead_by=37 behind_by=0` from `8421a9aee5d6`.
    `identical`: production is already on this commit, STOP and say so.
    From any other release, STOP: an older one is below schema 29, and
    `roll-8421a9aee5d6.md` carries the checks its migration needs. So
    does anything else (`behind`, `diverged`, an error, or a directory
    name that isn't a commit).

A4. **No stopped roll.** In each root from A3: if `.pp-roll-baseline`
    exists and neither `.pp-roll-complete` nor `.pp-roll-held` does, a
    roll stopped there. STOP and report. Finishing that one is a
    decision for the owner.

A5. **The pin, and the upgrader at the pin.** The pin must be an
    ancestor of (or equal to) the release branch's head:

        PIN=e73f99ec90c95814fd5ed76ba04e70c533198420
        HEAD=$(curl -fsSL https://api.github.com/repos/FTFNAnalytics/prairiepost/branches/claude%2Fmaster-dashboard-control-room-nr3mp4 \
          | php -r 'echo json_decode(stream_get_contents(STDIN), true)["commit"]["sha"] ?? "";')
        curl -fsSL "https://api.github.com/repos/FTFNAnalytics/prairiepost/compare/$PIN...$HEAD" \
          | php -r '$c = json_decode(stream_get_contents(STDIN), true); echo ($c["status"] ?? "?"), " behind_by=", ($c["behind_by"] ?? "?"), "\n";'

    Expect `ahead behind_by=0` or `identical behind_by=0`. Anything
    else: STOP. Then fetch the upgrader **at the pin**, and check its
    hash:

        curl -fsSL -o "$W/upgrade-papers.sh" \
          "https://raw.githubusercontent.com/FTFNAnalytics/prairiepost/$PIN/tools/vps/upgrade-papers.sh"
        sha256sum "$W/upgrade-papers.sh"

    It must be
    `06e1c2680b940d65206393746637086f5a459d0abd980372d1bbf070f42a6633`.
    A mismatch: STOP.

A6. **Schema ready.** `cd "$REL" && php tools/migrate.php --status`.
    Report it verbatim. Expect
    `state:   ready (stored version 29, target 29)`. The pin's code is
    built for 29 too, so the roll runs no step. Any other state or
    version: STOP.

A7. **A fresh recovery point.** The upgrader refuses to run without one:

        php -r '$s = json_decode(file_get_contents($argv[1]), true); exit(($s["ok"] ?? false) === true && (time() - (int)($s["finished_epoch"] ?? 0)) < 26*3600 ? 0 : 1);' /var/backups/civis/state.json && echo FRESH || echo STALE

    If STALE, run `PP_BACKUP_DEST=/var/backups/civis bash "$REL/tools/backup.sh"`
    and check again. If the backup fails or is still STALE, STOP. Report
    the set id from `state.json`.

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
    On every domain, expect `GET`, `POST` and `PATCH` to answer
    `401 application/json; charset=utf-8`, and `DELETE` to answer
    `405 application/json; charset=utf-8`. Anything else predates this
    roll: report it and carry on.

A11. **The shared pages, before.** Run `shared "$W/shared-before.tsv"`
    and report it in full. On every domain, Le Bleuet Blanc's included,
    expect English:

    | Column | Expect |
    | --- | --- |
    | `/search?q=conseil` | `The archive \| Search` |
    | `/corrections` | `The record \| The corrections file` |
    | `/newsletter/` | `Newsletter \| ` and the paper's newsletter name (Le Bleuet Blanc's is French already: it is the paper's own setting) |
    | `key` | `404 text/plain; charset=utf-8` |

    The last column is the IndexNow key file with a key no paper holds.
    Its 404 comes from the application, which is why the type is
    `text/plain`. An empty column means the page printed no kicker and
    heading in the shape `shared` reads: report the domain and carry on.

A12. **The six new papers are not launched.**

        unlaunched "$REL"

    Expect `blocks=0 sites=0 domains=0`. Anything else means a block,
    a site or a domain for one of them exists already, outside any
    brief: STOP and report it. Their launches start from a known-empty
    state.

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
- New directories `/var/www/prairiepost-e73f99ec90c9-shared` and
  `-civismedia` are built.
- No block edit lines.
- `stored schema version after the step: 29 (unchanged)`, or, if the
  version couldn't be read back, `stored schema version not read back
  after the step; taken as unchanged (29) because nothing was pending
  and the step exited 0`. No step runs, and no paper answers 503 at any
  point.
- nginx is tested and reloaded.
- Every domain is verified against the saved baseline: 200, its own
  title, and the same stylesheet set. This was checked before the
  brief was written: against `8421a9aee5d6`'s code, no served paper's
  front changes at all (the baseline below). The one front that changes
  is Terminal City's, which no block serves.
- `Done`, then `Old release directories stay on disk. Rollback for any
  release group:` and the `cp <vhost>.bak.<stamp> <vhost>` lines.
  Because the schema didn't move, `8421a9aee5d6` is a real fallback.
  **Don't use it on your own judgment.** Report, and the owner decides.

The script writes its whole output to
`/var/log/prairiepost-upgrade/roll-<stamp>.log`, and a dropped SSH
connection does not stop `systemd-run`. If your session drops,
reconnect and read the log; never start a second run while A2's lock
is held. If the run was **interrupted** before `Done`, run the identical
command once more: the upgrader finishes a stopped roll at its own
commit. If it **fails** (`FATAL`, or a domain failing verification),
STOP and report. The upgrader puts a failed group back on its old
release by itself. Don't repoint anything yourself.

## After the roll

`$NEW` is the papers' new root, `/var/www/prairiepost-e73f99ec90c9-shared`,
and `$HUBNEW` the hub's (`-civismedia`). Take both from the enabled
blocks after `Done`, as in A3. There is no Step C: nothing needs a cron
line, a package, a file edit or a key.

## Step D — Verification (two-failure hard stop)

D1. **The upgrader finished.** Its log ends with `Done` and the rollback
    lines, and every domain passed its masthead and stylesheet check.
    Report the log path.

D2. **Schema.** `cd "$NEW" && php tools/migrate.php --status` must show
    `state:   ready (stored version 29, target 29)`.

D3. **Everything points at the new release.** Every enabled prairiepost
    block's root names `/var/www/prairiepost-e73f99ec90c9-<label>`. Every
    file in `/etc/cron.d` that names a prairiepost release names the new
    one, and none is left `.paused`.

D4. **Front pages unchanged.** Run `snap "$W/after.tsv"` and `diff` it
    against `before.tsv`. Every domain must show the same status, the
    same title and the same stylesheets.

D5. **Ingest routes and the upload limit unchanged.** Run
    `apis "$W/apis-after.tsv"` and `diff` it against `apis-before.tsv`.
    They must be identical.

D6. **The whiteboard lane unchanged.** Run `notes "$W/notes-after.tsv"`
    and `diff` it against `notes-before.tsv`. They must be identical.

D7. **Still nothing open to search engines.** Every front asks search
    engines to stay away:

        while IFS=$'\t' read -r block H code rest; do
          H=$(canon "$H" "$code")
          printf '%-28s %s\n' "$H" "$(get "$H" "https://$H/" | grep -c '<meta name="robots" content="noindex, nofollow">')"
        done < "$W/before.tsv"

    Expect `1` on every line. A `0` is a failure. Report it, and change
    nothing.

D8. **Le Bleuet Blanc's shared pages are French; nobody else's changed.**

        shared "$W/shared-after.tsv"; diff "$W/shared-before.tsv" "$W/shared-after.tsv"

    Expect the diff to show Le Bleuet Blanc's line, and no other paper's
    (two lines if two of its blocks are enabled), now reading:

    | Column | Expect |
    | --- | --- |
    | `/search?q=conseil` | `Les archives \| Chercher` |
    | `/corrections` | `Le registre \| Les corrections` |
    | `/newsletter/` | `Infolettre \| ` and its newsletter name, as before |
    | `key` | `404 text/plain; charset=utf-8`, as before |

    Any other line in the diff is a failure: an English paper's shared
    pages must not change. Then read the key file's answer in full on
    one paper:

        get prairiedispatch.ca https://prairiedispatch.ca/ffffffffffffffffffffffffffffffff.txt; echo

    Expect `Not found`. Since #121 it comes from `indexnow-key.php`.

D9. **The new code is in place,** in both roots:

        for r in "$NEW" "$HUBNEW"; do
          printf '%s' "$(basename "$r")"
          for f in indexnow-key.php front-citadel front-easterly front-memphre front-chutes front-borealis front-terminalcity; do
            case "$f" in *.php) p="$r/$f" ;; *) p="$r/app/views/$f.php" ;; esac
            printf ' %s=%s' "${f%.php}" "$(test -f "$p" && echo yes || echo no)"
          done
          printf ' pp_list_date=%s' "$(grep -c 'function pp_list_date' "$r/app/i18n.php")"
          printf ' tc-telegraph=%s' "$(grep -c 'class="tc-hero' "$r/app/views/front-terminalcity.php")"
          for s in citadel-courier easterly memphre chutes borealis-bulletin terminal-city-times; do
            printf ' %s=%s' "$s" "$(test -f "$r/assets/sites/$s/launch.php" && php -r '$p = require $argv[1]; echo count($p["stories"]);' "$r/assets/sites/$s/launch.php" || echo none)"
          done
          printf ' schema=%s\n' "$(grep -oE "PP_SCHEMA_VERSION', [0-9]+" "$r/app/bootstrap.php" | grep -oE '[0-9]+$')"
        done

    Expect, for both roots, every file `yes`, `pp_list_date=1`,
    `tc-telegraph=2` (Terminal City's Telegraph build; its old heritage
    front reads `0`), the launch packs at `citadel-courier=6 easterly=7
    memphre=6 chutes=6 borealis-bulletin=6 terminal-city-times=6`, and
    `schema=29`. The packs' counts are what `launch-six-papers.md` will
    seed; this roll seeds none of them.

D10. **The six new papers are still not launched.** Run
    `unlaunched "$NEW"`. Expect `blocks=0 sites=0 domains=0`, as A12.

## If something fails

- **The upgrader fails before `Done`:** it puts the failing group back
  on its old release by itself. Report its output and STOP.
- **D fails:** STOP and report. Don't edit a config or a block to make a
  check pass, and don't copy a `.bak` file back on your own judgment.
  Because the schema didn't move, the owner can choose that rollback,
  but the choice is theirs.

## Out of scope

- Any launch: a vhost, a certificate or a seed for any paper, the six
  new ones above all. `launch-six-papers.md` launches them, after this
  roll's report.
- Any edit to `config.php` or `app/config.site.php`, in any release.
- Minting, revoking, re-minting or re-granting ingest keys, and any use
  of a stored token.
- Any backup set, old or new: don't delete or change one.
- System packages.
- Indexing, newsletters, deleting old release directories, the
  catch-all `default_server`, and the test residue on Surrey (#315,
  #316).
- Anything in a foreign tenant's vhost, root or cron.

## Report

1. **Step A:** A1–A12 results, including the releases in service, both
   compare outputs, the upgrader's sha256, `migrate.php --status`
   verbatim, the backup set id, `before.tsv`, the DNS lines A8 asks
   for, `apis-before.tsv` (or "all 401"), `notes-before.tsv` (or "as
   expected"), `shared-before.tsv` in full, A12's line, and the hour
   you ran Step B.
2. **Step B:** the exact command and the log path, the directories
   built, every block edit line (or that there were none), the stored
   version line, each domain's verification line, and `Done`.
3. **Step D:** a table of item, result and evidence for every D item,
   with D8's diff and D9's two lines in full.
4. **The `8421a9aee5d6` roll's report,** if you hold it: it never
   reached the repository. Say whether its Step G granted a key the
   whiteboard lane, and which.
5. **Anything unexpected,** and anything you chose not to do and why.

## What changes for readers (for the owner; nothing here is a check)

- **Le Bleuet Blanc** prints its search page, corrections file,
  newsletter archive and signup in French, and the bylines on those
  shared lists read "Par La rédaction · 6 h 15", "Hier" or "23 août".
  Its own front, sections and articles are unchanged. Against
  `8421a9aee5d6`, `tools/baseline.sh` rendered all 164 of its pages on
  28 sites from the pin's tree and found three changed: Le Bleuet
  Blanc's search page, and Terminal City's front and search page, which
  no block serves until its launch.
- **The newsroom** (#121): Settings now strips scripts and event
  handlers from the About, privacy and standards HTML when it saves it,
  as the story editor does. While a paper has no privacy text of its
  own, the Search engines panel says its privacy page "shows the
  network's default text, which the owner has not approved".
- **The six new papers** are in the release and serve nothing.
  `launch-six-papers.md` launches each once its domain points at the
  VPS; `DEPLOY-TERMINALCITY.md`, `-CITADEL`, `-EASTERLY`, `-MEMPHRE`,
  `-CHUTES` and `-BOREALIS` say what it checks for each.

## How this brief was checked

On 30 Nov (re-checked for the `e73f99ec90c9` pin on 1 Dec), on nginx
1.24.0 and php-fpm 8.3.6 over
verified TLS (a local CA). The release trees were built from
`8421a9aee5d6` and from the pin with `git archive`. The database was a
schema-29 SQLite one, seeded by `8421a9aee5d6`'s own tools with the
flagship, five papers (Le Bleuet Blanc among them) and the hub. The
harness serves seven hosts, the Grande Prairie redirect alias included.
`snap` reads real blocks only in production, so the harness listed its
hosts in the same format instead. The upgrader is the file the
`8421a9aee5d6` roll ran.

- **Before,** on `8421a9aee5d6`'s tree:
  - every front answered 200 (the alias 301);
  - `apis` answered `401` everywhere, and `notes` three `401` and one
    `405`, all JSON;
  - `shared` printed English on every host, Le Bleuet Blanc's included,
    and `key 404 text/plain; charset=utf-8`;
  - `unlaunched` printed `blocks=0 sites=0 domains=0`;
  - `migrate.php --status` read `ready (stored version 29, target 29)`.
- **After,** with nginx repointed at the pin's tree and reloaded:
  - `snap`, `apis` and `notes` were identical to before;
  - `shared` changed on Le Bleuet Blanc only, to `Les archives |
    Chercher`, `Le registre | Les corrections` and `Infolettre |
    L’infolettre du matin`, with the key column unchanged;
  - the key file answered `Not found`, and `/indexnow-key.php` with no
    key answered 404;
  - `unlaunched` printed `blocks=0 sites=0 domains=0`, and the schema
    stayed at 29;
  - D9's command printed every file `yes`, `pp_list_date=1`,
    `tc-telegraph=2`, the six counts 6, 7, 6, 6, 6 and 6, and `schema=29`
    for the pin's tree. For `8421a9aee5d6`'s tree it printed `no` (but
    `front-terminalcity=yes`, the heritage file), `pp_list_date=0`,
    `tc-telegraph=0`, `none` and `terminal-city-times=0`, so the check
    tells the two apart;
  - `unlaunched` read `sites=6 domains=12` once the six were seeded on a
    copy of the database, so it sees a launch.

- **The render baseline,** `tools/baseline.sh 8421a9aee5d6…` from the
  pin's tree: 164 pages across 28 sites, exit 10, three pages changed:
  `bleuet-blanc_search_q_council.html`, and Terminal City's
  `terminal-city-times_.html` and `terminal-city-times_search_q_council.html`
  (its Telegraph design; no block serves it). Every other front,
  section, article, search and corrections page is byte-identical.

Outside this harness, on the live network on 30 Nov, the notes lane
answered `401 missing bearer token`, and `/ads.txt` 404'd from the
application (`X-Robots-Tag: noindex`), so no block's static-file rule
catches a `.txt` path before `router.php`.
