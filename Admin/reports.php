<?php
require __DIR__.'/../app/staff.php';
require __DIR__.'/../app/staff_reports.php';
ce_require_admin();
$from = is_string($_GET['from'] ?? '') ? trim($_GET['from'] ?? '') : '';
$to = is_string($_GET['to'] ?? '') ? trim($_GET['to'] ?? '') : '';
$filter = [];
$params = [];
foreach (['>='=>$from,'<='=>$to] as $op=>$date) {
    if ($date === '') continue;
    if (!staff_day($date)) ce_staff_failure(422,'Enter valid event dates.');
    $filter[] = 'date '.$op.' ?';
    $params[] = $date;
}
if ($from && $to && $to < $from) ce_staff_failure(422,'The start date must be before the end date.');
$where = $filter ? 'WHERE '.implode(' AND ', $filter) : '';
$metrics = staff_revenue_metrics($where,$params);
$events = staff_stmt(staff_revenue_source().' '.$where.' ORDER BY date DESC,b.id DESC', $params)->get_result();
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="classic-events-revenue-'.date('Ymd').'.csv"');
    $stream = fopen('php://output','w');
    fwrite($stream,"\xEF\xBB\xBF");
    staff_report_csv($stream,['Booking ID','Event date','Customer','Event','Booking status','Payment status','Total INR','Manual recorded INR','Razorpay TEST captures INR','Razorpay TEST refunds INR']);
    while ($event = $events->fetch_row()) staff_report_csv($stream,$event);
    fclose($stream);
    exit;
}
require __DIR__.'/header.php';
?>
<div class="staff-header"><div><p class="admin-overline">Classic Events · <?=date('j M Y')?></p><h1>Revenue report</h1></div>
    <div class="staff-actions no-print"><button class="staff-secondary" data-print type="button">Print / PDF</button>
    <a class="ce-button" data-export href="?<?=ce_e(http_build_query(['from'=>$from,'to'=>$to,'export'=>'csv']))?>">Export CSV <i class="fa fa-download" aria-hidden="true"></i></a></div>
</div>
<form class="ce-payment-filters no-print" method="get">
    <label>Event date from<input type="date" name="from" value="<?=ce_e($from)?>"></label>
    <label>Event date until<input type="date" name="to" value="<?=ce_e($to)?>"></label>
    <button>Apply</button><a class="ce-button ce-button-outline" href="reports.php">Clear</a>
</form>
<p><?=ce_e($from ?: 'First event')?> to <?=ce_e($to ?: 'last event')?> · <?=(int)$metrics['total']?> bookings. Gateway test amounts are shown separately from manual receipts.</p>
<div class="ce-kpis">
    <?php staff_kpi('Recorded offline',staff_money($metrics['offline']),'rupee');
    staff_kpi('TEST captures',staff_money($metrics['captured']),'credit-card');
    staff_kpi('TEST refunds',staff_money($metrics['refunds']),'undo');
    staff_kpi('Net TEST amount',staff_money($metrics['captured']-$metrics['refunds']),'balance-scale'); ?>
</div>
<p>Totals reflect current payment records grouped by event date. Offline totals include Pay Later records marked Recorded only. TEST results include captures awaiting review and deduct processed refunds.</p>
<div class="ce-admin-table-wrap"><table class="table"><thead><tr><th>Booking</th><th>Event</th><th>Payment</th><th>Recorded</th><th>TEST captured</th><th>TEST refunded</th></tr></thead><tbody>
    <?php if (!$events->num_rows): ?><tr><td colspan="6">No bookings in this date range.</td></tr><?php endif ?>
    <?php while ($item = $events->fetch_assoc()): ?><tr>
        <td><a href="order.php?id=<?=(int)$item['id']?>">#<?=(int)$item['id']?> · <?=ce_e($item['nm'])?></a><small><?=ce_e($item['status'])?></small></td>
        <td><?=ce_e($item['thm_nm'])?><small><?=ce_e($item['date'])?> · <?=staff_money($item['price'])?></small></td>
        <td><?=ce_staff_status($item['payment_status'])?></td><td><?=staff_money($item['offline'])?></td>
        <td><?=staff_money($item['test_captured'])?></td><td><?=staff_money($item['refunded'])?></td>
    </tr><?php endwhile ?>
</tbody></table></div>
<?php require __DIR__.'/footer.php' ?>
