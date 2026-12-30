<?php
	include_once("header.php");
?>
<main class="discover guide">
  <header class="discover-hero">
    <img src="images/occasion-2.webp" fetchpriority="high" alt="">
    <div class="ce-container">
      <nav class="ce-breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a> / <a href="catalogue.php">Events</a> / Birthdays</nav>
      <h1>Birthdays</h1>
      <p>Set the scene for a birthday that feels entirely their own.</p>
    </div>
  </header>
  <div class="ce-container discover-occasion">
    <section class="discover-story">
      <div>
        <p class="discover-label">Planning guide</p>
        <h2>Make it your own</h2>
        <p>A favorite color, a family tradition or a little surprise can shape the whole party. Explore themed backdrops, dessert tables and entertainment for your guest list.</p>
        <div class="rs-actions">
          <a class="ce-button" href="catalogue.php?category=2">Explore themes</a>
          <a class="ce-button ce-button-outline" href="bday_gal.php">View gallery</a>
        </div>
      </div>
      <div class="discover-photo-grid">
        <a href="images/occasion-2.webp" data-preview><img src="images/occasion-2.webp" alt="Blush balloon backdrop" loading="lazy"></a>
        <a href="images/cs_birthday.jpg" data-preview><img src="images/gallery-webp/cs_birthday.webp" alt="Birthday cupcake and balloons" loading="lazy"></a>
        <a href="images/cs_birthday5.jpg" data-preview><img src="images/cs_birthday5.jpg" alt="Themed party stage" loading="lazy"></a>
      </div>
    </section>
    <?php include_once("sidebar.php"); ?>
  </div>
</main>
<?php include_once("footer.php"); ?>
