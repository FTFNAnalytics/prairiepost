<?php
/** Inside the existing control-room section. No direct access or remote fetches. */
if (!defined('PP_ROOT') || !pp_is_hub() || !is_editor($user ?? null)) {
    http_response_code(404);
    exit;
}
require_once PP_ROOT . '/app/paper-health.php';
$watchNow = time();
$cache = setting_json('paper_watch');
$activity = pp_health_activity($watchNow);
$policies = pp_config('paper_watch_policy', []);
$checks = [];
$needed = $waiting = 0;
foreach (pp_health_roster() as $key => $site) {
    $policy = $policies[$key] ?? [];
    $home = 'https://' . $site['host'] . $site['path'];
    $sample = ($cache[$key]['home'] ?? '') === $home ? $cache[$key] : [];
    $id = $site['id'];
    $cms = $id ? (int) strtotime($published[$id]['t'] ?? '') : null;
    $due = pp_health_due($site, $policy, $watchNow);
    $flags = pp_health_flags($sample, $cms, $watchNow, $due, (int) ($policy['lead_hours'] ?? 24));
    if ($site['host'] === '') {
        $flags[] = 'Missing hostname';
    }
    $level = !$flags ? 2 : ($flags === ['Awaiting check'] ? 1 : 0);
    $needed += (int) ($level === 0);
    $waiting += (int) ($level === 1);
    $checks[] = compact('key','site','sample','flags','level','home','cms','due');
}
usort($checks, static fn ($a, $b) => [$a['level'], $a['site']['name']] <=> [$b['level'], $b['site']['name']]);
?>
<style>
#paper-health .ph-scroll{overflow:auto;max-height:68vh}
#paper-health .tbl{min-width:850px}
#paper-health thead{position:sticky;top:0;background:var(--color-surface);z-index:1}
#paper-health .ph-filters{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin:14px 0}
#paper-health .ph-filters>*{margin:0}
#paper-health .ph-filters input[type=search],#paper-health .ph-filters select{border:1px solid #99a9af;border-radius:5px;padding:7px 10px;max-width:100%}
#paper-health [data-review="1"] td:nth-child(2){color:var(--color-accent-700);font-weight:600}
#paper-health summary{cursor:pointer}
#paper-health details{max-width:300px;overflow-wrap:anywhere}
#paper-health .ph-label{display:none}
@media(max-width:760px){
  #paper-health .ph-scroll{max-height:75vh}
  #paper-health .tbl{min-width:0}
  #paper-health thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
  #paper-health .tbl,#paper-health tbody{display:block}
  #paper-health tr:not([hidden]){display:block;border-top:1px solid #97aeb5;padding:10px 0}
  #paper-health .tbl td{display:block;padding:4px 0;border:0;white-space:normal}
  #paper-health .ph-label{display:inline-block;min-width:7.5em;font-size:12px;opacity:.8}
  #paper-health td br{display:none}
  #paper-health details br{display:block}
  #paper-health .ph-filters{gap:9px}
}
</style>
<div class="panel" id="paper-health">
  <h2>Paper health</h2>
  <p><span class="chip <?= $needed ? 'chip--used' : 'chip--ok' ?>"><?= $needed ?> to review</span>
    <span class="chip chip--draft"><?= $waiting ?> awaiting a check</span>
    <?= count($checks) ?> editions · <a href="social.php">Social desk</a> · <a href="analytics.php">Audience</a></p>
  <p class="help">The watch checks up to five editions every five minutes. Times below are local to each edition.
    Open a paper for feed, image and outreach details. A dash means no evidence.</p>
  <div class="ph-filters">
  <label>Find a paper <input type="search" id="ph-search" placeholder="Paper or domain"></label>
  <label><input type="checkbox" id="ph-filter"> Needs review only</label>
  <label>Outreach <select id="ph-outreach"><option value="">All</option><option value="share">Missing share links</option><option value="ads">Missing advertising link</option><option value="social">No recent social record</option></select></label>
  <p id="ph-count" class="help" aria-live="polite"></p>
  </div>
  <div class="ph-scroll">
  <table class="tbl">
    <thead><tr><th>Paper and checks</th><th>Review</th><th>Last story</th><th>Public lead</th>
      <th>Social record</th><th>Sessions · 7d</th><th>Checked</th></tr></thead>
    <tbody>
    <?php foreach ($checks as $item):
        $site = $item['site'];
        $sid = $site['id'];
        $stat = $activity[$sid] ?? [];
        $r = $item['sample'];
        $zone = new DateTimeZone($site['zone']);
        $stamp = static fn ($ts) => $ts ? (new DateTimeImmutable('@' . $ts))->setTimezone($zone)->format('M j H:i') : '—';
        $lead = pp_check_local_url($site['host'], $r['lead'] ?? '');
        $feed = pp_check_local_url($site['host'], $r['feed'] ?? '');
        $front = pp_check_local_url($site['host'], $item['home']);
        $yesNo = static fn ($v) => $v === null ? '—' : ($v ? 'seen' : 'not seen');
    ?>
      <tr data-gaps="<?= ($r['share'] ?? null) === false ? 'share ' : '' ?><?= ($r['ads'] ?? null) === false ? 'ads ' : '' ?><?= $sid && strtotime($stat['social'] ?? '') < $watchNow - 7 * 86400 ? 'social' : '' ?>" data-review="<?= (int) ($item['level'] === 0) ?>" data-name="<?= e($site['name'] . ' ' . $site['host']) ?>">
        <td><details>
          <summary><strong><?= e($site['name']) ?></strong></summary>
          <?php if ($front): ?><a href="<?= e($front) ?>"><?= e($site['host']) ?></a><?php endif; ?>
          <br><?= e($site['zone']) ?> · Cutoff <?= e($stamp($item['due'])) ?>
          <br><?php if ($feed): ?><a href="<?= e($feed) ?>">RSS</a><?php else: ?>RSS<?php endif; ?>
          <?= e($stamp($r['latest'] ?? null)) ?> · <?= $r['recent'] ?? '—' ?> items seen in 24h
          <br>Front image <?= e($r['homeImage'] ?? '—') ?> · Lead image <?= e($r['leadImage'] ?? '—') ?>
          <br>Share links <?= $yesNo($r['share'] ?? null) ?> · Advertising link <?= $yesNo($r['ads'] ?? null) ?>
          <?php if ($sid): ?><br><?= (int) ($published[$sid]['n'] ?? 0) ?> published · <?= $subs[$sid] ?? 0 ?> subscribers
          <br>Last newsletter <?= e($editions[$sid] ?? '—') ?> · Analytics <?= (int) ($stat['days'] ?? 0) ?>/14 days<?php endif; ?>
        </details></td>
        <td><?php if (!$item['flags']): ?><span class="chip chip--ok">Current</span><?php endif; ?>
            <?php foreach ($item['flags'] as $flag): ?><div><?= e($flag) ?></div><?php endforeach; ?></td>
        <td><span aria-hidden="true" class="ph-label">Last story</span><?= e($stamp($item['cms'] ?? $r['latest'] ?? null)) ?> <br><small><?= $sid ? 'CMS' : 'RSS' ?></small></td>
        <td><span aria-hidden="true" class="ph-label">Lead</span><?php if ($lead): ?><a href="<?= e($lead) ?>"><?= $r['leadTime'] ? e($stamp($r['leadTime'])) : 'Story' ?></a><?php else: ?>—<?php endif; ?></td>
        <td><span aria-hidden="true" class="ph-label">Social</span><?= e($stamp(strtotime($stat['social'] ?? ''))) ?></td>
        <td><span aria-hidden="true" class="ph-label">Sessions</span><?= isset($stat['sessions']) ? number_format($stat['sessions']) : '—' ?>
          <?php if (isset($stat['growth'])): ?> <br><?= sprintf('%+.1f%%', $stat['growth']) ?><?php endif; ?></td>
        <td><span aria-hidden="true" class="ph-label">Checked</span><?= isset($r['checked']) ? max(0, (int) (($watchNow - $r['checked']) / 60)) . 'm ago' : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="help">Social shows the last manual confirmation for an original story, without provider verification. The social filter looks back seven days.
    Sessions compare two complete weeks through yesterday on the network clock.
    Separate publishing systems supply public checks only.</p>
</div>
<script>
(() => {
  const panel = document.getElementById('paper-health');
  const query = panel.querySelector('#ph-search');
  const review = panel.querySelector('#ph-filter');
  const filter = () => {
    let visible = 0;
    const gap = panel.querySelector('#ph-outreach').value;
    for (const row of panel.querySelectorAll('tr[data-name]')) {
      row.hidden = (gap && !row.dataset.gaps.split(' ').includes(gap)) || (review.checked && row.dataset.review !== '1') ||
        !row.dataset.name.toLowerCase().includes(query.value.trim().toLowerCase());
      if (!row.hidden) visible++;
    }
    panel.querySelector('#ph-count').textContent = visible + ' editions shown';
  };
  query.addEventListener('input', filter);
  review.addEventListener('change', filter);
  panel.querySelector('#ph-outreach').addEventListener('change', filter);
  filter();
})();
</script>
