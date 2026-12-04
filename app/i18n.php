<?php
/**
 * Language for the public site.
 *
 * A paper declares its language in palette.json:
 *
 *     "chrome": { "lang": "fr", ... }
 *
 * Anything that does not declare one is English, which is every paper on the
 * network today — so `pp_t()` returning the key's English string unchanged is
 * the default path and existing output does not move.
 *
 * Two things live here:
 *
 *  - pp_t()  — chrome strings. Only the furniture the platform itself writes:
 *              nav labels, buttons, section heads, the words around a byline.
 *              Editorial copy is never translated; it is written in the
 *              paper's language by the newsroom.
 *
 *  - the date helpers — PHP's date() emits English month and day names
 *              regardless of locale, so a French paper needs IntlDateFormatter.
 *              These wrap it and fall back to date() when intl is absent.
 */

/** Read a specific site's palette.json chrome.lang without switching global site context. */
function pp_site_default_lang_for(string $siteSlug): string
{
    static $cache = [];
    if (isset($cache[$siteSlug])) {
        return $cache[$siteSlug];
    }
    $path = PP_ROOT . '/assets/sites/' . basename($siteSlug) . '/palette.json';
    $l = 'en';
    if ($siteSlug !== '' && is_file($path)) {
        $data = json_decode((string) file_get_contents($path), true);
        if (is_array($data)) {
            $l = (string) ($data['chrome']['lang'] ?? 'en');
        }
    }
    return $cache[$siteSlug] = preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $l) ? $l : 'en';
}

/** Read a specific site's allowed language list from palette.json (default first). */
function pp_site_languages_for(string $siteSlug): array
{
    static $cache = [];
    if (isset($cache[$siteSlug])) {
        return $cache[$siteSlug];
    }
    $def = pp_site_default_lang_for($siteSlug);
    $langs = [$def];
    $path = PP_ROOT . '/assets/sites/' . basename($siteSlug) . '/palette.json';
    if ($siteSlug !== '' && is_file($path)) {
        $data = json_decode((string) file_get_contents($path), true);
        $raw = is_array($data) ? ($data['chrome']['languages'] ?? null) : null;
        if (is_array($raw)) {
            foreach ($raw as $code) {
                $code = strtolower(trim((string) $code));
                if (preg_match('/^[a-z]{2}$/', $code) && !in_array($code, $langs, true)) {
                    $langs[] = $code;
                }
            }
        }
    }
    return $cache[$siteSlug] = $langs;
}

/** The current paper's default language tag from palette.json ('en' unless set). */
function pp_default_lang(): string
{
    static $cache = [];
    $slug = function_exists('current_site') ? (string) (current_site()['slug'] ?? '') : '';
    if (isset($cache[$slug])) {
        return $cache[$slug];
    }
    $l = 'en';
    if (function_exists('pp_chrome')) {
        $l = (string) (pp_chrome('lang') ?? 'en');
    } elseif (function_exists('pp_brand_file')) {
        $l = (string) (pp_brand_file()['chrome']['lang'] ?? 'en');
    }
    return $cache[$slug] = preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $l) ? $l : 'en';
}

/** Supported language codes for the current paper (ordered; default first). */
function pp_site_languages(): array
{
    static $cache = [];
    $slug = function_exists('current_site') ? (string) (current_site()['slug'] ?? '') : '';
    if (isset($cache[$slug])) {
        return $cache[$slug];
    }
    $def = pp_default_lang();
    $raw = null;
    if (function_exists('pp_chrome')) {
        $raw = pp_chrome('languages');
    } elseif (function_exists('pp_brand_file')) {
        $raw = pp_brand_file()['chrome']['languages'] ?? null;
    }
    $langs = [$def];
    if (is_array($raw)) {
        foreach ($raw as $code) {
            $code = strtolower(trim((string) $code));
            if (preg_match('/^[a-z]{2}$/', $code) && !in_array($code, $langs, true)) {
                $langs[] = $code;
            }
        }
    }
    return $cache[$slug] = $langs;
}

