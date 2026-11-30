<?php
/**
 * The pages every paper shares, in a French paper's language: the
 * corrections file, search, the newsletter archive and its signup, and
 * the shared byline (dateline(), time_label()). On a disposable database
 * and over real HTTP.
 *
 * - On Le Memphré (palette "lang": "fr") each page prints its French
 *   words, French dates and French bylines, and none of the English.
 * - On the flagship the same pages print the English they always did
 *   (tools/baseline.sh holds them byte for byte; this holds the words).
 * - The table itself: every key these pages and the French papers'
 *   templates pass to pp_t() has a French value, and each value keeps
 *   its key's markup and placeholders, since the shared pages print it as
 *   HTML and fill it with sprintf().
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require __DIR__ . '/lib/fixture.php';
$fx = pp_fixture_create('french-pages');
pp_fixture_prepare($fx);
$work = $fx['work'];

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

/* --- The table ---------------------------------------------------------------- */

$fr = require $root . '/app/lang/fr.php';

/** Every literal key a file passes to pp_t(). */
$keysIn = static function (string $file): array {
    $src = (string) file_get_contents($file);
    preg_match_all('/pp_t\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'\s*\)/', $src, $single);
    preg_match_all('/pp_t\(\s*"((?:[^"\\\\]|\\\\.)*)"\s*\)/', $src, $double);
    return array_merge(
        array_map(static fn (string $k): string => strtr($k, ["\\'" => "'", '\\\\' => '\\']), $single[1]),
        array_map('stripcslashes', $double[1])
    );
};
$pages = ['corrections.php', 'search.php', 'newsletter.php', 'subscribe.php', 'tips.php'];
$files = array_merge(
    array_map(static fn (string $f): string => "$root/$f", $pages),
    glob("$root/app/views/chrome/{chutes,memphre,bleuetblanc}-*.php", GLOB_BRACE) ?: [],
    glob("$root/app/views/{front,article,section}-{chutes,memphre,bleuetblanc}.php", GLOB_BRACE) ?: []
);
ok(count($files) >= 17, 'the scan finds the shared pages and the three French papers\' templates (' . count($files) . ' files)');
foreach ($files as $f) {
    $keys = $keysIn($f);
    $missing = array_values(array_unique(array_filter($keys, static fn (string $k): bool => !array_key_exists($k, $fr))));
    ok($missing === [], basename($f) . ': every pp_t() key has a French value' . ($missing ? ' (missing: ' . json_encode($missing, JSON_UNESCAPED_UNICODE) . ')' : ''));
}
foreach (['By', 'Yesterday', 'Subscribe', 'Email address', 'you@example.com',
          "Nearly there — we've emailed you a confirmation link. One click and the next edition lands at 6 a.m.",
          "You're on the list. The next edition lands at 6 a.m."] as $k) {
    ok(isset($fr[$k]), "the shared helpers' \"$k\" has a French value");
}
foreach ($fr as $k => $v) {
    preg_match_all('/%[sd]/', $k, $pk);
    preg_match_all('/%[sd]/', $v, $pv);
    ok($pk[0] === $pv[0], "\"$k\": the French keeps its placeholders, in order");
    preg_match_all('/<[^>]*>/', $k, $tk);
    preg_match_all('/<[^>]*>/', $v, $tv);
    ok($tk[0] === $tv[0], "\"$k\": the French carries exactly its key's markup");
    ok(!preg_match('/&(?![a-z]+;|#\d+;)|"(?![^<]*>)/', strip_tags($v)), "\"$k\": the French has no bare & or \" to break an attribute");
    ok(!preg_match('/\s[?!;]|\x{202F}[?!;]/u', $v), "\"$k\": no space before ? ! or ; (OQLF)");
}

/* --- Over HTTP ---------------------------------------------------------------- */

putenv('PP_CONFIG=' . $fx['config']);
define('PP_TEST_BOOT', 1);
require $root . '/app/bootstrap.php';
$pdo = db();
echo 'engine: ', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME), ' (', basename($work), ")\n";

[$seedOut, $seedCode] = pp_fixture_tool($fx, 'tools/seed-launch.php', 'PP_SITE=memphre');
ok($seedCode === 0, "Le Memphré seeds its launch pack (exit $seedCode)") || print($seedOut . "\n");
$pdo->prepare('INSERT INTO domains (hostname, site_slug, created_at) VALUES (?,?,?)')->execute(['paper.test', 'prairiedispatch', now()]);

