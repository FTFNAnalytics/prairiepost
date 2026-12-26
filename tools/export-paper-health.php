<?php
/** Optional private build input. Only the public page observations and their labels leave the hub. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require PP_ROOT . '/app/paper-health.php';
if (!pp_is_hub()) {
    fwrite(STDERR, "Run with PP_SITE set to the hub slug.\n");
    exit(1);
}
$cache = setting_json('paper_watch');
$rows = [];
$now = time();
foreach (pp_health_roster() as $key => $site) {
    $policy = pp_config('paper_watch_policy', [])[$key] ?? [];
    $r = $cache[$key] ?? [];
    $home = 'https://' . $site['host'] . $site['path'];
    if (($r['home'] ?? '') !== $home) {
        $r = [];
    }
    $flags = pp_health_flags($r, null, $now, pp_health_due($site, $policy, $now), (int) ($policy['lead_hours'] ?? 24));
    $rows[] = ['name' => $site['name'], 'host' => $site['host'], 'home' => $home, 'zone' => $site['zone'],
        'flags' => $flags, 'key' => $key] + $r;
}
if (!$rows || !array_filter(array_column($rows, 'checked'))) {
    fwrite(STDERR, "No public checks recorded yet.\n");
    exit(2);
}
echo json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
