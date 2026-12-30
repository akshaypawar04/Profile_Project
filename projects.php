<?php if (!isset($ceCurrentPage)) include_once("header.php"); ?>
<main class="wrap block legacy-projects">
  <header class="section-title"><p class="overline">The collection</p><h1>Wedding <em>designs</em></h1></header>
  <div class="work-bottom">
    <ul id="flexiselDemo1" class="nbs-flexisel-ul">
      <li><img alt="Wedding stage design 1" src="images/cs_wedding_mandap.JPG"></li>
      <li><img alt="Wedding stage design 2" src="images/cs_wedding_mandap1.JPG"></li>
      <li><img alt="Wedding stage design 3" src="images/cs_wedding2.JPG"></li>
      <li><img alt="Wedding stage design 4" src="images/cs_wedding3.JPG"></li>
    </ul>
    <script src="js/jquery-1.11.1.min.js"></script>
    <script type="text/javascript">
								$(window).load(function() {
									$("#flexiselDemo1").flexisel({
										visibleItems: 4,
										animationSpeed: 1000,
										autoPlay: true,
										autoPlaySpeed: 3000,    		
										pauseOnHover: true,
										enableResponsiveBreakpoints: true,
										responsiveBreakpoints: { 
											portrait: { 
												changePoint:480,
												visibleItems: 2
											}, 
											landscape: { 
												changePoint:640,
												visibleItems: 3
											},
											tablet: { 
												changePoint:768,
												visibleItems: 3
											}
										}
									});
									
								});
							</script>
							<script type="text/javascript" src="js/jquery.flexisel.js"></script>
  </div>
  <a class="action" href="catalogue.php?category=1">Explore weddings</a>
</main>
<?php if ($ceCurrentPage === 'projects.php') include_once("footer.php"); ?>
