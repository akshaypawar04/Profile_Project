<?php
require __DIR__.'/../app/vendor_portal.php';
$staffError = staff_post(fn()=>vendor_change_job($vendorId),'index.php');
$jobs = vendor_jobs($vendorId);
$priority = ['Pending'=>0,'Accepted'=>1,'In Progress'=>1,'Completed'=>2,'Rejected'=>3,'Cancelled'=>3];
usort($jobs, fn($a,$b)=>[$priority[$a['status']],$a['event_date']] <=> [$priority[$b['status']],$b['event_date']]);
$count = array_count_values(array_column($jobs,'status'));
$pending = $count['Pending']??0;
$active = ($count['Accepted']??0)+($count['In Progress']??0);
$earnings = array_sum(array_column(array_filter($jobs,fn($j)=>$j['status']==='Completed'),'agreed_cost'));
require __DIR__.'/../app/staff_header.php';
?>
<div class="staff-header">
    <div><p class="admin-overline"><?=ce_e($ceVendor['name'])?></p><h1>Your assignments</h1></div>
    <a href="calendar.php" class="ce-button"><i class="fa fa-calendar-o" aria-hidden="true"></i> Manage availability</a>
</div>
<div class="ce-kpis">
    <?php staff_kpi('New requests',$pending,'envelope-o');
    staff_kpi('Active events',$active,'calendar-o');
    staff_kpi('Completed',$count['Completed']??0,'check-circle-o');
    staff_kpi('Earned',staff_money($earnings),'rupee','earnings.php'); ?>
</div>
<?php if (!$jobs): ?>
<section class="staff-empty"><h2>Your calendar is open</h2><p>New requests from the event team will appear here.</p><a class="ce-button" href="services.php">Manage services</a></section>
<?php endif ?>
<?php foreach ($jobs as $job):
    $options = vendor_next_statuses($job['status']);
    $closed = in_array($job['status'],['Rejected','Cancelled'],true) || in_array($job['booking_status'],['Rejected','Cancelled'],true);
?>
<article class="ce-premium-card vendor-job" id="job-<?=$job['legacy']?>-<?=(int)$job['id']?>">
    <div class="staff-header">
        <div><p class="admin-overline"><?=ce_e(date('j F Y',strtotime($job['event_date'])))?> · Event #<?=(int)$job['booking_id']?></p><h2><?=ce_e($job['thm_nm'])?></h2></div>
        <?=ce_staff_status($job['status'])?>
    </div>
    <p><?=ce_e($job['service_name'])?> · <?=staff_money($job['agreed_cost'])?></p>
    <?php if (!$closed): ?>
    <dl>
        <dt>Location</dt><dd><?=ce_e(implode(', ',array_filter([$job['venue'],$job['location']])) ?: 'To be confirmed')?></dd>
        <dt>Guests</dt><dd><?=ce_e($job['guest_count'] ?: 'To be confirmed')?></dd>
        <?php if ($job['status']!=='Pending'): ?><dt>Customer</dt><dd><?=ce_e($job['nm'])?></dd><?php endif ?>
        <dt>Requirements</dt><dd><?=nl2br(ce_e($job['requirements'] ?: 'No special requirements'))?></dd>
    </dl>
    <?php if ($job['cancel_requested_at']): ?>
    <p class="alert alert-warning">Assignment paused while the team reviews a cancellation request.</p>
    <?php elseif ($options): ?>
    <form method="post" class="staff-actions" data-confirm="Update this assignment? The event team will see your response.">
        <?php staff_csrf() ?><input type="hidden" name="assignment_id" value="<?=(int)$job['id']?>"><input type="hidden" name="legacy" value="<?=(int)$job['legacy']?>">
        <?php foreach ($options as $status=>$label): ?><button name="status" value="<?=$status?>" class="<?=in_array($status,['Rejected','Cancelled'],true)?'staff-danger':''?>"><?=$label?></button><?php endforeach ?>
    </form>
    <?php endif; endif ?>
</article>
<?php endforeach ?>
<?php require __DIR__.'/../Admin/footer.php' ?>
