<?php
require __DIR__.'/../app/vendor_portal.php';
$jobs = vendor_jobs($vendorId);
usort($jobs,fn($a,$b)=>strcmp($b['updated_at'],$a['updated_at']));
require __DIR__.'/../app/staff_header.php';
?>
<h1>Notifications</h1>
<section class="staff-card">
    <div class="ce-admin-section-head"><h2>Latest update per assignment</h2></div>
    <?php if (!$jobs): ?><p class="staff-inset">New requests and payment updates will appear here.</p><?php endif ?>
    <?php foreach ($jobs as $job): ?>
    <a class="staff-shortcut" href="index.php#job-<?=(int)$job['legacy']?>-<?=(int)$job['id']?>">
        <time><?=ce_e(date('j M Y, g:i a',strtotime($job['updated_at'])))?></time>
        <span><?=ce_e($job['service_name'])?><small><?=ce_e($job['thm_nm'])?> · <?=ce_e($job['event_date'])?></small></span>
        <strong><?=ce_staff_status($job['cancel_requested_at']?'On hold':($job['paid_at']?'Paid':$job['status']))?></strong>
    </a>
    <?php endforeach ?>
</section>
<?php require __DIR__.'/../Admin/footer.php' ?>