/** True when the current paper serves more than one language edition. */
function pp_is_multilingual(): bool
{
    return count(pp_site_languages()) > 1;
}

/** The active language tag for this request ('en' unless palette or URL prefix says otherwise). */
function pp_lang(): string
{
    $req = strtolower(trim((string) ($_GET['_lang'] ?? '')));
    if ($req !== '' && in_array($req, pp_site_languages(), true)) {
        return $req;
    }
    return pp_default_lang();
}

/** The ICU locale to format dates and times in. */
function pp_locale(): string
{
    return match (pp_lang()) {
        'fr' => 'fr_CA',
        'pa' => 'pa_IN',
        'zh' => 'zh_Hans_CA',
        'ko' => 'ko_KR',
        default => 'en_CA',
    };
}

/** BCP-47 hreflang tag for a language code. */
function pp_hreflang(string $code): string
{
    return match ($code) {
        'fr' => 'fr-CA',
        'pa' => 'pa',
        'zh' => 'zh-Hans',
        'ko' => 'ko',
        default => 'en-CA',
    };
}

/** Native endonym label for the language switcher. */
function pp_lang_label(string $code): string
{
    return match ($code) {
        'fr' => 'Français',
        'pa' => 'ਪੰਜਾਬੀ',
        'zh' => '中文',
        'ko' => '한국어',
        default => 'English',
    };
}

/** Build a relative URL for a specific language edition on the current paper. */
function pp_lang_url(string $code, string $path = '', ?string $defaultLang = null): string
{
    $clean = ltrim($path, '/');
    $def = $defaultLang ?? pp_default_lang();
    if ($code === $def) {
        return '/' . $clean;
    }
    return $clean === '' ? '/' . $code . '/' : '/' . $code . '/' . $clean;
}

/**
 * Render an accessible language switcher for multilingual papers.
 * Returns '' on single-language sites so their HTML is unchanged.
 */
function pp_lang_switcher_html(?array $post = null): string
{
    if (!pp_is_multilingual()) {
        return '';
    }
    $active = pp_lang();
    $trans = [];
    if ($post && !empty($post['translation_group']) && function_exists('post_translations')) {
        $trans = post_translations((string) $post['translation_group']);
    }
    $parts = [];
    foreach (pp_site_languages() as $code) {
        $hasArticle = isset($trans[$code]);
        $href = $hasArticle
            ? pp_lang_url($code, 'story/' . $trans[$code])
            : pp_lang_url($code, '');
        $label = e(pp_lang_label($code));
        if ($code === $active) {
            $parts[] = '<span class="pp-lang-cur" lang="' . e($code) . '" aria-current="true">' . $label . '</span>';
        } else {
            $titleAttr = ($post && !$hasArticle) ? ' title="' . e(pp_lang_label($code) . ' edition front page') . '"' : '';
            $parts[] = '<a class="pp-lang-link" href="' . e($href) . '" hreflang="' . e(pp_hreflang($code)) . '" lang="' . e($code) . '"' . $titleAttr . '>' . $label . '</a>';
        }
    }
    return '<span class="pp-lang-switch" role="navigation" aria-label="Language">' . implode('<span class="pp-lang-sep" aria-hidden="true">·</span>', $parts) . '</span>';
}

/**
 * Emit <link rel="alternate" hreflang="..."> tags on multilingual papers.
 * On article pages, emit ONLY real published counterparts (including self) —
 * never point an article alternate at a homepage, draft, or 404.
 */
