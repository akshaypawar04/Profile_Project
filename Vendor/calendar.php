<?php
require __DIR__.'/../app/vendor_portal.php';
$staffError = staff_post(function() use ($vendorId) {
    $date = staff_text('date',10,10);
    $available = staff_text('available',1,1);
    $note = staff_text('note',255);
    staff_require(staff_day($date) && $date>=date('Y-m-d'),'Choose today or a future date.');
    staff_require(in_array($available,['0','1'],true),'Select a valid availability.');
    // Serialize changes with staff_assign_vendor before checking both assignment tables.
    staff_require(staff_one('SELECT id FROM vendors WHERE id=? AND active=1 FOR UPDATE',[$vendorId]),'Vendor unavailable.');
    if ($available==='0') {
        $current = staff_one('SELECT id FROM ce_vendor_jobs WHERE vendor_id=? AND active_date=? FOR UPDATE',[$vendorId,$date]);
        $legacy = staff_one("SELECT j.id FROM vendor_assignments j JOIN bookings b ON b.id=j.booking_id
            WHERE j.vendor_id=? AND b.event_date=? AND j.status NOT IN ('Rejected','Cancelled') AND b.status NOT IN ('Rejected','Cancelled') FOR UPDATE",[$vendorId,$date]);
        staff_require(!$current && !$legacy,'Resolve the existing assignment before blocking that date.');
    }
    staff_stmt('INSERT INTO vendor_availability(vendor_id,available_date,available,note) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE available=VALUES(available),note=VALUES(note)',[$vendorId,$date,(int)$available,$note]);
    return 'Availability saved for '.date('j M Y',strtotime($date)).'.';
}, 'calendar.php');
$days = staff_rows('SELECT * FROM vendor_availability WHERE vendor_id=? AND available_date>=CURRENT_DATE ORDER BY available_date',[$vendorId]);
$schedule = [];
foreach ($days as $day) $schedule[$day['available_date']] = [$day['available']?'Available':'Unavailable',$day['note'],''];
foreach (vendor_jobs($vendorId) as $job) {
    if ($job['event_date']<date('Y-m-d') || in_array($job['status'],['Rejected','Cancelled'],true) || in_array($job['booking_status'],['Rejected','Cancelled'],true)) continue;
    $schedule[$job['event_date']] = [$job['status'],$job['service_name'],'index.php#job-'.$job['legacy'].'-'.$job['id']];
}
ksort($schedule);
require __DIR__.'/../app/staff_header.php';
?>
<h1>Availability</h1>
<p>Dates are open by default. Block a day off or reopen it for requests. An assignment reserves the whole day.</p>
<form method="post" class="ce-payment-filters">
    <?php staff_csrf() ?>
    <label>Date<input type="date" name="date" min="<?=date('Y-m-d')?>" required></label>
    <label>Availability<select name="available"><option value="0">Unavailable</option><option value="1">Available</option></select></label>
    <label>Note (optional)<input name="note" maxlength="255"></label>
    <button>Save date</button>
</form>
<section class="staff-card">
    <div class="ce-admin-section-head"><h2>Upcoming schedule</h2></div>
    <?php if (!$schedule): ?><p class="staff-inset">All upcoming dates are open.</p><?php endif ?>
    <?php foreach ($schedule as $date=>[$status,$note,$link]): ?>
    <div class="staff-shortcut">
        <time datetime="<?=ce_e($date)?>"><?=date('D, j M Y',strtotime($date))?></time>
        <?=ce_staff_status($status)?>
        <?php if ($link): ?><a href="<?=ce_e($link)?>"><?=ce_e($note)?> →</a>
        <?php else: ?><span><?=ce_e($note)?></span>
        <form method="post">
            <?php staff_csrf() ?>
            <input type="hidden" name="date" value="<?=ce_e($date)?>">
            <button class="staff-secondary" name="available" value="<?=$status==='Available'?'0':'1'?>"><?=$status==='Available'?'Block date':'Reopen date'?></button>
        </form>
        <?php endif ?>
    </div>
    <?php endforeach ?>
</section>
<?php require __DIR__.'/../Admin/footer.php' ?>
