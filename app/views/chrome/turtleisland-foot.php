<?php
/* Turtle Island Times — footer chrome (Toronto Telegraph style, Dec 2026). */
?>
</main>
<footer class="tit-foot">
  <div class="cols">
    <div>
      <a class="tit-lock" href="/"><img src="<?= e(site_asset('mark-reversed.svg')) ?>" alt=""><span class="tit-name"><span class="top">Turtle Island</span><span class="mid">Times</span><span class="sub"><?= e(setting('tagline')) ?></span></span></a>
      <p style="font-size:14px;line-height:1.6;margin-top:10px"><?= e(setting('footer_line', setting('tagline'))) ?></p>
    </div>
    <div><h4>Sections</h4><?php foreach (pp_nav_categories() as $cat): ?><a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a><?php endforeach; ?></div>
    <div><h4>Turtle Island Times</h4><a href="<?= e(url('tips')) ?>">News tips</a><a href="<?= e(url('corrections')) ?>">Corrections</a><a href="<?= e(url('standards')) ?>">Editorial standards</a><a href="<?= e(url('search')) ?>">Search the archive</a><a href="/admin/">Newsroom sign-in</a></div>
    <div><h4>Follow</h4><a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'The Turtle Island Dispatch')) ?></a><a href="<?= e(url('feed/')) ?>">RSS</a><a href="<?= e(url('privacy')) ?>">Privacy</a></div>
  </div>
  <div class="legal"><span>&copy; <?= e(date('Y')) ?> <?= e($siteTitle) ?> &middot; Independent Indigenous Journalism</span><span class="strong">Land · Water · Language · Governance</span></div>
</footer>
</body></html>
