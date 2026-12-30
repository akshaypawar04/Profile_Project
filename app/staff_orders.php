<?php
function staff_booking_transitions(array $row): array
{
    $current = $row['status'];
    $allowed = [$current];
    if ($current === 'Pending') $allowed = array_merge($allowed,['Confirmed','Rejected','Cancelled']);
    if ($current === 'Confirmed') {
        $allowed[] = 'Cancelled';
        if ($row['date'] <= date('Y-m-d')) $allowed[] = 'Completed';
    }
    return $allowed;
}

function staff_update_booking(array $row): string
{
    $id = (int)$row['id'];
    $status = staff_text('status',20,1);
    $payment = $row['payment_status'];
    $notes = staff_text('notes',500);
    $decline = ($_POST['action'] ?? null) === 'decline';
    $cancel = in_array($status, ['Cancelled','Rejected'],true);
    staff_require(in_array($status,staff_booking_transitions($row),true),'Booking status has changed. Review the updated details.');
    if ($decline) {
        staff_require($row['cancel_requested_at'] && $notes !== '' && $status === $row['status'],'Keep the current status and add a reason for declining the request.');
        $notes = 'Cancellation declined. '.mb_substr($notes,0,470);
    } elseif ($row['cancel_requested_at'] && !$cancel) {
        staff_require($status === $row['status'], 'Review the cancellation request before proceeding.');
    }
    if ($row['payment_method'] === 'Razorpay') {
        if (in_array($status,['Confirmed','Completed'],true) && $status !== $row['status']) {
            staff_require($payment==='Paid','Wait for verified payment before confirming this booking.');
        }
    } else {
        $next = staff_text('payment_status',20);
        if ($next !== '' && $next !== $payment) {
            staff_require(!$decline && (($payment==='Pay Later' && $next==='Recorded' && !$cancel) || ($payment==='Recorded' && $next==='Refunded')), 'Invalid manual payment change.');
            staff_require($notes !== '', 'Include the receipt or refund reference in your customer note.');
            $payment = $next;
        }
    }
    if ($cancel) {
        staff_require(!in_array($payment,['Paid','Recorded','Partially Refunded','Refund Required'],true),'Review and fully refund the payment before cancelling.');
        staff_require(!staff_one("SELECT id FROM ce_vendor_jobs WHERE booking_id=? AND status='Completed' LIMIT 1 FOR UPDATE",[$id]),'A vendor already completed work. Review the booking with the vendor.');
        staff_stmt("UPDATE ce_vendor_jobs SET status='Cancelled' WHERE booking_id=? AND status IN ('Pending','Accepted','In Progress')",[$id]);
    }
    if ($status === 'Completed' && $status !== $row['status']) {
        staff_require(!staff_one("SELECT id FROM ce_vendor_jobs WHERE booking_id=? AND status IN ('Pending','Accepted','In Progress') LIMIT 1 FOR UPDATE",[$id]),'Resolve unfinished vendor assignments first.');
    }
    staff_require($notes !== '' || $payment !== $row['payment_status'] || $status !== $row['status'], 'No changes to save.');
    staff_stmt('UPDATE booking SET status=?,payment_status=?,cancel_requested_at=? WHERE id=?',[$status,$payment,($decline||$cancel)?null:$row['cancel_requested_at'],$id]);
    staff_stmt('INSERT INTO ce_booking_log (booking_id,status,payment_status,updated_by_admin_id,notes) VALUES (?,?,?,?,?)',[$id,$status,$payment,(int)$_SESSION['admin_id'],$notes]);
    return 'Booking updated.';
}

function staff_assign_vendor(array $booking): string
{
    staff_require($booking['status']==='Confirmed' && $booking['date']>=date('Y-m-d') && !$booking['cancel_requested_at'],'Only confirmed upcoming bookings without cancellation requests can be assigned.');
    $vendor = staff_int('vendor_id');
    $name = staff_text('service_name',120,2);
    $amount = staff_price('agreed_cost');
    $date = $booking['date'];
    staff_require(staff_one("SELECT v.id FROM vendors v JOIN users u ON u.id=v.user_id WHERE v.id=? AND v.active=1 AND u.active=1 AND u.role='vendor' FOR UPDATE",[$vendor]),'Select an active vendor with portal access.');
    staff_require(!staff_one('SELECT id FROM vendor_availability WHERE vendor_id=? AND available_date=? AND available=0 FOR UPDATE',[$vendor,$date]),'This vendor has marked the date unavailable.');
    staff_require(!staff_one("SELECT a.id FROM vendor_assignments a JOIN bookings b ON b.id=a.booking_id WHERE a.vendor_id=? AND b.event_date=? AND a.status NOT IN ('Rejected','Cancelled') AND b.status NOT IN ('Rejected','Cancelled') FOR UPDATE",[$vendor,$date]),'This vendor has a prior booking.');
    staff_require(!staff_one("SELECT id FROM ce_vendor_jobs WHERE vendor_id=? AND active_date=? FOR UPDATE",[$vendor,$date]),'This vendor already has an assignment on this date.');
    staff_stmt('INSERT INTO ce_vendor_jobs (vendor_id,booking_id,service_name,agreed_cost,event_date) VALUES (?,?,?,?,?)',[$vendor,(int)$booking['id'],$name,$amount,$date]);
    return 'Request added to the vendor inbox.';
}

function staff_job_action(int $bookingId, string $action): string
{
    $jobId = staff_int('job_id');
    $where = ' WHERE id=? AND booking_id=? AND paid_at IS NULL';
    if ($action === 'payout') {
        $reference = staff_text('reference',100,3);
        $result = staff_stmt("UPDATE ce_vendor_jobs SET paid_at=NOW(),payout_reference=? $where AND status='Completed'",[$reference,$jobId,$bookingId]);
    } else {
        $result = staff_stmt("UPDATE ce_vendor_jobs SET status='Cancelled' $where AND status IN ('Pending','Accepted','In Progress')",[$jobId,$bookingId]);
    }
    staff_require($result->affected_rows===1,'The assignment has changed or cannot be updated.');
    return $action==='payout' ? 'Existing payout recorded. No money was transferred.' : 'Assignment cancelled.';
}
