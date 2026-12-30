<?php
/** Presentation helpers for the customer booking flow. */
function ce_reservation_image(string $path): string
{
    $file = basename($path);
    if ($file === 'light.jpg' || !is_file(dirname(__DIR__) . '/images/' . $file)) {
        $file = 'celebration-small.webp';
    }
    return 'images/' . rawurlencode($file);
}

function ce_reservation_date(?string $date, bool $withTime = false): string
{
    $timestamp = $date ? strtotime($date) : false;
    if ($timestamp === false || str_starts_with($date, '0000-')) {
        return 'Unavailable';
    }
    return date($withTime ? 'j M Y, g:i a T' : 'j M Y', $timestamp);
}

function ce_reservation_status(?string $status): void
{
    $status = $status ?: 'Unavailable';
    $tone = match ($status) {
        'Confirmed', 'Completed', 'Paid', 'Captured', 'Processed' => 'positive',
        'Cancelled', 'Rejected', 'Failed', 'Payment Failed', 'Expired', 'Payment Expired', 'Refund Required' => 'negative',
        'Pending', 'Payment Pending', 'Authorized' => 'waiting',
        default => 'neutral',
    };
    ?>
    <span class="rs-status rs-<?= $tone ?>"><?= ce_e($status) ?></span>
    <?php
}

function ce_reservation_steps(string $current, bool $online = true): void
{
    $steps = ['Package', 'Details', 'Review'];
    if ($online) $steps[] = 'Payment';
    $steps[] = 'Receipt';
    ?>
    <ol class="rs-steps" aria-label="Booking progress">
      <?php foreach ($steps as $index => $step): ?>
        <li <?= $step === $current ? 'aria-current="step"' : '' ?>>
          <span aria-hidden="true"><?= $index + 1 ?></span><?= $step ?>
        </li>
      <?php endforeach ?>
    </ol>
    <?php
}

function ce_reservation_unavailable(string $message): void
{
    include __DIR__ . '/../header.php';
    ?>
    <main class="rs-page">
      <div class="rs-wrap rs-compact rs-panel rs-empty">
        <i class="fa fa-info-circle" aria-hidden="true"></i>
        <h1>Booking information unavailable</h1>
        <p role="alert"><?= ce_e($message) ?></p>
        <a href="profile.php" class="ce-button ce-button-outline">My bookings</a>
      </div>
    </main>
    <?php
    include __DIR__ . '/../footer.php';
    exit;
}

function ce_reservation_package(string $title, array $package): void
{
    ?>
    <main class="rs-page">
      <div class="rs-wrap">
        <header class="rs-header">
          <div><p class="ce-kicker">Your selection</p><h1><?= ce_e($title) ?></h1></div>
          <?php ce_reservation_steps('Package') ?>
        </header>
        <section class="rs-panel rs-preview">
          <img src="<?=ce_e(ce_reservation_image($package['img']))?>" alt="<?=ce_e($package['nm'])?>">
          <div>
            <h2><?= ce_e($package['nm']) ?></h2>
            <p class="rs-price">₹<?= number_format((float)$package['price'], 2) ?></p>
            <p>Choose your event date and payment option on the next page.</p>
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
              <div role="alert" class="ce-alert error">Your session expired. Please try again.</div>
            <?php endif ?>
            <form method="post" class="rs-actions">
              <input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
              <button type="submit" class="ce-button ce-button-gold">Continue to booking <i class="fa fa-angle-right" aria-hidden="true"></i></button>
              <a href="catalogue.php" class="rs-link">Browse more packages</a>
            </form>
          </div>
        </section>
      </div>
    </main>
    <?php
}
