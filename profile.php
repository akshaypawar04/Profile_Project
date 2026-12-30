<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/reservation_view.php';
require_once __DIR__ . '/app/customer_portal.php';
ce_require_customer();
$customerId = (int)$_SESSION['customer_id'];
if (!ce_payment_expire_reservations($con)) {
    http_response_code(503);
    ce_reservation_unavailable('Your booking history is temporarily unavailable.');
}
$customer = ce_account_query($con, 'SELECT id,nm,surnm,unm,email,mo,adrs,pswd FROM registration WHERE id=? AND active=1',
    'i', $customerId)->get_result()->fetch_assoc();
if (!$customer) ce_redirect('login.php');
$tab = in_array($_GET['tab'] ?? null, ['upcoming','history','all','notifications','profile','security'], true) ? $_GET['tab'] : 'all';
$page = max(1, min(100000, (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT)));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $_SESSION['flash'] = ce_account_action($con, $customer);
        ce_redirect('profile.php?tab=' . $tab . ($page > 1 ? '&page=' . $page : ''));
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        $error = (int)$exception->getCode() === 1062
            ? (ce_account_input('action') === 'review' ? 'You have already reviewed this event.' : 'That email is already registered.')
            : 'We could not save the changes. Check your details and try again.';
    }
}
unset($customer['pswd']);
$upcoming = "b.date >= CURDATE() AND b.status IN ('Pending','Confirmed')";
$summary = ce_account_query($con, "SELECT COUNT(*) AS total, SUM($upcoming) AS upcoming,
    SUM(CASE WHEN b.status NOT IN ('Cancelled','Rejected')
        AND b.payment_status IN ('Pay Later','Payment Pending','Payment Failed','Unpaid') THEN b.price ELSE 0 END) AS due
    FROM booking b WHERE b.customer_id=?", 'i', $customerId)->get_result()->fetch_assoc();
$size = 6;
$offset = ($page - 1) * $size;
$viewingNotifications = $tab === 'notifications';
$notifications = ce_account_notifications($con, $customerId, $viewingNotifications ? $size+1 : 3, $viewingNotifications ? $offset : 0);
$isUnread = !empty($notifications[0]['unread']);
$showBookings = in_array($tab, ['upcoming','history','all'], true);
if ($showBookings) {
    $filter = $tab === 'upcoming' ? " AND ($upcoming)" : ($tab === 'history' ? " AND NOT ($upcoming)" : '');
    $bookings = ce_account_query($con, "SELECT b.id,b.thm_nm,b.event_type,b.date,b.price,b.status,b.payment_status,
        b.payment_method,b.venue,b.location,b.guest_count,b.cancel_requested_at,f.rating
        FROM booking b LEFT JOIN feedback f ON f.booking_id=b.id WHERE b.customer_id=? $filter
        ORDER BY CASE WHEN $upcoming THEN b.date END IS NULL,
                 CASE WHEN $upcoming THEN b.date END, b.created_at DESC,b.id DESC LIMIT ? OFFSET ?",
        'iii', $customerId, $size+1, $offset)->get_result()->fetch_all(MYSQLI_ASSOC);
}
include __DIR__ . '/header.php';
?>
<main class="rs-page rs-portal">
  <div class="rs-wrap">
    <header class="rs-welcome">
      <p class="ce-kicker">Your planning space</p>
      <h1>Welcome, <em><?=ce_e($customer['nm'])?></em></h1>
      <dl class="rs-numbers">
        <div><dt>Upcoming events</dt><dd><?=(int)$summary['upcoming']?></dd></div>
        <div><dt>All bookings</dt><dd><?=(int)$summary['total']?></dd></div>
        <div><dt>Outstanding</dt><dd><?=ce_account_money((int)round((float)$summary['due']*100))?></dd></div>
      </dl>
    </header>
    <nav class="rs-portal-tabs" aria-label="Customer account">
      <?php foreach (['all'=>['calendar-o','My bookings'],'payments'=>['credit-card','Payments'],
          'notifications'=>['bell-o','Notifications'],'favourites'=>['heart-o','Favourites'],
          'profile'=>['user','Edit profile'],'security'=>['lock','Security']] as $key => [$icon,$title]):
          $link = in_array($key,['payments','favourites'],true) ? $key.'.php' : '?tab='.$key;
          $selected = $tab === $key || ($showBookings && $key === 'all'); ?>
        <a href="<?=$link?>" <?=$selected ? 'aria-current="page"' : ''?>>
          <i class="fa fa-<?=$icon?>" aria-hidden="true"></i> <?=$title?>
          <?php if ($key==='notifications' && $isUnread): ?><span class="rs-unread" aria-label="Unread notifications"></span><?php endif ?>
        </a>
      <?php endforeach ?>
    </nav>
    <?php if (!empty($_SESSION['flash'])): ?><div class="ce-alert success" role="status"><?=ce_e($_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif ?>
    <?php if ($error): ?><div class="ce-alert error" role="alert"><?=ce_e($error)?></div><?php endif ?>
    <div class="rs-account">
      <?php if ($showBookings): ?>
        <section class="rs-history" aria-label="Booking history">
          <div class="rs-row">
            <h2>My bookings</h2>
            <nav class="rs-filters" aria-label="Filter bookings">
              <?php foreach (['all'=>'All','upcoming'=>'Upcoming','history'=>'History'] as $key=>$label): ?>
                <a href="?tab=<?=$key?>" <?=$tab===$key?'aria-current="page"':''?>><?=$label?></a>
              <?php endforeach ?>
            </nav>
          </div>
          <?php if (!$bookings): ?>
            <div class="rs-panel rs-empty">
              <i class="fa fa-calendar-o" aria-hidden="true"></i>
              <h2><?= $tab === 'history' ? 'No past events' : 'A date to look forward to' ?></h2>
              <p><?= $tab === 'history' ? 'Past events and closed requests will appear here.' : 'Choose a package and a date to add an event to your calendar.' ?></p>
              <a href="catalogue.php" class="ce-button ce-button-gold">Explore events</a>
            </div>
          <?php endif ?>
          <?php foreach (array_slice($bookings,0,$size) as $booking):
              $id = (int)$booking['id'];
              $active = in_array($booking['status'],['Pending','Confirmed'],true);
              $direct = $booking['status']==='Pending' && $booking['payment_method']==='Pay Later' && $booking['payment_status']==='Pay Later';
              $canPay = !in_array($booking['status'],['Cancelled','Rejected'],true) && !$booking['cancel_requested_at']
                  && in_array($booking['payment_status'],['Pay Later','Payment Pending','Payment Failed','Unpaid'],true);
              $date = strtotime($booking['date']);
              $place = implode(', ', array_filter([$booking['venue'],$booking['location']]));
          ?>
            <article class="rs-panel rs-inset rs-entry">
              <div class="rs-event-top">
                <time class="rs-day" datetime="<?=ce_e($booking['date'])?>">
                  <span><?=date('M', $date)?></span><strong><?=date('d', $date)?></strong><?=date('Y', $date)?>
                </time>
                <div>
                  <div class="rs-row">
                    <p class="ce-kicker"><?=ce_e($booking['event_type'] ?: 'Event')?> · #<?=$id?></p>
                    <?php ce_reservation_status($booking['status']) ?>
                  </div>
                  <h2><?=ce_e($booking['thm_nm'])?></h2>
                  <?php if ($place): ?><p><i class="fa fa-map-marker" aria-hidden="true"></i> <?=ce_e($place)?> · <?=(int)$booking['guest_count']?> guests</p><?php endif ?>
                </div>
              </div>
              <div class="rs-row rs-row-payment">
                <strong><?=ce_account_money((int)round((float)$booking['price']*100))?></strong>
                <?php ce_reservation_status($booking['payment_status']) ?>
              </div>
              <?php if ($active && $booking['cancel_requested_at']): ?><p class="rs-note">Cancellation under review since <?=ce_reservation_date($booking['cancel_requested_at'])?>.</p><?php endif ?>
              <div class="rs-actions">
                <a class="ce-button ce-button-outline" href="receipt.php?id=<?=$id?>">View receipt</a>
                <?php if ($canPay && ce_payment_razorpay_configured()): ?>
                  <a class="rs-link" href="payment_checkout.php?id=<?=$id?>"><?=$booking['payment_status']==='Payment Pending' ? 'Check payment' : 'Pay online · Test'?></a>
                <?php endif ?>
                <?php if ($active && !$booking['cancel_requested_at']): ?>
                  <form method="post" data-confirm="<?=$direct ? 'Cancel this unpaid request and release the date?' : 'Ask your planner to cancel this event? The booking stays active during review.'?>">
                    <?php ce_account_csrf() ?>
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="booking_id" value="<?=$id?>">
                    <button type="submit" class="rs-link rs-remove"><?=$direct ? 'Cancel booking' : 'Request cancellation'?></button>
                  </form>
                <?php endif ?>
              </div>
              <?php if ($booking['status']==='Completed' && !$booking['rating']): ?>
                <details class="rs-addons">
                  <summary>Rate this event</summary>
                  <form method="post" class="rs-profile">
                    <?php ce_account_csrf() ?>
                    <input type="hidden" name="action" value="review">
                    <input type="hidden" name="booking_id" value="<?=$id?>">
                    <label>Rating<select name="rating" required>
                      <option value="">Choose a rating</option>
                      <?php foreach (range(5,1) as $stars): ?><option value="<?=$stars?>"><?=$stars?> out of 5</option><?php endforeach ?>
                    </select></label>
                    <label>How was your event?<textarea rows="3" name="comment" maxlength="1500" required></textarea></label>
                    <button class="ce-button ce-button-gold" type="submit">Send feedback</button>
                  </form>
                </details>
              <?php elseif ($booking['rating']): ?>
                <p class="rs-note">Your rating · <?=(int)$booking['rating']?> out of 5</p>
              <?php endif ?>
            </article>
          <?php endforeach ?>
          <?php ce_account_pager($tab,$page,count($bookings)>$size) ?>
        </section>
      <?php elseif ($tab==='profile'): ?>
        <form class="rs-panel rs-inset rs-profile" method="post" id="profile">
          <h2>Personal details</h2>
          <?php ce_account_csrf() ?>
          <input type="hidden" name="action" value="profile">
          <div class="rs-names">
            <label>First name<input name="nm" value="<?=ce_e($customer['nm'])?>" maxlength="60" autocomplete="given-name" required></label>
            <label>Surname<input name="surnm" value="<?=ce_e($customer['surnm'])?>" maxlength="60" autocomplete="family-name" required></label>
          </div>
          <label>Email<input type="email" name="email" value="<?=ce_e($customer['email'])?>" maxlength="190" autocomplete="email" required></label>
          <label>Mobile<input type="tel" inputmode="numeric" name="mo" pattern="[6-9][0-9]{9}" maxlength="10" value="<?=ce_e($customer['mo'])?>" autocomplete="tel-national" required></label>
          <label>Address<textarea name="adrs" rows="3" maxlength="255" autocomplete="street-address" required><?=ce_e($customer['adrs'])?></textarea></label>
          <button type="submit" class="ce-button ce-button-gold">Save profile</button>
        </form>
      <?php elseif ($tab==='security'): ?>
        <form class="rs-panel rs-inset rs-profile" method="post">
          <h2>Change password</h2>
          <?php ce_account_csrf() ?>
          <input type="hidden" name="action" value="password">
          <input type="hidden" name="username" value="<?=ce_e($customer['unm'])?>" autocomplete="username">
          <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
          <label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="10" maxlength="72" aria-describedby="password-hint" required></label>
          <p class="rs-note" id="password-hint">Use 10 to 72 characters, including uppercase and lowercase letters and a number. The maximum length is 72 bytes.</p>
          <label>Confirm new password<input type="password" name="repeat_password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
          <button type="submit" class="ce-button ce-button-gold">Update password</button>
        </form>
      <?php endif ?>
      <section class="rs-panel rs-inset rs-news" aria-label="Notifications">
        <div class="rs-row">
          <h2><?=$viewingNotifications ? 'Notifications' : 'Latest updates'?></h2>
          <?php if (!$viewingNotifications): ?><a href="?tab=notifications" class="rs-link">View all →</a>
          <?php elseif ($isUnread): ?><form method="post">
            <?php ce_account_csrf() ?>
            <input type="hidden" name="action" value="read">
            <button class="rs-link" type="submit">Mark all as read</button>
          </form><?php endif ?>
        </div>
        <?php if (!$notifications): ?><p class="rs-note">Your planner’s updates and payment activity will appear here.</p><?php endif ?>
        <?php foreach (array_slice($notifications,0,$size) as $item): ?>
          <a class="rs-update" href="receipt.php?id=<?=(int)$item['booking_id']?>">
            <span class="rs-row">
              <small>#<?=(int)$item['booking_id']?> · <?=ce_reservation_date($item['event_at'],true)?></small>
              <?php if ($item['unread']): ?><span class="rs-unread" aria-label="Unread"></span><?php endif ?>
            </span>
            <strong><?=ce_e($item['title'])?></strong>
            <span><?=ce_e($item['note'] ?: $item['thm_nm'])?></span>
          </a>
        <?php endforeach ?>
        <?php if ($viewingNotifications) ce_account_pager($tab,$page,count($notifications)>$size) ?>
      </section>
      <?php if ($viewingNotifications): ?>
        <aside class="rs-panel rs-inset rs-help">
          <p class="ce-kicker">Planning support</p>
          <h2>Need a hand?</h2>
          <p>Include your booking number when contacting your planner.</p>
          <a href="contact.php" class="rs-link">Contact us →</a>
        </aside>
      <?php endif ?>
    </div>
  </div>
  <?php if ($showBookings): ?>
    <dialog class="rs-confirm rs-panel" aria-labelledby="confirm-title" aria-describedby="confirm-message">
      <h2 id="confirm-title">Confirm cancellation</h2>
      <p id="confirm-message"></p>
      <form method="dialog" class="rs-actions">
        <button class="ce-button ce-button-outline" value="cancel" autofocus>Keep booking</button>
        <button class="ce-button" value="confirm">Confirm</button>
      </form>
    </dialog>
  <?php endif ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
