<?php
	include_once("header.php");
?>
<main class="discover guide">
  <header class="discover-hero">
    <img src="images/occasion-1.webp" fetchpriority="high" alt="">
    <div class="ce-container">
      <nav class="ce-breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a> / <a href="catalogue.php">Events</a> / Weddings</nav>
      <h1>Weddings</h1>
      <p>From the first welcome to the last dance, plan a wedding around the people you love.</p>
    </div>
  </header>
  <div class="ce-container discover-occasion">
    <section class="discover-story">
      <div>
        <p class="discover-label">Planning guide</p>
        <h2>Make it your own</h2>
        <p>Choose a mandap, a menu and a setting for the ceremony. Our team can help coordinate lighting, accommodation and transport for your guests, including destination celebrations.</p>
        <div class="rs-actions">
          <a class="ce-button" href="catalogue.php?category=1">Explore themes</a>
          <a class="ce-button ce-button-outline" href="gallery.php">View gallery</a>
        </div>
      </div>
      <div class="discover-photo-grid">
        <a href="images/celebration.webp" data-preview><img src="images/celebration.webp" alt="Mandap with golden lights" loading="lazy"></a>
        <a href="images/flowers.webp" data-preview><img src="images/flowers.webp" alt="Wedding aisle" loading="lazy"></a>
        <a href="images/ceremony.webp" data-preview><img src="images/ceremony.webp" alt="Couple at their wedding" loading="lazy"></a>
      </div>
    </section>
    <?php include_once("sidebar.php"); ?>
  </div>
</main>
<?php include_once("footer.php"); ?>
