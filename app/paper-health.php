<?php
/** Hub only. The watch refreshes public evidence in batches. Rendering never issues HTTP requests. */
require_once __DIR__ . '/paper-check.php';

function pp_health_roster(): array
{
    $roster = [];
    $hosts = [];
    foreach (db()->query('SELECT site_slug, hostname FROM domains ORDER BY LENGTH(hostname), hostname') as $mapping) {
        $hosts[$mapping['site_slug']] ??= $mapping['hostname'];
    }
    foreach (pp_paper_sites() as $paper) {
        $key = $paper['slug'];
        $host = strtolower(trim((string) $paper['domain']) ?: ($hosts[$key] ?? ''));
        $brand = PP_ROOT . '/assets/sites/' . basename($key) . '/palette.json';
        $zone = is_file($brand) ? (json_decode(file_get_contents($brand), true)['zone'] ?? '') : '';
        $roster[$key] = ['id' => (int) $paper['id'], 'name' => $paper['name'], 'host' => $host,
            'zone' => in_array($zone, DateTimeZone::listIdentifiers(), true) ? $zone : date_default_timezone_get(), 'path' => '/', 'feed' => '/feed/'];
    }
    // These publishers have separate databases. Never infer their analytics or social activity.
    $external = pp_config('paper_watch_external', [
        'calgary-dispatch' => ['Calgary Dispatch','calgarydispatch.com','America/Edmonton'],
        'rockies-report' => ['Rockies Report','rockiesreport.com','America/Denver'],
        'cascades-current' => ['Cascades Current','cascadescurrent.com','America/Los_Angeles'],
        'trinity-tribute' => ['Trinity Tribute','trinitytribute.com','America/Chicago'],
        'charlotte-current' => ['Charlotte Current','charlottecurrent.com','America/New_York'],
        'suomi-fi' => ['Suomi Dispatch · FI','suomidispatch.fi','Europe/Helsinki','/fi/','/api/public/fi/rss.xml'],
        'suomi-en' => ['Suomi Dispatch · EN','suomidispatch.fi','Europe/Helsinki','/en/','/api/public/en/rss.xml'],
    ]);
    foreach ($external as $key => $entry) {
        [$name, $host, $zone] = $entry;
        $roster[$key] ??= compact('name', 'host', 'zone') + [
            'path' => $entry[3] ?? '/', 'feed' => $entry[4] ?? '/api/rss.xml', 'id' => null,
        ];
    }
    return $roster;
}

/** A local date counts only after its deadline. Without a schedule, use a rolling threshold. */
function pp_health_due(array $site, array $policy, int $now): ?int
{
    if (!isset($policy['days'])) {
        return $now - max(1, (int) ($policy['hours'] ?? 26)) * 3600;
    }
    $local = (new DateTimeImmutable('@' . $now))->setTimezone(new DateTimeZone($site['zone']));
    $hour = max(0, min(23, (int) ($policy['hour'] ?? 18)));
    for ($i = 0; $i < 35; $i++) {
        $day = $local->modify("-$i days");
        if (in_array((int) $day->format('N'), $policy['days'], true)
            && !in_array($day->format('Y-m-d'), $policy['skip'] ?? [], true)
            && $day->setTime($hour, 0) <= $local) {
            return $day->setTime(0, 0)->getTimestamp();
        }
    }
    return null;
}

function pp_health_flags(array $check, ?int $cms, int $now, ?int $due, int $leadHours = 24): array
{
    $flags = [];
    if ($cms !== null && $due !== null && $cms < $due) {
        $flags[] = $cms ? 'Publication overdue' : 'No published stories';
    }
    if (!$check) {
        return array_merge($flags, ['Awaiting check']);
    }
    if ($now - $check['checked'] > 7200) {
        $flags[] = 'Check overdue';
    }
    if (!$check['latest']) {
        $flags[] = 'RSS unreadable or empty';
    } elseif ($due !== null && $check['latest'] < $due) {
        $flags[] = $cms === null ? 'Publication overdue' : 'RSS overdue';
    } elseif ($cms && $cms - $check['latest'] > 3600 && $cms < $check['checked'] - 900) {
        $flags[] = 'RSS behind CMS';
    }
    if ($check['leadTime'] && $check['leadTime'] > $now + 300) {
        $flags[] = 'Future lead date';
    }
    if ($check['leadTime'] && $leadHours > 0 && $check['leadTime'] < $now - 3600 * $leadHours
        && $check['latest'] > $check['leadTime']) {
        $flags[] = 'Older lead, newer stories';
    }
    foreach (['home' => 'Front', 'lead' => 'Lead'] as $kind => $label) {
        $meta = $check[$kind . 'Meta'];
        if ($meta === null) {
            $flags[] = "$label unavailable";
            continue;
        }
        if ($meta) {
            $flags[] = $label . ' · ' . implode(', ', $meta);
        }
        if (!str_contains((string) $check[$kind . 'Image'], '×')) {
            $flags[] = $label . ' image · ' . $check[$kind . 'Image'];
        }
    }
    if (!$check['sitemap']) {
        $flags[] = 'Sitemap not verified';
    }
    if (!$check['robots']) {
        $flags[] = 'Review robots.txt';
    }
    return $flags;
}

