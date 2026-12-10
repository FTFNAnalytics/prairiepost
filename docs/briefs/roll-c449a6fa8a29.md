# Brief — roll the network to c449a6fa8a29: AdSense per paper (#140), switched on nowhere

**For: the VPS agent** (root SSH; server work only). Written 10 Dec 2026.

> **Owner, before you hand this over:** this roll changes no page a
> reader sees. It puts two new fields on each paper's Settings page and
> nothing else. "After the roll", at the end, lists the steps that are
> yours: the AdSense account, each paper's publisher ID, and its switch.
> None of them is in this brief.

Production is on `500b2e0862d1`, schema 30, serving 38 blocks: 37 papers
from `-shared` and the hub from `-civismedia`. That was read on the box
on 10 Dec (its `.pp-roll-complete` is dated 7 Dec, 00:16 UTC). No brief
in the repository records that roll or the ones between it and
`e73f99ec90c9`. A3 checks all of it again.

Something every earlier brief had the other way round: **37 papers are
open to search engines** (`indexing_enabled` is `1` on 37 sites, and
only the hub's front says `noindex`). This roll must leave that exactly
as it finds it.

This roll takes the network to `c449a6fa8a29`. It is **code-only**: no
schema step, no cron line, no config key, no nginx edit and no new
route. The schema stays at 30, so the old release remains a real
fallback (the upgrader's closing text says how). It carries one PR:

| PR | What | Served? |
| --- | --- | --- |
| #140 | Google AdSense, a paper's own: a publisher ID and an On/Off switch in Settings; with an ID, the account is named in each public page's `<head>` and Google's line is written into `/ads.txt`; switched on, Google's script loads from the shared head; never on tips, search, the newsletter sign-up, error pages, the sign-in page or the hub; the default privacy text names advertising when it is on | **no paper has an ID**, so every page prints the same bytes as before. Settings shows the two new fields |

Do not save a publisher ID, and do not switch anything on. Leave every
`indexing_enabled` as it is.

## The pin

```
c449a6fa8a29b94162e97ee259a8f00a1f931726
```

It is the merge of #140, two commits after `500b2e0862d1`. The commit
after it adds this brief and nothing that is served. The release
directory prefix is `c449a6fa8a29`.

The upgrader at this pin, and only this hash:

```
06e1c2680b940d65206393746637086f5a459d0abd980372d1bbf070f42a6633
```

That is the file at `500b2e0862d1` too: #140 changed nothing under
`tools/`. A mismatch: STOP.

## What the roll does to the blocks

Nothing. `/ads.txt` has been routed since #114, and on 10 Dec it
answered `404 text/plain; charset=utf-8` from the application on all 38
hosts, so no block's static-file rule catches it. Expect no block edit
lines.

## Ground rules

- **Server work only.** You hold no ingest token. Don't file, edit or
  publish stories, don't use any token stored on the box, and don't
  mint, revoke, re-mint or re-grant a key.
- **No settings writes.** Don't save a publisher ID, an `ads_txt` text or
  the AdSense switch for any paper, by the admin pages or any other way.
  Those are the owner's steps, after this roll's report.
- **No manual database edits.** Don't run `tools/migrate.php --apply`.
  The read-only queries below go through `php -r` with the app's own
  connection, and write nothing.
- **No config edits.** Leave `config.php` and `app/config.site.php`
  untouched in every release.
- **Discover server facts; don't take them from this brief.** Paths,
  counts and release names below are what was true when it was written,
  given so you can recognise a match.
- **Foreign tenants are out of scope:** everything outside
  `/var/www/prairiepost-*`. Never require anything of them. One shared
  fact applies: a broken block anywhere fails the global `nginx -t`.
- **Check through this box, never through DNS.** Every HTTP check below
  connects here directly, as the upgrader's own probes do, and still
  verifies each certificate against its hostname.
- **Hard stops:** a verification item that fails twice; any `nginx -t`
  failure; the upgrader exiting non-zero or printing `FATAL`; any STOP
  below. On a stop, leave the box as it is, report exactly, and wait.

Work in `/root/roll-c449a6fa8a29/` (`mkdir -m 700`). Save every output
you're asked to report there as you go. Define these functions once in
your shell. `get`, `snap` and `canon` are `roll-e73f99ec90c9.md`'s,
unchanged; `ads`, `stored` and `code` are new.

    W=/root/roll-c449a6fa8a29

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

    ads() {  # $1: output file — every domain's /ads.txt answer, and what its front and privacy page carry of Google's ad system
      local out="$1" block H code rest front
      : > "$out"
      while IFS=$'\t' read -r block H code rest; do
        H=$(canon "$H" "$code")
        front=$(get "$H" "https://$H/")
        printf '%s\t%s\tads.txt %s\taccount=%s script=%s noindex=%s\tprivacy=%s\n' "$block" "$H" \
          "$(get "$H" -o /dev/null -w '%{http_code} %{content_type}' "https://$H/ads.txt")" \
          "$(grep -c 'google-adsense-account' <<< "$front")" \
          "$(grep -c 'adsbygoogle' <<< "$front")" \
          "$(grep -c '<meta name="robots" content="noindex, nofollow">' <<< "$front")" \
          "$(get "$H" "https://$H/privacy" | grep -cE '<strong>(Advertising:|Publicité :)</strong>')" >> "$out"
      done < "$W/before.tsv"
    }

    stored() {  # $1: release root — what the database holds: AdSense rows, papers with ads.txt text, papers open to search engines
      (cd "$1" && php -r 'require "app/bootstrap.php"; $n = fn (string $sql): int => (int) db()->query($sql)->fetchColumn(); printf("adsense_rows=%d ads_txt_papers=%d indexing_on=%d sites=%d\n", $n("SELECT COUNT(*) FROM settings WHERE skey IN (\x27adsense_client\x27, \x27adsense_enabled\x27)"), $n("SELECT COUNT(*) FROM settings WHERE skey = \x27ads_txt\x27 AND svalue <> \x27\x27"), $n("SELECT COUNT(*) FROM settings WHERE skey = \x27indexing_enabled\x27 AND svalue = \x271\x27"), $n("SELECT COUNT(*) FROM sites"));')
    }

    code() {  # $1: release root — is the AdSense code in this tree, and its schema version
      printf '%s helper=%s head=%s no_ads_pages=%s ads_txt=%s settings=%s test=%s schema=%s\n' "$(basename "$1")" \
        "$(grep -c 'function pp_adsense_head_html' "$1/app/helpers.php")" \
        "$(grep -c 'pp_adsense_head_html(' "$1/app/views/ui.php")" \
        "$(cat "$1/tips.php" "$1/search.php" "$1/subscribe.php" "$1/newsletter.php" | grep -cE "'no_ads' +=> true")" \
        "$(grep -c 'pp_adsense_ads_txt_line' "$1/ads-txt.php")" \
        "$(grep -c 'name="adsense_client"' "$1/admin/settings.php")" \
        "$(test -f "$1/tests/adsense.test.php" && echo yes || echo no)" \
        "$(grep -oE "PP_SCHEMA_VERSION', [0-9]+" "$1/app/bootstrap.php" | grep -oE '[0-9]+$')"
    }

## Step A — Before anything changes (read-only; report before Step B)

A1. **No other brief is mid-run.** If you hold any brief you have not
    finished, STOP and say so. Report how many prairiepost blocks are
    enabled; there were 38 when this was written. The upgrader rolls
    whatever blocks exist.

A2. **No roll is running.** `fuser /run/lock/prairiepost-upgrade.lock`
    must name no process. If one holds it, STOP.

A3. **Releases in service.** For every file in `/etc/nginx/sites-enabled/`:
    `readlink -f` it, strip inline comments, and read its `root`. Report
    each distinct `/var/www/prairiepost-*` root and the blocks that serve
    it. Expect two groups, `-shared` (the papers) and `-civismedia` (the
    hub), on `prairiepost-500b2e0862d1-*`. **`$REL` is the papers'
    release root, and `$HUBREL` the hub's.**

    This roll must only move production **forward**, and only from a
    release at schema 30. For each distinct release commit (the 12
    characters in the directory name), ask GitHub whether the pin
    descends from it:

        curl -fsSL "https://api.github.com/repos/FTFNAnalytics/prairiepost/compare/<those 12 characters>...c449a6fa8a29b94162e97ee259a8f00a1f931726" \
          | php -r '$c = json_decode(stream_get_contents(STDIN), true); echo ($c["status"] ?? "?"), " ahead_by=", ($c["ahead_by"] ?? "?"), " behind_by=", ($c["behind_by"] ?? "?"), "\n";'

    Expect `ahead ahead_by=2 behind_by=0` from `500b2e0862d1`.
    `identical`: production is already on this commit, STOP and say so.
    From any other release, STOP and report what you found: this brief
    was checked against `500b2e0862d1` only. So does anything else
    (`behind`, `diverged`, an error, or a directory name that isn't a
    commit).

A4. **No stopped roll.** In each root from A3: if `.pp-roll-baseline`
    exists and neither `.pp-roll-complete` nor `.pp-roll-held` does, a
    roll stopped there. STOP and report. Finishing that one is a
    decision for the owner.

A5. **The pin, and the upgrader at the pin.** The pin must be an
    ancestor of (or equal to) the release branch's head:

        PIN=c449a6fa8a29b94162e97ee259a8f00a1f931726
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
    `state:   ready (stored version 30, target 30)`. The pin's code is
    built for 30 too, so the roll runs no step. Any other state or
    version: STOP.

A7. **A fresh recovery point.** The upgrader refuses to run without one:

        php -r '$s = json_decode(file_get_contents($argv[1]), true); exit(($s["ok"] ?? false) === true && (time() - (int)($s["finished_epoch"] ?? 0)) < 26*3600 ? 0 : 1);' /var/backups/civis/state.json && echo FRESH || echo STALE

    If STALE, run `PP_BACKUP_DEST=/var/backups/civis bash "$REL/tools/backup.sh"`
    and check again. If the backup fails or is still STALE, STOP. Report
    the set id from `state.json`.

A8. **Baseline.** Record every enabled prairiepost block's first
    `server_name`, the HTTPS front page's status, its `<title>` and the
    sorted list of stylesheets it links:

        snap "$W/before.tsv"

    Expect 38 lines, each `200` with the paper's own masthead in the
    title (a `301` is a redirect alias; there was none on 10 Dec).
    Anything else: STOP. Don't roll onto a box that is already
    unhealthy.

A9. **Google's ad system, before.** Run `ads "$W/ads-before.tsv"` and
    report it in full. On every line expect:

    | Column | Expect |
    | --- | --- |
    | `ads.txt` | `404 text/plain; charset=utf-8`: the application's answer while a paper has no `ads_txt` text |
    | `account=` | `0`: no page names an AdSense account |
    | `script=` | `0`: no page loads Google's ad script |
    | `noindex=` | `0` on the 37 papers, `1` on the hub (`civismedia.ca`) |
    | `privacy=` | `0`: no default privacy page has an advertising paragraph |

    A line that differs predates this roll: report it, change nothing,
    and carry on. D5 compares against this file, whatever it holds.

A10. **What the database holds, before.**

        stored "$REL"

    Expect `adsense_rows=0 ads_txt_papers=0 indexing_on=37 sites=38`.
    A non-zero `adsense_rows` means somebody saved an AdSense setting
    before the code that reads it existed: STOP and report. The other
    three numbers are for D6's comparison; report them as they are.

A11. **The old tree has none of #140.**

        code "$REL"; code "$HUBREL"

    Expect, for both, `helper=0 head=0 no_ads_pages=0 ads_txt=0
    settings=0 test=no schema=30`.

## Step B — The roll

`$PIN` is A5's. `systemd-run` does not keep your working directory, so
the script is named by its full path:

    systemd-run --unit=pp-roll-$(date +%s) --wait --pipe \
      env PP_UPGRADE_SHA=$PIN bash "$W/upgrade-papers.sh"

What you should see, in order:

- Every enabled prairiepost block is mapped (38 when this was written).
  Foreign tenants are skipped.
- The titles and stylesheet sets are captured.
- `extracted tree … it is the pinned commit`.
- The preflight passes: `recovery point: <set id> (fresh, ok)`.
- New directories `/var/www/prairiepost-c449a6fa8a29-shared` and
  `-civismedia` are built.
- No block edit lines.
- The schema step runs nothing, and the closing summary says `the stored
  schema version is unchanged at 30` (or, if the version couldn't be
  read back, `stored schema version not read back after the step; taken
  as unchanged (30) because nothing was pending and the step exited 0`).
  No paper answers 503 at any point.
- nginx is tested and reloaded.
- Every domain is verified against the saved baseline: 200, its own
  title, and the same stylesheet set.
- `Done`, then `Old release directories stay on disk. Rollback for any
  release group:` and the `cp <vhost>.bak.<stamp> <vhost>` lines.
  Because the schema didn't move, `500b2e0862d1` is a real fallback.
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

`$NEW` is the papers' new root, `/var/www/prairiepost-c449a6fa8a29-shared`,
and `$HUBNEW` the hub's (`-civismedia`). Take both from the enabled
blocks after `Done`, as in A3. There is no Step C: nothing needs a cron
line, a package, a file edit or a key.

## Step D — Verification (two-failure hard stop)

D1. **The upgrader finished.** Its log ends with `Done` and the rollback
    lines, and every domain passed its masthead and stylesheet check.
    Report the log path.

D2. **Schema.** `cd "$NEW" && php tools/migrate.php --status` must show
    `state:   ready (stored version 30, target 30)`.

D3. **Everything points at the new release.** Every enabled prairiepost
    block's root names `/var/www/prairiepost-c449a6fa8a29-<label>`. Every
    file in `/etc/cron.d` that names a prairiepost release names the new
    one, and none is left `.paused`.

D4. **Front pages unchanged.** Run `snap "$W/after.tsv"` and `diff` it
    against `before.tsv`. Every domain must show the same status, the
    same title and the same stylesheets.

D5. **Nothing of Google's ad system appeared, and indexing did not
    move.**

        ads "$W/ads-after.tsv"; diff "$W/ads-before.tsv" "$W/ads-after.tsv" && echo SAME

    Expect `SAME`. Any line in the diff is a failure: with no publisher
    ID stored, the new code prints nothing, `/ads.txt` still answers
    404, and no front gains or loses its `noindex`.

D6. **The database holds what it held.** `stored "$NEW"` must print
    A10's line exactly. This roll writes no setting.

D7. **The new code is in place,** in both roots:

        code "$NEW"; code "$HUBNEW"

    Expect, for both, `helper=1 head=1 no_ads_pages=6 ads_txt=1
    settings=1 test=yes schema=30`. (A11 printed zeros and `no` for the
    old tree, so the check tells the two apart.)

D8. **The sign-in page is as it was.** On one paper and on the hub:

        for h in prairiedispatch.ca civismedia.ca; do
          printf '%s %s google=%s\n' "$h" "$(get "$h" -o /tmp/pp-login.html -w '%{http_code}' "https://$h/admin/login.php")" "$(grep -ciE 'adsense|adsbygoogle|googlesyndication' /tmp/pp-login.html)"
        done

    Expect `200 google=0` on both. Don't sign in.

## If something fails

- **The upgrader fails before `Done`:** it puts the failing group back
  on its old release by itself. Report its output and STOP.
- **D fails:** STOP and report. Don't edit a config, a block or a
  setting to make a check pass, and don't copy a `.bak` file back on
  your own judgment. Because the schema didn't move, the owner can
  choose that rollback, but the choice is theirs.

## Out of scope

- Any AdSense step: saving a publisher ID, an `ads_txt` text or the
  switch, for any paper. The owner does those in each paper's Settings.
- Any launch: a vhost, a certificate or a seed for any paper.
- Any edit to `config.php` or `app/config.site.php`, in any release.
- Minting, revoking, re-minting or re-granting ingest keys, and any use
  of a stored token.
- Any backup set, old or new: don't delete or change one.
- System packages.
- Indexing, newsletters, deleting old release directories, and the
  catch-all `default_server`.
- Anything in a foreign tenant's vhost, root or cron.

## Report

1. **Step A:** A1–A11 results, including the releases in service, both
   compare outputs, the upgrader's sha256, `migrate.php --status`
   verbatim, the backup set id, `before.tsv`, `ads-before.tsv` in full,
   A10's line, A11's two lines, and the hour you ran Step B.
2. **Step B:** the exact command and the log path, the directories
   built, every block edit line (or that there were none), the schema
   line, each domain's verification line, and `Done`.
3. **Step D:** a table of item, result and evidence for every D item,
   with D5's `SAME` or its diff, D6's line and D7's two lines in full.
4. **The rolls no brief records,** if you hold their reports: the ones
   that took production from `e73f99ec90c9` to `500b2e0862d1`. Say which
   ran, and from which instructions.
5. **Anything unexpected,** and anything you chose not to do and why.

## What changes for readers (for the owner; nothing here is a check)

- **Readers:** nothing. Until a paper has a publisher ID, every page
  prints the same bytes as on `500b2e0862d1`.
- **The newsroom:** each paper's Settings page gains two fields at the
  foot of "Advertising & analytics": the Google AdSense publisher ID,
  and ads On or Off. The hub's Settings page gains nothing.

## After the roll (for the owner; not for the VPS agent)

Per paper, in this order:

1. **In the AdSense account,** add the paper's address as a site.
2. **In the paper's Settings,** save the publisher ID. From then on
   every public page names the account, which is how Google verifies
   the site, and `/ads.txt` carries Google's line. No ad loads yet.
3. **Once Google approves the site,** set ads to On. Google's auto ads
   then place themselves on fronts, section pages and stories.

Three things to know first:

- **Consent.** There is no consent banner in the papers. Google's own
  consent message is switched on in the AdSense account ("Privacy &
  messaging"), not here. Leave the French papers off until the
  network's consent work resumes: Quebec's Law 25 asks for opt-in.
- **The privacy page.** A paper showing the network's default text says
  that advertising is shown the moment ads are On. A paper that has
  written its own privacy text has to say so itself.
- **Direct-sold ads** and the media desk's placements keep their slots
  and are unaffected. Auto ads appear alongside them.

## How this brief was checked

On 10 Dec 2026.

- **On the production box, read-only:** A3's roots and roll marks,
  A6's `migrate.php --status`, A7's freshness line (`FRESH`), both
  compare calls, D8's command, and `snap`, `ads`, `stored` and `code`
  exactly as printed above.
  - `snap` wrote 38 lines, all `200`.
  - `ads` wrote 37 lines reading `ads.txt 404 text/plain; charset=utf-8`,
    `account=0 script=0 noindex=0`, `privacy=0`, and one, the hub's,
    with `noindex=1`.
  - `stored` printed `adsense_rows=0 ads_txt_papers=0 indexing_on=37
    sites=38`.
  - `code` printed zeros, `test=no` and `schema=30` for both roots.
  - D8's command printed `200 google=0` for both hosts, on the old
    release.
- **Against the pin's tree,** `code` printed `helper=1 head=1
  no_ads_pages=6 ads_txt=1 settings=1 test=yes schema=30`.
- **Both compare calls** answered `ahead ahead_by=2 behind_by=0` from
  `500b2e0862d1`, and `identical behind_by=0` for the pin against the
  branch head before this brief's commit.
- **The upgrader's hash** was computed from the file at the pin and at
  `500b2e0862d1`: the same.
- **The render baseline,** run by CI on #140 against its base, which is
  the commit production serves: `226 pages across 38 sites`,
  `Byte-identical … across every page`, `GATE PASS`.
- **The test suite** passed on #140 and on the merge, on SQLite and on
  PostgreSQL, `tests/adsense.test.php` among it.
- **Not run:** Step B, and so no D item against the new release. The
  upgrader is the file that performed the 7 Dec roll, and this roll
  gives it no schema step and no block to edit.
