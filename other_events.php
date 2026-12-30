<?php
	include_once("header.php");
?>
<main class="discover guide">
  <header class="discover-hero">
    <img src="images/occasion-4.webp" fetchpriority="high" alt="">
    <div class="ce-container">
      <nav class="ce-breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a> / <a href="catalogue.php">Events</a> / Other events</nav>
      <h1>Other events</h1>
      <p>Bring an audience together for a live show, a corporate evening or a product launch.</p>
    </div>
  </header>
  <div class="ce-container discover-occasion">
    <section class="discover-story">
      <div>
        <p class="discover-label">Planning guide</p>
        <h2>Make it your own</h2>
        <p>Plan the stage, lighting and sound for your venue. Add a DJ, a photo area or themed décor to suit the occasion.</p>
        <div class="rs-actions">
          <a class="ce-button" href="catalogue.php?category=4">Explore themes</a>
          <a class="ce-button ce-button-outline" href="other_gal.php">View gallery</a>
        </div>
      </div>
      <div class="discover-photo-grid">
        <a href="images/occasion-4.webp" data-preview><img src="images/occasion-4.webp" alt="Concert lighting" loading="lazy"></a>
        <a href="images/music.webp" data-preview><img src="images/music.webp" alt="Live band" loading="lazy"></a>
        <a href="images/cs_event.jpg" data-preview><img src="images/gallery-webp/cs_event.webp" alt="Flowers at a banquet table" loading="lazy"></a>
      </div>
    </section>
    <?php include_once("sidebar.php"); ?>
  </div>
</main>
<?php include_once("footer.php"); ?>
