</main>
<footer class="bdn-foot">
  <div class="cols">
    <div>
      <a class="bdn-lock" href="<?= e(url('')) ?>">
        <img src="<?= e(site_asset('mark.svg')) ?>" alt="" width="50" height="50">
        <span class="bdn-name"><span class="top">The Brandon</span><span class="mid">Bulletin</span><span class="sub"><?= e(setting('tagline', 'News with heart. Rooted in place.')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#2C2410"><?= e(setting('footer_line', 'Independent news for Brandon and Southwest Manitoba. Trusted. Local. Rooted in the Prairie.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Wheat City Brief')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'The Brandon Bulletin')) ?></span><span class="strong">BRANDON · WESTMAN · MB</span></div>
</footer>
</body></html>
