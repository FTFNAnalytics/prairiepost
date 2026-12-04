<?php
/* Le Bleuet Blanc — footer chrome (Toronto Telegraph style, Dec 2026). */
?>
</main>
<footer class="blb-foot">
  <div class="cols">
    <div>
      <a class="blb-lock" href="/">
        <img src="<?= e(site_asset('mark-reversed.svg')) ?>" alt="">
        <span class="blb-name"><span class="top">Le Bleuet</span><span class="mid">Blanc</span><span class="sub"><?= e(setting('tagline')) ?></span></span>
      </a>
      <p style="font-size:14px;line-height:1.6;margin-top:10px"><?= e(setting('footer_line', setting('tagline'))) ?></p>
    </div>
    <div>
      <h4>Rubriques</h4>
      <?php foreach (pp_nav_categories() as $cat): ?>
      <a href="<?= e(url('desk/' . $cat['slug'])) ?>"><?= e(pp_desk_label($cat['slug'], $cat['name'])) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h4>Le Bleuet Blanc</h4>
      <a href="<?= e(url('tips')) ?>">Nous écrire</a>
      <a href="<?= e(url('corrections')) ?>">Corrections</a>
      <a href="<?= e(url('standards')) ?>">Normes éditoriales</a>
      <a href="<?= e(url('search')) ?>">Archives</a>
      <a href="/admin/">Salle de rédaction</a>
    </div>
    <div>
      <h4>Suivre</h4>
      <a href="<?= e(url('newsletter/')) ?>"><?= e(setting('newsletter_heading', 'L’infolettre du matin')) ?></a>
      <a href="<?= e(url('feed/')) ?>">RSS</a>
      <a href="<?= e(url('privacy')) ?>">Confidentialité</a>
    </div>
  </div>
  <div class="legal">
    <span>&copy; <?= e(date('Y')) ?> <?= e($siteTitle) ?> &middot; Québec · De la région vers le monde</span>
    <span class="strong">Journalisme indépendant · Québec</span>
  </div>
</footer>
</body>
</html>
