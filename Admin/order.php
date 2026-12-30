<?php
require __DIR__.'/../app/staff.php';
require __DIR__.'/../app/staff_orders.php';
require_once __DIR__.'/../app/payment_gateway.php';
ce_require_admin();
if (!ce_payment_expire_reservations($con)) ce_staff_failure(503,'Cannot verify payment reservations.');
$id = (int)filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$sql = 'SELECT * FROM booking WHERE id=?';
$staffError = staff_post(function() use($id,$sql) {
    $row = staff_one($sql.' FOR UPDATE',[$id]);
    staff_require($row,'Booking not found.');
    $action = staff_text('action',20);
    return match ($action) {
        'save','decline'=>staff_update_booking($row),
        'assign'=>staff_assign_vendor($row),
        'payout','withdraw'=>staff_job_action($id,$action),
        default=>throw new DomainException('Unknown action.')
    };
}, 'order.php?id='.$id);
$row = staff_one($sql,[$id]);
if (!$row) ce_staff_failure(404,'Booking not found.');
$services = staff_rows('SELECT item_name,quantity,line_total FROM booking_catalogue_addons WHERE booking_id=?',[$id]);
$jobs = staff_rows('SELECT j.*,v.name FROM ce_vendor_jobs j JOIN vendors v ON v.id=j.vendor_id WHERE j.booking_id=? ORDER BY j.id DESC',[$id]);
$history = staff_rows('SELECT status,payment_status,notes,created_at FROM ce_booking_log WHERE booking_id=? ORDER BY id DESC',[$id]);
$assignable = $row['status']==='Confirmed' && $row['date']>=date('Y-m-d') && !$row['cancel_requested_at'];
$vendors = $assignable ? staff_rows("SELECT v.id,v.name,v.category FROM vendors v JOIN users u ON u.id=v.user_id
    WHERE u.active=1 AND u.role='vendor' AND v.active=1
      AND NOT EXISTS (SELECT 1 FROM vendor_availability a WHERE a.vendor_id=v.id AND a.available_date=? AND a.available=0)
      AND NOT EXISTS (SELECT 1 FROM ce_vendor_jobs j WHERE j.vendor_id=v.id AND j.active_date=?)
      AND NOT EXISTS (SELECT 1 FROM vendor_assignments j JOIN bookings b ON b.id=j.booking_id
        WHERE j.vendor_id=v.id AND b.event_date=? AND j.status NOT IN ('Cancelled','Rejected') AND b.status NOT IN ('Cancelled','Rejected'))
    ORDER BY v.name",[$row['date'],$row['date'],$row['date']]) : [];
require __DIR__.'/header.php';
?>
<p><a href="view_order.php">← All bookings</a></p>
<div class="staff-header"><h1>Booking #<?=$id?></h1><button type="button" class="staff-secondary no-print" data-print><i class="fa fa-print" aria-hidden="true"></i> Print booking</button></div>
<?php if ($row['cancel_requested_at']): ?><p class="alert alert-warning">Cancellation requested on <?=ce_e($row['cancel_requested_at'])?>. Select Cancelled to approve or keep the current status and give a reason to decline.</p><?php endif ?>
<div class="staff-columns order-document">
<article class="ce-premium-card">
    <h2><?=ce_e($row['thm_nm'])?></h2>
    <dl>
        <dt>Booking status</dt><dd><?=ce_staff_status($row['status'])?></dd>
        <dt>Event</dt><dd><?=ce_e($row['event_type'] ?: 'Event')?> · <?=ce_e($row['date'])?></dd>
        <dt>Customer</dt><dd><?=ce_e($row['nm'])?><br><?=ce_e($row['email'])?><br><?=ce_e($row['mo'])?></dd>
        <dt>Venue</dt><dd><?=ce_e(implode(', ',array_filter([$row['venue'],$row['location']])) ?: 'Not supplied')?></dd>
        <dt>Guests</dt><dd><?=ce_e($row['guest_count'] ?: 'Not supplied')?></dd>
        <dt>Requirements</dt><dd><?=nl2br(ce_e($row['requirements'] ?: 'None'))?></dd>
        <?php foreach ($services as $service): ?><dt><?=ce_e($service['item_name'])?> × <?=(int)$service['quantity']?></dt><dd><?=staff_money($service['line_total'])?></dd><?php endforeach ?>
        <dt>Total</dt><dd><?=staff_money($row['price'])?></dd>
        <dt>Payment</dt><dd><?=ce_staff_status($row['payment_status'])?> <?php if ($row['payment_method']==='Razorpay'): ?><a href="payments.php?q=<?=$id?>">Payment history</a><?php endif ?></dd>
    </dl>
</article>
<form method="post" class="ce-premium-card staff-fields" data-confirm="Update the booking and notify the customer? Cancellation releases the reserved date and closes open vendor assignments.">
    <h2>Booking decision</h2>
    <?php staff_csrf() ?>
    <label>Booking status<select name="status"><?php foreach (staff_booking_transitions($row) as $status): ?><option><?=ce_e($status)?></option><?php endforeach ?></select></label>
    <?php if ($row['payment_method']==='Pay Later' && !in_array($row['status'],['Rejected','Cancelled'],true)): ?>
    <label>Manual payment status<select name="payment_status"><option><?=ce_e($row['payment_status'])?></option>
        <?php if ($row['payment_status']==='Pay Later'): ?><option>Recorded</option><?php elseif ($row['payment_status']==='Recorded'): ?><option>Refunded</option><?php endif ?>
    </select><small>Only record completed offline payments or refunds. Include the reference below.</small></label>
    <?php endif ?>
    <label>Note for customer<textarea name="notes" maxlength="500" rows="3"></textarea></label>
    <div class="staff-actions"><button name="action" value="save">Save changes</button>
    <?php if ($row['cancel_requested_at']): ?><button class="staff-secondary" name="action" value="decline">Decline cancellation</button><?php endif ?></div>
</form>
</div>
<h2>Vendor assignments</h2>
<?php foreach ($jobs as $job): ?>
<article class="ce-premium-card">
    <div class="staff-header"><h2><?=ce_e($job['name'])?> · <?=ce_e($job['service_name'])?></h2><?=ce_staff_status($job['status'])?></div>
    <p>Agreed fee <?=staff_money($job['agreed_cost'])?><?php if ($job['paid_at']): ?> · Paid <?=ce_e($job['paid_at'])?> · <?=ce_e($job['payout_reference'])?><?php endif ?></p>
    <?php if (!$job['paid_at'] && !in_array($job['status'],['Rejected','Cancelled'],true)): $complete = $job['status']==='Completed'; ?>
    <form class="ce-inline-form" method="post" data-confirm="<?=$complete?'Record a payment already made outside this platform?':'Cancel this assignment and free up the vendor’s date?'?>">
        <?php staff_csrf() ?><input type="hidden" name="job_id" value="<?=(int)$job['id']?>">
        <?php if ($complete): ?><label>Offline payout reference<input name="reference" minlength="3" maxlength="100" required></label><button name="action" value="payout">Record existing payout</button>
        <?php else: ?><button class="staff-danger" name="action" value="withdraw">Withdraw assignment</button><?php endif ?>
    </form>
    <?php endif ?>
</article>
<?php endforeach ?>
<?php if ($vendors): ?>
<form class="ce-payment-filters" method="post">
    <?php staff_csrf() ?><input type="hidden" name="action" value="assign">
    <label>Available vendor<select name="vendor_id" required><option value="">Choose vendor</option><?php foreach ($vendors as $v): ?><option value="<?=(int)$v['id']?>"><?=ce_e($v['name'].' · '.$v['category'])?></option><?php endforeach ?></select></label>
    <label>Service<input name="service_name" minlength="2" maxlength="120" required></label>
    <label>Agreed fee (₹)<input name="agreed_cost" type="number" min="0.01" step="0.01" required></label><button>Send request</button>
</form>
<?php elseif ($assignable): ?><p>No available vendor accounts on this date. <a href="vendors.php">Manage vendors</a></p>
<?php elseif (!$jobs): ?><p>New assignments require a confirmed upcoming booking.</p><?php endif ?>
<?php if ($history): ?><h2>Customer updates</h2><?php foreach ($history as $entry): ?>
<article class="ce-premium-card"><?=ce_staff_status($entry['status'])?> <?=ce_staff_status($entry['payment_status'])?> · <?=ce_e($entry['created_at'])?><p><?=nl2br(ce_e($entry['notes']))?></p></article>
<?php endforeach; endif ?>
<?php require __DIR__.'/footer.php' ?>
