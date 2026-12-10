<?php
/**
 * Google AdSense, per paper (app/helpers.php, Settings, /ads.txt, /privacy).
 *
 * 1. A paper with nothing set prints nothing of Google's and has no /ads.txt.
 * 2. Settings stores only a real publisher id, and never switches ads on
 *    without one.
 * 3. An id alone names the account on public pages (so Google can verify the
 *    site) and writes Google's line into /ads.txt; it loads no ad script.
 * 4. Switched on, the ad script loads on fronts and stories, and never on the
 *    sign-in, tips, search, newsletter sign-up or error pages.
 * 5. It is one paper's own: a sister paper and the hub are untouched.
 * 6. /ads.txt never names the account twice, and keeps the pasted lines.
 * 7. The default privacy page says advertising is shown, in English and in
 *    French, and stops saying no tracker is active.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require __DIR__ . '/lib/fixture.php';
$fx = pp_fixture_create('adsense');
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
$pdo = db();

// Paper A (the flagship, English), Paper B (Le Bleuet Blanc, French), the hub.
$paperAId = (int) $pdo->query("SELECT id FROM sites WHERE slug = 'prairiedispatch'")->fetchColumn();
$pdo->prepare("UPDATE sites SET domain = 'paper-a.test' WHERE id = ?")->execute([$paperAId]);
$pdo->prepare('INSERT INTO domains (hostname, site_slug, created_at) VALUES (?, ?, ?)')->execute(['paper-a.test', 'prairiedispatch', now()]);

$pdo->prepare("INSERT INTO sites (name, slug, domain, created_at) VALUES ('Le Bleuet Blanc', 'bleuet-blanc', 'bleuet.test', ?)")->execute([now()]);
$paperBId = pp_last_id('sites');
$pdo->prepare('INSERT INTO domains (hostname, site_slug, created_at) VALUES (?, ?, ?)')->execute(['bleuet.test', 'bleuet-blanc', now()]);
$pdo->prepare("INSERT INTO settings (site_id, skey, svalue) VALUES (?, 'site_title', 'Le Bleuet Blanc')")->execute([$paperBId]);

$hubId = (int) $pdo->query("SELECT id FROM sites WHERE slug = 'civismedia'")->fetchColumn();
if ($hubId === 0) {
    $pdo->prepare("INSERT INTO sites (name, slug, domain, created_at) VALUES ('Civis Media', 'civismedia', 'hub.test', ?)")->execute([now()]);
    $hubId = pp_last_id('sites');
} else {
    $pdo->prepare("UPDATE sites SET domain = 'hub.test' WHERE id = ?")->execute([$hubId]);
}
$pdo->prepare('INSERT INTO domains (hostname, site_slug, created_at) VALUES (?, ?, ?)')->execute(['hub.test', 'civismedia', now()]);

$pdo->prepare('INSERT INTO users (name, email, pass_hash, role, is_network_admin, slug, created_at) VALUES (?,?,?,?,?,?,?)')
    ->execute(['Net Admin', 'admin@test.local', password_hash('correct horse pp', PASSWORD_DEFAULT), 'admin', 1, 'net-admin', now()]);
$adminId = pp_last_id('users');

$pdo->prepare('INSERT INTO posts (title, slug, byline, origin, author_id, body, lede, status, published_at, created_at, updated_at)
               VALUES (?,?,?,?,?,?,?,?,?,?,?)')
    ->execute(['A Story With Ads Beside It', 'a-story-with-ads-beside-it', 'Dana Ruthven', '', $adminId, '<p>Story body.</p>', 'Story lede.', 'published', now(), now(), now()]);
set_post_sites(pp_last_id('posts'), [$paperAId]);

$port = 8800 + random_int(0, 70);
$cmd = 'PP_CONFIG=' . escapeshellarg($config) . ' ' . escapeshellarg(PHP_BINARY)
     . ' -S 127.0.0.1:' . $port . ' router.php >' . escapeshellarg("$work/server.log") . ' 2>&1 & echo $!';
$serverPid = (int) trim((string) shell_exec('cd ' . escapeshellarg($root) . ' && ' . $cmd));
usleep(700000);
register_shutdown_function(function () use ($serverPid, $fx) {
    if ($serverPid) { @posix_kill($serverPid, 15); }
    pp_fixture_destroy($fx);
});

$base = 'http://127.0.0.1:' . $port;

function ad_http(string $method, string $url, array $fields, string $jar, string $base, string $host): array
{
    $ch = curl_init($base . $url);
    $headers = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['Host: ' . $host],
        CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers): int {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return strlen($line);
        },
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    $body = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$code, $body, $headers];
}

const AD_ID = 'ca-pub-1234567890123456';
const AD_LINE = 'google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0';
$anon = $work . '/anon';
$get = fn (string $url, string $host = 'paper-a.test'): array => ad_http('GET', $url, [], $anon, $base, $host);
$names = fn (string $html): bool => str_contains($html, '<meta name="google-adsense-account" content="' . AD_ID . '">');
$loads = fn (string $html): bool => str_contains($html, 'adsbygoogle.js?client=') || str_contains($html, 'data-adsense-loader');
$google = fn (string $html): bool => str_contains($html, 'google-adsense-account') || str_contains($html, 'adsbygoogle') || str_contains($html, 'googlesyndication');

// Sign in as the administrator on Paper A.
$jar = $work . '/jar-admin';
[, $loginPage] = ad_http('GET', '/admin/login.php', [], $jar, $base, 'paper-a.test');
preg_match('/name="csrf" value="([0-9a-f]+)"/', $loginPage, $m);
$csrf = $m[1] ?? '';
[$cLogin] = ad_http('POST', '/admin/login.php', ['csrf' => $csrf, 'email' => 'admin@test.local', 'password' => 'correct horse pp'], $jar, $base, 'paper-a.test');
ok($cLogin === 302, "admin signs in (got $cLogin)");
$save = function (array $fields) use ($csrf, $jar, $base): array {
    [$code] = ad_http('POST', '/admin/settings.php', ['csrf' => $csrf, 'adsense_marker' => '1'] + $fields, $jar, $base, 'paper-a.test');
    [, $page] = ad_http('GET', '/admin/settings.php', [], $jar, $base, 'paper-a.test');
    return [$code, $page];
};

/* 1. Nothing set ----------------------------------------------------------- */

