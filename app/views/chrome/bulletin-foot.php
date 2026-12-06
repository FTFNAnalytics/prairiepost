</main>
<footer class="bb-foot">
  <div class="cols">
    <div>
      <a class="bb-lock" href="<?= e(url('')) ?>">
        <img src="<?= e(site_asset('mark.svg')) ?>" alt="" width="50" height="50">
        <span class="bb-name"><span class="top">The Brampton</span><span class="mid">Bulletin</span><span class="sub"><?= e(setting('tagline', "Brampton first. The GTA in full.")) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D0"><?= e(setting('footer_line', "Brampton City Hall, Peel courts, transit, housing and GTA reporting every weekday morning.")) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_t(pp_desk_label($cat['slug'], $cat['name']))) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>">Newsletter</a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', "The Brampton Bulletin")) ?></span><span class="strong">BRAMPTON · PEEL · ON</span></div>
</footer>
</body></html>