function pp_hreflang_links_html(?array $post = null): string
{
    if (!pp_is_multilingual() || !function_exists('site_url')) {
        return '';
    }
    $allowed = pp_site_languages();
    if ($post !== null) {
        $postLang = (string) ($post['lang'] ?? pp_default_lang());
        $trans = [];
        if (!empty($post['translation_group']) && function_exists('post_translations')) {
            $trans = post_translations((string) $post['translation_group']);
        }
        // Only emit article alternates when at least one real published
        // counterpart exists alongside self.
        $valid = [];
        foreach ($allowed as $code) {
            if ($code === $postLang && !empty($post['slug'])) {
                $valid[$code] = (string) $post['slug'];
            } elseif (isset($trans[$code])) {
                $valid[$code] = $trans[$code];
            }
        }
        if (count($valid) < 2) {
            return '';
        }
        $out = '';
        foreach ($valid as $code => $slug) {
            $rel = pp_lang_url($code, 'story/' . $slug);
            $out .= '<link rel="alternate" hreflang="' . e(pp_hreflang($code)) . '" href="' . e(site_url() . $rel) . '">' . "\n";
        }
        return $out;
    }
    // Edition front page alternates (only emitted on front pages).
    if (empty($GLOBALS['pp_front_page'])) {
        return '';
    }
    $out = '';
    foreach ($allowed as $code) {
        $rel = pp_lang_url($code, '');
        $out .= '<link rel="alternate" hreflang="' . e(pp_hreflang($code)) . '" href="' . e(site_url() . $rel) . '">' . "\n";
    }
    return $out;
}

/**
 * A chrome string in the active edition's language.
 *
 * The key IS the English string, so an untranslated key renders correctly in
 * English rather than as a missing-token placeholder. That also means adding a
 * new string to a template needs no work at all for the English papers.
 */
function pp_t(string $key): string
{
    static $tables = [];
    $lang = pp_lang();
    if (!isset($tables[$lang])) {
        $file = PP_ROOT . '/app/lang/' . $lang . '.php';
        $tables[$lang] = is_file($file) ? require $file : [];
    }
    return $tables[$lang][$key] ?? $key;
}

/**
 * The paper's own clock (PLAN.md 9.8).
 *
 * Stored times are written on the network's clock (config 'timezone', the
 * PHP default), and strtotime() still reads them on it, so storage never
 * changes. Only printing does. Public pages and the newsletter print on
 * the paper's clock, from the "zone" in its palette.json, so a Victoria
 * reader sees Victoria's time. A paper with no zone, or an invalid one,
 * prints on the network's clock.
 *
 * The newsroom keeps the network's clock: admin/_layout.php defines
 * PP_NEWSROOM_CLOCK, because the admin's date and time inputs are read on
 * that clock, and a form that printed one clock and read another would
 * mis-schedule stories.
 */
function pp_paper_zone(): DateTimeZone
{
    static $network = null, $paper = null;
    $network ??= new DateTimeZone(date_default_timezone_get());
    if (defined('PP_NEWSROOM_CLOCK')) {
        return $network;
    }
    if ($paper === null) {
        $zone = function_exists('pp_brand_file') ? (pp_brand_file()['zone'] ?? null) : null;
        $paper = is_string($zone) && $zone !== '' && in_array($zone, DateTimeZone::listIdentifiers(), true)
            ? new DateTimeZone($zone) : $network;
    }
    return $paper;
}

/** date(), on the paper's clock: for printing a time, never for storing one. */
function pp_date(string $format, ?int $ts = null): string
{
    return (new DateTimeImmutable('@' . ($ts ?? time())))->setTimezone(pp_paper_zone())->format($format);
}

/**
 * date() on the paper's own declared zone even inside the newsroom
 * (ignoring PP_NEWSROOM_CLOCK), so newsletter scheduling and manual sends
 * always agree on the paper's local calendar day and hour.
 */
