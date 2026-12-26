<?php
/** The Prairie Dispatch — public page chrome and shared render helpers. */

/** Per-site chrome options from palette.json ("chrome": {...}). */
function pp_chrome(string $key, $default = null)
{
    return pp_brand_file()['chrome'][$key] ?? $default;
}

/** Desks shown in this site's nav, optionally filtered/ordered by chrome.nav. */
function pp_nav_categories(): array
{
    $cats = categories_all();
    $order = pp_chrome('nav');
    if (!is_array($order) || !$order) {
        return $cats;
    }
    $bySlug = array_column($cats, null, 'slug');
    return array_values(array_filter(array_map(fn ($slug) => $bySlug[$slug] ?? null, $order)));
}

/** Inline style carrying the desk colour for eyebrows, nav and section heads. */
function desk_style(?string $color): string
{
    $color = $color ?: '#17301C';
    return preg_match('/^#[0-9A-Fa-f]{3,8}$/', $color) ? ' style="--desk:' . e($color) . '"' : '';
}

/** Whether a post is a wire link — its headline links to the source outlet. */
function is_link_post(array $post): bool
{
    return ($post['post_type'] ?? '') === 'link' && !empty($post['source_url']);
}

/** Where a post's headline points: the story page, or straight to the outlet. */
function post_href(array $post): string
{
    return is_link_post($post) ? (string) $post['source_url'] : url('story/' . $post['slug']);
}

/** Extra anchor attributes for outbound wire links. */
function post_link_attr(array $post): string
{
    return is_link_post($post) ? ' target="_blank" rel="noopener"' : '';
}

/** The outlet a wire link credits: its saved name, or the link's hostname. */
function post_source_label(array $post): string
{
    if (!empty($post['source_name'])) {
        return (string) $post['source_name'];
    }
    $host = parse_url((string) ($post['source_url'] ?? ''), PHP_URL_HOST) ?: '';
    return preg_replace('/^www\./', '', $host);
}

/**
 * The Torch's card kicker. The three cities are the paper's subject, so a
 * story datelined to one of them leads with the place — "BELCARRA",
 * "PORT MOODY". Everything else carries its desk instead — "COMMUNITY",
 * "BUSINESS". Kicker colour is set by the card variant, never here.
 */
function torch_kicker(array $post): string
{
    if (!empty($post['dateline'])) {
        return e($post['dateline']);
    }
    if (!empty($post['category_name'])) {
        return e(pp_desk_label($post['category_slug'] ?? null, $post['category_name']));
    }
    return '';
}

function eyebrow(array $post): string
{
    if (empty($post['category_name'])) {
        return '';
    }
    $href = url('desk/' . $post['category_slug']);
    // Fill-only desk colours (Weather) set ink type on a colour block instead.
    if (!empty($post['category_color_is_fill'])) {
        return '<a class="eyebrow eyebrow--weather" href="' . e($href) . '">' . e($post['category_name']) . '</a>';
    }
    return '<a class="eyebrow" href="' . e($href) . '"' . desk_style(pp_desk_hex($post['category_slug'] ?? null, $post['category_color'])) . '>'
         . e($post['category_name']) . '</a>';
}

function story_photo(array $post, bool $withCaption = false): string
{
    if (empty($post['image'])) {
        return '';
    }
    $srcset = pp_image_srcset((string) $post['image']);
    $srcsetAttr = $srcset !== '' ? ' srcset="' . e($srcset) . '" sizes="(max-width: 640px) 480px, 960px"' : '';
    $img = '<img src="' . e($post['image']) . '"' . $srcsetAttr . ' alt="' . e(($post['image_alt'] ?? '') ?: ($post['image_caption'] ?: $post['title'])) . '" loading="lazy">';
    if (!$withCaption || ($post['image_caption'] === '' && $post['image_credit'] === '')) {
        return '<a class="photo" href="' . e(post_href($post)) . '"' . post_link_attr($post) . ' tabindex="-1" aria-hidden="true">' . $img . '</a>';
    }
    $cap = '<figcaption>' . e($post['image_caption']);
    if ($post['image_credit'] !== '') {
        $cap .= ' <span class="credit">' . e($post['image_credit']) . '</span>';
    }
    $cap .= '</figcaption>';
    return '<figure class="photo">' . $img . $cap . '</figure>';
}

