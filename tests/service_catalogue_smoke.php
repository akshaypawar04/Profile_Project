<?php
require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/service_booking.php';

function ce_service_test_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

$database = mysqli_fetch_row(mysqli_query($con, 'SELECT DATABASE()'))[0] ?? '';
ce_service_test_assert($database === 'classic_events_qa' || preg_match('/^ce_customer_qa_[a-f0-9]{16}$/D', $database) === 1, 'Run this smoke test only against the isolated QA schemas.');

$expected = ['CATERING' => 15, 'PHOTOGRAPHY' => 15, 'ADDITIONAL' => 18];
$counts = [];
$result = mysqli_query($con, 'SELECT cc.code,ci.id,ci.unique_code,ci.starting_price FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE cc.code IN (\'CATERING\',\'PHOTOGRAPHY\',\'ADDITIONAL\') AND ci.active=1 ORDER BY cc.code,ci.unique_code');
ce_service_test_assert($result !== false, 'Could not read service catalogue records.');
$samples = [];
while ($row = mysqli_fetch_assoc($result)) {
    $counts[$row['code']] = ($counts[$row['code']] ?? 0) + 1;
    $info = ce_service_info((string)$row['unique_code']);
    ce_service_test_assert($info !== null && $info['category'] === $row['code'], 'Missing service display details for ' . $row['unique_code']);
    if (!isset($samples[$row['code']])) {
        $samples[$row['code']] = $row;
    }
}
ksort($counts);
ksort($expected);
ce_service_test_assert($counts === $expected, 'Expected 15 catering, 15 photography and 18 additional services.');
ce_service_test_assert(count(ce_service_catalogue()) === 48, 'The display map must cover all 48 existing service records.');
$mappedImages = array_values(array_filter(array_column(ce_service_catalogue(), 'image')));
ce_service_test_assert(count($mappedImages) === count(array_unique($mappedImages)), 'Mapped service photographs must not be reused across services.');

$catering = $samples['CATERING'];
$cateringInfo = ce_service_info((string)$catering['unique_code']);
$_SESSION['service_addons'] = [
    (int)$catering['id'] => ['quantity' => (int)$cateringInfo['minimum_guests']],
    (int)$samples['PHOTOGRAPHY']['id'] => ['quantity' => 1],
    (int)$samples['ADDITIONAL']['id'] => ['quantity' => 1],
];
$selection = ce_service_load_session_addons($con);
$expectedTotal = (float)$catering['starting_price'] * (int)$cateringInfo['minimum_guests']
    + (float)$samples['PHOTOGRAPHY']['starting_price']
    + (float)$samples['ADDITIONAL']['starting_price'];
ce_service_test_assert($selection['error'] === '', 'Valid service selection should calculate.');
ce_service_test_assert(count($selection['items']) === 3, 'The booking summary should contain each selected service once.');
ce_service_test_assert(abs((float)$selection['total'] - $expectedTotal) < 0.01, 'Service totals must use catalogue prices and the selected catering guest count.');

$_SESSION['service_addons'] = [
    (int)$catering['id'] => ['quantity' => (int)$cateringInfo['minimum_guests'] - 1],
];
$invalidSelection = ce_service_load_session_addons($con);
ce_service_test_assert($invalidSelection['error'] !== '', 'Catering below its minimum must be rejected.');
unset($_SESSION['service_addons']);

$priceColumn = mysqli_query($con, "SHOW COLUMNS FROM booking LIKE 'price'");
ce_service_test_assert($priceColumn !== false, 'Could not check booking total precision.');
$priceDefinition = mysqli_fetch_assoc($priceColumn);
ce_service_test_assert(($priceDefinition['Type'] ?? '') === 'decimal(12,2)', 'Booking totals must preserve service price precision.');

echo "PASS: 15 catering, 15 photography and 18 additional services, all 48 details mapped, server totals and minimum guest validation verified." . PHP_EOL;
