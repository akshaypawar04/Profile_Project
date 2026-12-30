<?php
require __DIR__.'/app/bootstrap.php';
include __DIR__.'/header.php';
$captions = [
  'Ivory wedding stage with red drapery', 'Marigold garlands on a circular mandap', 'Blue-lit aisle and white flowers',
  'Birthday cupcake with bright balloons', 'Candles on a birthday cake', 'Anniversary cake with miniature chairs',
  'Candlelit banquet tables', 'Floral centerpieces in violet light', 'Balloon arch at a shop opening',
  'Garlands decorating a shop entrance', 'Drummers in traditional attire', 'Red and white wedding flowers'
];
$images=['cs_wedding7.JPG','cs_wedding_mandap.JPG','cs_wedding4.jpg','cs_birthday.jpg','cs_birthday3.jpg','cs_anniversary3.jpg','cs_anniversary4.jpg','cs_event.jpg','cs_eno1.JPG','cs_eno2.JPG','cs_dj-sound.JPG','cs_wedding_flower.JPG'];
?>
<main class="wrap block gallery-page">
  <header class="section-title"><p class="overline">The gallery</p><h1>Moments <em>in focus</em></h1></header>
  <nav class="gallery-nav" aria-label="Galleries">
    <a href="gallery.php" aria-current="page">Highlights</a><a href="bday_gal.php">Birthday</a><a href="anni_gal.php">Anniversary</a><a href="other_gal.php">Entertainment</a>
  </nav>
  <div class="ce-gallery-grid">
    <?php foreach($images as $photoNumber=>$image):?>
    <a href="images/<?=ce_e($image)?>" class="ce-gallery-item" data-preview data-reveal>
      <img src="images/gallery-webp/<?=ce_e(pathinfo($image, PATHINFO_FILENAME))?>.webp" alt="<?=ce_e($captions[$photoNumber])?>" loading="lazy" decoding="async">
    </a>
    <?php endforeach?>
  </div>
</main>
<?php include __DIR__.'/footer.php'; ?>