function story_card(array $post, bool $withPhoto = true): string
{
    $html = '<article class="card">';
    if ($withPhoto) {
        $html .= story_photo($post);
    }
    $html .= eyebrow($post);
    $html .= '<h3><a href="' . e(post_href($post)) . '"' . post_link_attr($post) . '>' . e($post['title']) . '</a></h3>';
    if (!empty($post['lede'])) {
        $html .= '<p>' . e(excerpt($post['lede'], 140)) . '</p>';
    }
    $html .= '<p class="byline">' . dateline($post) . '</p>';
    $html .= '</article>';
    return $html;
}

/**
 * Render the shared AI / automated workflow disclosure line for a story
 * (origin = 'ai' or 'hermes') when the paper's `ai_disclosure` setting is on.
 */
function pp_article_disclosure(array $post): string
{
    ob_start();
    require PP_ROOT . '/app/views/partials/_article-disclosure.php';
    return (string) ob_get_clean();
}

/**
 * One card for the standard template, used by the front page, the section
 * index and the article page's related row.
 *
 * Where there is no photograph the headline runs large on navy in the
 * photograph's place — it replaces the image, so it is not repeated in the
 * body beneath. Anatomy stays kicker → headline → deck → meta either way.
 */
function standard_card(array $p, array $o = []): string
{
    $kicker  = $o['kicker'] ?? ('Opinion' . (!empty($p['category_name']) ? ' · ' . $p['category_name'] : ''));
    $red     = !empty($o['red']);
    $deckLen = (int) ($o['deck'] ?? 0);
    $meta    = $o['meta'] ?? '';
    $class   = trim('sd-card ' . ($o['class'] ?? ''));
    $eager   = !empty($o['eager']);
    $kclass  = 'sd-kicker' . ($red ? ' sd-kicker--red' : '');

    $html  = '<a class="' . e($class) . '" href="' . e(url('story/' . $p['slug'])) . '">';
    if (!empty($p['image'])) {
        $html .= '<span class="ph"><img src="' . e($p['image']) . '" alt=""'
               . ($eager ? '' : ' loading="lazy"') . '></span>';
        $html .= '<span class="body">';
        $html .= '<span class="' . $kclass . '">' . e($kicker) . '</span>';
        $html .= '<h2>' . e($p['title']) . '</h2>';
    } else {
        $html .= '<span class="noph">';
        $html .= '<span class="' . $kclass . ' on-navy">' . e($kicker) . '</span>';
        $html .= '<span class="hl">' . e($p['title']) . '</span>';
        $html .= '</span>';
        $html .= '<span class="body">';
    }
    if ($deckLen > 0 && !empty($p['lede'])) {
        $html .= '<p class="deck">' . e(excerpt($p['lede'], $deckLen)) . '</p>';
    }
    if ($meta !== '') {
        $html .= '<span class="by">' . $meta . '</span>';
    }
    $html .= '</span></a>';
    return $html;
}

/**
 * Page head + masthead + nav.
 * $meta keys: title, description, canonical, og_image, og_image_width,
 *   og_image_height, og_image_alt, og_type, article (published_time,
 *   modified_time, section, author), jsonld (array),
 *   private (bool) — a page that takes credentials (the newsroom sign-in):
 *       always noindex, and never the pasted analytics snippet, so no
 *       third-party script runs beside a password field;
 *   no_ads (bool) — a page with no article content (a form, search
 *       results, a confirmation): Google's ad script is not loaded on it.
 *       Error pages (status 400 and up) are treated the same without it;
 *   styles (list) — extra first-party stylesheets, /assets/css/<name>.css only.
 */
