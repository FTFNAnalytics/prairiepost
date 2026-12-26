<?php
/**
 * The watch — the hub's own five-minute patrol (via cron/run.php watch).
 * It checks what a person would check: does every masthead answer, are
 * the TLS certificates comfortably far from expiry, are the cron jobs
 * actually running, is the wire fresh, is the nightly backup recent, is
 * anyone hammering the sign-in form. The findings land in one snapshot
 * setting (the dashboard reads it) and, when something is wrong and an
 * alert address is configured, one damped email — never a flood.
 *
 * Run from the shell:  PP_SITE=civismedia php cron/run.php watch
 */
if (!defined('PP_ROOT')) {
    require dirname(__DIR__) . '/app/bootstrap.php';
}
if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}
if (!pp_is_hub()) {
    exit("The watch runs on the hub — PP_SITE=civismedia.\n");
}

$problems = [];
$snapshot = ['at' => now(), 'domains' => [], 'certs' => [], 'jobs' => [], 'backup' => null, 'login_failures' => 0, 'wire_fresh' => true];

/* -- 1 · Every masthead answers ------------------------------------------ */
// The original papers carry their hostname in sites.domain; every paper
// launched since Phase 1 records it only in the domains table, which is
// what the request resolver actually uses. Reading sites.domain alone
// therefore made the watch blind to each new paper at birth — six of
// fifteen went unmonitored. Read both, preferring the resolver's truth,
// and take the bare hostname where a site also registers its www form.
$domains = [];
foreach (db()->query('SELECT slug, domain FROM sites ORDER BY id') as $site) {
    if (trim((string) $site['domain']) !== '') {
        $domains[$site['slug']] = trim((string) $site['domain']);
    }
}
foreach (db()->query('SELECT site_slug, hostname FROM domains ORDER BY LENGTH(hostname), hostname') as $d) {
    $slug = (string) $d['site_slug'];
    if (!isset($domains[$slug])) {
        $domains[$slug] = trim((string) $d['hostname']);
    }
}
require_once PP_ROOT . '/app/watch.php';
$probed = pp_watch_probe_domains($domains, 10, 12, 'https');
foreach ($domains as $slug => $domain) {
    $code = (int) ($probed[$domain] ?? 0);
    $snapshot['domains'][$domain] = $code;
    if ($code !== 200) {
        $problems[] = "$domain answers $code";
    }
    if ($code === 0) {
        continue; // unreachable host: skip redundant 5s TLS handshake timeout
    }

    // Certificate expiry, while we're here (best effort, never a fatal).
    $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'SNI_enabled' => true, 'verify_peer' => false, 'verify_peer_name' => false]]);
    $sock = @stream_socket_client("ssl://$domain:443", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
    if ($sock) {
        $cert = stream_context_get_params($sock)['options']['ssl']['peer_certificate'] ?? null;
        if ($cert && ($parsed = openssl_x509_parse($cert))) {
            $days = (int) floor((($parsed['validTo_time_t'] ?? 0) - time()) / 86400);
            $snapshot['certs'][$domain] = $days;
            if ($days < 14) {
                $problems[] = "$domain certificate expires in {$days}d";
            }
        }
        fclose($sock);
    }
}

/* -- 2 · The crons are actually running ----------------------------------- */
$expect = ['monitor' => 2 * 3600 + 900, 'agents' => 35 * 60, 'analytics' => 26 * 3600, 'weather' => 2 * 3600];
$latest = pp_ops_latest();
foreach ($expect as $job => $maxAge) {
    $run = $latest[$job] ?? null;
    $age = $run ? time() - strtotime((string) $run['started_at']) : null;
    $snapshot['jobs'][$job] = [
        'ok'  => $run ? (bool) $run['ok'] : null,
        'age' => $age,
    ];
    if (!$run) {
        // Not a problem yet: right after a deploy, a nightly job simply
        // hasn't had its first turn. If the cron file itself is broken,
        // monitor/agents go stale within the hour and raise the alarm.
        echo "note: cron '$job' has no wrapper record yet (first run pending)\n";
    } elseif ($age > $maxAge) {
        $problems[] = "cron '$job' last ran " . round($age / 3600, 1) . "h ago";
    } elseif (!$run['ok']) {
        $problems[] = "cron '$job' failed on its last run";
    }
}

