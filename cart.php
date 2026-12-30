<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking_workflow.php';
require_once __DIR__ . '/app/reservation_view.php';
ce_require_customer();

$customerId = (int)$_SESSION['customer_id'];
$paymentReady = ce_payment_razorpay_configured();
$success = $_SESSION['service_flash_success'] ?? '';
$error = $_SESSION['service_flash_error'] ?? '';
unset($_SESSION['service_flash_success'], $_SESSION['service_flash_error']);
$review = null;
$details = $_SESSION['booking_draft'] ?? ce_booking_draft([]);
$payment = $_SESSION['booking_review']['payment'] ?? 'pay_later';

if (!ce_payment_expire_reservations($con)) {
    http_response_code(503);
    ce_reservation_unavailable('Payment reservations could not be checked. Please try again.');
}
$selected = ce_booking_selected_package($con);
$serviceSummary = ce_service_load_session_addons($con);
$selection = $selected ? ce_booking_fingerprint($selected, $serviceSummary) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!ce_csrf_verify()) throw new DomainException('Your session expired. Refresh and try again.');
        $action = $_POST['action'] ?? '';
        if ($action === 'review') {
            $details = ce_booking_draft($_POST);
            $_SESSION['booking_draft'] = $details;
            $payment = $_POST['payment_method'] ?? '';
            if ($payment !== 'pay_later' && !($paymentReady && $payment === 'razorpay')) {
                throw new DomainException('Choose an available payment option.');
            }
            ce_booking_check($con, $selected, $serviceSummary, $details, $_POST['selection'] ?? '');
            $review = $_SESSION['booking_review'] = [
                'customer_id' => $customerId,
                'token' => bin2hex(random_bytes(32)),
                'selection' => $selection,
                'details' => $details,
                'payment' => $payment,
            ];
        } elseif ($action === 'confirm') {
            $token = $_POST['token'] ?? '';
            // A repeated submission opens the same receipt, even after the cart was cleared.
            $existing = ce_booking_previous($con, $token, $customerId);
            if ($existing) ce_redirect('receipt.php?id=' . (int)$existing['id']);
            $saved = $_SESSION['booking_review'] ?? null;
            if (!$saved || $saved['customer_id'] !== $customerId || !hash_equals($saved['token'], $token)) {
                throw new DomainException('This review has expired. Check your details and review the booking again.');
            }
            $id = ce_booking_commit($con, $customerId, $saved, $saved['payment']);
            unset($_SESSION['booking_draft'], $_SESSION['booking_review'], $_SESSION['catalogue_booking'],
                $_SESSION['legacy_booking'], $_SESSION['service_addons'], $_SESSION['booking_source_token']);
            ce_redirect(($saved['payment'] === 'razorpay' ? 'payment_checkout.php' : 'receipt.php') . '?id=' . $id);
        } else {
            throw new DomainException('Review your event details before confirming.');
        }
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Booking request failed (code ' . (int)$exception->getCode() . ').');
        $error = 'We could not save your request. Check My bookings before trying again.';
    }
}