function page_header(array $meta = [], string $activeDesk = ''): void
{
    $siteTitle = setting('site_title', 'The Prairie Dispatch');
    $tagline   = setting('tagline', 'News to the horizon');
    $title = isset($meta['title']) && $meta['title'] !== ''
        ? $meta['title'] . ' — ' . $siteTitle
        : $siteTitle . ' — ' . $tagline;
    $description = $meta['description'] ?? setting('meta_description', '');
    $canonical   = $meta['canonical'] ?? (site_url() . ($_SERVER['REQUEST_URI'] ?? '/'));
    $canonical   = strtok($canonical, '?') ?: $canonical;
    if (!empty($meta['keep_query'])) {
        $canonical = $meta['canonical'] ?? (site_url() . ($_SERVER['REQUEST_URI'] ?? '/'));
    }
    $ogType  = $meta['og_type'] ?? 'website';
    // A caller that names an image (a story's feature photograph) also names
    // its size. Everyone else shares the paper's own card — never the
    // flagship's landscape, which is what site_asset() would fall back to.
    if (isset($meta['og_image']) && $meta['og_image'] !== '') {
        $ogImage = (string) $meta['og_image'];
        $ogW = $meta['og_image_width'] ?? null;
        $ogH = $meta['og_image_height'] ?? null;
    } else {
        $ppShare = pp_default_share_image();
        $ogImage = $ppShare['url'];
        $ogW = $ppShare['width'];
        $ogH = $ppShare['height'];
    }
    $ogTitle = (isset($meta['title']) && $meta['title'] !== '') ? (string) $meta['title'] : $siteTitle;
    $ogAlt = (string) ($meta['og_image_alt'] ?? $ogTitle);
    $private = !empty($meta['private']);
    $styles  = array_values(array_filter((array) ($meta['styles'] ?? []),
        static fn ($css) => is_string($css) && preg_match('#^/assets/css/[a-z0-9-]+\.css$#', $css) === 1));
    ?>
<!DOCTYPE html>
<html lang="<?= e(pp_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<?php if ($private || !pp_indexing_enabled()): ?><meta name="robots" content="noindex, nofollow">
<?php endif; ?><?php if ($description !== ''): ?><meta name="description" content="<?= e($description) ?>">
<?php endif; ?><link rel="canonical" href="<?= e($canonical) ?>">
<?= pp_hreflang_links_html($GLOBALS['pp_current_post'] ?? null) ?><?php pp_emit_icon_tags(); ?>
<link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?>" href="<?= e(site_url()) ?>/feed/">
<?php $ppCssV = static fn (string $rel): string => ($h = @md5_file(PP_ROOT . $rel)) ? $rel . '?v=' . substr($h, 0, 8) : $rel; ?>
<link rel="stylesheet" href="<?= e($ppCssV('/assets/css/prairie.css')) ?>">
<?php
// The paper's stylesheet, by convention rather than by name: a migrated
// paper ships app/views/chrome/<template>-head.php and its css file. The
// hub deliberately has no chrome partial and so links nothing here. One
// legacy rename survives: the echo-v3 template's file is broadsheet.css.
$ppTpl = basename((string) pp_chrome('template'));
$ppCssFile = ['echo-v3' => 'broadsheet'][$ppTpl] ?? $ppTpl;
$ppHasChrome = $ppTpl !== '' && is_file(PP_ROOT . '/app/views/chrome/' . $ppTpl . '-head.php');
if ($ppHasChrome && is_file(PP_ROOT . '/assets/css/' . $ppCssFile . '.css')): ?><link rel="stylesheet" href="<?= e($ppCssV('/assets/css/' . $ppCssFile . '.css')) ?>">
<?php endif; ?><?php if (site_asset('brand.css') !== '/assets/img/brand.css'): ?><link rel="stylesheet" href="<?= e($ppCssV(site_asset('brand.css'))) ?>">
<?php endif; ?><?php foreach ($styles as $css): ?><link rel="stylesheet" href="<?= e($ppCssV($css)) ?>">
<?php endforeach; ?>
<?php pp_emit_social_tags([
    'site_name'    => $siteTitle,
    'title'        => $ogTitle,
    'description'  => $description,
    'type'         => $ogType,
    'url'          => $canonical,
    'image'        => $ogImage,
    'image_width'  => $ogW,
    'image_height' => $ogH,
    'image_alt'    => $ogAlt,
    'locale'       => pp_locale(),
    'article'      => $meta['article'] ?? [],
]); ?>
<?php if (!empty($meta['jsonld'])): ?>
<script type="application/ld+json"><?= pp_json_for_html($meta['jsonld']) ?></script>
<?php endif; ?>
<?php $analytics = $private ? '' : setting('analytics_code'); if ($analytics !== '') { echo $analytics . "\n"; } ?>
<?php $ppTlJsV = substr((string) @md5_file(PP_ROOT . '/assets/js/timeline.js'), 0, 8); ?>
<?= pp_adsense_head_html($private, !empty($meta['no_ads']) || (int) http_response_code() >= 400) ?><script defer src="/assets/js/timeline.js?v=<?= e($ppTlJsV) ?>"></script></head>
<body class="<?= trim((pp_chrome('cards') === 'panel' ? 'cards-panel ' : '') . ($ppHasChrome ? ($ppTpl === 'echo-v3' ? 't-dark' : 't-' . $ppTpl) : '')) ?>">
<a class="pp-meta" href="#content" style="position:absolute;left:-9999px" onfocus="this.style.left='8px';this.style.top='8px'" onblur="this.style.left='-9999px'">Skip to the news</a>

<?php
// Per-paper masthead chrome, by convention: a paper that ships
// app/views/chrome/<template>-head.php uses it, and papers not yet
// migrated keep their inline branch below (phase 2.2, one paper per PR).
$ppChrome = PP_ROOT . '/app/views/chrome/' . basename((string) pp_chrome('template')) . '-head.php';
if (is_file($ppChrome)): require $ppChrome;
elseif (pp_chrome('header') === 'bar'): ?>
<header class="topbar">
  <div class="wrap">
    <a class="tb-logo" href="/" aria-label="<?= e($siteTitle) ?> — front page">
      <img src="<?= e(site_asset('logo-reversed.svg')) ?>" alt="<?= e($siteTitle) ?>">
    </a>
    <nav class="tb-nav" aria-label="Desks">
      <?php foreach (pp_nav_categories() as $cat): ?>
      <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= desk_style(pp_desk_hex($cat['slug'], $cat['color'])) ?><?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e($cat['name']) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if (pp_breaking_live()): ?>
    <a class="tb-breaking" href="<?= e(setting('breaking_url')) ?>"><?= e(setting('breaking_label')) ?></a>
    <?php endif; ?>
    <?= pp_weather_link(e(pp_weather_text()), 'tb-weather') ?>
    <a class="tb-search" href="<?= e(url('search')) ?>" aria-label="Search the archive">Search</a>
  </div>
</header>
<?php else: ?>
<div class="skybar">
  <div class="wrap pp-meta">
    <span><?= e(pp_date('l, F j, Y')) ?></span>
    <?php if (pp_weather_text() !== ''): ?><span><?= pp_weather_link(e(pp_weather_text())) ?></span><?php endif; ?>
  </div>
</div>

<header class="masthead">
  <div class="wrap">
    <a class="logo" href="/" aria-label="<?= e($siteTitle) ?> — front page">
      <img src="<?= e(site_asset('logo-primary.svg')) ?>" alt="<?= e($siteTitle) ?>" width="820" height="138">
    </a>
    <div class="pp-horizon pp-horizon--full" style="margin-top:8px"></div>
    <div class="tagline">
      <span class="pp-meta"><?= e($tagline) ?></span>
      <span class="pp-meta muted"><a href="<?= e(url('tips')) ?>" style="color:inherit;text-decoration:none">Send a tip</a> · <a href="<?= e(url('feed/')) ?>" style="color:inherit;text-decoration:none">RSS</a> · <a href="<?= e(url('search')) ?>" style="color:inherit;text-decoration:none">Search</a></span>
    </div>
  </div>
</header>

<nav class="desknav" aria-label="Desks">
  <div class="wrap">
    <?php foreach (pp_nav_categories() as $cat): ?>
    <a href="<?= e(url('desk/' . $cat['slug'])) ?>"<?= desk_style(pp_desk_hex($cat['slug'], $cat['color'])) ?><?= !empty($cat['color_is_fill']) ? ' class="is-weather"' : '' ?><?= $activeDesk === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e($cat['name']) ?></a>
    <?php endforeach; ?>
  </div>
</nav>

<?php endif; ?>

<main id="content">
<?php
}

