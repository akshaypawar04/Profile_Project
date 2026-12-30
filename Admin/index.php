<?php
require __DIR__.'/../app/staff.php';
require_once __DIR__.'/../app/payment_gateway.php';
require_once __DIR__.'/../app/staff_reports.php';
ce_require_admin();
if (!ce_payment_expire_reservations($con)) ce_staff_failure(503,'Cannot update payment reservations at the moment.');
$metrics = staff_revenue_metrics();
$upcoming = staff_rows("SELECT id,nm,thm_nm,date,status FROM booking WHERE date>=CURRENT_DATE AND status IN ('Confirmed','Pending') ORDER BY date,id LIMIT 5");
$recent = staff_rows("SELECT id,nm,thm_nm,date,status,payment_status,price FROM booking ORDER BY id DESC LIMIT 6");
$activity = staff_one("SELECT (SELECT COUNT(*) FROM registration) customers, (SELECT COUNT(*) FROM vendors WHERE active=1) vendors,
 (SELECT COUNT(*) FROM booking WHERE cancel_requested_at IS NOT NULL AND status IN ('Pending','Confirmed')) cancellations,
 (SELECT COUNT(*) FROM feedback WHERE archived_at IS NULL) inbox");
$distribution = staff_rows("SELECT COALESCE(NULLIF(event_type,''),'Other') label,COUNT(*) total FROM booking GROUP BY label ORDER BY total DESC LIMIT 5");
require __DIR__.'/header.php';
?>
<div class="staff-header">
    <div><p class="admin-overline"><?=ce_e(date('l, j F Y'))?></p><h1>Event overview</h1></div>
    <a class="ce-button" href="view_order.php">Manage bookings <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
</div>
<div class="ce-kpis">
    <?php staff_kpi('Total bookings',(int)$metrics['total'],'calendar-o','view_order.php');
    staff_kpi('Upcoming events',(int)$metrics['upcoming'],'clock-o','view_order.php?scope=upcoming');
    staff_kpi('Completed events',(int)$metrics['completed'],'check-circle-o','view_order.php?status=Completed');
    staff_kpi('Pending payments',(int)$metrics['unpaid'],'credit-card','view_order.php?scope=unpaid'); ?>
</div>
<div class="staff-columns">
    <section class="ce-premium-card staff-chart">
        <div class="ce-admin-section-head"><h2>Bookings by event</h2><a href="reports.php">Revenue report <i class="fa fa-angle-right" aria-hidden="true"></i></a></div>
        <?php if (!$distribution): ?><p>Your event mix will appear after the first booking.</p><?php endif ?>
        <?php foreach ($distribution as $bar): ?>
        <div class="staff-bar"><span><?=ce_e($bar['label'])?></span><progress max="<?=(int)$metrics['total']?>" value="<?=(int)$bar['total']?>" aria-label="<?=ce_e($bar['label'])?>"></progress><strong><?=(int)$bar['total']?></strong></div>
        <?php endforeach ?>
        <p>Most booked categories · All time</p>
    </section>
    <section class="ce-premium-card staff-totals">
        <h2>Collections</h2>
        <strong><?=staff_money($metrics['offline'])?></strong>
        <p>Manually recorded · Pay Later</p>
        <dl><dt>TEST captures</dt><dd><?=staff_money($metrics['captured'])?></dd>
            <dt>TEST refunds</dt><dd><?=staff_money($metrics['refunds'])?></dd>
        </dl>
    </section>
</div>
<div class="overview-grid">
    <div>
        <section class="staff-card">
            <div class="ce-admin-section-head"><h2>Recent bookings</h2><a href="view_order.php">View all <i class="fa fa-angle-right" aria-hidden="true"></i></a></div>
            <div class="ce-admin-table-wrap"><table class="table">
                <thead><tr><th>Customer</th><th>Event date</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$recent): ?><tr><td colspan="4">New bookings will appear here.</td></tr><?php endif ?>
                <?php foreach ($recent as $event): ?>
                <tr><td><a href="order.php?id=<?=(int)$event['id']?>"><?=ce_e($event['nm'])?></a><small><?=ce_e($event['thm_nm'])?></small></td>
                    <td><?=ce_e($event['date'])?></td><td><?=staff_money($event['price'])?></td><td><?=ce_staff_status($event['status'])?></td></tr>
                <?php endforeach ?>
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="staff-stack">
        <section class="staff-card">
            <div class="ce-admin-section-head"><h2>Next on the calendar</h2></div>
            <?php if (!$upcoming): ?><p class="staff-inset">No upcoming bookings yet.</p><?php endif ?>
            <?php foreach ($upcoming as $event): ?>
            <a class="staff-shortcut" href="order.php?id=<?=(int)$event['id']?>"><time><?=date('d M',strtotime($event['date']))?></time><span><?=ce_e($event['thm_nm'])?><small><?=ce_e($event['nm'])?></small></span></a>
            <?php endforeach ?>
        </section>
        <section class="staff-card">
            <div class="ce-admin-section-head"><h2>Workspace</h2></div>
            <?php foreach ([['view_order.php?status=Pending','Pending bookings','clock-o',$metrics['pending']],['view_order.php?scope=cancellations','Cancellation requests','flag-o',$activity['cancellations']],['customers.php','Customers','users',$activity['customers']],['vendors.php','Active vendors','building-o',$activity['vendors']],['view_feedback.php','Feedback','comments-o',$activity['inbox']]] as [$link,$label,$icon,$count]): ?>
            <a class="staff-shortcut" href="<?=$link?>"><i class="fa fa-<?=$icon?>" aria-hidden="true"></i><?=$label?><strong><?=(int)$count?></strong></a>
            <?php endforeach ?>
        </section>
    </div>
</div>
<?php require __DIR__.'/footer.php' ?>
