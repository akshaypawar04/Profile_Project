<?php
require_once __DIR__ . '/app/session.php';
$ceCurrentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
if (isset($_SESSION['customer_id'])) require_once __DIR__.'/app/bootstrap.php';
$ceLoggedIn = isset($_SESSION['customer_id']);
$ceHome = $ceCurrentPage === 'index.php';
$ceServices = ['catering.php'=>'Catering', 'photography.php'=>'Photography', 'additional_services.php'=>'Additional services'];
$ceEvents = ['catalogue.php'=>'All events', 'catalogue.php?category=1'=>'Wedding', 'catalogue.php?category=2'=>'Birthday', 'catalogue.php?category=3'=>'Anniversary', 'catalogue.php?category=4'=>'Other events'];
$ceTitles = $ceServices + [
    'index.php'=>'Event planning in Chhatrapati Sambhajinagar', 'registration.php'=>'Create an account',
    'login.php'=>'Sign in', 'profile.php'=>'My bookings', 'theme.php'=>'Explore packages',
    'cart.php'=>'Review booking', 'receipt.php'=>'Booking receipt', 'payments.php'=>'Payment history',
    'catalogue.php'=>'Explore events', 'service_details.php'=>'Service details', 'contact.php'=>'Contact us',
    'favourites.php'=>'Saved themes', 'about.php'=>'About us', 'payment_checkout.php'=>'Checkout',
    'bday_gal.php'=>'Birthday gallery', 'anni_gal.php'=>'Anniversary gallery', 'other_gal.php'=>'Entertainment gallery'
];
$ceSection = in_array($ceCurrentPage, ['catalogue.php','theme.php','wedding.php','birthday.php','anniversary.php','other_events.php','favourites.php'], true)
    ? 'Events' : ((isset($ceServices[$ceCurrentPage]) || in_array($ceCurrentPage,['service_details.php','service_listing.php'],true)) ? 'Services' : '');
$ceBooking = preg_match('/^(book|cart|catalogue_booking|payment|receipt|profile)/', $ceCurrentPage);
$cePageTitle = $ceTitles[$ceCurrentPage] ?? ucfirst(str_replace('_',' ',basename($ceCurrentPage, '.php')));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#101112">
  <meta name="description" content="Explore wedding, birthday and anniversary themes, compare event services and plan a celebration in Chhatrapati Sambhajinagar with Classic Events.">
  <title><?=htmlspecialchars($cePageTitle, ENT_QUOTES,'UTF-8')?> · Classic Events</title>
  <link rel="icon" href="images/monogram.svg" type="image/svg+xml">
  <?php if ($ceHome): ?><link rel="preload" href="images/palace.webp" media="(min-width:701px)" fetchpriority="high" as="image"><?php endif ?>
  <link rel="manifest" href="manifest.json">
  <link rel="preload" href="fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="fonts/cormorant-garamond-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="css/bootstrap.css?v=2">
  <link rel="stylesheet" href="css/font-awesome.css?v=2">
  <link rel="stylesheet" href="css/identity.css?v=5">
  <link rel="stylesheet" href="css/public.css?v=5">
  <script src="js/presentation.js?v=1" defer></script>
  <script src="js/forms.js?v=1" defer></script>
  <script src="js/app.js?v=4" defer></script>
  <?php if ($ceSection): ?>
  <link rel="stylesheet" href="css/discovery.css?v=5">
  <script src="js/discovery.js?v=1" defer></script>
  <?php elseif ($ceBooking): ?>
  <link rel="stylesheet" href="css/reservation.css?v=5">
  <?php endif ?>
  <noscript>
    <style>
      .mast { position:relative; height:auto; padding-block:16px }
      .is-home .mast { margin:0 }
      .mast .menu-trigger,.mast .nav-group button { display:none }
      .mast .wrap,.mast #main-menu,.mast .mast-links,.mast .sub-menu[hidden] { display:flex!important; position:static; height:auto; max-height:none; background:none; padding:0; flex-wrap:wrap; gap:12px; box-shadow:none; border:0; justify-content:center }
      .mast .nav-group { height:auto }
      .mast .sub-menu a { padding:4px }
      .mast-links>a::after { display:none }
    </style>
  </noscript>
</head>
<body class="ce-public<?=$ceHome || $ceCurrentPage === 'slider.php'?' is-home':''?>" id="page-top">
<a href="#content" class="skip-link">Skip to content</a>
<header class="mast" data-ce-header>
  <nav class="wrap" aria-label="Main navigation">
    <a class="wordmark" href="index.php" aria-label="Classic Events home"><img src="images/monogram.svg" width="47" height="44" alt=""><span>Classic <em>Events</em></span></a>
    <button class="menu-trigger" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="main-menu"><span></span><span></span><span></span></button>
    <div id="main-menu">
      <div class="mast-links">
        <a href="index.php"<?=$ceHome?' aria-current="page"':''?>>Home</a>
        <?php foreach (['Events'=>$ceEvents,'Services'=>$ceServices] as $ceName=>$ceLinks): ?>
          <div class="nav-group">
            <button type="button" aria-controls="links-<?=$ceName?>" aria-expanded="false" <?=$ceSection===$ceName?'class="current"':''?>><?=$ceName?> <svg width="13" height="13" viewBox="0 0 16 16" aria-hidden="true"><path d="m3 6 5 5 5-5" stroke="currentColor" fill="none" stroke-width="1.5"/></svg></button>
            <div class="sub-menu" id="links-<?=$ceName?>" hidden>
              <?php foreach ($ceLinks as $cePath=>$ceLabel): ?><a href="<?=$cePath?>"><?=$ceLabel?></a><?php endforeach ?>
            </div>
          </div>
        <?php endforeach ?>
        <?php foreach (['gallery.php'=>'Gallery','about.php'=>'About Us','contact.php'=>'Contact'] as $cePath=>$ceLabel): ?>
          <a href="<?=$cePath?>"<?=($ceCurrentPage===$cePath || ($cePath==='gallery.php' && str_ends_with($ceCurrentPage,'_gal.php')))?' aria-current="page"':''?>><?=$ceLabel?></a>
        <?php endforeach ?>
      </div>
      <div class="mast-account">
        <a class="saved" aria-label="Favourites" href="favourites.php"><svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21 3.5 12.6C-2 6.3 6.3-1 12 5.5 17.7-1 26 6.3 20.5 12.6Z" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.65"/></svg></a>
        <?php if ($ceLoggedIn): ?>
          <a href="cart.php" class="mast-cart" title="Booking cart" <?=$ceCurrentPage==='cart.php'?'aria-current="page"':''?>>
            <span class="sr-only">Booking cart</span>
            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 7h14l2 14H3L5 7Zm3 1V6a4 4 0 0 1 8 0v2"/></svg>
            <?php if (isset($_SESSION['catalogue_booking']) || isset($_SESSION['legacy_booking']) || !empty($_SESSION['service_addons'])): ?><span class="sr-only"> – Selection in progress</span><i aria-hidden="true"></i><?php endif ?>
          </a>
          <a href="profile.php" <?=$ceCurrentPage==='profile.php'?'aria-current="page"':''?>>My bookings</a>
          <form method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
            <button class="join" type="submit">Log out</button>
          </form>
        <?php else: ?>
          <a href="login.php">Login</a><a class="join" href="registration.php">Register <svg class="icon" aria-hidden="true"><use href="images/marks.svg#diagonal"/></svg></a>
        <?php endif ?>
      </div>
    </div>
  </nav>
</header>
<div id="content" tabindex="-1"></div>
