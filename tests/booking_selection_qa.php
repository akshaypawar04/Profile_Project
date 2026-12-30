<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/booking_selection.php';

function qa_booking_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo 'PASS ' . $message . PHP_EOL;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$con = mysqli_connect('127.0.0.1', 'root', '', 'classic_events', 3307);
mysqli_set_charset($con, 'utf8mb4');
$qaDatabase = 'classic_events_booking_qa_' . bin2hex(random_bytes(4));
$qaCreated = false;

try {
    mysqli_query($con, "CREATE DATABASE `$qaDatabase` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $qaCreated = true;

    $catalogueTables = ['catalogue_categories', 'catalogue_items', 'catalogue_packages'];
    $legacyTables = ['wedding', 'birthday', 'anniversary', 'otherevent'];
    foreach (array_merge($catalogueTables, $legacyTables, ['booking']) as $table) {
        mysqli_query($con, "CREATE TABLE `$qaDatabase`.`$table` LIKE `classic_events`.`$table`");
    }
    foreach (array_merge($catalogueTables, $legacyTables) as $table) {
        mysqli_query($con, "INSERT INTO `$qaDatabase`.`$table` SELECT * FROM `classic_events`.`$table`");
    }
    mysqli_select_db($con, $qaDatabase);

    // The December booking migration adds three services and a custom event with four tiers.
    $catalogueCounts = mysqli_fetch_assoc(mysqli_query($con, 'SELECT
        (SELECT COUNT(*) FROM catalogue_items) AS items,
        (SELECT COUNT(*) FROM catalogue_packages) AS packages'));
    qa_booking_assert(
        (int)$catalogueCounts['items'] === 129 && (int)$catalogueCounts['packages'] === 324,
        'QA clone retains all 129 catalogue items and 324 package tiers'
    );

    $beach = mysqli_query($con, "SELECT ci.id AS item_id,cp.id AS package_id
        FROM catalogue_items ci JOIN catalogue_packages cp ON cp.item_id=ci.id
        WHERE ci.slug='beach-wedding' AND cp.tier='BASIC' LIMIT 1");
    $beachSelection = mysqli_fetch_assoc($beach);
    if (!$beachSelection) {
        throw new RuntimeException('Beach Wedding Essential Theme was not found in the QA catalogue.');
    }

    $_SESSION = [];
    $activePackages = mysqli_query($con, 'SELECT cp.id AS package_id,cp.item_id,cp.active AS package_active,
        ci.availability_status,ci.active AS item_active,cc.active AS category_active,cc.name AS event_type,cp.price
        FROM catalogue_packages cp
        JOIN catalogue_items ci ON ci.id=cp.item_id
        JOIN catalogue_categories cc ON cc.id=ci.category_id');
    $activeCount = 0;
    $catalogueResolutionValid = true;
    while ($package = mysqli_fetch_assoc($activePackages)) {
        $_SESSION['catalogue_booking'] = [
            'item_id' => (int)$package['item_id'],
            'package_id' => (int)$package['package_id'],
        ];
        $resolved = ce_booking_selected_package($con);
        $isActive = (int)$package['package_active'] === 1
            && (int)$package['item_active'] === 1
            && (int)$package['category_active'] === 1
            && $package['availability_status'] !== 'Unavailable';
        $resolvedAsExpected = $isActive
                ? is_array($resolved)
                    && (int)$resolved['id'] === (int)$package['package_id']
                    && $resolved['event_type'] === $package['event_type']
                    && (float)$resolved['price'] === (float)$package['price']
                : $resolved === null;
        $catalogueResolutionValid = $catalogueResolutionValid && $resolvedAsExpected;
        if ($isActive) {
            $activeCount++;
        }
    }
    qa_booking_assert($catalogueResolutionValid, 'active catalogue tiers resolve and inactive item/category/tier combinations are rejected');
    echo 'CATALOGUE_TIERS_RESOLVED=' . $activeCount . PHP_EOL;

    $_SESSION['catalogue_booking'] = [
        'item_id' => (int)$beachSelection['item_id'],
        'package_id' => (int)$beachSelection['package_id'],
    ];
    $beachPackage = ce_booking_selected_package($con);
    qa_booking_assert(
        is_array($beachPackage)
            && $beachPackage['event_type'] === 'Wedding'
            && (float)$beachPackage['price'] === 76000.0,
        'Beach Wedding Essential Theme resolves to the active Wedding tier and database price'
    );

    $legacyMappings = [
        'wedding' => 'Wedding',
        'birthday' => 'Birthday',
        'anniversary' => 'Anniversary',
        'otherevent' => 'Other',
    ];
    $legacyCount = 0;
    $legacyResolutionValid = true;
    foreach ($legacyMappings as $table => $eventType) {
        $legacyPackages = mysqli_query($con, "SELECT id FROM `$table` WHERE archived_at IS NULL");
        while ($legacy = mysqli_fetch_assoc($legacyPackages)) {
            $_SESSION = [
                'legacy_booking' => [
                    'event_type' => $eventType,
                    'package_id' => (int)$legacy['id'],
                ],
            ];
            $resolved = ce_booking_selected_package($con);
            $legacyResolutionValid = $legacyResolutionValid
                && is_array($resolved)
                    && $resolved['event_type'] === $eventType
                    && (int)$resolved['id'] === (int)$legacy['id'];
            $legacyCount++;
        }
    }
    qa_booking_assert($legacyResolutionValid, 'legacy package IDs resolve only against their original package tables');
    echo 'LEGACY_PACKAGES_RESOLVED=' . $legacyCount . PHP_EOL;

    $_SESSION = [
        'catalogue_booking' => [
            'item_id' => (int)$beachSelection['item_id'],
            'package_id' => (int)$beachSelection['package_id'],
        ],
    ];
    qa_booking_assert(
        ce_booking_package_available($con, 'Wedding', (int)$beachSelection['package_id'], '2026-12-31'),
        'an unreserved QA event date is available'
    );

    $name = substr((string)$beachPackage['nm'], 0, 20);
    $theme = (string)$beachPackage['img'];
    $eventType = (string)$beachPackage['event_type'];
    $packageId = (int)$beachPackage['id'];
    $price = (float)$beachPackage['price'];
    $stmt = mysqli_prepare($con, "INSERT INTO booking
        (nm,email,mo,theme,thm_nm,event_type,package_id,price,date,status,payment_status)
        VALUES ('QA','qa@example.test','9999999999',?,?,?,?,?,'2026-12-31','Confirmed','Pay Later')");
    mysqli_stmt_bind_param($stmt, 'sssid', $theme, $name, $eventType, $packageId, $price);
    mysqli_stmt_execute($stmt);
    qa_booking_assert(
        !ce_booking_package_available($con, $eventType, $packageId, '2026-12-31'),
        'an active reservation blocks the same package and date'
    );
    qa_booking_assert(
        ce_booking_package_available($con, $eventType, $packageId, '2026-12-30'),
        'a different available date remains bookable'
    );

    $duplicateRejected = false;
    try {
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $exception) {
        $duplicateRejected = $exception->getCode() === 1062;
    }
    qa_booking_assert($duplicateRejected, 'the database unique reservation key still prevents duplicates');

    mysqli_query($con, "UPDATE booking SET status='Cancelled' WHERE event_type='Wedding'
        AND package_id=$packageId AND date='2026-12-31'");
    qa_booking_assert(
        ce_booking_package_available($con, $eventType, $packageId, '2026-12-31'),
        'a cancelled reservation releases its date'
    );
} finally {
    if ($qaCreated) {
        mysqli_select_db($con, 'classic_events');
        mysqli_query($con, "DROP DATABASE `$qaDatabase`");
    }
    mysqli_close($con);
}

echo 'QA_DATABASE_DROPPED=YES' . PHP_EOL;
