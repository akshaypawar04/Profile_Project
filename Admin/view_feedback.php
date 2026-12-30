<?php
require __DIR__ . '/../app/bootstrap.php';
ce_require_admin();
require_once __DIR__ . '/layout.php';
$feedback = mysqli_query($con, 'SELECT id,unm,email,comment,rating,booking_id,archived_at FROM feedback ORDER BY archived_at IS NOT NULL,id DESC');
if (!$feedback) ce_staff_failure(503, 'Customer feedback is temporarily unavailable.');
include __DIR__ . '/header.php';
?>
<section>
    <h1>Customer feedback</h1>
    <div class="ce-admin-table-wrap" data-search="Search feedback" data-filter="Status" data-selected="Inbox">
        <table class="table">
            <thead><tr><th>Customer</th><th>Email</th><th>Comment</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (!$feedback->num_rows): ?><tr><td colspan="4">No customer messages yet.</td></tr><?php endif ?>
            <?php while ($item = $feedback->fetch_row()): ?>
                <tr data-value="<?=$item[6]?'Archived':'Inbox'?>">
                    <td><?=ce_e($item[1])?></td>
                    <td><?=ce_e($item[2])?></td>
                    <td>
                        <?php if ($item[5]): ?><a href="order.php?id=<?=(int)$item[5]?>">Booking #<?=(int)$item[5]?></a> · <?=(int)$item[4]?> / 5<br><?php endif ?>
                        <?=nl2br(ce_e($item[3]))?>
                    </td>
                    <td>
                        <form method="post" action="delete_feedback.php">
                            <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
                            <input type="hidden" name="id" value="<?=(int)$item[0]?>">
                            <button type="submit" class="staff-secondary" name="action" value="<?=$item[6]?'restore':'archive'?>"><?=$item[6]?'Restore':'Archive'?></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