[$c, $front] = $get('/');
ok($c === 200 && !$google($front), "a paper with no id prints nothing of Google's (front $c)");
[$c, $story] = $get('/story/a-story-with-ads-beside-it');
ok($c === 200 && !$google($story), "nor does its story page ($c)");
[$c] = $get('/ads.txt');
ok($c === 404, "and it has no /ads.txt (got $c)");
[, $settingsPage] = ad_http('GET', '/admin/settings.php', [], $jar, $base, 'paper-a.test');
ok(str_contains($settingsPage, 'name="adsense_client"') && str_contains($settingsPage, 'name="adsense_enabled"'), "a paper's Settings carries the AdSense fields");

/* 2. What Settings refuses ------------------------------------------------- */

foreach (['pub-1234567890123456', 'ca-pub-12', 'ca-pub-1234567890123456"><script>', '<script>alert(1)</script>'] as $bad) {
    [$c, $page] = $save(['adsense_client' => $bad, 'adsense_enabled' => '1']);
    ok($c === 302 && str_contains($page, 'publisher ID reads ca-pub-'), "a value that is not a publisher id is refused, and says why: $bad");
    ok(setting_for($paperAId, 'adsense_client') === '' && setting_for($paperAId, 'adsense_enabled') === '', "nothing is stored for: $bad");
}
[$c, $page] = $save(['adsense_client' => '', 'adsense_enabled' => '1']);
ok(str_contains($page, 'switched on without a publisher ID') && setting_for($paperAId, 'adsense_enabled') === '', 'ads are never switched on without an id');
[, $front] = $get('/');
ok(!$google($front), 'after the refusals the front still prints nothing of Google\'s');

/* 3. An id alone ----------------------------------------------------------- */

[$c, $page] = $save(['adsense_client' => '  ' . AD_ID . ' ', 'adsense_enabled' => '']);
ok($c === 302 && setting_for($paperAId, 'adsense_client') === AD_ID, 'a publisher id is stored, trimmed');
ok(str_contains($page, 'value="' . AD_ID . '"'), 'and Settings shows it back');
[, $front] = $get('/');
ok($names($front) && !$loads($front), 'with an id and ads off, the front names the account and loads no ad script');
[$c, $txt, $h] = $get('/ads.txt');
ok($c === 200 && str_contains($h['content-type'] ?? '', 'text/plain') && trim($txt) === AD_LINE, "/ads.txt is Google's line, written from the id (got $c: " . trim($txt) . ')');
[, $privacy] = $get('/privacy');
ok(!str_contains($privacy, 'Advertising:'), 'the privacy page does not mention advertising while ads are off');

/* 4. Switched on ----------------------------------------------------------- */

[$c] = $save(['adsense_client' => AD_ID, 'adsense_enabled' => '1']);
ok($c === 302 && setting_for($paperAId, 'adsense_enabled') === '1', 'ads switch on once an id is set');
[, $front] = $get('/');
ok($names($front) && $loads($front) && substr_count($front, 'adsbygoogle.js?client=') === 1, 'the front loads the ad script, once');
ok(str_contains($front, 'adsbygoogle.js?client="+encodeURIComponent(c)') && str_contains($front, 'var c="' . AD_ID . '"'), 'for this paper\'s own account');
ok(strpos($front, 'data-adsense-loader') < strpos($front, '</head>'), 'from the page head');
[, $story] = $get('/story/a-story-with-ads-beside-it');
ok($names($story) && $loads($story), 'a story page loads it too');

[$c, $login] = $get('/admin/login.php');
ok($c === 200 && !$google($login), "the sign-in page carries nothing of Google's ($c)");
foreach (['/search?q=council' => 200, '/tips' => 200, '/subscribe' => 200, '/story/no-such-story-here' => 404] as $url => $want) {
    [$c, $page] = $get($url);
    ok($c === $want, "$url answers $want (got $c)");
    ok(!$loads($page), "$url loads no ad script");
}
[, $search] = $get('/search?q=council');
ok($names($search), 'a page without ads still names the account');

