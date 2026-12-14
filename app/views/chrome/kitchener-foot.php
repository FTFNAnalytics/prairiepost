<footer class="kn-foot">
  <div class="cols">
    <div>
      <a class="kn-lock" href="<?= e(url('')) ?>">
        <img class="mark" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="52" height="52">
        <span class="kn-name"><span class="top">The Kitchener</span><span class="mid">Chronicle</span><span class="sub"><?= e(setting('tagline', 'Kitchener · Waterloo · Ontario')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D0"><?= e(setting('footer_line', 'Independent local reporting for Kitchener, Waterloo, Cambridge and Waterloo Region.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Grand River Morning')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'The Kitchener Chronicle')) ?></span><span class="strong">KITCHENER · WATERLOO · ON</span></div>
</footer>
</body></html>