function pp_story_share_links(string $shareUrl, string $shareText): void
{
    ?>
  <div class="sharerow">
    <span class="k"><?= pp_t('Share the story') ?></span>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= e(urlencode($shareUrl)) ?>" target="_blank" rel="noopener">Facebook</a>
    <a href="https://twitter.com/intent/tweet?url=<?= e(urlencode($shareUrl)) ?>&amp;text=<?= e(urlencode($shareText)) ?>" target="_blank" rel="noopener">X</a>
    <a href="https://bsky.app/intent/compose?text=<?= e(urlencode($shareText . ' ' . $shareUrl)) ?>" target="_blank" rel="noopener">Bluesky</a>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e(urlencode($shareUrl)) ?>" target="_blank" rel="noopener">LinkedIn</a>
    <a href="mailto:?subject=<?= e(rawurlencode($shareText)) ?>&amp;body=<?= e(rawurlencode($shareUrl)) ?>"><?= pp_t('Email') ?></a>
    <button type="button" id="copylink" data-url="<?= e($shareUrl) ?>" data-done="<?= e(pp_t('Copied')) ?>"><?= pp_t('Copy the link') ?></button>
  </div>
  <script>
  (function () {
    var btn = document.getElementById('copylink');
    if (!btn) return;
    var label = btn.textContent;
    btn.addEventListener('click', function () {
      var done = function () { btn.textContent = btn.dataset.done; setTimeout(function () { btn.textContent = label; }, 2000); };
      if (navigator.clipboard) { navigator.clipboard.writeText(btn.dataset.url).then(done, function () { window.prompt(label, btn.dataset.url); }); }
      else { window.prompt(label, btn.dataset.url); }
    });
  })();
  </script>
    <?php
}

