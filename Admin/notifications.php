<?php
require __DIR__ . '/../app/bootstrap.php';
ce_require_admin();
require_once __DIR__ . '/layout.php';
$result=mysqli_query($con,'SELECT * FROM notifications ORDER BY created_at DESC LIMIT 200');
if (!$result) ce_staff_failure(503, 'Notification history is unavailable.');
require __DIR__ . '/header.php';
$notifications = mysqli_fetch_all($result, MYSQLI_ASSOC);
$counts=['Pending'=>0,'Sent'=>0,'Delivered'=>0,'Failed'=>0,'Cancelled'=>0];
foreach($notifications as $n){if(isset($counts[$n['status']]))$counts[$n['status']]++;}
?>
<section>
  <h1>Notification history</h1>
  <p>Counts reflect up to 200 recent notifications.</p>
  <div class="ce-kpis notice-stats">
    <?php foreach($counts as $status=>$count):?><article class="ce-kpi"><span><?=ce_e($status)?></span><strong><?=$count?></strong></article><?php endforeach?>
  </div>
  <div class="ce-admin-table-wrap" data-search="Search notifications" data-filter="Status"><table class="table"><thead><tr><th>Channel</th><th>Template</th><th>Recipient</th><th>Status</th><th>Created</th></tr></thead><tbody>
  <?php if (!$notifications): ?><tr><td colspan="5">No notifications yet.</td></tr><?php endif ?>
  <?php foreach($notifications as $n):?><tr data-value="<?=ce_e($n['status'])?>"><td><?=ce_e($n['channel'])?></td><td><?=ce_e($n['template_name'])?></td><td><?=ce_e(substr($n['recipient'],0,45))?></td><td><?=ce_staff_status($n['status'])?></td><td><?=ce_e($n['created_at'])?></td></tr><?php endforeach?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
