<?php
require_once __DIR__.'/../app/staff.php';
ce_require_admin();
$ceAdminLinks = [
    'Workspace' => [
        'index.php' => ['Overview','th-large'],
        'view_order.php' => ['Bookings','calendar-o'],
        'customers.php' => ['Customers','users'],
        'vendors.php' => ['Vendors','building-o'],
        'payments.php' => ['Payments','credit-card'],
        'reports.php' => ['Revenue reports','bar-chart'],
        'notifications.php' => ['Notifications','bell-o'],
        'view_feedback.php' => ['Feedback','comments-o'],
    ],
    'Collections' => [
        'catalogue.php' => ['Catalogue','book'],
        'categories.php' => ['Categories','tags'],
        'wed_disp.php' => ['Wedding','heart-o'],
        'birthd_disp.php' => ['Birthday','birthday-cake'],
        'anni_disp.php' => ['Anniversary','diamond'],
        'other_disp.php' => ['Other events','star-o'],
    ],
    'Account' => ['settings.php'=>['Settings','cog']],
];
$ceAdminPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$ceAdminCurrent = ['payment_details.php'=>'payments.php','order.php'=>'view_order.php','item.php'=>'catalogue.php'][$ceAdminPage] ?? $ceAdminPage;
if (preg_match('/^(?:add_(\w+)|(\w+)_edit)\.php$/', $ceAdminPage, $match)) {
    $ceAdminCurrent = ($match[1] ?: $match[2]).'_disp.php';
}
require __DIR__.'/../app/staff_header.php';