function page_footer(): void
{
    $siteTitle = setting('site_title', 'The Prairie Dispatch');
    ?>
<?php if (!empty($GLOBALS['pp_front_page']) && pp_config('hub_slug', '') !== ''): ?>
<nav class="wrap" aria-label="<?= e(pp_t('Advertising')) ?>" style="padding-block:1.25rem;text-align:center">
  <a style="color:inherit;text-decoration:underline" href="https://civismedia.ca/?advertise=<?= rawurlencode(pp_current_site_slug()) ?>#contact"><?= pp_t('Advertise with us') ?></a>
</nav>
<?php endif; ?>
</main>
<?php if ($ppAdsShown = pp_ads_shown()): ?>
<?php /* Impression beacon: pages may be served from the nginx microcache
         where PHP never runs, so the page itself reports which ads it
         carried. The /ad endpoint is never cached; every view counts. */ ?>
<img src="<?= e(url('ad')) ?>?imp=<?= implode('-', $ppAdsShown) ?>" alt="" width="1" height="1" style="position:absolute;left:-9999px" aria-hidden="true">
<?php endif; ?>
<?php if (!empty($GLOBALS['ppViewPostId'])): ?>
<img src="<?= e(url('ad')) ?>?v=<?= (int) $GLOBALS['ppViewPostId'] ?>" alt="" width="1" height="1" style="position:absolute;left:-9999px" aria-hidden="true">
<?php endif; ?>

<?php
// Per-paper footer chrome, same convention as the masthead. A partial
// closes the document itself; unmigrated papers follow below.
$ppChrome = PP_ROOT . '/app/views/chrome/' . basename((string) pp_chrome('template')) . '-foot.php';
if (is_file($ppChrome)) { require $ppChrome; return; } ?>










<footer class="sitefoot">
  <div class="pp-horizon pp-horizon--full"></div>
  <div class="inner">
    <div class="wrap">
      <div class="cols">
        <div class="brandcol">
          <img src="<?= e(site_asset('logo-reversed.svg')) ?>" alt="<?= e($siteTitle) ?>" width="280" height="47">
          <p><?= e(setting('footer_line', 'A regional daily for people who live between the towns: farm and market news alongside council, courts, weather and community.')) ?></p>
        </div>
        <div>
          <p class="k">Desks</p>
          <ul>
            <?php foreach (pp_nav_categories() as $cat): ?>
            <li><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e($cat['name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <p class="k">The paper</p>
          <ul>
            <li><a href="<?= e(url('search')) ?>">Search the archive</a></li>
            <li><a href="<?= e(url('feed/')) ?>">RSS feed</a></li>
            <li><a href="<?= e(url('newsletter/')) ?>">The 6 a.m. newsletter</a></li>
            <li><a href="<?= e(url('corrections')) ?>">The corrections file</a></li>
            <li><a href="<?= e(url('tips')) ?>">Send a tip</a></li>
            <li><a href="/admin/">Newsroom sign-in</a></li>
          </ul>
        </div>
      </div>
      <div class="legal">
        <span>© <?= e(date('Y')) ?> <?= e($siteTitle) ?> · <?= e(setting('tagline', 'News to the horizon')) ?></span>
        <span>Archivo · Newsreader · IBM Plex Mono</span>
      </div>
    </div>
  </div>
</footer>
</body>
</html>
<?php
}

/** The 6 a.m. signup block, used on the rail and the subscribe page. */
function signup_block(): string
{
    $heading = setting('newsletter_heading', 'The 6 a.m.');
    $copy    = setting('newsletter_copy', 'One email before the day starts: council, markets, weather, and what happened overnight.');
    $ok = isset($_GET['subscribed']);
    $html  = '<div class="signup">';
    $html .= '<p class="k">' . e($heading) . '</p>';
    if ($ok) {
        // Words through pp_t(), in the paper's language.
        $html .= isset($_GET['confirm'])
            ? '<p>' . pp_t('Nearly there — we\'ve emailed you a confirmation link. One click and the next edition lands at 6 a.m.') . '</p>'
            : '<p>' . pp_t('You\'re on the list. The next edition lands at 6 a.m.') . '</p>';
    } else {
        $html .= '<p>' . e($copy) . '</p>';
        $html .= '<form method="post" action="' . e(url('subscribe')) . '">';
        $html .= '<input type="email" name="email" required placeholder="' . pp_t('you@example.com') . '" aria-label="' . pp_t('Email address') . '">';
        $html .= '<input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">';
        $html .= '<button class="btn" type="submit">' . pp_t('Subscribe') . '</button>';
        $html .= '</form>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * An ad slot renders only when there is something to show; always labelled.
 * The ad manager (Ads in the newsroom) takes precedence; the raw-code
 * settings remain as a fallback for pasted network tags.
 */
function ad_slot(string $key): string
{
    $ad = ad_for_placement($key);
    if ($ad) {
        return '<div class="adslot adslot--' . e($key) . '"><p class="k">Advertisement</p>' . render_ad($ad) . '</div>';
    }
    $code = setting('ad_' . $key);
    if (trim($code) === '') {
        return '';
    }
    return '<div class="adslot"><p class="k">Advertisement</p>' . $code . '</div>';
}

/** Render one ad's creative. House ads are built from the brand system. */
function render_ad(array $ad): string
{
    $click = url('ad') . '?id=' . (int) $ad['id'];
    switch ($ad['kind']) {
        case 'image':
            $img = '<img src="' . e($ad['image']) . '" alt="' . e($ad['name']) . '" loading="lazy">';
            return $ad['link_url'] !== ''
                ? '<a class="ad-image" href="' . e($click) . '" rel="nofollow sponsored">' . $img . '</a>'
                : '<span class="ad-image">' . $img . '</span>';
        case 'html':
            return (string) $ad['html'];
        default: // house — Shelterbelt bed, mono kicker, condensed heading, sky button
            $html  = '<div class="housead">';
            if ($ad['kicker'] !== '') {
                $html .= '<p class="k2">' . e($ad['kicker']) . '</p>';
            }
            $html .= '<p class="h">' . e($ad['heading'] ?: $ad['name']) . '</p>';
            if ($ad['body_text'] !== '') {
                $html .= '<p class="b">' . e($ad['body_text']) . '</p>';
            }
            if ($ad['link_url'] !== '') {
                $html .= '<a class="btn" href="' . e($click) . '" rel="nofollow sponsored">' . e($ad['button_label'] ?: 'Find out more') . '</a>';
            }
            $html .= '</div>';
            return $html;
    }
}
