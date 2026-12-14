<footer class="ss-foot">
  <div class="cols">
    <div>
      <a class="ss-lock" href="<?= e(url('')) ?>">
        <img class="mark" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="44" height="54">
        <span class="ss-name"><span class="top">The Surrey</span><span class="mid">Standard</span><span class="sub"><?= e(setting('tagline', 'News that matters. Stories that connect.')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D0"><?= e(setting('footer_line', 'Independent local journalism for Surrey and the Fraser Valley.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_t(pp_desk_label($cat['slug'], $cat['name']))) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'Stay in the Know')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'The Surrey Standard')) ?></span><span class="strong">SURREY · FRASER VALLEY · BC</span></div>
</footer>
</body></html>
