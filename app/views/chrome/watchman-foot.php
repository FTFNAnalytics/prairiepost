<footer class="ww-foot">
  <div class="cols">
    <div>
      <a class="ww-lock" href="<?= e(url('')) ?>">
        <img src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="50" height="50">
        <span class="ww-name"><span class="top">The Winnipeg</span><span class="mid">Watchman</span><span class="sub"><?= e(setting('tagline', 'Eyes on the Forks. Accountable to Winnipeg.')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B2C4C4"><?= e(setting('footer_line', 'Independent civic watchdog reporting for Winnipeg and Manitoba. On the record.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Morning Watch')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'The Winnipeg Watchman')) ?></span><span class="strong">WINNIPEG · MANITOBA</span></div>
</footer>
</body></html>
