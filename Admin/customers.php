<?php
require __DIR__ . '/../app/staff.php';
ce_require_admin();
$staffError = staff_post(function() {
    $id = staff_int('id');
    $action = staff_text('action',10);
    staff_require(in_array($action,['activate','suspend'],true),'Select a supported action.');
    $active = (int)($action==='activate');
    $customer = staff_one('SELECT active FROM registration WHERE id=? FOR UPDATE',[$id]);
    staff_require($customer && (int)$customer['active']!==$active,'Customer account unavailable or already updated.');
    if (!$active) {
        $open = staff_one("SELECT id FROM booking WHERE customer_id=? AND status IN ('Pending','Confirmed') LIMIT 1 FOR UPDATE",[$id]);
        staff_require(!$open,'Resolve all pending and confirmed bookings before suspending this account.');
    }
    staff_stmt('UPDATE registration SET active=?,session_version=session_version+1 WHERE id=?',[$active,$id]);
    return $active ? 'Customer access restored.' : 'Customer sign-in suspended. Booking history was preserved.';
}, 'customers.php');
$customers = mysqli_query($con, 'SELECT r.id, r.nm, r.surnm, r.email, r.mo, r.active, COUNT(b.id) AS num_bookings
    FROM registration r LEFT JOIN booking b ON b.customer_id = r.id
    GROUP BY r.id, r.nm, r.surnm, r.email, r.mo, r.active ORDER BY r.nm, r.surnm, r.id');
if (!$customers) ce_staff_failure(503, 'The customer directory is temporarily unavailable.');
require __DIR__ . '/header.php';
?>
<section>
    <h1>Customers</h1>
    <div class="ce-admin-table-wrap" data-search="Search by name, email or phone" data-filter="Access">
        <table class="table">
            <thead><tr><th>Customer</th><th>Email</th><th>Phone</th><th>Bookings</th><th>History</th><th>Access</th></tr></thead>
            <tbody>
            <?php if (!$customers->num_rows): ?><tr><td colspan="6">No registered customers yet.</td></tr><?php endif ?>
            <?php while ($customer = $customers->fetch_assoc()): ?>
                <tr data-value="<?=$customer['active']?'Active':'Suspended'?>">
                    <td><strong><?=ce_e(trim($customer['nm'] . ' ' . $customer['surnm']))?></strong><small>#<?=(int)$customer['id']?></small></td>
                    <td><?=ce_e($customer['email'])?></td>
                    <td><?=ce_e($customer['mo'])?></td>
                    <td><?=number_format($customer['num_bookings'])?></td>
                    <td><a href="view_order.php?customer=<?=(int)$customer['id']?>">View bookings <i class="fa fa-angle-right" aria-hidden="true"></i></a></td>
                    <td><form class="ce-inline-form" method="post" data-confirm="<?=$customer['active']?'Suspend sign-in for this customer? Booking history will be retained.':'Restore sign-in for this customer?'?>">
                        <?php staff_csrf() ?>
                        <input type="hidden" name="id" value="<?=(int)$customer['id']?>">
                        <?=ce_staff_status($customer['active']?'Active':'Suspended')?>
                        <button class="staff-secondary" name="action" value="<?=$customer['active']?'suspend':'activate'?>"><?=$customer['active']?'Suspend':'Activate'?></button>
                    </form></td>
                </tr>
            <?php endwhile ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
