<?php
require __DIR__.'/../app/vendor_portal.php';
$completed = array_filter(vendor_jobs($vendorId), fn($job)=>$job['status']==='Completed');
usort($completed,fn($a,$b)=>strcmp($b['event_date'],$a['event_date']));
$amounts = ['Paid'=>0,'Pending'=>0];
foreach ($completed as $job) {
    $status = $job['payment_status'];
    if (isset($amounts[$status])) $amounts[$status] += (float)$job['agreed_cost'];
}
require __DIR__.'/../app/staff_header.php';
?>
<h1>Earnings</h1>
<div class="ce-kpis">
    <?php staff_kpi('Completed',count($completed),'check');
    staff_kpi('Agreed fees',staff_money(array_sum(array_column($completed,'agreed_cost'))),'rupee');
    staff_kpi('Paid in full',staff_money($amounts['Paid']),'check-circle-o');
    staff_kpi('Pending payout',staff_money($amounts['Pending']),'clock-o'); ?>
</div>
<p>These are records of completed assignments. Partially paid fees appear only in the agreed total. The event team handles payouts offline.</p>
<div class="ce-admin-table-wrap" data-filter="Status" data-search="Search assignments"><table class="table">
<thead><tr><th>Event date</th><th>Service</th><th>Agreed fee</th><th>Status</th><th>Payout reference</th></tr></thead>
<tbody>
<?php if (!$completed): ?><tr><td colspan="5">Completed assignments will appear here.</td></tr><?php endif ?>
<?php foreach ($completed as $job): ?>
<tr data-value="<?=ce_e($job['payment_status'])?>">
    <td><?=ce_e($job['event_date'])?></td><td><a href="index.php#job-<?=(int)$job['legacy']?>-<?=(int)$job['id']?>"><?=ce_e($job['service_name'])?></a><small><?=ce_e($job['thm_nm'])?></small></td>
    <td><?=staff_money($job['agreed_cost'])?></td><td><?=ce_staff_status($job['payment_status'])?></td>
    <td><?=ce_e($job['payout_reference']?:'—')?><small><?=ce_e($job['paid_at'])?></small></td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<?php require __DIR__.'/../Admin/footer.php' ?>
