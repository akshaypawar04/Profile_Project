<?php
require __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/discovery.php';
$packages = mysqli_query($con, 'SELECT id,nm,img,price FROM otherevent WHERE archived_at IS NULL ORDER BY id');
if (!$packages) {
    http_response_code(503);
    ce_discovery_error('Gallery unavailable', 'Please try again in a few minutes.');
}
include __DIR__.'/header.php';
?>
<main class="wrap block gallery-page">
  <header class="section-title"><p class="overline">The gallery</p><h1>Entertainment <em>in focus</em></h1></header>
  <nav class="gallery-nav" aria-label="Galleries">
    <a href="gallery.php">Highlights</a><a href="bday_gal.php">Birthday</a><a href="anni_gal.php">Anniversary</a><a href="other_gal.php" aria-current="page">Entertainment</a>
  </nav>
  <?php ce_package_gallery($packages, 'book_other.php', 4) ?>
</main>
<?php include __DIR__.'/footer.php' ?>
