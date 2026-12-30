<?php
// This hero is also available through its original standalone URL.
$ceSoloHero = !isset($ceCurrentPage);
if ($ceSoloHero) include __DIR__.'/header.php';
?>
<section class="showcase" aria-label="Celebration highlights" aria-roledescription="carousel">
  <div class="showcase-art">
    <picture class="active">
      <source media="(max-width:700px)" srcset="images/palace-mobile.webp">
      <img src="images/palace.webp" fetchpriority="high" alt="Crystal chandeliers and roses at a lakeside palace reception">
    </picture>
    <picture aria-hidden="true">
      <source media="(max-width:700px)" srcset="images/celebration-small.webp">
      <img src="images/celebration.webp" fetchpriority="low" alt="A wedding mandap under curtains of gold lights">
    </picture>
    <picture aria-hidden="true"><img src="images/evening.webp" fetchpriority="low" alt="A garden banquet under a canopy of flowers and lights"></picture>
  </div>
  <div class="wrap showcase-inner">
    <div class="hero-copy">
      <p class="overline">Luxury event planning</p>
      <h1>Extraordinary Events.<br><em>Unforgettable Memories.</em></h1>
      <p class="lead-text">From intimate celebrations to grand weddings, we create experiences that stay with you forever.</p>
      <div class="hero-ctas">
        <a class="action" href="<?=$ceSoloHero?'index.php':''?>#events">Explore Events <svg class="icon" aria-hidden="true"><use href="images/marks.svg#arrow"/></svg></a>
        <a class="action glass" href="<?=$ceLoggedIn?'book.php':'catalogue.php'?>"><svg class="icon" aria-hidden="true"><use href="images/marks.svg#calendar"/></svg>Plan Your Event</a>
      </div>
    </div>
    <div class="hero-controls">
      <div class="slide-switch" hidden>
        <?php foreach ([-1=>'Previous',1=>'Next'] as $delta=>$label): ?>
        <button type="button" data-slide="<?=$delta?>" aria-label="<?=$label?> photograph"><svg class="icon" aria-hidden="true"><use href="images/marks.svg#arrow"/></svg></button>
        <?php endforeach ?>
        <span class="slide-count" aria-hidden="true"><b>01</b><i></i>03</span>
        <button type="button" data-autoplay aria-label="Pause slideshow"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M8 5v14m8-14v14"/><path d="m7 4 12 8-12 8Z"/></svg></button>
        <span class="sr-only" aria-live="polite" data-slide-status></span>
      </div>
      <a href="<?=$ceSoloHero?'index.php':''?>#events" class="scroll-cue"><svg width="17" height="25" viewBox="0 0 17 25" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><rect x="1" y="1" width="15" height="23" rx="7.5"/><path d="M8.5 6v5" stroke-linecap="round"/></svg>Scroll to explore</a>
      <div class="filmstrip" hidden>
        <?php foreach (['palace'=>'Palace reception','celebration'=>'Wedding mandap','evening'=>'Garden dinner'] as $file=>$caption): ?>
        <button type="button" aria-label="Show <?=$caption?>" aria-pressed="<?=$file==='palace'?'true':'false'?>"><picture><source media="(max-width:760px)" srcset="images/monogram.svg"><img src="images/<?=$file?>.webp" fetchpriority="low" alt=""></picture></button>
        <?php endforeach ?>
      </div>
    </div>
  </div>
</section>
<?php if ($ceSoloHero) include __DIR__.'/footer.php'; ?>