// One correction on each paper, so the corrections file has a row to date.
$correct = $pdo->prepare('UPDATE posts SET correction = ?, corrected_at = ? WHERE slug = ?');
$correct->execute(['Une précision a été ajoutée au deuxième paragraphe.', now(), 'memphre-notre-fonctionnement']);
ok($correct->rowCount() === 1, 'a Memphré launch note carries a correction');
$flagship = (string) $pdo->query("SELECT p.slug FROM posts p JOIN post_sites ps ON ps.post_id = p.id JOIN sites s ON s.id = ps.site_id
    WHERE s.slug = 'prairiedispatch' AND p.status = 'published' ORDER BY p.id LIMIT 1")->fetchColumn();
$correct->execute(['A detail in the second paragraph was clarified.', now(), $flagship]);
ok($flagship !== '' && $correct->rowCount() === 1, 'a flagship story carries a correction');

$port = 8960 + random_int(0, 150);
$serverPid = (int) trim((string) shell_exec('cd ' . escapeshellarg($root) . ' && PP_CONFIG=' . escapeshellarg($fx['config']) . ' '
    . escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' router.php >' . escapeshellarg("$work/server.log") . ' 2>&1 & echo $!'));
usleep(700000);
register_shutdown_function(function () use ($serverPid, $fx) {
    if ($serverPid) {
        @posix_kill($serverPid, 15);
    }
    pp_fixture_destroy($fx);
});

/** GET $path on $host: [status, body]. */
function page(int $port, string $host, string $path): array
{
    $ch = curl_init('http://127.0.0.1:' . $port . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false,
                            CURLOPT_HTTPHEADER => ['Host: ' . $host]]);
    $body = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$code, $body];
}

$N = "\u{00A0}";
$intl = class_exists('IntlDateFormatter');
$mois = '(janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)';
// English that must never print on a French paper's shared pages.
$english = ['The corrections file', 'The record', 'tell the editors', 'first published', 'Search the archive', 'matching “',
            'Nothing in the archive', 'the archive</title>', 'No editions in the archive', '>Subscribe<', 'Email address',
            'Yesterday', '>By ', 'By La rédaction', ' a.m.', ' p.m.', 'One email a day', 'lands at 6', 'on the list', 'Done<'];
$leaks = static function (string $body) use ($english): array {
    return array_values(array_filter($english, static fn (string $s): bool => str_contains($body, $s)));
};
$fr_ok = static function (string $what, array $res, int $want, array $has, array $patterns = []) use ($leaks): void {
    [$code, $body] = $res;
    ok($code === $want, "Le Memphré $what answers $want (got $code)");
    foreach ($has as $s) {
        ok(str_contains($body, $s), "Le Memphré $what prints \"$s\"");
    }
    foreach ($patterns as $label => $re) {
        ok(preg_match($re, $body) === 1, "Le Memphré $what: $label");
    }
    $l = $leaks($body);
    ok($l === [], "Le Memphré $what prints no English" . ($l ? ' (found: ' . json_encode($l, JSON_UNESCAPED_UNICODE) . ')' : ''));
};

$memphre = 'lememphre.ca';

$fr_ok('/corrections', page($port, $memphre, '/corrections'), 200,
    ['<h1>Les corrections</h1>', '>Le registre<', 'dites-le à la rédaction</a>.', 'Toutes les corrections publiées par Le Memphré',
     'Une précision a été ajoutée au deuxième paragraphe.', 'Comment fonctionne Le Memphré'],
    $intl ? ['dates its correction in French' => "/Correction · \\d{1,2} $mois \\d{4}/u",
             'dates the story in French' => "/publié le \\d{1,2} $mois \\d{4}/u"] : []);

$fr_ok('/search?q=Memphré', page($port, $memphre, '/search?q=' . rawurlencode('Memphré')), 200,
    ['<h1>Chercher</h1>', '>Les archives<', 'placeholder="Une ville, un nom, un sujet…"', 'aria-label="Chercher dans les archives"',
     '<title>Recherche' . $N . ': Memphré — Le Memphré'],
    ['counts its results in French' => "/\\d+ articles? correspondant à «{$N}Memphré{$N}»\\./u",
     'signs each card in French' => '#<p class="byline">Par (La rédaction|Le comité de rédaction) · #u']
    + ($intl ? ['times each card in French' => "/<p class=\"byline\">Par [^<]+ · (\\d{1,2}\u{202F}h\u{202F}\\d{2}|Hier|\\d{1,2} $mois)<\\/p>/u"] : []));

