<?php
	include_once("header.php");
?>
<main class="discover guide">
  <header class="discover-hero">
    <img src="images/occasion-3.webp" fetchpriority="high" alt="">
    <div class="ce-container">
      <nav class="ce-breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a> / <a href="catalogue.php">Events</a> / Anniversaries</nav>
      <h1>Anniversaries</h1>
      <p>An evening for two or a gathering of everyone who was there at the start.</p>
    </div>
  </header>
  <div class="ce-container discover-occasion">
    <section class="discover-story">
      <div>
        <p class="discover-label">Planning guide</p>
        <h2>Make it your own</h2>
        <p>Build your anniversary around a favorite memory. Pair flowers and candlelight with a shared meal, and choose photography to remember the evening.</p>
        <div class="rs-actions">
          <a class="ce-button" href="catalogue.php?category=3">Explore themes</a>
          <a class="ce-button ce-button-outline" href="anni_gal.php">View gallery</a>
        </div>
      </div>
      <div class="discover-photo-grid">
        <a href="images/occasion-3.webp" data-preview><img src="images/occasion-3.webp" alt="Candlelit table" loading="lazy"></a>
        <a href="images/evening.webp" data-preview><img src="images/evening.webp" alt="Garden dinner" loading="lazy"></a>
        <a href="images/cs_anniversary2.JPG" data-preview><img src="images/cs_anniversary2.JPG" alt="Anniversary celebration" loading="lazy"></a>
      </div>
    </section>
    <?php include_once("sidebar.php"); ?>
  </div>
</main>
<?php include_once("footer.php"); ?>
