<footer class="ga-foot">
  <div class="cols">
    <div>
      <a class="ga-lock" href="<?= e(url('')) ?>">
        <img src="<?= e(site_asset('mark.svg')) ?>" alt="" width="48" height="48">
        <span class="ga-name"><span class="top">Grande Prairie</span><span class="mid">Gazette</span><span class="sub"><?= e(setting('tagline', "Peace Country's daily")) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D4"><?= e(setting('footer_line', 'Independent local reporting for Grande Prairie, the County and the Peace Country.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Morning Aurora')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'Grande Prairie Gazette')) ?></span><span class="strong">GRANDE PRAIRIE · PEACE COUNTRY · AB</span></div>
</footer>
</body></html>