$fr_ok('/search with no match', page($port, $memphre, '/search?q=zzqqxx'), 200,
    ["0 article correspondant à «{$N}zzqqxx{$N}».", "Rien dans les archives ne correspond à «{$N}zzqqxx{$N}»."]);

$fr_ok('/newsletter/', page($port, $memphre, '/newsletter/'), 200,
    ['>Infolettre<', '<title>L’infolettre du Memphré — les archives — Le Memphré', 'Aucune édition dans les archives pour l’instant',
     '>S’abonner</button>', 'aria-label="Adresse courriel"', 'placeholder="vous@example.com"']);

$fr_ok('/newsletter/confirm with a stale link', page($port, $memphre, '/newsletter/confirm?t=nope'), 200,
    ['<h1>Ce lien a expiré</h1>', 'Le lien de confirmation ne correspond à aucun abonnement en attente.', 'page de l’infolettre</a>']);

$fr_ok('/newsletter/unsubscribe with a stale link', page($port, $memphre, '/newsletter/unsubscribe?t=nope'), 200,
    ['<h1>C’est fait</h1>', "Ce lien ne correspond à aucun abonnement{$N}: rien n’a été modifié."]);

$fr_ok('/newsletter/2020-01-01', page($port, $memphre, '/newsletter/2020-01-01'), 404,
    ['<h1>Aucune édition ce jour-là</h1>', 'Aucune édition n’est partie le 2020-01-01.']);

$fr_ok('/subscribe', page($port, $memphre, '/subscribe'), 200,
    ['>Infolettre<', "Un courriel par jour. Désabonnez-vous en tout temps en répondant «{$N}stop{$N}»."]);

$fr_ok('/subscribe after signing up', page($port, $memphre, '/subscribe?subscribed=1'), 200,
    ["C’est fait. La prochaine édition arrive à 6{$N}h."]);

$fr_ok('/subscribe while confirming', page($port, $memphre, '/subscribe?subscribed=1&confirm=1'), 200,
    ["Presque terminé{$N}: nous vous avons envoyé un lien de confirmation par courriel."]);

/* --- The flagship keeps its English -------------------------------------------- */

$en_ok = static function (string $what, array $res, int $want, array $has, array $patterns = []): void {
    [$code, $body] = $res;
    ok($code === $want, "the flagship's $what answers $want (got $code)");
    foreach ($has as $s) {
        ok(str_contains($body, $s), "the flagship's $what still prints \"$s\"");
    }
    foreach ($patterns as $label => $re) {
        ok(preg_match($re, $body) === 1, "the flagship's $what: $label");
    }
};
$en_ok('/corrections', page($port, 'paper.test', '/corrections'), 200,
    ['<h1>The corrections file</h1>', '>The record<', "If you've caught an error, <a href=", '>tell the editors</a>.',
     'A detail in the second paragraph was clarified.'],
    ['dates it in English' => '/Correction · [A-Z][a-z]{2} \d{1,2}, \d{4}<\/span>/', 'says when it first ran' => '/ · first published [A-Z][a-z]{2} \d{1,2}, \d{4}<\/p>/']);
$en_ok('/search?q=the', page($port, 'paper.test', '/search?q=the'), 200,
    ['<h1>Search</h1>', 'placeholder="A town, a name, a crop…"', '>Search the archive</button>', 'matching “the”.'],
    ['signs its cards "By"' => '#<p class="byline">(?:[^<]* · )?By [^<]+</p>#']);
$en_ok('/newsletter/', page($port, 'paper.test', '/newsletter/'), 200,
    ['>Newsletter<', ' — the archive — ', 'No editions in the archive yet', '>Subscribe</button>', 'aria-label="Email address"']);
$en_ok('/newsletter/confirm with a stale link', page($port, 'paper.test', '/newsletter/confirm?t=nope'), 200,
    ['<h1>That link has expired</h1>', "The confirmation link didn't match a pending subscription."]);
$en_ok('/subscribe', page($port, 'paper.test', '/subscribe'), 200,
    ['One email a day. Unsubscribe any time by replying with the word “stop”.']);

exit($fails === 0 ? 0 : 1);