/* -- 3 · The wire is fresh (covers all the papers' fetch crons at once) --- */
$last = (string) (db()->query('SELECT MAX(fetched_at) FROM news_items')->fetchColumn() ?: '');
if ($last !== '' && strtotime($last) < time() - 26 * 3600) {
    $snapshot['wire_fresh'] = false;
    $problems[] = 'no paper has fetched wire items in over a day';
}

/* -- 4 · Last night's backup happened ------------------------------------- */
$stateFile = setting('backup_state_file', '/var/backups/civis/state.json');
if (is_readable($stateFile)) {
    $state = json_decode((string) file_get_contents($stateFile), true) ?: [];
    // finished_epoch is timezone-proof; finished_at is only the fallback
    // (and can skew when the box clock and app timezone disagree).
    $age = isset($state['finished_epoch']) ? max(0, time() - (int) $state['finished_epoch'])
         : (isset($state['finished_at']) ? max(0, time() - strtotime((string) $state['finished_at'])) : null);
    $snapshot['backup'] = ['ok' => (bool) ($state['ok'] ?? false), 'age' => $age, 'db_bytes' => $state['db_bytes'] ?? null];
    if (empty($state['ok'])) {
        $problems[] = 'the last backup FAILED — see /var/log/civis/backup.log';
    } elseif ($age !== null && $age > 26 * 3600) {
        $problems[] = 'no backup in ' . round($age / 3600) . 'h';
    }
    // ok:true means a LOCAL set published; a failed off-site transfer must
    // not hide behind it.
    if (!empty($state['ok']) && str_contains((string) ($state['offsite'] ?? ''), 'FAILED')) {
        $problems[] = 'backup off-site transfer FAILED — the only copies are on this box';
    }
}
// No state file = backups not set up yet; the dashboard says so quietly.

/* -- 5 · Someone hammering the door ---------------------------------------- */
$stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE succeeded = 0 AND created_at > ?');
$stmt->execute([date('Y-m-d H:i:s', time() - 3600)]);
$failures = (int) $stmt->fetchColumn();
$snapshot['login_failures'] = $failures;
if ($failures >= 30) {
    $problems[] = "$failures failed sign-ins in the last hour";
}

// Keep editorial findings on the dashboard. A missed edition must not mask a
// backup failure or use up the existing infrastructure email cooldown.
try {
    require_once PP_ROOT . '/app/paper-health.php';
    echo 'paper checks: ' . pp_health_tick() . "\n";
} catch (Throwable $e) {
    $problems[] = 'paper health collector failed (' . get_class($e) . ')';
}

/* -- Report ----------------------------------------------------------------- */
set_setting('ops_snapshot', json_encode($snapshot, JSON_UNESCAPED_SLASHES));

foreach ($snapshot['domains'] as $d => $c) {
    echo str_pad((string) $c, 4), $d, isset($snapshot['certs'][$d]) ? '  cert ' . $snapshot['certs'][$d] . 'd' : '', "\n";
}
if ($problems) {
    // ERROR lines make run.php file this pass as failed — by design.
    foreach ($problems as $p) {
        echo "ERROR $p\n";
    }
} else {
    echo "all quiet: " . count($domains) . " domains up, crons on time\n";
}

/* -- One damped alert email, if configured ---------------------------------- */
$to = trim(setting('ops_alert_email'));
if ($problems && $to !== '') {
    $lastAlert = (int) (setting('ops_last_alert') ?: 0);
    if (time() - $lastAlert > 6 * 3600) {
        $body = '<p>The Civis Media watch found:</p><ul>';
        foreach ($problems as $p) {
            $body .= '<li>' . e($p) . '</li>';
        }
        $body .= '</ul><p>Details: <a href="' . e(site_url()) . '/admin/ops.php">the ops page</a>. '
               . 'This alert repeats at most every six hours while trouble persists.</p>';
        $err = pp_send_mail($to, '[Civis watch] ' . count($problems) . ' problem(s) on the network', $body);
        if ($err === null) {
            set_setting('ops_last_alert', (string) time());
            echo "alert emailed to $to\n";
        } else {
            echo "alert email failed: $err\n";
        }
    } else {
        echo "alert damped (last sent " . round((time() - $lastAlert) / 60) . "m ago)\n";
    }
}