function pp_paper_date(string $format, ?int $ts = null): string
{
    static $zones = [];
    $slug = function_exists('pp_current_site_slug') ? pp_current_site_slug() : '';
    if (!isset($zones[$slug])) {
        $zone = function_exists('pp_brand_file') ? (pp_brand_file()['zone'] ?? null) : null;
        $zones[$slug] = is_string($zone) && $zone !== '' && in_array($zone, DateTimeZone::listIdentifiers(), true)
            ? new DateTimeZone($zone)
            : new DateTimeZone(date_default_timezone_get());
    }
    return (new DateTimeImmutable('@' . ($ts ?? time())))->setTimezone($zones[$slug])->format($format);
}

/**
 * Format a timestamp with an ICU pattern, in the paper's locale and timezone.
 * Falls back to a date() pattern when intl is unavailable, so the site still
 * renders — in English — rather than fataling.
 */
function pp_fmt(int $ts, string $icu, string $fallback): string
{
    if (!class_exists('IntlDateFormatter')) {
        return pp_date($fallback, $ts);
    }
    static $cache = [];
    $zone = pp_paper_zone()->getName();
    $key = pp_locale() . '|' . $zone . '|' . $icu;
    if (!isset($cache[$key])) {
        // A dateline is furniture on every page. If intl is present but
        // refuses the locale or the pattern, fall back to an English date
        // rather than take the whole paper down over a masthead line.
        try {
            $cache[$key] = new IntlDateFormatter(
                pp_locale(),
                IntlDateFormatter::NONE,
                IntlDateFormatter::NONE,
                $zone,
                null,
                $icu
            );
        } catch (Throwable) {
            $cache[$key] = false;
        }
    }
    try {
        $out = $cache[$key] === false ? false : $cache[$key]->format($ts);
    } catch (Throwable) {
        $out = false;
    }
    return $out === false ? pp_date($fallback, $ts) : $out;
}

/** "Sunday, August 23, 2026" / "dimanche 23 août 2026" — a masthead dateline. */
function pp_date_full(?int $ts = null): string
{
    $ts ??= time();
    return pp_lang() === 'fr'
        ? pp_fmt($ts, 'EEEE d MMMM y', 'l, F j, Y')
        : pp_date('l, F j, Y', $ts);
}

/** "August 23, 2026" / "23 août 2026" — a byline date. */
function pp_date_long(?int $ts = null): string
{
    $ts ??= time();
    return pp_lang() === 'fr'
        ? pp_fmt($ts, 'd MMMM y', 'F j, Y')
        : pp_date('F j, Y', $ts);
}

/**
 * "Aug 23, 2026" / "23 août 2026" — a stored time as a date in a list, on
 * the pages every paper shares (the corrections file, the newsletter
 * archive). English is fmt_date()'s default exactly; French writes the
 * month out, as the French papers' own templates do.
 */
function pp_list_date(?string $dt): string
{
    $ts = $dt ? strtotime($dt) : false;
    if (!$ts) {
        return '';
    }
    return pp_lang() === 'fr' ? pp_date_long($ts) : pp_date('M j, Y', $ts);
}

/**
 * "6:15 a.m." / "6 h 15".
 * Quebec sets the hour, a hard space, 'h', a hard space, the minutes; the
 * spaces are non-breaking so a clock never wraps mid-value.
 */
function pp_clock(int $ts): string
{
    if (pp_lang() === 'fr') {
        return str_replace(' ', "\u{202F}", pp_fmt($ts, "H 'h' mm", 'H\\hi'));
    }
    return strtolower(str_replace(['AM', 'PM'], ['a.m.', 'p.m.'], pp_date('g:i A', $ts)));
}

/**
 * French typographic spacing: a narrow no-break space before ; : ! ? and
 * inside guillemets. Applied to chrome strings the platform composes, never
 * to editorial copy — the newsroom types its own punctuation.
 */
function pp_fr_spacing(string $s): string
{
    if (pp_lang() !== 'fr') {
        return $s;
    }
    $s = preg_replace('/\s*([;:!?])/u', "\u{202F}$1", $s);
    $s = preg_replace('/«\s*/u', "«\u{202F}", $s);
    return preg_replace('/\s*»/u', "\u{202F}»", $s);
}