if ($serviceSummary['error']) {
    $error = $serviceSummary['error'];
} elseif (!$selected && !$error && (isset($_SESSION['catalogue_booking']) || isset($_SESSION['legacy_booking']))) {
    $error = 'This package is no longer available. Choose another from the catalogue.';
}
$onlineSelected = $paymentReady && $payment === 'razorpay';
$capacity = (int)($selected['guest_capacity'] ?? 0) ?: 100000;
$catering = array_filter($serviceSummary['items'], static fn($item) => $item['category_code'] === 'CATERING');
if (!$details['guest_count'] && count($catering) === 1) {
    $details['guest_count'] = (string)reset($catering)['quantity'];
}
include __DIR__ . '/header.php';
?>
<main class="rs-page ce-booking-page">
  <div class="rs-wrap">
    <header class="rs-header">
      <div><p class="ce-kicker">Your reservation</p><h1><?= $review ? 'Review your booking' : ($selected ? 'Plan your event' : 'Your selection') ?></h1></div>
      <?php ce_reservation_steps($review ? 'Review' : ($selected ? 'Details' : 'Package'), $review ? $onlineSelected : $paymentReady) ?>
    </header>
    <?php if ($error): ?>
      <div class="ce-alert error" role="alert">
        <?= ce_e($error) ?>
        <?php if ($serviceSummary['error'] !== ''): ?>
          <form method="post" action="service_booking_add.php">
            <input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
            <input type="hidden" name="action" value="clear">
            <button class="rs-link" type="submit">Clear selected services</button>
          </form>
        <?php endif ?>
      </div>
    <?php endif ?>
    <?php if ($success): ?><div class="ce-alert success" role="status"><?= ce_e($success) ?></div><?php endif ?>
    <?php if ($selected): ?>
      <div class="rs-layout">
        <aside class="rs-panel rs-summary" aria-labelledby="rs-package">
          <img src="<?=ce_e(ce_reservation_image($selected['img']))?>" alt="<?= ce_e($selected['nm']) ?>">
          <div class="rs-inset">
            <div class="rs-row">
              <p class="ce-kicker"><?= ce_e($selected['event_type']) ?></p>
              <a class="rs-link" href="catalogue.php">Change package</a>
            </div>
            <h2 id="rs-package"><?= ce_e($selected['nm']) ?></h2>
            <dl class="rs-lines">
              <div><dt>Base package</dt><dd>₹<?= ce_service_rupees((float)$selected['price']) ?></dd></div>
              <?php foreach ($serviceSummary['items'] as $serviceLine): ?>
                <div>
                  <dt>
                    <img class="rs-thumb" loading="lazy" src="images/<?= ['CATERING'=>'cuisine','PHOTOGRAPHY'=>'ceremony','ADDITIONAL'=>'music'][$serviceLine['category_code']] ?? 'flowers' ?>.webp" alt="">
                    <?= ce_e($serviceLine['display_name']) ?> × <?= (int)$serviceLine['quantity'] ?>
                    <?php if (!$review): ?><form method="post" action="service_booking_add.php">
                      <input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
                      <input type="hidden" name="item_id" value="<?= (int)$serviceLine['id'] ?>">
                      <input type="hidden" name="action" value="remove">
                      <button type="submit" class="rs-link rs-remove" aria-label="Remove <?= ce_e($serviceLine['display_name']) ?>">Remove</button>
                    </form><?php endif ?>
                  </dt>
                  <dd>₹<?= ce_service_rupees((float)$serviceLine['line_total']) ?></dd>
                </div>
              <?php endforeach ?>
              <div class="rs-total"><dt>Grand total</dt><dd>₹<?= ce_service_rupees((float)$selected['price'] + (float)$serviceSummary['total']) ?></dd></div>
            </dl>
            <details class="rs-addons">
              <summary>Add services</summary>
              <div class="rs-actions">
                <a class="rs-link" href="catering.php">Catering</a>
                <a class="rs-link" href="photography.php">Photography</a>
                <a class="rs-link" href="additional_services.php">Extras</a>
              </div>
            </details>
          </div>
        </aside>
        <?php if ($review): ?>
          <section class="rs-panel rs-inset rs-review">
            <div class="rs-row"><h2>Event details</h2><a class="rs-link" href="cart.php">Edit details</a></div>
            <dl class="rs-lines">
              <div><dt>Date</dt><dd><?=ce_reservation_date($details['date'])?></dd></div>
              <div><dt>Guests</dt><dd><?=number_format((int)$details['guest_count'])?></dd></div>
              <div><dt>Venue</dt><dd><?=ce_e($details['venue'])?><br><?=ce_e($details['location'])?></dd></div>
              <?php if ($details['requirements'] !== ''): ?>
                <div><dt>Requests</dt><dd><?=nl2br(ce_e($details['requirements']))?></dd></div>
              <?php endif ?>
              <div><dt>Payment</dt><dd><?= $onlineSelected ? 'Razorpay · TEST' : 'Pay Later' ?></dd></div>
            </dl>
            <?php foreach ($catering as $service): if ((int)$service['quantity'] !== (int)$details['guest_count']): ?>
              <p class="ce-alert">Your <?=ce_e($service['display_name'])?> order is for <?=(int)$service['quantity']?> guests. To change it, <a class="rs-link" href="service_details.php?code=<?=rawurlencode($service['unique_code'])?>">update catering</a> before confirming.</p>
            <?php endif; endforeach ?>
            <p class="rs-note"><?= $onlineSelected
                ? 'Your date will be held for 30 minutes while you complete the test checkout.'
                : 'Your planner will review your request. No payment is collected now.' ?></p>
            <form method="post" class="rs-actions">
              <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
              <input type="hidden" name="action" value="confirm">
              <input type="hidden" name="token" value="<?=ce_e($review['token'])?>">
              <button type="submit" class="ce-button ce-button-gold">Confirm booking <i class="fa fa-angle-right" aria-hidden="true"></i></button>
            </form>
          </section>
        <?php else: ?>
        <form class="rs-panel rs-inset rs-details" method="post">
          <input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
          <input type="hidden" name="action" value="review">
          <input type="hidden" name="selection" value="<?=ce_e($selection)?>">
          <h2>Event details</h2>
          <div class="rs-names">
            <label>Event date<input id="rs-date" type="date" name="date" min="<?= date('Y-m-d', strtotime('tomorrow')) ?>" value="<?= ce_e($details['date']) ?>" aria-describedby="rs-date-note" required></label>
            <label>Guests<input type="number" inputmode="numeric" name="guest_count" min="1" max="<?=$capacity?>" value="<?=ce_e($details['guest_count'])?>" placeholder="Up to <?=number_format($capacity)?>" required></label>
          </div>
          <p id="rs-date-note" class="rs-note">Choose a future date. We’ll check availability before you confirm.</p>
          <label>Venue<input type="text" name="venue" minlength="2" maxlength="180" value="<?=ce_e($details['venue'])?>" placeholder="Venue name or preferred space" required></label>
          <label>Location<input type="text" name="location" minlength="2" maxlength="240" value="<?=ce_e($details['location'])?>" placeholder="Area and city" required></label>
          <label>Special requests (optional)<textarea name="requirements" rows="3" maxlength="2000" placeholder="Timings, accessibility or styling ideas"><?=ce_e($details['requirements'])?></textarea></label>
          <fieldset class="rs-methods">
            <legend>Payment option</legend>
            <label class="ce-payment-option">
              <span class="rs-icon" aria-hidden="true"><i class="fa fa-clock-o"></i></span>
              <span><strong>Pay Later</strong><small>Submit your booking request now and pay later.</small></span>
              <input type="radio" name="payment_method" value="pay_later"<?= $onlineSelected ? '' : ' checked' ?>>
            </label>
            <label class="ce-payment-option"<?= $paymentReady ? '' : ' aria-disabled="true"' ?>>
              <span class="rs-icon" aria-hidden="true"><i class="fa fa-credit-card"></i></span>
              <span>
                <strong>Pay Online with Razorpay <span class="rs-test">TEST</span></strong>
                <small><?= $paymentReady ? 'Your date is held for 30 minutes. Use only test payment details.' : 'Online checkout is currently unavailable. You can still choose Pay Later.' ?></small>
              </span>
              <input type="radio" name="payment_method" value="razorpay"<?= $onlineSelected ? ' checked' : '' ?><?= $paymentReady ? '' : ' disabled' ?>>
            </label>
          </fieldset>
          <button type="submit" class="ce-button ce-button-gold"<?= $serviceSummary['error'] ? ' disabled' : '' ?>>Review booking <i class="fa fa-angle-right" aria-hidden="true"></i></button>
          <p class="rs-note"><i class="fa fa-lock" aria-hidden="true"></i> We’ll check the latest prices before saving your request.</p>
        </form>
        <?php endif ?>
      </div>
    <?php else: ?>
      <section class="rs-panel rs-empty">
        <i class="fa fa-calendar-o" aria-hidden="true"></i>
        <?php if ($serviceSummary['items']): ?>
          <h2>Selected services</h2>
          <dl class="rs-lines">
            <?php foreach ($serviceSummary['items'] as $serviceLine): ?>
              <div>
                <dt><img class="rs-thumb" loading="lazy" src="images/<?= ['CATERING'=>'cuisine','PHOTOGRAPHY'=>'ceremony','ADDITIONAL'=>'music'][$serviceLine['category_code']] ?? 'flowers' ?>.webp" alt="">
                    <?= ce_e($serviceLine['display_name']) ?> × <?= (int)$serviceLine['quantity'] ?></dt>
                <dd>
                  ₹<?= ce_service_rupees((float)$serviceLine['line_total']) ?>
                  <form method="post" action="service_booking_add.php">
                    <input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int)$serviceLine['id'] ?>">
                    <input type="hidden" name="action" value="remove">
                    <button class="rs-link rs-remove" type="submit" aria-label="Remove <?= ce_e($serviceLine['display_name']) ?>">Remove</button>
                  </form>
                </dd>
              </div>
            <?php endforeach ?>
            <div class="rs-total"><dt>Service total</dt><dd>₹<?= ce_service_rupees((float)$serviceSummary['total']) ?></dd></div>
          </dl>
          <p>Choose an event package to book these services.</p>
        <?php else: ?>
          <h2>Start with an event package</h2>
          <p>Pick a theme for your celebration, then choose your date and payment option here.</p>
        <?php endif ?>
        <a class="ce-button ce-button-gold" href="catalogue.php">Choose an event package</a>
      </section>
    <?php endif ?>
  </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
