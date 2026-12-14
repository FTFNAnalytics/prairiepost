<footer class="tt-foot">
  <div class="cols">
    <div>
      <a class="tt-lock" href="<?= e(url('')) ?>">
        <img class="mark" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="36" height="58">
        <span class="tt-name"><span class="top">Tri Cities</span><span class="mid">Torch</span><span class="sub"><?= e(setting('tagline', 'Coquitlam · Port Coquitlam · Port Moody')) ?></span></span>
      </a>
      <p style="margin:12px 0 0;font-size:14px;color:#B8C4D0"><?= e(setting('footer_line', 'Independent local journalism for Coquitlam, Port Coquitlam and Port Moody.')) ?></p>
    </div>
    <div><h4>Desks</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Newsroom</h4><a href="<?= e(url('about')) ?>">About</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('tips')) ?>">Send a tip</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
    <div><h4>Connect</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Tri-Cities Morning')) ?></a><a href="<?= e(url('feed/')) ?>">RSS Feed</a><a href="<?= e(url('search')) ?>">Search</a></div>
  </div>
  <div class="legal"><span>&copy; <?= date('Y') ?> <?= e(setting('site_title', 'Tri Cities Torch')) ?></span><span class="strong">COQUITLAM · PORT COQUITLAM · PORT MOODY</span></div>
</footer>
</body></html>
