<?php
// CGI may set REDIRECT_STATUS to 200 even when the application returned an error.
$status = (int)http_response_code();
if ($status < 400) $status = (int)($_SERVER['REDIRECT_STATUS'] ?? 404);
$errors=[400=>'Check the details you entered.',403=>'This page is restricted.',404=>'We couldn’t find that page.',405=>'This action is unavailable.',429=>'Please try again later.',500=>'Something went wrong.',503=>'Our booking desk is temporarily unavailable.'];
if (!isset($errors[$status])) $status=404;
$home='/Event-Management-System-master/';
if (!headers_sent()) { http_response_code($status); header('X-Robots-Tag: noindex'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $status ?> · Classic Events</title>
  <link rel="icon" href="<?= $home ?>images/monogram.svg">
  <link rel="stylesheet" href="<?= $home ?>css/identity.css?v=5">
</head>
<body class="ce-unavailable">
  <main class="ce-message">
    <img src="<?= $home ?>images/monogram.svg" alt="Classic Events" width="60" height="56">
    <p>Classic Events · <?= $status ?></p>
    <h1><?= $errors[$status] ?></h1>
    <?php if ($status === 503): ?>
      <span>Please try again shortly. Check My bookings before repeating a request.</span>
    <?php elseif ($status === 404): ?>
      <span>Check the address or return home to explore our events and services.</span>
    <?php endif ?>
    <a class="action" href="<?= $home ?>">Return to the homepage <span aria-hidden="true">→</span></a>
  </main>
</body>
</html>
