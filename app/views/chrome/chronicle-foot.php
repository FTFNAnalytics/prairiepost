<footer class="kc-foot">
  <div class="cols">
    <div>
      <a class="kc-lock" href="<?= e(url('')) ?>">
        <img src="<?= e(site_asset('bear-crest.png')) ?>" alt="" width="50" height="50">
        <span class="kc-name"><span class="top">Kermode</span><span class="mid">Chronicle</span><span class="sub"><?= e(setting('tagline', 'Reporting from the coast and the interior')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C8C2"><?= e(setting('footer_line', 'Published on the territories of the Lekwungen-speaking peoples.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Coast Report')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'Kermode Chronicle')) ?></span><span class="strong">COAST · INTERIOR · BC</span></div>
</footer>
</body></html>
