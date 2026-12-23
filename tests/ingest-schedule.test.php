<?php
/**
 * Scheduling and backdating through POST /api/ingest:
 * - future published_at + publish_on_image (with image) or status='scheduled' lands as 'scheduled'
 *   with exact normalized published_at and no public url until pp_publish_due() flips it
 * - past published_at + publish_on_image (with image) backdates an immediate publish
 * - invalid published_at or status='scheduled' with past/missing published_at returns 422
 * - draft-only token cannot schedule or backdate (lands as draft, published_at = null)
 * - idempotent source_story_id retry preserves published_at; conflicting published_at returns 409
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require __DIR__ . '/lib/fixture.php';
$fx = pp_fixture_create('ingestsched');
pp_fixture_prepare($fx);
$work = $fx['work'];
$config = $fx['config'];

$fails = 0;
function ok(bool $cond, string $label): void
{
    global $fails;
    if (!$cond) {
        echo "FAIL $label\n";
        $fails++;
    }
}

putenv('PP_CONFIG=' . $config);
define('PP_TEST_BOOT', 1);
require $root . '/app/bootstrap.php';
require_once $root . '/app/fetch.php';
$pdo = db();

$pdo->prepare('INSERT INTO categories (name, slug) VALUES (?,?)')
    ->execute(['Local News', 'local-news']);

$pubToken = 'hermes_' . bin2hex(random_bytes(28));
$pdo->prepare('INSERT INTO ingest_agents (name, token_hash, sites, desks, draft_only, enabled, created_at) VALUES (?,?,?,?,0,1,?)')
    ->execute(['sched-pub', hash('sha256', $pubToken), 'prairiedispatch', '', now()]);

$draftToken = 'hermes_' . bin2hex(random_bytes(28));
$pdo->prepare('INSERT INTO ingest_agents (name, token_hash, sites, desks, draft_only, enabled, created_at) VALUES (?,?,?,?,1,1,?)')
    ->execute(['sched-draft', hash('sha256', $draftToken), 'prairiedispatch', '', now()]);

$port = 8590 + random_int(0, 80);
$cmd = 'PP_CONFIG=' . escapeshellarg($config) . ' ' . escapeshellarg(PHP_BINARY)
     . ' -S 127.0.0.1:' . $port . ' router.php >' . escapeshellarg("$work/server-$port.log") . ' 2>&1 & echo $!';
$pid = (int) trim((string) shell_exec('cd ' . escapeshellarg($root) . ' && ' . $cmd));
usleep(800000);
$storedFiles = [];
register_shutdown_function(function () use ($pid, $fx, &$storedFiles, $root) {
    if ($pid) {
        @posix_kill($pid, 15);
    }
    foreach ($storedFiles as $f) {
        @unlink($root . $f);
    }
    pp_fixture_destroy($fx);
});

function api(int $port, string $path, string $token, array $opts = []): array
{
    $ch = curl_init('http://127.0.0.1:' . $port . $path);
    $headers = ['Authorization: Bearer ' . $token];
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_POST => true]);
    if (isset($opts['json'])) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($opts['json']));
    } elseif (isset($opts['raw'])) {
        $headers[] = 'Content-Type: ' . ($opts['ctype'] ?? 'application/octet-stream');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $opts['raw']);
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $body = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$code, (array) json_decode($body, true), $body];
}

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
[$upCode, $upJson] = api($port, '/api/ingest-media?name=sched-cover', $pubToken, ['raw' => $png, 'ctype' => 'image/png']);
ok($upCode === 201 && !empty($upJson['path']), "cover uploaded (got $upCode)");
$coverPath = (string) ($upJson['path'] ?? '');
$storedFiles[] = $coverPath;

/* 1. Backdate: past published_at + publish_on_image + cover -> published with backdated timestamp */
$pastIso = (new DateTimeImmutable('-1 day', new DateTimeZone('UTC')))->format(DateTimeInterface::ATOM);
$pastExpected = (new DateTimeImmutable($pastIso))
    ->setTimezone(new DateTimeZone(date_default_timezone_get()))
    ->format('Y-m-d H:i:s');
[$code, $j] = api($port, '/api/ingest', $pubToken, ['json' => [
    'site' => 'prairiedispatch',
    'desk' => 'local-news',
    'source_story_id' => 'sched-backdate-001',
    'title' => 'Year-end No. 10 story backdated to yesterday',
    'lede' => 'Backdated lede for yesterday.',
    'body' => '<p>Backdated body copy.</p>',
    'image' => $coverPath,
    'publish_on_image' => true,
    'published_at' => $pastIso,
]]);
ok($code === 201 && ($j['status'] ?? '') === 'published', "backdated story published (got $code " . json_encode($j) . ")");
ok(($j['published_at'] ?? '') === $pastExpected, "backdated published_at matches ($pastExpected vs " . ($j['published_at'] ?? '') . ")");
ok(!empty($j['url']), 'backdated published story returns public url');