/* 5. One paper's own ------------------------------------------------------- */

[$c, $frontB] = $get('/', 'bleuet.test');
ok($c === 200 && !$google($frontB), "a sister paper prints nothing of Google's ($c)");
[$c] = $get('/ads.txt', 'bleuet.test');
ok($c === 404, "and has no /ads.txt (got $c)");

set_setting('adsense_client', AD_ID, $hubId);
set_setting('adsense_enabled', '1', $hubId);
[$c, $hubFront] = $get('/', 'hub.test');
ok($c === 200 && !$google($hubFront), "the hub never carries AdSense, whatever is stored for it ($c)");
[$c] = $get('/ads.txt', 'hub.test');
ok($c === 404, "and its /ads.txt stays 404 (got $c)");
[, $hubLogin] = ad_http('GET', '/admin/login.php', [], $work . '/jar-hub', $base, 'hub.test');
preg_match('/name="csrf" value="([0-9a-f]+)"/', $hubLogin, $m);
ad_http('POST', '/admin/login.php', ['csrf' => $m[1] ?? '', 'email' => 'admin@test.local', 'password' => 'correct horse pp'], $work . '/jar-hub', $base, 'hub.test');
[$c, $hubSettings] = ad_http('GET', '/admin/settings.php', [], $work . '/jar-hub', $base, 'hub.test');
ok($c === 200 && !str_contains($hubSettings, 'name="adsense_client"'), "the hub's Settings has no AdSense fields ($c)");

/* 6. /ads.txt -------------------------------------------------------------- */

[$c] = $save(['adsense_client' => AD_ID, 'adsense_enabled' => '1',
    'ads_txt' => "# sold direct\nGoogle.com ,  pub-1234567890123456 , DIRECT, f08c47fec0942fa0\nexample-exchange.com, 4321, RESELLER"]);
[$c, $txt] = $get('/ads.txt');
ok($c === 200 && substr_count($txt, 'pub-1234567890123456') === 1, 'an account the pasted text already names is not listed twice');
ok(str_contains($txt, '# sold direct') && str_contains($txt, 'example-exchange.com, 4321, RESELLER'), 'and the pasted lines are kept');
[$c] = $save(['adsense_client' => AD_ID, 'adsense_enabled' => '1', 'ads_txt' => "example-exchange.com, 4321, RESELLER\ngoogle.com, pub-9999999999999999, DIRECT, f08c47fec0942fa0"]);
[$c, $txt] = $get('/ads.txt');
$lines = explode("\n", trim($txt));
ok($c === 200 && $lines[0] === AD_LINE && count($lines) === 3, "Google's line for this paper's account comes first, before pasted lines for others");

/* 7. The default privacy page ---------------------------------------------- */

[$c, $privacy] = $get('/privacy');
ok($c === 200 && str_contains($privacy, '<strong>Advertising:</strong>') && str_contains($privacy, 'href="https://adssettings.google.com/"'),
    "with ads on, the default privacy page says advertising is shown and links Google's ad settings ($c)");
ok(!str_contains($privacy, 'does not currently run third-party'), 'and no longer says no third-party tracking runs');
ok($names($privacy) && $loads($privacy), 'the privacy page is a content page like any other');

[, $privacyB] = $get('/privacy', 'bleuet.test');
ok(str_contains($privacyB, 'aucune trousse de suivi publicitaire') && !str_contains($privacyB, 'Publicité :'), 'a French paper without ads still says no tracker is active');
set_setting('adsense_client', AD_ID, $paperBId);
set_setting('adsense_enabled', '1', $paperBId);
[, $privacyB] = $get('/privacy', 'bleuet.test');
ok(str_contains($privacyB, '<strong>Publicité :</strong>') && str_contains($privacyB, 'href="https://adssettings.google.com/"'), 'with ads on, it says so in French');
ok(!str_contains($privacyB, 'aucune trousse de suivi publicitaire'), 'and stops saying no advertising tracker is active');

/* Switching off again ------------------------------------------------------ */

[$c] = $save(['adsense_client' => AD_ID, 'adsense_enabled' => '']);
[, $front] = $get('/');
ok($names($front) && !$loads($front), 'switched off, the ad script is gone and the account is still named');
[$c] = $save(['adsense_client' => '', 'adsense_enabled' => '', 'ads_txt' => '']);
[, $front] = $get('/');
[$cTxt] = $get('/ads.txt');
ok(!$google($front) && $cTxt === 404, "with the id removed, nothing of Google's is left and /ads.txt is 404 again ($cTxt)");

/** One paper's stored setting, read past this process's cache. */
function setting_for(int $siteId, string $key): string
{
    $st = db()->prepare('SELECT svalue FROM settings WHERE site_id = ? AND skey = ?');
    $st->execute([$siteId, $key]);
    $v = $st->fetchColumn();
    return $v === false ? '' : (string) $v;
}

exit($fails ? 1 : 0);
