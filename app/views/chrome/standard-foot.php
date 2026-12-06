</main>
<footer class="std-foot">
  <div class="cols">
    <div>
      <a class="std-lock" href="<?= e(url('')) ?>">
        <img src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="50" height="50">
        <span class="std-name"><span class="top">The Sudbury</span><span class="mid">Standard</span><span class="sub"><?= e(setting('tagline', "Opinion and argument from the Nickel City")) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D0"><?= e(setting('footer_line', "Sudbury council, mining, housing and civic debate every weekday morning.")) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>">Newsletter</a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', "The Sudbury Standard")) ?></span><span class="strong">SUDBURY · ONTARIO</span></div>
</footer>
</body></html>
