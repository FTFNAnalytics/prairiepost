# Taking lememphre.ca live — deployment runbook (BRANDED; launch waits on the domain and the roll)

Le Memphré (slug `memphre`, template `memphre`) covers Sherbrooke and the
Eastern Townships (Estrie), Magog and Lake Memphrémagog among them, as
the owner's brand guidelines state it. It publishes in French. Named for
Memphré, the lake's legendary serpent.

It was built 28 Nov 2026 as a foundation on Toronto Telegraph's design,
and the owner's brand guidelines were applied the same day. On 30 Nov
the owner settled its language, its domain and its serpent, and its
six-story inaugural edition was written. **Do not launch it until steps
1 and 2 hold.** Before any launch order:

1. **The domain is registered (the owner's step).** The owner is buying
   `lememphre.ca` (30 Nov), the address the guidelines and the draft site
   use. It was unregistered on 28 Nov 2026 (RDAP), and so were memphre.ca,
   the foundation's placeholder, now dropped, and lememphre.com.
   The owner points the apex and `www` at the VPS with A records only: the
   network publishes no AAAA record until PLAN.md 9.2's audit of both
   address families. A launch brief checks DNS from the box first, and
   stops if `lememphre.ca` and `www.lememphre.ca` don't both resolve to it.
2. **The live release carries this paper.** The VPS does not pull: this
   paper's templates, stylesheet, marks and launch pack reach production
   only through a roll of the release branch (`tools/vps/upgrade-papers.sh`),
   and the launch is launch-only from the release that serves. So the
   release the enabled nginx blocks point at (`$REL`) must hold the merge
   that brought this paper to launch form. The launch brief checks it in
   `$REL` itself, not in this file: `app/views/front-memphre.php` exists, and
   `assets/sites/memphre/launch.php` returns six stories.
3. **Done 28 Nov: the owner's brand guidelines are applied.** What they
   changed is in `docs/brand-packages.md` (Le Memphré):
   - the four colours in the role block of `assets/css/memphre.css` and
     in `palette.json` (`palette`, `desks`, `admin`, and `theme`, Dark
     Blue), with Teal deepened to AA wherever it sets text; the type as
     two font roles, Playfair Display (declared in the sheet itself) and
     Source Sans 3;
   - the serpent traced from the logo into `mark.svg` (the guidelines'
     blue-to-teal gradient), `mark-reversed.svg` and `favicon.svg` (on
     Dark Blue), and the logo's three-line wave into `waves.svg`; the
     icons redrawn with `php tools/render-icons.php memphre`; a new
     `og-default.png` in the network's card layout;
   - the lockup in `app/views/chrome/memphre-head.php` and `-foot.php`
     (the wordmark is live text), and a breaking strip in Teal;
   - the package's lines in French in this paper's `launch.php`, its
     footprint, a Sherbrooke wire region (the Sherbrooke Record, 10 items
     on 28 Nov), and the weather in Sherbrooke (ECCC `qc-136`).
4. **Done 30 Nov: the owner's answers.**
   - The paper is built as it stands, and the serpent stays.
   - French first: the paper launches in French. A bilingual edition is
     for later, and its design is not started.
   - L’Estrien, named but not built, is on hold.
   - The newsletter keeps its name, "L’infolettre du Memphré", and the
     type stays as built.
5. **Done 30 Nov: the inaugural edition is written,** six French launch
   notes in `launch.php`, one per desk. The editorial board's opening
   piece, "Un journal pour Sherbrooke et les Cantons-de-l’Est", is on
   Idées and leads the front; each other desk has a method note. They are
   signed "Le comité de rédaction" and "La rédaction", the desk's
   bylines, never a person. All are about the paper itself and true by
   construction, with no events, figures or human bylines (CLAUDE.md,
   debt item 1). They link only to `/tips` and `/corrections` on the
   paper itself. Each note is dated when the seeder runs.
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
- `PP_SITE=memphre php tools/seed-launch.php`;
- verify the served bytes, pinning every request to the box with
  `curl --resolve`, the front's canonical naming `https://lememphre.ca`
  among them (lesson 10b).

## Pre-seed expectation table

| Value | Where it comes from | Pre-seed state |
| --- | --- | --- |
| Body class `t-memphre`, `/assets/css/memphre.css`, the serpent (`mark.svg`) and the wave (`waves.svg`) | Release tree | Present before the seed |
| The wordmark "Le Memphré" as text (`<span class="wm">`), set in Playfair Display | Release tree (the chrome partials) | Present, mixed case as served and as painted |
| French chrome: "Accueil", "Chercher", "S’abonner", dates such as "lundi 30 novembre 2026" | `chrome.lang: fr` + `app/lang/fr.php` | Present before the seed |
| French on the shared pages: `/corrections` titled "Les corrections", `/search` headed "Chercher", `/newsletter/` kicked "Infolettre" | Release tree (`pp_t()` on the shared pages) | Present before the seed |
| Title "Le Memphré", tagline "L’actualité de Sherbrooke et des Cantons-de-l’Est" | This pack's `settings` | Absent until the seed: the tagline reads the network default before it |
| The newsletter box and footer link, "L’infolettre du Memphré" | This pack's `settings` (`newsletter_heading`), with the same words as the templates' fallback | Present before and after the seed, the same words either way |
| The breaking strip (`.me-brk`), labelled "Dernière heure" in the served HTML and painted in capitals | Settings `breaking_label`, `breaking_url` and `breaking_until`, read only through `pp_breaking_live()` | Absent before and after the seed: no banner is set at launch |
| Nav: Actualités, Économie, Environnement, Culture, Sports, Idées | Shared `categories`, `chrome.nav` and `desk_labels` | Every desk already exists network-wide. Read the real list with `categories_all()` from `$REL`, and assert no absences |
| Weather (Sherbrooke, ECCC `qc-136`) | `palette.json` + the hub's weather job | Shows once the job has a reading (within half an hour), never before |
| Stories: six French launch notes, the editorial "Un journal pour Sherbrooke et les Cantons-de-l’Est" leading the front in the no-art lead panel | This pack's `stories` | Absent until the seed. After it, every desk page has one story and the front has no empty state |
| `noindex` on every page | `indexing_enabled`, default off | Present before and after the seed. Opening the paper is a newsroom decision, made with the Search engines button in Settings |
