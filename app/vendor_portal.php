<?php
require_once __DIR__.'/staff.php';
ce_require_vendor();
$ceVendor = staff_one("SELECT v.* FROM vendors v JOIN users u ON u.id=v.user_id WHERE v.user_id=? AND v.active=1 AND u.active=1 AND u.role='vendor'",[(int)$_SESSION['vendor_id']]);
if (!$ceVendor) {
    http_response_code(403);
    ce_staff_head('Profile unavailable');
    echo '<body><main class="admin-main"><h1>No active vendor profile</h1><p>Please contact the event team to confirm your account access.</p><a href="login.php">Return to sign-in</a></main></body></html>';
    exit;
}
$vendorId = (int)$ceVendor['id'];
$ceAdminCurrent = basename($_SERVER['SCRIPT_NAME']??'');
$ceAdminLinks = [
    'Vendor workspace'=>[
        'index.php'=>['Assignments','th-large'],
        'calendar.php'=>['Availability','calendar-o'],
        'services.php'=>['Services','list-ul'],
        'earnings.php'=>['Earnings','rupee'],
        'notifications.php'=>['Notifications','bell-o'],
    ],
    'Account'=>['profile.php'=>['Profile','user-o']],
];

function vendor_next_statuses(string $status): array
{
    return match ($status) {
        'Pending'=>['Accepted'=>'Accept','Rejected'=>'Decline'],
        'Accepted'=>['In Progress'=>'Start work','Cancelled'=>'Cancel assignment'],
        'In Progress'=>['Completed'=>'Mark complete'],
        default=>[]
    };
}

function vendor_jobs(int $vendorId): array
{
    return array_merge(staff_rows(vendor_job_select(false),[$vendorId]),staff_rows(vendor_job_select(true),[$vendorId]));
}

function vendor_job_select(bool $legacy): string
{
    if ($legacy) return "SELECT j.id,j.status,j.agreed_cost,j.payment_status,j.booking_id,b.event_date,b.event_title thm_nm,b.package_name service_name,
        b.customer_name nm,b.guests guest_count,b.requirements,b.venue,'' location,b.status booking_status,j.assigned_at,
        COALESCE(j.completed_at,j.responded_at,j.assigned_at) updated_at,NULL paid_at,NULL payout_reference,NULL cancel_requested_at,1 legacy
        FROM vendor_assignments j JOIN bookings b ON b.id=j.booking_id WHERE j.vendor_id=?";
    return "SELECT j.id,j.status,j.agreed_cost,IF(j.paid_at IS NULL,'Pending','Paid') payment_status,j.booking_id,j.event_date,b.thm_nm,j.service_name,
        b.nm,b.guest_count,b.requirements,b.venue,b.location,b.status booking_status,j.assigned_at,j.updated_at,j.paid_at,j.payout_reference,b.cancel_requested_at,0 legacy
        FROM ce_vendor_jobs j JOIN booking b ON b.id=j.booking_id WHERE j.vendor_id=?";
}

function vendor_change_job(int $vendorId): string
{
    $id = staff_int('assignment_id');
    $legacy = ($_POST['legacy'] ?? '')==='1';
    $status = staff_text('status',20);
    $job = staff_one(vendor_job_select($legacy).' AND j.id=? FOR UPDATE',[$vendorId,$id]);
    staff_require($job && !in_array($job['booking_status'],['Cancelled','Rejected'],true) && isset(vendor_next_statuses($job['status'])[$status]),'Assignment or status unavailable. Refresh to see current requests.');
    staff_require(!$job['cancel_requested_at'],'The event team is reviewing a cancellation request.');
    if ($legacy) {
        staff_stmt("UPDATE vendor_assignments SET responded_at=COALESCE(responded_at,NOW()),completed_at=IF(?='Completed',NOW(),completed_at),status=? WHERE id=? AND vendor_id=?",[$status,$status,$id,$vendorId]);
    } else {
        staff_stmt('UPDATE ce_vendor_jobs SET status=? WHERE id=? AND vendor_id=?',[$status,$id,$vendorId]);
    }
    return 'Assignment updated.';
}