/** Fair rotation by oldest snapshot. Leave an unfinished paper due for the next run. */
function pp_health_tick(int $budget = 45): int
{
    $stop = microtime(true) + $budget;
    $sites = pp_health_roster();
    $cache = array_intersect_key(setting_json('paper_watch'), $sites);
    foreach ($sites as $key => $site) {
        if (($cache[$key]['home'] ?? '') !== 'https://' . $site['host'] . $site['path']) {
            unset($cache[$key]);
        }
    }
    uksort($sites, static fn ($a, $b) => ($cache[$a]['checked'] ?? 0) <=> ($cache[$b]['checked'] ?? 0));
    $done = 0;
    foreach ($sites as $key => $site) {
        if ($done >= 5 || microtime(true) >= $stop || ($cache[$key]['checked'] ?? 0) > time() - 1800) {
            break;
        }
        $host = $site['host'];
        if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || !str_contains($host, '.')) {
            continue;
        }
        $read = static function (string $url, string $role) use ($stop, $host): ?string {
            $remaining = (int) floor($stop - microtime(true));
            if ($remaining < 1) {
                throw new RuntimeException('End of batch');
            }
            if (!pp_check_local_url($host, $url)) {
                return null;
            }
            [$data] = pp_http_get($url, [
                'timeout' => min(5, $remaining), 'connect_timeout' => min(3, $remaining), 'max_redirects' => 0,
                'max_bytes' => str_ends_with($role, 'Image') ? 5242880 : 2097152,
                'user_agent' => 'CivisWatch/1.0 (+network self-check)',
            ]);
            return $data;
        };
        try {
            $cache[$key] = pp_check_public($site, $read, time());
            $done++;
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'End of batch') {
                throw $e;
            }
            break;
        }
    }
    set_setting('paper_watch', json_encode($cache, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    return $done;
}

/** The social desk records manual confirmations per story, without a serving-site ID.
 * Attribute them once to the original paper and only if that paper carries the story. */
function pp_health_activity(int $now): array
{
    $result = [];
    $q = db()->prepare("SELECT ps.site_id, MAX(s.posted_at) AS last_share
        FROM social_shares s JOIN posts p ON p.id=s.post_id JOIN post_sites ps ON ps.post_id=p.id
        WHERE s.is_posted=1 AND s.posted_at<=? AND p.status='published' AND p.published_at<=?
        AND ps.site_id=COALESCE(NULLIF(p.canonical_site_id,0),
            (SELECT MIN(origin.site_id) FROM post_sites origin WHERE origin.post_id=p.id))
        GROUP BY ps.site_id");
    $stamp = date('Y-m-d H:i:s', $now);
    $q->execute([$stamp, $stamp]);
    foreach ($q as $row) {
        $result[(int) $row['site_id']]['social'] = $row['last_share'];
    }
    // Only compare two complete weeks ending yesterday. A zero baseline has no percentage.
    $q = db()->prepare("SELECT site_id, COUNT(*) AS days,
        SUM(CASE WHEN day >= ? THEN sessions ELSE 0 END) AS recent,
        SUM(CASE WHEN day < ? THEN sessions ELSE 0 END) AS prior
        FROM site_metrics_daily WHERE day >= ? AND day < ? GROUP BY site_id");
    $week = date('Y-m-d', strtotime('-7 days', $now));
    $q->execute([$week, $week, date('Y-m-d', strtotime('-14 days', $now)), date('Y-m-d', $now)]);
    foreach ($q as $row) {
        $id = (int) $row['site_id'];
        $result[$id]['days'] = (int) $row['days'];
        if ((int) $row['days'] === 14) {
            $result[$id]['sessions'] = (int) $row['recent'];
            $result[$id]['growth'] = $row['prior'] > 0
                ? round(100 * ($row['recent'] / $row['prior'] - 1), 1) : null;
        }
    }
    return $result;
}
