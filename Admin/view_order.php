<?php
require __DIR__.'/../app/staff.php';
require_once __DIR__.'/../app/payment_gateway.php';
ce_require_admin();
if (!ce_payment_expire_reservations($con)) ce_staff_failure(503, 'Reservations could not be updated.');
$customer = filter_input(INPUT_GET, 'customer', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
$statuses = ['Pending','Confirmed','Completed','Cancelled','Rejected'];
$selected = in_array($_GET['status'] ?? null, $statuses, true) ? $_GET['status'] : '';
$scopes = ['upcoming'=>['Upcoming',"status IN ('Pending','Confirmed') AND date>=CURRENT_DATE"], 'unpaid'=>['Pending payments',"status IN ('Pending','Confirmed','Completed') AND payment_status NOT IN ('Recorded','Paid','Refunded','Partially Refunded','Refund Required')"],'cancellations'=>['Cancellation requests',"cancel_requested_at IS NOT NULL AND status IN ('Pending','Confirmed')"]];
$scope = is_string($_GET['scope'] ?? null) && isset($scopes[$_GET['scope']]) ? $_GET['scope'] : '';
$where = []; $params = [];
if ($customer) { $where[] = 'customer_id=?'; $params[] = $customer; }
if ($selected) { $where[] = 'status=?'; $params[] = $selected; }
if ($scope) $where[] = $scopes[$scope][1];
foreach (['from'=>'>=','to'=>'<='] as $key=>$op) {
    $date = $_GET[$key] ?? '';
    if (!is_string($date) || ($date && !staff_day($date))) ce_staff_failure(422,'Check the event dates.');
    if ($date !== '') { $where[] = "date $op ?"; $params[] = $date; }
}
if (!empty($_GET['from']) && !empty($_GET['to']) && $_GET['from']>$_GET['to']) ce_staff_failure(422,'The start date must be before the end date.');
$sql = 'SELECT id,nm,email,thm_nm,date,price,status,payment_status,cancel_requested_at FROM booking';
if ($where) $sql .= ' WHERE '.implode(' AND ',$where);
$rows = staff_rows($sql.($scope==='upcoming'?' ORDER BY date,id':' ORDER BY id DESC'),$params);
$deleteError = $_SESSION['booking_delete_error'] ?? '';
unset($_SESSION['booking_delete_error']);
$staffError = is_string($deleteError) ? $deleteError : '';
require __DIR__.'/header.php';
?>
<h1>Bookings</h1>
<?php if ($customer): ?><p>Customer #<?=(int)$customer?></p><?php endif ?>
<form method="get" class="ce-payment-filters">
    <?php if ($customer): ?><input type="hidden" name="customer" value="<?=$customer?>"><?php endif ?>
    <label>Show<select name="scope"><option value="">All bookings</option><?php foreach ($scopes as $key=>[$label]): ?><option value="<?=$key?>" <?=$scope===$key?'selected':''?>><?=$label?></option><?php endforeach ?></select></label>
    <label>Status<select name="status"><option value="">All statuses</option><?php foreach ($statuses as $status): ?><option <?=$selected===$status?'selected':''?>><?=$status?></option><?php endforeach ?></select></label>
    <label>From<input name="from" type="date" value="<?=ce_e($_GET['from']??'')?>"></label>
    <label>Until<input name="to" type="date" value="<?=ce_e($_GET['to']??'')?>"></label>
    <button>Apply</button><a class="ce-button staff-secondary" href="view_order.php">Clear</a>
</form>
<div class="ce-admin-table-wrap" data-search="Search bookings">
<table class="table"><thead><tr><th>Customer</th><th>Package</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th>Action</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="7">No bookings to display.</td></tr><?php endif ?>
<?php foreach ($rows as $row): $id = (int)$row['id']; ?>
<tr id="booking-<?=$id?>" data-value="<?=ce_e($row['status'])?>">
    <td><strong><?=ce_e($row['nm'])?></strong><small><?=ce_e($row['email'])?></small><small>Booking #<?=$id?></small></td>
    <td><?=ce_e($row['thm_nm'])?></td><td><?=ce_e($row['date'])?></td>
    <td data-sort="<?=ce_e($row['price'])?>"><?=staff_money($row['price'])?></td>
    <td><?=ce_staff_status($row['status'])?><?php if ($row['cancel_requested_at']): ?><small>Cancellation requested</small><?php endif ?></td>
    <td><?=ce_staff_status($row['payment_status'])?></td>
    <td><div class="staff-actions">
        <a href="order.php?id=<?=$id?>">Manage<span class="sr-only"> booking #<?=$id?></span></a>
        <form method="post" action="delete_book.php" data-confirm="Delete booking #<?=$id?>? This cannot be undone.">
            <?php staff_csrf() ?>
            <input type="hidden" name="id" value="<?=$id?>">
            <button type="submit" class="staff-danger">Delete</button>
        </form>
    </div></td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<?php require __DIR__.'/footer.php' ?>