/* 2. Future schedule: future published_at + publish_on_image + cover -> status='scheduled', no url */
$futureIso = (new DateTimeImmutable('+2 days', new DateTimeZone('UTC')))->format(DateTimeInterface::ATOM);
$futureExpected = (new DateTimeImmutable($futureIso))
    ->setTimezone(new DateTimeZone(date_default_timezone_get()))
    ->format('Y-m-d H:i:s');
$futurePayload = [
    'site' => 'prairiedispatch',
    'desk' => 'local-news',
    'source_story_id' => 'sched-future-001',
    'title' => 'Year-end No. 8 story scheduled for later',
    'lede' => 'Scheduled lede for two days from now.',
    'body' => '<p>Scheduled body copy.</p>',
    'image' => $coverPath,
    'publish_on_image' => true,
    'published_at' => $futureIso,
];
[$code, $j] = api($port, '/api/ingest', $pubToken, ['json' => $futurePayload]);
ok($code === 201 && ($j['status'] ?? '') === 'scheduled', "future story scheduled (got $code " . json_encode($j) . ")");
ok(($j['published_at'] ?? '') === $futureExpected, "future published_at matches ($futureExpected vs " . ($j['published_at'] ?? '') . ")");
ok(empty($j['url']), 'scheduled story does not expose public url yet');
$schedId = (int) ($j['id'] ?? 0);

// Retry with identical payload -> duplicate=true with scheduled status and published_at
[$code, $dup] = api($port, '/api/ingest', $pubToken, ['json' => $futurePayload]);
ok($code === 200 && !empty($dup['duplicate']) && ($dup['status'] ?? '') === 'scheduled' && ($dup['published_at'] ?? '') === $futureExpected,
    'idempotent retry of scheduled story returns duplicate + published_at');

// Retry with different published_at under same source_story_id -> 409 conflict
$conflictPayload = $futurePayload;
$conflictPayload['published_at'] = (new DateTimeImmutable('+3 days', new DateTimeZone('UTC')))->format(DateTimeInterface::ATOM);
[$code] = api($port, '/api/ingest', $pubToken, ['json' => $conflictPayload]);
ok($code === 409, "conflicting published_at under same source_story_id -> 409 (got $code)");

// pp_publish_due() must NOT flip a future scheduled post yet
ok(pp_publish_due($pdo) === 0, 'pp_publish_due leaves future scheduled story untouched');

/* 3. Validation errors -> 422 */
[$code] = api($port, '/api/ingest', $pubToken, ['json' => [
    'site' => 'prairiedispatch',
    'desk' => 'local-news',
    'title' => 'Bad date story',
    'lede' => 'Lede.',
    'body' => '<p>Body.</p>',
    'published_at' => 'not-a-real-date',
]]);
ok($code === 422, "unparseable published_at -> 422 (got $code)");

[$code] = api($port, '/api/ingest', $pubToken, ['json' => [
    'site' => 'prairiedispatch',
    'desk' => 'local-news',
    'title' => 'Scheduled in past',
    'lede' => 'Lede.',
    'body' => '<p>Body.</p>',
    'status' => 'scheduled',
    'published_at' => $pastIso,
]]);
ok($code === 422, "status=scheduled with past published_at -> 422 (got $code)");

/* 4. Draft-only token cannot schedule or backdate */
[$code, $j] = api($port, '/api/ingest', $draftToken, ['json' => [
    'site' => 'prairiedispatch',
    'desk' => 'local-news',
    'source_story_id' => 'sched-draft-only-001',
    'title' => 'Draft-only token tries to schedule',
    'lede' => 'Lede.',
    'body' => '<p>Body.</p>',
    'image' => $coverPath,
    'publish_on_image' => true,
    'status' => 'scheduled',
    'published_at' => $futureIso,
]]);
ok($code === 201 && ($j['status'] ?? '') === 'draft' && empty($j['published_at']),
    "draft-only token stays draft with no published_at (got $code " . json_encode($j) . ")");
ok(str_contains((string) ($j['reason'] ?? ''), 'scheduling not honoured'),
    'draft-only response explains scheduling was withheld');

if ($fails > 0) {
    echo "FAILED ($fails)\n";
    exit(1);
}
echo "PASS ingest-schedule.test.php\n";
