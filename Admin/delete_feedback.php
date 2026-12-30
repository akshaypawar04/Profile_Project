<?php
require __DIR__.'/../app/staff.php';
ce_require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ce_csrf_verify()) {
    http_response_code(400);
    exit('Invalid request.');
}
$staffError = staff_post(function() {
    $restore = ($_POST['action']??'')==='restore';
    $result = staff_stmt('UPDATE feedback SET archived_at=IF(?=1,NULL,NOW()) WHERE id=?',[(int)$restore,staff_int('id')]);
    staff_require($result->affected_rows===1,'Feedback unavailable or already updated.');
    return $restore ? 'Message returned to the inbox.' : 'Message archived.';
}, 'view_feedback.php');
ce_staff_failure(422,$staffError);
