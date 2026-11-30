# Taking citadelcourier.ca live — deployment runbook (BRANDED; launch waits on the domain and the roll)

Citadel Courier (slug `citadel-courier`, template `citadel`) covers
Halifax and Nova Scotia. Named for the Halifax Citadel, the star-shaped fort on the hill above the harbour.

It was built 28 Nov 2026 as a foundation on Toronto Telegraph's design,
and the owner's brand package was applied the same day. On 30 Nov the
owner chose its marks and answered the open questions, and its six-story
inaugural edition was written. **Do not launch it until steps 1 and 2
hold.** Before any launch order:

1. **The domain is registered (the owner's step).** `citadelcourier.ca`
   was unregistered on 28 Nov 2026 (RDAP), and so was citadelcourier.com.
   The owner points the apex and `www` at the VPS with A records only: the
   network publishes no AAAA record until PLAN.md 9.2's audit of both
   address families. A launch brief checks DNS from the box first, and
   stops if `citadelcourier.ca` and `www.citadelcourier.ca` don't both resolve to it.
2. **The live release carries this paper.** The VPS does not pull: this
   paper's templates, stylesheet, marks and launch pack reach production
   only through a roll of the release branch (`tools/vps/upgrade-papers.sh`),
   and the launch is launch-only from the release that serves. So the
   release the enabled nginx blocks point at (`$REL`) must hold the merge
   that brought this paper to launch form. The launch brief checks it in
   `$REL` itself, not in this file: `app/views/front-citadel.php` exists, and
   `assets/sites/citadel-courier/launch.php` returns six stories.
3. **Done 28 Nov: the owner's brand package is applied.** What it
   changed is in `docs/brand-packages.md` (Citadel Courier):
   - the README's six colours in the role block of
     `assets/css/citadel.css` and in `palette.json` (`palette`, `desks`,
     `admin`), and its type as two font roles: Newsreader for titles and
     the wordmark, Inter for body and interface;
   - the lockup in `app/views/chrome/citadel-head.php` and `-foot.php`
     (the wordmark is live text), and a breaking strip in the guide's
     Courier Red;
   - the tagline "Halifax • Nova Scotia" and the footer line "News that
     matters, from where you live.", both from the package's homepage
     mock-up, in this paper's `launch.php`.
4. **Done 30 Nov: the owner chose marks 04 and 05** ("Both look great").
   - Mark 04, the keep and its tower, is the main mark: `mark.svg` and
     `mark-reversed.svg`, rebuilt as geometry over the package's drawing.
     It is the masthead's mark, the newsroom's, and the icons':
     `favicon.svg` is the reversed keep on Deep Navy, and the set is
     redrawn with `php tools/render-icons.php citadel-courier`. It
     replaces the primary logo's fort and the app icon's lighthouse.
   - Mark 05, the skyline under its star, is the wide mark: `skyline.svg` and
     `skyline-reversed.svg`, in the footer lockup and the no-art lead
     panel, and over the wordmark on the share card (`og-default.png`).
5. **Done 30 Nov: the inaugural edition is written,** six launch notes in
   `launch.php`, one per desk. The editorial board's opening piece, "A
   newspaper for Halifax and Nova Scotia", is on Opinion and leads the
   front; each other desk has a method note. All are about the paper
   itself and true by construction, with no events, figures or human
   bylines (CLAUDE.md, debt item 1). They link only to `/tips` and
   `/corrections` on the paper itself. Each note is dated when the seeder
   runs, so the edition carries the launch date.
6. **Done 30 Nov: the owner's answers.**
   - The Courier reports on Halifax and Nova Scotia. Overlapping The
     Easterly, which covers all four Atlantic provinces, is fine, and the
     Business, Politics and Sports desks say "Halifax and Nova Scotia".
   - The newsletter needs no name of its own: it is "Sign up for our
     newsletter".
   - The type stays as built.

Once steps 1 and 2 hold, the launch is the standard config-edit-free
flow, run by the VPS agent from a launch brief:
- DNS, checked from the box;
- `make-vhost.sh` with the bare php-fpm socket path, both address
  families, no `default_server`;
- certbot for both hostnames, with `listen 443 ssl` surviving on both
  families;
- `PP_SITE=citadel-courier php tools/seed-launch.php`;
- verify the served bytes, pinning every request to the box with
  `curl --resolve`, the front's canonical naming `https://citadelcourier.ca`
  among them (lesson 10b).

## Pre-seed expectation table

| Value | Where it comes from | Pre-seed state |
| --- | --- | --- |
| Body class `t-citadel`, `/assets/css/citadel.css`, mark 04 (`mark.svg`) in the masthead and mark 05 (`skyline-reversed.svg`) in the footer | Release tree | Present before the seed |
| The wordmark "Citadel Courier" as text (`<span class="wm">`), set in Newsreader | Release tree (the chrome partials) | Present, mixed case as served and as painted |
| Title "Citadel Courier", tagline "Halifax • Nova Scotia", footer line "News that matters, from where you live." | This pack's `settings` | Absent until the seed: the tagline reads the network default before it, and the footer line falls back to it. The served bytes are mixed case; CSS paints the masthead's copy in capitals (lesson 10) |
| The newsletter box and footer link, "Sign up for our newsletter" | This pack's `settings` (`newsletter_heading`), with the same words as the templates' fallback | Present before and after the seed, the same words either way |
| The breaking strip (`.cc-brk`), labelled "Breaking" in the served HTML and painted in capitals | Settings `breaking_label`, `breaking_url` and `breaking_until`, read only through `pp_breaking_live()` | Absent before and after the seed: no banner is set at launch |
| Nav: Halifax, City Hall, Province, Business, Sports, Opinion | Shared `categories`, `chrome.nav` and `desk_labels` | Every desk already exists network-wide. Read the real list with `categories_all()` from `$REL`, and assert no absences |
| Weather (Halifax, ECCC `ns-19`) | `palette.json` + the hub's weather job | Shows once the job has a reading (within half an hour), never before |
| Stories: six launch notes, the editorial "A newspaper for Halifax and Nova Scotia" leading the front in the no-art lead panel, under mark 05 | This pack's `stories` | Absent until the seed. After it, every desk page has one story and the front has no empty state |
| `noindex` on every page | `indexing_enabled`, default off | Present before and after the seed. Opening the paper is a newsroom decision, made with the Search engines button in Settings |
