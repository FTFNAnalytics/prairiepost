# Taking leschutes.com live — deployment runbook (BRANDED; launch waits on the domain and the roll)

Les Chutes (slug `chutes`, template `chutes`) covers eastern Quebec: the
capital and the National Assembly, Lévis and the South Shore, the
Bas-Saint-Laurent, Gaspésie and the Côte-Nord. It publishes in French.
Named for Montmorency Falls, 83 m high. Plural on purpose: "La Chute"
sounds like Lachute.

It was built 28 Nov 2026 as a foundation on Toronto Telegraph's design,
and the owner's brand package was applied the same day. On 30 Nov the
owner chose its waterfalls, its domain and its newsletter, and its
six-story inaugural edition was written. **Do not launch it until steps
1 and 2 hold.** Before any launch order:

1. **The domain is registered (the owner's step).** The owner is buying
   `leschutes.com` (30 Nov), the exact masthead and the address the
   package's brand guide prints. It was unregistered on 28 Nov 2026
   (RDAP). The foundation's placeholder, chutesquebec.ca, is dropped.
   The owner points the apex and `www` at the VPS with A records only: the
   network publishes no AAAA record until PLAN.md 9.2's audit of both
   address families. A launch brief checks DNS from the box first, and
   stops if `leschutes.com` and `www.leschutes.com` don't both resolve to it.
2. **The live release carries this paper.** The VPS does not pull: this
   paper's templates, stylesheet, marks and launch pack reach production
   only through a roll of the release branch (`tools/vps/upgrade-papers.sh`),
   and the launch is launch-only from the release that serves. So the
   release the enabled nginx blocks point at (`$REL`) must hold the merge
   that brought this paper to launch form. The launch brief checks it in
   `$REL` itself, not in this file: `app/views/front-chutes.php` exists, and
   `assets/sites/chutes/launch.php` returns six stories.
3. **Done 28 Nov: the owner's brand package is applied.** What it
   changed is in `docs/brand-packages.md` (Les Chutes):
   - the README's five colours in the role block of
     `assets/css/chutes.css` and in `palette.json` (`palette`, `desks`,
     `admin`), and its type as two font roles: Newsreader for titles and
     the wordmark, Inter for body and interface;
   - the lockup in `app/views/chrome/chutes-head.php` and `-foot.php`
     (the wordmark is live text), and a breaking strip in the package's
     gold;
   - a third wire region, Est-du-Québec, of three Radio-Canada feeds.
4. **Done 30 Nov: the owner chose waterfalls 01, 04 and 05** ("all look
   great").
   - 01, the "logo principal" waterfall, stays the masthead's mark
     (`mark.svg`, `mark-reversed.svg`).
   - 05, the gold falls, is `falls-gold.svg` on the dark grounds: the
     footer lockup and the no-art lead panel. On Bleu profond it is
     `favicon.svg`, and the icons are redrawn from it
     (`php tools/render-icons.php chutes`). It replaces the app icon's
     falls (07).
   - 04 is the share card's art (`og-default.png`), over "Les Chutes"
     and the tagline.
5. **Done 30 Nov: the inaugural edition is written,** six French launch
   notes in `launch.php`, one per desk. The editorial board's opening
   piece, "Un journal pour l’est du Québec", is on Idées and leads the
   front; each other desk has a method note. They are signed "Le comité
   de rédaction" and "La rédaction", the desk's bylines, never a person.
   All are about the paper itself and true by construction, with no
   events, figures or human bylines (CLAUDE.md, debt item 1). They link
   only to `/tips` and `/corrections` on the paper itself. Each note is
   dated when the seeder runs.
6. **Done 30 Nov: the owner's answers.**
   - The footprint is eastern Quebec in general. The tagline is
     "L’actualité de l’est du Québec", the desks' descriptions say so,
     and the footer line is "Le journal de l’est du Québec, de la falaise
     au fleuve."
   - The newsletter is "Le Courant de fond", French for the owner's "The
     Undercurrent".
   - The type stays as built.
   - **The pages every paper shares speak French (30 Nov).** The
     corrections file, search, the newsletter archive and its signup, and
     the shared byline (`dateline()`, `time_label()`) print in the
     paper's language through `pp_t()` and the French date helpers.
     Before this, the footer's Corrections, Chercher and Infolettre links
     led to English pages, as they still do on Le Bleuet Blanc until the
     roll. `tests/french-pages.test.php` holds it.

Once steps 1 and 2 hold, the launch is the standard config-edit-free
flow, run by the VPS agent from a launch brief:
- DNS, checked from the box;
- `make-vhost.sh` with the bare php-fpm socket path, both address
  families, no `default_server`;
- certbot for both hostnames, with `listen 443 ssl` surviving on both
  families;
- `PP_SITE=chutes php tools/seed-launch.php`;
- verify the served bytes, pinning every request to the box with
  `curl --resolve`, the front's canonical naming `https://leschutes.com`
  among them (lesson 10b).

## Pre-seed expectation table

| Value | Where it comes from | Pre-seed state |
| --- | --- | --- |
| Body class `t-chutes`, `/assets/css/chutes.css`, waterfall 01 (`mark.svg`) in the masthead and the gold falls (`falls-gold.svg`) in the footer | Release tree | Present before the seed |
| The wordmark "Les Chutes" as text (`<span class="wm">`), set in Newsreader | Release tree (the chrome partials) | Present, mixed case as served and as painted |
| French chrome: "Accueil", "Chercher", "S’abonner", dates such as "lundi 30 novembre 2026" | `chrome.lang: fr` + `app/lang/fr.php` | Present before the seed |
| French on the shared pages: `/corrections` titled "Les corrections", `/search` headed "Chercher", `/newsletter/` kicked "Infolettre" | Release tree (`pp_t()` on the shared pages) | Present before the seed |
| Title "Les Chutes", tagline "L’actualité de l’est du Québec", footer line "Le journal de l’est du Québec, de la falaise au fleuve." | This pack's `settings` | Absent until the seed: the tagline reads the network default before it, and the footer line falls back to it |
| The newsletter box and footer link, "Le Courant de fond" | This pack's `settings` (`newsletter_heading`), with the same words as the templates' fallback | Present before and after the seed, the same words either way |
| The breaking strip (`.ch-brk`), labelled "Dernière heure" in the served HTML and painted in capitals | Settings `breaking_label`, `breaking_url` and `breaking_until`, read only through `pp_breaking_live()` | Absent before and after the seed: no banner is set at launch |
| Nav: Actualités, Politique, Économie, Culture, Sports, Idées | Shared `categories`, `chrome.nav` and `desk_labels` | Every desk already exists network-wide. Read the real list with `categories_all()` from `$REL`, and assert no absences |
| Weather (Québec, ECCC `qc-133`) | `palette.json` + the hub's weather job | Shows once the job has a reading (within half an hour), never before |
| Stories: six French launch notes, the editorial "Un journal pour l’est du Québec" leading the front in the no-art lead panel, beside the gold falls | This pack's `stories` | Absent until the seed. After it, every desk page has one story and the front has no empty state |
| `noindex` on every page | `indexing_enabled`, default off | Present before and after the seed. Opening the paper is a newsroom decision, made with the Search engines button in Settings |
