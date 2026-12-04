<?php
/**
 * Multilingual editions regression suite (S1-S5 from builder handoff):
 * - Surrey EN/PA filing via POST /api/ingest (distinct source_story_id, shared
 *   translation_group, edition-aware returned URLs)
 * - Public HTTP 200 on both /story/<en> and /pa/story/<pa> with self-canonicals,
 *   inLanguage, reciprocal hreflang alternates, and NO false homepage hreflang
 *   on untranslated stories
 * - Edition-aware RSS feeds (/feed/ and /pa/feed/)
 * - Retry idempotency, conflict on changing only lang/translation_group,
 *   active (site, group, lang) uniqueness guard, and per-paper lang allowlist
 * - 404 isolation for unsupported language prefixes (/ko/ on Surrey, /pa/ on Echo)
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require __DIR__ . '/lib/fixture.php';
$fx = pp_fixture_create('multilingual');
pp_fixture_prepare($fx);
register_shutdown_function(fn () => pp_fixture_destroy($fx));

$fails = 0;
function ok(bool $cond, string $label): bool
{
    global $fails;
    if (!$cond) {
        echo "FAIL $label\n";
        $fails++;
    }
    return $cond;
}

// Seed Surrey Standard (en+pa) and Edmonton Echo (en-only) in the fixture.
foreach (['surrey-standard', 'edmonton-echo'] as $s) {
    $cmd = sprintf('PP_CONFIG=%s PP_SITE=%s php %s/tools/seed-launch.php 2>&1',
        escapeshellarg($fx['config']), escapeshellarg($s), escapeshellarg($root));
    exec($cmd, $o, $rc);
    ok($rc === 0, "seed $s");
}

// Enable wire_desks=local-news on Surrey so ingest publishes directly, and mint a scoped agent key.
$pdo = pp_fixture_connect($fx);
$surreyId = (int) $pdo->query("SELECT id FROM sites WHERE slug = 'surrey-standard'")->fetchColumn();
$pdo->prepare("DELETE FROM settings WHERE site_id = ? AND skey = 'wire_desks'")->execute([$surreyId]);
$pdo->prepare("INSERT INTO settings (site_id, skey, svalue) VALUES (?, 'wire_desks', 'local-news')")->execute([$surreyId]);

$token = 'pp_test_ml_' . bin2hex(random_bytes(12));
$pdo->prepare("INSERT INTO ingest_agents (name, token_hash, sites, desks, draft_only, enabled, created_at)
    VALUES ('ml-tester', ?, 'surrey-standard', 'local-news', 0, 1, ?)")
    ->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);

// Start disposable HTTP server pointing at the fixture config.
$port = 18000 + (getmypid() % 1000) + random_int(1, 500);
$env = array_filter(array_merge($_ENV, $_SERVER), 'is_scalar');
$env['PP_CONFIG'] = $fx['config'];
$desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
$proc = proc_open(['php', '-S', "127.0.0.1:$port", "$root/router.php"], $desc, $pipes, $root, $env);
register_shutdown_function(function () use ($proc) {
    if (is_resource($proc)) {
        proc_terminate($proc);
    }
});

// Wait for server readiness.
for ($i = 0; $i < 40; $i++) {
    $fp = @fsockopen('127.0.0.1', $port, $e1, $e2, 0.1);
    if ($fp) {
        fclose($fp);
        break;
    }
    usleep(100000);
}

$http = static function (string $method, string $host, string $path, ?array $json = null, ?string $bearer = null) use ($port): array {
    $hdrs = ["Host: $host", "Connection: close"];
    $body = '';
    if ($bearer !== null) {
        $hdrs[] = "Authorization: Bearer $bearer";
    }
    if ($json !== null) {
        $body = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $hdrs[] = "Content-Type: application/json";
    }
    $ctx = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $hdrs) . "\r\n",
            'content' => $body,
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 5,
        ],
    ]);
    $raw = (string) @file_get_contents("http://127.0.0.1:$port$path", false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    return [$status, $raw];
};

// S1: File EN + PA pair with distinct source_story_id and shared translation_group.
$enPayload = [
    'site' => 'surrey-standard',
    'desk' => 'local-news',
    'lang' => 'en',
    'translation_group' => 'surrey-test/transit-001',
    'source_story_id' => 'surrey-test/transit-001/en',
    'suggested_slug' => 'surrey-transit-plan-en',
    'title' => 'Surrey council approves new bus rapid transit corridor',
    'lede' => 'TransLink and city planners sign off on King George Boulevard upgrades.',
    'body' => '<p>Surrey council approved the new bus rapid transit corridor on Monday evening.</p>',
    'sources' => [['url' => 'https://example.org/surrey-transit', 'title' => 'City of Surrey agenda']],
];
[$stEn, $rawEn] = $http('POST', 'surreystandard.ca', '/api/ingest', $enPayload, $token);
$resEn = json_decode($rawEn, true) ?: [];
ok($stEn === 201 && !empty($resEn['ok']), "S1: EN ingest returns 201 (got $stEn: $rawEn)");
ok(($resEn['lang'] ?? '') === 'en', 'S1: EN response carries lang=en');
ok(($resEn['url'] ?? '') === 'https://surreystandard.ca/story/surrey-transit-plan-en',
    'S1: EN response returns unprefixed URL (got ' . ($resEn['url'] ?? '') . ')');

$paPayload = [
    'site' => 'surrey-standard',
    'desk' => 'local-news',
    'lang' => 'pa',
    'translation_group' => 'surrey-test/transit-001',
    'source_story_id' => 'surrey-test/transit-001/pa',
    'suggested_slug' => 'surrey-transit-plan-pa',
    'title' => 'ਸਰੀ ਕੌਂਸਲ ਨੇ ਨਵੇਂ ਬੱਸ ਰੈਪਿਡ ਟਰਾਂਜ਼ਿਟ ਕੋਰੀਡੋਰ ਨੂੰ ਮਨਜ਼ੂਰੀ ਦਿੱਤੀ',
    'lede' => 'ਟ੍ਰਾਂਸਲਿੰਕ ਅਤੇ ਸ਼ਹਿਰ ਦੇ ਯੋਜਨਾਕਾਰਾਂ ਨੇ ਕਿੰਗ ਜਾਰਜ ਬੁਲੇਵਾਰਡ ਦੇ ਸੁਧਾਰਾਂ ਨੂੰ ਮਨਜ਼ੂਰੀ ਦਿੱਤੀ।',
    'body' => '<p>ਸਰੀ ਸਿਟੀ ਕੌਂਸਲ ਨੇ ਸੋਮਵਾਰ ਸ਼ਾਮ ਨੂੰ ਨਵੇਂ ਬੱਸ ਰੈਪਿਡ ਟਰਾਂਜ਼ਿਟ ਕੋਰੀਡੋਰ ਨੂੰ ਮਨਜ਼ੂਰੀ ਦੇ ਦਿੱਤੀ।</p>',
    'sources' => [['url' => 'https://example.org/surrey-transit', 'title' => 'City of Surrey agenda']],
];
[$stPa, $rawPa] = $http('POST', 'surreystandard.ca', '/api/ingest', $paPayload, $token);
$resPa = json_decode($rawPa, true) ?: [];
ok($stPa === 201 && !empty($resPa['ok']), "S1: PA ingest returns 201 (got $stPa: $rawPa)");
ok(($resPa['lang'] ?? '') === 'pa', 'S1: PA response carries lang=pa');
ok(($resPa['url'] ?? '') === 'https://surreystandard.ca/pa/story/surrey-transit-plan-pa',
    'S1: PA response returns /pa/story/... URL (got ' . ($resPa['url'] ?? '') . ')');

// Verify public GET 200, self-canonicals, and reciprocal hreflang on both pages.
[$gEn, $htmlEn] = $http('GET', 'surreystandard.ca', '/story/surrey-transit-plan-en');
[$gPa, $htmlPa] = $http('GET', 'surreystandard.ca', '/pa/story/surrey-transit-plan-pa');
ok($gEn === 200, "S1: EN public URL returns 200 (got $gEn)");
ok($gPa === 200, "S1: PA public URL returns 200 (got $gPa)");
ok(str_contains($htmlEn, '<html lang="en">'), 'S1: EN page sets html lang=en');
ok(str_contains($htmlPa, '<html lang="pa">'), 'S1: PA page sets html lang=pa');
ok(str_contains($htmlPa, '<link rel="canonical" href="') && str_contains($htmlPa, '/pa/story/surrey-transit-plan-pa">'),
    'S1: PA page has self-canonical with /pa/ prefix');
ok(str_contains($htmlEn, 'hreflang="pa" href="') && str_contains($htmlEn, '/pa/story/surrey-transit-plan-pa"'),
    'S1: EN page emits reciprocal hreflang to PA counterpart');
ok(str_contains($htmlPa, 'hreflang="en-CA" href="') && str_contains($htmlPa, '/story/surrey-transit-plan-en"'),
    'S1: PA page emits reciprocal hreflang to EN counterpart');

// Untranslated EN story must NOT emit a false homepage hreflang alternate.
$soloPayload = [
    'site' => 'surrey-standard',
    'desk' => 'local-news',
    'lang' => 'en',
    'source_story_id' => 'surrey-test/solo-001/en',
    'suggested_slug' => 'surrey-solo-en',
    'title' => 'Surrey library extends Sunday hours',
    'lede' => 'Branches across Guildford and Newton open earlier this winter.',
    'body' => '<p>Surrey Libraries announced extended Sunday hours starting next month.</p>',
    'sources' => [['url' => 'https://example.org/surrey-library', 'title' => 'Surrey Libraries']],
];
[$stSolo] = $http('POST', 'surreystandard.ca', '/api/ingest', $soloPayload, $token);
ok($stSolo === 201, "S2: solo EN story ingested (got $stSolo)");
[$gSolo, $htmlSolo] = $http('GET', 'surreystandard.ca', '/story/surrey-solo-en');
ok($gSolo === 200, 'S2: solo EN story renders 200');
ok(!str_contains($htmlSolo, 'rel="alternate" hreflang='), 'S2: untranslated story emits NO false homepage hreflang');

// S2: Edition-aware RSS feeds.
[$fEn, $xmlEn] = $http('GET', 'surreystandard.ca', '/feed/');
[$fPa, $xmlPa] = $http('GET', 'surreystandard.ca', '/pa/feed/');
ok($fEn === 200 && str_contains($xmlEn, '<language>en-ca</language>'), 'S2: EN feed has en-ca language');
ok($fPa === 200 && str_contains($xmlPa, '<language>pa</language>'), 'S2: PA feed has pa language');
ok(str_contains($xmlPa, '/pa/feed/" rel="self"'), 'S2: PA feed has localized self link');
ok(str_contains($xmlPa, '/pa/story/surrey-transit-plan-pa</link>'), 'S2: PA feed links to /pa/story/...');
ok(!str_contains($xmlPa, 'surrey-solo-en'), 'S2: PA feed excludes English-only stories');

// S3: Retry unchanged returns 200 duplicate; changing only lang or group returns 409.
[$stRetry, $rawRetry] = $http('POST', 'surreystandard.ca', '/api/ingest', $paPayload, $token);
$resRetry = json_decode($rawRetry, true) ?: [];
ok($stRetry === 200 && !empty($resRetry['duplicate']) && ($resRetry['url'] ?? '') === 'https://surreystandard.ca/pa/story/surrey-transit-plan-pa',
    "S3: identical PA retry returns 200 duplicate with /pa/ URL (got $stRetry: $rawRetry)");

$mutatedGroup = $paPayload;
$mutatedGroup['translation_group'] = 'surrey-test/other-group';
[$stConf1] = $http('POST', 'surreystandard.ca', '/api/ingest', $mutatedGroup, $token);
ok($stConf1 === 409, "S3: changing only translation_group under same source_story_id returns 409 (got $stConf1)");

$dupGroupLang = $paPayload;
$dupGroupLang['source_story_id'] = 'surrey-test/transit-001/pa-second';
$dupGroupLang['suggested_slug'] = 'surrey-transit-plan-pa-second';
$dupGroupLang['title'] = 'ਸਰੀ ਕੌਂਸਲ ਦੀ ਦੂਜੀ ਖ਼ਬਰ';
[$stConf2] = $http('POST', 'surreystandard.ca', '/api/ingest', $dupGroupLang, $token);
ok($stConf2 === 409, "S3: second active PA article in same translation_group returns 409 (got $stConf2)");

// S5: Per-paper allowlist & unsupported prefix 404 isolation.
$badLang = $paPayload;
$badLang['lang'] = 'ko';
$badLang['source_story_id'] = 'surrey-test/transit-001/ko';
[$stBad] = $http('POST', 'surreystandard.ca', '/api/ingest', $badLang, $token);
ok($stBad === 422, "S5: unsupported lang 'ko' on Surrey rejected with 422 (got $stBad)");

[$gBadPrefix] = $http('GET', 'surreystandard.ca', '/ko/');
ok($gBadPrefix === 404, "S5: unsupported /ko/ prefix on Surrey returns 404 (got $gBadPrefix)");

[$gEchoPa] = $http('GET', 'edmontonecho.com', '/pa/');
ok($gEchoPa === 404, "S5: unsupported /pa/ prefix on English-only Edmonton Echo returns 404 (got $gEchoPa)");

if ($fails > 0) {
    echo "multilingual: $fails failure(s)\n";
    exit(1);
}
echo "multilingual: all checks pass\n";
