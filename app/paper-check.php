<?php
/** Public reader checks. No credentials, page bodies or remote markup enter the snapshot.
 *  The callable boundary also lets tests replay a capture without network access. */
function pp_check_local_url(string $host, string $url): ?string
{
    $url = trim($url);
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        $url = 'https://' . $host . $url;
    }
    if (strlen($url) > 1500 || preg_match('/[\x00-\x20\\\\]/', $url)
        || !str_starts_with($url, "https://$host/") || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    return $url;
}

function pp_check_dom(string $body, bool $xml = false): ?DOMXPath
{
    if (trim($body) === '' || preg_match('/<!ENTITY\b/i', $body)) {
        return null;
    }
    $doc = new DOMDocument();
    $flags = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING;
    $ok = $xml ? $doc->loadXML($body, $flags) : $doc->loadHTML('<?xml encoding="utf-8"?>' . $body, $flags);
    return $ok ? new DOMXPath($doc) : null;
}

/** Accept only dated items. A channel build timestamp is not a publication. */
function pp_check_feed(string $body, int $now): array
{
    $feed = pp_check_dom($body, true);
    $dates = [];
    if ($feed) {
        foreach ($feed->query('/rss/channel/item/pubDate') as $node) {
            $date = trim($node->textContent);
            $ts = preg_match('/\b\d{4}\b/', $date) ? strtotime($date) : false;
            if ($ts && $ts <= $now) {
                $dates[] = $ts;
            }
        }
    }
    return ['latest' => $dates ? max($dates) : null, 'recent' => $dates
        ? count(array_filter($dates, static fn ($d) => $d > $now - 86400)) : null,
        'sample' => count($dates)];
}

function pp_check_page(string $body, string $url, bool $article): ?array
{
    $doc = pp_check_dom($body);
    if (!$doc || !$doc->evaluate('count(//head/title)') ||
        preg_match('/just a moment|performing security verification|attention required/i', $doc->evaluate('string(//title)'))) {
        return null;
    }
    $fields = [];
    foreach ($doc->query('//head/meta[@property or @name]') as $tag) {
        $fields[strtolower($tag->getAttribute('property') ?: $tag->getAttribute('name'))] = trim($tag->getAttribute('content'));
    }
    $canon = trim($doc->evaluate('string(//head/link[@rel="canonical"]/@href)'));
    $issues = [];
    foreach (['description','og:title','og:description','og:type','og:image','og:url','twitter:card'] as $key) {
        if (empty($fields[$key])) {
            $issues[] = $key;
        }
    }
    // A syndicated story can legitimately point to its original paper.
    if (!$canon || $doc->evaluate('count(//head/link[@rel="canonical"])') !== 1.0
        || !str_starts_with($canon, 'https://') || $canon !== ($fields['og:url'] ?? '')
        || (!$article && rtrim($canon, '/') !== rtrim($url, '/'))) {
        $issues[] = 'canonical';
    }
    if (preg_match('/\b(noindex|none)\b/i', $fields['robots'] ?? '')) {
        $issues[] = 'noindex';
    }
    $image = $fields['og:image'] ?? '';
    if ($image !== '' && !str_starts_with($image, 'https://')) {
        $issues[] = 'relative image';
    }
    $lead = '';
    $published = null;
    $share = false;
    $ads = false;
    if (!$article) {
        $lead = trim($doc->evaluate('string(//a[@data-testid="hero-read-lead"]/@href | //h1//a/@href | //a[.//h1]/@href)'));
    } else {
        $story = false;
        $time = $fields['article:published_time'] ?? '';
        foreach ($doc->query('//script[@type="application/ld+json"]') as $script) {
            $j = json_decode($script->textContent, true);
            if (!is_array($j)) {
                continue;
            }
            foreach ((array) ($j['@graph'] ?? (array_is_list($j) ? $j : [$j])) as $node) {
                if (is_array($node) && array_intersect(['NewsArticle', 'AnalysisNewsArticle'], (array) ($node['@type'] ?? []))) {
                    $story = true;
                    $time = $time ?: ($node['datePublished'] ?? '');
                    break;
                }
            }
        }
        if (!$story) {
            $issues[] = 'NewsArticle';
        }
        $published = is_string($time) && $time ? (strtotime($time) ?: null) : null;
        if (!$published) {
            $issues[] = 'date';
        }
    }
    foreach ($doc->query('//a[@href]') as $link) {
        $href = $link->getAttribute('href');
        $share = $share || (bool) preg_match('~facebook\.com/share|twitter\.com/intent|x\.com/intent|bsky\.app/intent|linkedin\.com/sharing|wa\.me/\?text~i', $href);
        $ads = $ads || (bool) preg_match('~advertis|publicité|annoncez|mainosta|mediakortti~iu', $link->textContent);
    }
    return compact('lead', 'published', 'image', 'issues', 'share', 'ads');
}

/** $read($url, $role) returns a byte string or null. Same paper only, even on a bad tag. */
function pp_check_public(array $site, callable $read, int $now): array
{
    $host = $site['host'];
    $home = 'https://' . $host . $site['path'];
    $feed = 'https://' . $host . $site['feed'];
    $result = ['checked' => $now, 'host' => $host, 'home' => $home, 'feed' => $feed, 'lead' => null,
        'leadTime' => null, 'share' => null, 'ads' => null, 'homeImage' => null, 'leadImage' => null,
        'homeMeta' => null, 'leadMeta' => null, 'sitemap' => null, 'robots' => null];
    $result += pp_check_feed((string) $read($feed, 'feed'), $now);
    $front = pp_check_page((string) $read($home, 'home'), $home, false);
    $article = null;
    if ($front) {
        $result['homeMeta'] = $front['issues'];
        $result['ads'] = $front['ads'];
        $lead = pp_check_local_url($host, $front['lead']);
        if ($lead && preg_match('~/(story|article|artikkeli)/[^/]+~', parse_url($lead, PHP_URL_PATH))) {
            $result['lead'] = $lead;
            $article = pp_check_page((string) $read($lead, 'lead'), $lead, true);
            if ($article) {
                $result['leadMeta'] = $article['issues'];
                $result['leadTime'] = $article['published'];
                $result['share'] = $article['share'];
            }
        }
    }
    $images = [];
    foreach (['leadImage' => $article, 'homeImage' => $front] as $role => $page) {
        if (!$page) {
            continue;
        }
        $url = pp_check_local_url($host, $page['image']);
        if (!$url) {
            $result[$role] = $page['image'] ? 'off-site' : 'missing';
            continue;
        }
        if (!isset($images[$url])) {
            $size = @getimagesizefromstring((string) $read($url, $role));
            $images[$url] = $size && in_array($size[2], [IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP,IMAGETYPE_GIF], true)
                ? $size[0] . '×' . $size[1] : 'failed';
        }
        $result[$role] = $images[$url];
    }
    $robots = (string) $read("https://$host/robots.txt", 'robots.txt');
    $result['robots'] = (bool) preg_match('~^\s*User-agent:\s*\*~mi', $robots)
        && !preg_match('~^\s*Disallow:\s*/\s*$~mi', $robots);
    $map = pp_check_dom((string) $read("https://$host/sitemap.xml", 'sitemap.xml'), true);
    $result['sitemap'] = $map && $map->evaluate('boolean(/*[local-name()="urlset" or local-name()="sitemapindex"]/*/*[local-name()="loc"])');
    return $result;
}
