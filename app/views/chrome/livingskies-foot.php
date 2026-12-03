<?php
/* Living Skies Ledger — footer chrome (Toronto Telegraph style, Dec 2026). */
?>
</main>
<footer class="lsl-foot">
  <div class="cols">
    <div>
      <a class="lsl-lock" href="/">
        <img src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
        <span class="lsl-name"><span class="top">Living Skies</span><span class="mid">Ledger</span><span class="sub"><?= e(setting('tagline')) ?></span></span>
      </a>
      <p style="font-size:14px;line-height:1.6;margin-top:10px"><?= e(setting('footer_line', setting('tagline'))) ?></p>
    </div>
    <div>
      <h4>Sections</h4>
      <?php foreach (pp_nav_categories() as $cat): ?>
      <a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h4>The Ledger</h4>
      <a href="<?= e(url('tips')) ?>">News tips</a>
      <a href="<?= e(url('corrections')) ?>">Corrections</a>
      <a href="<?= e(url('standards')) ?>">Editorial standards</a>
      <a href="<?= e(url('search')) ?>">Search the archive</a>
      <a href="/admin/">Newsroom sign-in</a>
    </div>
    <div>
      <h4>Follow</h4>
      <a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Grid Road Brief')) ?></a>
      <a href="<?= e(url('feed/')) ?>">RSS</a>
      <a href="<?= e(url('privacy')) ?>">Privacy</a>
    </div>
  </div>
  <div class="legal">
    <span>&copy; <?= e(date('Y')) ?> <?= e($siteTitle) ?> &middot; Saskatchewan &middot; Province-Wide</span>
    <span class="strong">Land of Living Skies &middot; Independent &middot; On the Ledger</span>
  </div>
</footer>
</body>
</html>
