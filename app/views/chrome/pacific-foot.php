<footer class="pf-foot">
  <div class="cols">
    <div>
      <a class="pf-lock" href="<?= e(url('')) ?>">
        <img class="mark" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="52" height="52">
        <span class="pf-name"><span class="top">The Pacific</span><span class="mid">Post</span><span class="sub"><?= e(setting('tagline', 'Your source for B.C. news')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D0"><?= e(setting('footer_line', 'Independent journalism for British Columbia — from the Pacific coast to the interior.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_t(pp_desk_label($cat['slug'], $cat['name']))) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Pacific Morning')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'The Pacific Post')) ?></span><span class="strong">BRITISH COLUMBIA · CANADA</span></div>
</footer>
</body></html>
