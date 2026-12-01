# Taking terminalcitytimes.ca live — deployment runbook (TELEGRAPH DESIGN; launch waits on the domain and the roll)

Terminal City Times (slug `terminal-city-times`, template `terminalcity`)
covers Vancouver. "Terminal City" is Vancouver's railway-era nickname:
the end of steel, where the line meets the Pacific. It is the city's
broadsheet of record; The Burrard Brief is its quick-read sibling.

It was built 22 Sep 2026 as a foundation in its own heritage-broadsheet
design, and waited for a brand package that never came. On 1 Dec 2026
the owner moved it to Toronto Telegraph's design ("Move it to the
Toronto Telegraph design style"), in its own identity, and its six-story
inaugural edition was written. **Do not launch it until steps 1 and 2
hold.** Before any launch order:

1. **The domain points at the VPS (the owner's step).**
   `terminalcitytimes.ca` was registered on 22 Sep 2026. On 1 Dec it was
   still parked at Hostinger: the apex's A record was `2.57.91.91`, and
   `www` a CNAME to the apex. The owner points the apex at the VPS with
   an A record. `www` may stay a CNAME to the apex or take its own A
   record; either way both names must resolve to the VPS. No AAAA
   record: the network publishes none until PLAN.md 9.2's audit of both
   address families. A launch brief checks DNS from the box first, and
   stops if `terminalcitytimes.ca` and `www.terminalcitytimes.ca` don't
   both resolve to it.
2. **The live release carries this paper's Telegraph build.** Unlike the
   other new papers, Terminal City's code has been in every release since
   September, so the old heritage foundation, with no stories and an
   empty front page, is what an older release would launch. The launch
   brief checks `$REL` itself, not this file:
   `app/views/front-terminalcity.php` contains `class="tc-hero`, and
   `assets/sites/terminal-city-times/launch.php` returns six stories.
3. **Done 1 Dec: Toronto Telegraph's design, in Terminal City's own
   identity.** No brand package; the build keeps what the paper already
   had:
   - `assets/css/terminalcity.css` is Telegraph's layout, built from
     Citadel Courier's sheet: links and actions apart from the dark
     grounds, a mark beside a live-text wordmark. Its colours are the
     railway palette, one role each: brick red `#8C2F1B` (links,
     buttons, chips, the masthead rule), ink `#262220` (all type, and
     the dark grounds), cream stock `#F4EFE4` (the page), aged gold
     (accents). Every text pairing passes AA; brick red is never set on
     ink.
   - Type: Newsreader for titles, the wordmark and body text, Archivo for
     the interface. Both are self-hosted in `/assets/css/fonts.css`.
   - The station roundel (`mark.svg`, `mark-reversed.svg`) beside the
     wordmark, "Terminal City" in brick red and "Times" in ink, in
     `app/views/chrome/terminalcity-head.php` and `-foot.php`, with the
     network's breaking strip in brick red.
   - The roundel is still the foundation's placeholder. A brand package
     can replace it later as an ordinary roll; nothing is re-seeded.
   - `palette.json`'s `admin` block dresses the newsroom the same way.
4. **Done 1 Dec: the inaugural edition is written,** six launch notes in
   `launch.php`, one per desk. The editorial board's opening piece, "A
   broadsheet for the end of steel", is on Opinion and leads the front;
   each other desk has a method note. All are about the paper itself and
   true by construction, with no events, figures or human bylines
   (CLAUDE.md, debt item 1). They link only to `/tips` and `/corrections`
   on the paper itself. Each note is dated when the seeder runs.
5. **Done 1 Dec: the pack sets no `contact_email`.** Tips go through
   `/tips`, and the domain has no mail. Its three wire feeds (The Tyee,
   Vancouver Is Awesome, Global BC) answered with RSS that day.

Once steps 1 and 2 hold, the launch is the standard config-edit-free
flow, run by the VPS agent from a launch brief:
- DNS, checked from the box;
- `make-vhost.sh` with the bare php-fpm socket path, both address
  families, no `default_server`;
- certbot for both hostnames, with `listen 443 ssl` surviving on both
  families;
- `PP_SITE=terminal-city-times php tools/seed-launch.php`;
- verify the served bytes, pinning every request to the box with
  `curl --resolve`, the front's canonical naming
  `https://terminalcitytimes.ca` among them (lesson 10b).

## Pre-seed expectation table

| Value | Where it comes from | Pre-seed state |
| --- | --- | --- |
| Body class `t-terminalcity`, `/assets/css/terminalcity.css`, the station roundel (`mark.svg`) | Release tree | Present before the seed |
| The wordmark as text: `<span class="tct">Terminal City</span> Times` inside `.tc-name .wm`, set in Newsreader | Release tree (the chrome partials) | Present, mixed case as served and as painted |
| Title "Terminal City Times", tagline "News from the end of steel", footer line "Vancouver's broadsheet of record, printed where the line ends." | This pack's `settings` | Absent until the seed: the tagline reads the network default before it, and the footer line falls back to it. The served bytes are mixed case; CSS paints the tagline under the wordmark in capitals (lesson 10) |
| The newsletter box and footer link, "The Morning Departure" | This pack's `settings` (`newsletter_heading`), with the same words as the templates' fallback | Present before and after the seed, the same words either way |
| The breaking strip (`.tc-brk`), labelled "Breaking" in the served HTML and painted in capitals | Settings `breaking_label`, `breaking_url` and `breaking_until`, read only through `pp_breaking_live()` | Absent before and after the seed: no banner is set at launch |
| Nav: Local News, City Hall, Business & Markets, Arts, Sports, Opinion. The served HTML says `Business &amp; Markets` | Shared `categories` and `chrome.nav` | All six desks exist network-wide (Portage's seed created `arts` on 29 Sep). Read the real list with `categories_all()` from `$REL`, and assert no absences |
| Weather (Vancouver, ECCC `bc-74`) | `palette.json` + the hub's weather job | Shows once the job has a reading (within half an hour), never before |
| Stories: six launch notes, the editorial "A broadsheet for the end of steel" leading the front in the no-art lead panel, over the roundel | This pack's `stories` | Absent until the seed. After it, every desk page has one story and the front has no empty state |
| `noindex` on every page | `indexing_enabled`, default off | Present before and after the seed. Opening the paper is a newsroom decision, made with the Search engines button in Settings |
