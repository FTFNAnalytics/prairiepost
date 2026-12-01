<?php
/* Terminal City Times — footer chrome. Toronto Telegraph's footer band in
   Terminal City's own identity (1 Dec 2026): the ink ground, the reversed
   station roundel (mark-reversed.svg) and the wordmark in cream, with the
   aged gold on the column heads. Closes <main> and the document. */
?>
</main>
<footer class="tc-foot">
  <div class="cols">
    <div>
      <a class="tc-lock" href="/" aria-label="<?= e($siteTitle) ?> — front page">
        <img class="mk" src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="" width="56" height="56">
        <span class="tc-name"><span class="wm"><span class="tct">Terminal City</span> Times</span><span class="sub"><?= e(setting('tagline')) ?></span></span>
      </a>
      <p style="font-size:14px;line-height:1.6;margin-top:10px"><?= e(setting('footer_line', setting('tagline'))) ?></p>
    </div>
    <div>
      <h4><?= e(pp_t('Sections')) ?></h4>
      <?php foreach (pp_nav_categories() as $cat): ?>
      <a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h4>The Times</h4>
      <a href="<?= e(url('tips')) ?>">News tips</a>
      <a href="<?= e(url('corrections')) ?>"><?= e(pp_t('Corrections')) ?></a>
      <a href="<?= e(url('search')) ?>"><?= e(pp_t('Search the archive')) ?></a>
      <a href="/admin/"><?= e(pp_t('Newsroom sign-in')) ?></a>
    </div>
    <div>
      <h4><?= e(pp_t('Follow')) ?></h4>
      <a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Morning Departure')) ?></a>
      <a href="<?= e(url('feed/')) ?>"><?= e(pp_t('RSS')) ?></a>
    </div>
  </div>
  <div class="legal">
    <span>&copy; <?= e(pp_date('Y')) ?> <?= e($siteTitle) ?> &middot; Vancouver, British Columbia</span>
    <span class="strong">Corrections run at the top of the story, dated.</span>
  </div>
</footer>
</body>
</html>
