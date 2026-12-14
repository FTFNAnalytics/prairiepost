<footer class="ptg-foot">
  <div class="cols">
    <div>
      <a class="ptg-lock" href="<?= e(url('')) ?>">
        <img class="mark" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="42" height="56">
        <span class="ptg-name"><span class="top">Portage</span><span class="mid">Press <img class="maple" src="<?= e(site_asset('maple.svg')) ?>" alt=""></span><span class="sub"><?= e(setting('tagline', 'Local News. Winnipeg Matters.')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D0"><?= e(setting('footer_line', 'Independent local reporting for Winnipeg and Manitoba.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Portage Morning')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'Portage Press')) ?></span><span class="strong">WINNIPEG · MANITOBA</span></div>
</footer>
</body></html>
