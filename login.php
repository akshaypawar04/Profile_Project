<?php
require __DIR__ . '/app/bootstrap.php';
$error = ce_sign_in('customer');
include __DIR__ . '/header.php';
?>
<main class="ce-auth-page"><section class="ce-auth-card">
    <div class="ce-auth-image">
      <img src="images/celebration.webp" alt="Strings of lights over a wedding mandap">
      <div>
        <img src="images/monogram.svg" width="52" height="50" alt="">
        <p>Classic Events</p>
        <h2>Every celebration<br> <em>starts with a vision.</em></h2>
      </div>
    </div>
    <div class="ce-auth-form"><div><p class="ce-kicker">Customer sign in</p><h1>Welcome back</h1><p>Access your bookings, favourites and printable receipts.</p><?php if (!empty($_SESSION['flash'])): ?><div class="ce-alert success"><?= ce_e($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?><?php if ($error): ?><div class="ce-alert error" role="alert"><?= ce_e($error) ?></div><?php endif; ?>
      <form method="post" class="account-form"><input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
        <label>Username or email<svg class="icon" aria-hidden="true"><use href="images/marks.svg#user"/></svg><input name="unm" value="<?=ce_e($_POST['unm'] ?? '')?>" autocomplete="username" required></label>
        <label>Password<svg class="icon" aria-hidden="true"><use href="images/marks.svg#lock"/></svg><input type="password" name="pswd" autocomplete="current-password" required></label>
        <button class="ce-button ce-button-gold" type="submit" name="submit">Sign in <svg class="icon" aria-hidden="true"><use href="images/marks.svg#arrow"/></svg></button>
      </form>
      <p class="ce-auth-switch">New to Classic Events? <a href="registration.php<?=isset($_GET['next']) ? '?next='.rawurlencode(ce_next($_GET['next'])) : ''?>">Create an account</a></p>
    </div></div>
  </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
