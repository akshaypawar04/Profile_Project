<?php if (!isset($ceCurrentPage)) include_once("header.php"); ?>
<section class="guide-links">
  <div>
    <p class="overline">Explore occasions</p>
    <nav aria-label="Planning guides">
      <a href="wedding.php">Weddings</a>
      <a href="birthday.php">Birthdays</a>
      <a href="anniversary.php">Anniversaries</a>
      <a href="other_events.php">Other events</a>
    </nav>
  </div>
  <div class="testi">
    <p class="overline">Client notes</p>
    <script src="js/jquery-1.11.1.min.js"></script>
    <script src="js/responsiveslides.min.js"></script>
						 <script>
							// You can also use "$(window).load(function() {"
							$(function () {
							  // Slideshow 5
							  $("#slider5").responsiveSlides({
								auto: true,
								pager: false,
								nav: true,
								speed: 500,
								namespace: "callbacks",
								before: function () {
								  $('.events').append("<li>before event fired.</li>");
								},
								after: function () {
								  $('.events').append("<li>after event fired.</li>");
								}
							  });
						
							});
						  </script>
						<div  id="top" class="callbacks_container">
							<ul class="rslides" id="slider5">
								<li>
									<div class="testi-slider">
										
										<p>I am satisfied with event organizere's work. Best work and as per our budget.</p>
										<div class="testi-subscript">
											<p><span>Jammy</span> Patel</p>
											<span class="w3-agilesub"> </span>
										</div>	
									</div>
								</li>
								<li>
									<div class="testi-slider">
										
										<p>I am very thankful to Classic Events. It's work is prefect and beautiful. </p>
										<div class="testi-subscript">
											<p><span>Shruja</span> Patel</p>
											<span class="w3-agilesub"> </span>
										</div>	
									</div>
								</li>
							</ul>	
						</div>
					</div>
</section>
<?php if ($ceCurrentPage === 'sidebar.php') include_once("footer.php"); ?>
