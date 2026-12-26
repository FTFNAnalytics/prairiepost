<?php
/** Exercise the production selectors and renderer on disposable fixtures. Never fetch public URLs. */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/lib/fixture.php';
$fx = pp_fixture_create('paper-health');
register_shutdown_function(static fn () => pp_fixture_destroy($fx));
pp_fixture_prepare($fx);
putenv("PP_CONFIG={$fx['config']}");
putenv('PP_SITE=prairiedispatch');
define('PP_TEST_BOOT', 1);
require dirname(__DIR__) . '/app/bootstrap.php';
require PP_ROOT . '/app/paper-health.php';
require PP_ROOT . '/app/views/ui.php';
function expect_health(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}
$pdo = pp_fixture_connect($fx);
$now = time();
$site = ['host'=>'local.test','path'=>'/','feed'=>'/feed/','zone'=>'America/Toronto'];
$fake = static function ($url, $role) use ($now) {
    $date = gmdate(DATE_RSS, $now - 3600);
    $tomorrow = gmdate(DATE_RSS, $now + 86400);
    $old = gmdate(DATE_ATOM, $now - 3 * 86400);
    $head = "<html><head><title>Local</title><meta name='description' content='Local news'>
        <link rel='canonical' href='$url'><meta property='og:url' content='$url'>
        <meta property='og:type' content='article'><meta name='twitter:card' content='summary_large_image'>
        <meta property='og:description' content='Local news'><meta property='og:title' content='Local'>
        <meta property='og:image' content='https://local.test/image.png'>";
    return match ($role) {
        'feed' => "<rss><channel><item><pubDate>$tomorrow</pubDate></item><item><pubDate>$date</pubDate></item></channel></rss>",
        'home' => $head . "</head><body><a href='/story/ticker'>Tick</a><h1><a href='/story/real'>Lead</a></h1><a href='/ad'>Annoncez chez nous</a></body></html>",
        'lead' => $head . "<script type='application/ld+json'>{\"@type\":\"NewsArticle\",\"datePublished\":\"$old\"}</script></head>
             <body><a href='https://bsky.app/intent/compose'>Bluesky</a></body></html>",
        'robots.txt' => "User-agent: *\nAllow: /",
        'sitemap.xml' => '<urlset><url><loc>https://local.test/</loc></url></urlset>',
        default => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='),
    };
};
$r = pp_check_public($site, $fake, $now);
expect_health($r['lead'] === 'https://local.test/story/real' && $r['share'] && $r['ads'], 'lead selection and controls');
expect_health($r['recent'] === 1 && $r['latest'] === $now - 3600, 'future RSS ignored');
expect_health(pp_health_flags($r, null, $now, $now - 86400) === ['Older lead, newer stories'], 'fresh RSS does not hide a stale lead');
expect_health(pp_health_flags($r, null, $now, $now - 86400, 0) === [], 'deliberate pin');
expect_health(in_array('Check overdue', pp_health_flags($r, null, $now + 7500, null)), 'stale collector');
expect_health(pp_health_flags([], 0, $now, $now - 86400) === ['No published stories','Awaiting check'], 'empty edition');
$bad = pp_check_public($site, static fn ($url,$role) => $role === 'home' ? $fake($url,$role) : '<html><title>Just a moment...</title></html>', $now);
expect_health(!$bad['latest'] && !$bad['sitemap'] && $bad['leadMeta'] === null && $bad['homeImage'] === 'failed', 'challenge page cannot count as RSS, story, sitemap or image');
foreach (['//other.test/a', 'https://local.test@other.test/','https://local.test:4443/x','http://local.test/x', 'javascript:alert(1)'] as $unsafe) {
    expect_health(pp_check_local_url($site['host'], $unsafe) === null, 'reject untrusted URL');
}
$friday = strtotime('2026-12-25 14:00:00 America/Toronto');
$policy = ['days'=>[1,2,3,4,5], 'hour'=>12, 'skip'=>['2026-12-25']];
expect_health(pp_health_due($site, $policy, $friday + 2 * 86400) === strtotime('2026-12-24 00:00 America/Toronto'), 'weekend and holiday');
$id = current_site_id();
$pdo->prepare('INSERT INTO sites (name,slug,created_at) VALUES (?,?,?)')->execute(['Other','other',now()]);
$other = (int) $pdo->query("SELECT id FROM sites WHERE slug='other'")->fetchColumn();
$pdo->prepare('INSERT INTO domains (site_slug,hostname,created_at) VALUES (?,?,?)')->execute(['other','local.test',now()]);
expect_health(pp_site_domain($other) === 'local.test', 'canonical host from domains mapping');
$put = static function ($slug,$seconds,$placement) use ($id,$now,$pdo) {
    $pdo->prepare("INSERT INTO posts (title,slug,body,status,published_at,created_at,updated_at)
        VALUES (?,?,'Test','published',?,?,?)")->execute([$slug,$slug,date('Y-m-d H:i:s',$now - $seconds),now(),now()]);
    $q = $pdo->prepare('SELECT id FROM posts WHERE slug=?');
    $q->execute([$slug]);
    $pid = (int) $q->fetchColumn();
    $pdo->prepare('INSERT INTO post_sites (post_id,site_id,placement) VALUES (?,?,?)')->execute([$pid,$id,$placement]);
    return $pid;
};
$pdo->prepare("UPDATE posts SET status='draft' WHERE id IN (SELECT post_id FROM post_sites WHERE site_id=?)")->execute([$id]);
$old = $put('health-old', 172800, 'hero');
$new = $put('health-new', 3600, '');
$put('health-future', -3600, '');
expect_health((int) featured_post()['id'] === $new, 'expired lead, future story excluded');
$GLOBALS['pp_config']['paper_watch_policy']['prairiedispatch'] = ['lead_hours'=>0];
expect_health((int) featured_post()['id'] === $old, 'placement preserved');
$pdo->prepare('INSERT INTO post_sites (post_id,site_id) VALUES (?,?)')->execute([$new,$other]);
$pdo->prepare('UPDATE posts SET canonical_site_id=? WHERE id=?')->execute([$other,$new]);
pp_social_save($new, 'x', ['is_posted'=>1]);
$pdo->prepare('UPDATE social_shares SET posted_at=? WHERE post_id=?')->execute([date('Y-m-d H:i:s',$now - 60),$new]);
$q = $pdo->prepare('INSERT INTO site_metrics_daily (site_id,day,sessions) VALUES (?,?,?)');
for ($i=1; $i<=14; $i++) {
    $q->execute([$id,date('Y-m-d',strtotime("-$i days",$now)),$i>7 ? 2 : 3]);
}
$q->execute([$other,date('Y-m-d',strtotime('-1 day',$now)),42]);
$stats = pp_health_activity($now);
expect_health(isset($stats[$other]['social']) && !isset($stats[$id]['social']), 'social confirmation attributed once');
expect_health($stats[$id]['growth'] === 50.0 && !isset($stats[$other]['growth']), 'only compare complete weeks');
ob_start();
pp_story_share_links('https://local.test/story/demo','A & B');
$links = ob_get_clean();
expect_health(str_contains($links,'A+%26+B') && substr_count($links,'id="copylink"') === 1, 'one escaped share row');
echo "Paper health checks passed\n";
