<?php
declare(strict_types=1);

function ce_booking_selected_package(mysqli $con, bool $lock = false): ?array
{
    if (isset($_SESSION['catalogue_booking'])) {
        $selection = $_SESSION['catalogue_booking'];
        if (!is_array($selection)) {
            return null;
        }

        $itemId = filter_var($selection['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $packageId = filter_var($selection['package_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($itemId === false || $packageId === false) {
            return null;
        }

        $sql = 'SELECT cp.id,ci.id AS item_id,cc.name AS event_type,ci.image AS img,ci.guest_capacity,ci.unique_code,ci.demo_catalogue,
                    CONCAT(ci.name, \' - \', cp.name) AS nm,cp.price
                FROM catalogue_items ci
                JOIN catalogue_categories cc ON cc.id=ci.category_id
                JOIN catalogue_packages cp ON cp.item_id=ci.id
                WHERE ci.id=? AND cp.id=? AND ci.active=1 AND cc.active=1 AND cp.active=1 AND ci.availability_status<>\'Unavailable\'';
        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = mysqli_prepare($con, $sql);
        if (!$stmt) {
            error_log('Catalogue booking selection could not be prepared.');
            throw new RuntimeException('The selected package could not be checked. Please try again.');
        }
        mysqli_stmt_bind_param($stmt, 'ii', $itemId, $packageId);
        if (!mysqli_stmt_execute($stmt)) {
            error_log('Catalogue booking selection lookup failed.');
            throw new RuntimeException('The selected package could not be checked. Please try again.');
        }
        $package = mysqli_stmt_get_result($stmt)->fetch_assoc();
        if (!$package) {
            return null;
        }

        $package['id'] = (int)$package['id'];
        $package['item_id'] = (int)$package['item_id'];
        $package['price'] = (float)$package['price'];
        $package['source'] = 'catalogue';
        return $package;
    }

    if (!isset($_SESSION['legacy_booking']) || !is_array($_SESSION['legacy_booking'])) {
        return null;
    }

    $legacyTables = [
        'Wedding' => 'wedding',
        'Birthday' => 'birthday',
        'Anniversary' => 'anniversary',
        'Other' => 'otherevent',
    ];
    $eventType = (string)($_SESSION['legacy_booking']['event_type'] ?? '');
    $packageId = filter_var(
        $_SESSION['legacy_booking']['package_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if (!isset($legacyTables[$eventType]) || $packageId === false) {
        return null;
    }

    $table = $legacyTables[$eventType];
    $sql = "SELECT id,img,nm,price FROM `$table` WHERE id=? AND archived_at IS NULL";
    if ($lock) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        error_log('Legacy booking selection could not be prepared.');
        throw new RuntimeException('The selected package could not be checked. Please try again.');
    }
    mysqli_stmt_bind_param($stmt, 'i', $packageId);
    if (!mysqli_stmt_execute($stmt)) {
        error_log('Legacy booking selection lookup failed.');
        throw new RuntimeException('The selected package could not be checked. Please try again.');
    }
    $package = mysqli_stmt_get_result($stmt)->fetch_assoc();
    if (!$package) {
        return null;
    }

    $package['id'] = (int)$package['id'];
    $package['price'] = (float)$package['price'];
    $package['event_type'] = $eventType;
    $package['source'] = 'legacy';
    return $package;
}


/** Existing rows predate package_source. Check those by their historical category and ID. */
function ce_booking_package_available(
    mysqli $con, string $eventType, int $packageId, string $date, bool $lock = false, ?string $source = null
): bool {
    $sql = "SELECT id FROM booking
        WHERE package_id=? AND date=? AND status NOT IN ('Cancelled','Rejected')
          AND ((event_type=? AND (package_source IS NULL OR ? IS NULL OR package_source=?))
               OR (package_source='catalogue' AND ?='catalogue')) LIMIT 1";
    $stmt = ce_booking_query($con, $sql . ($lock ? ' FOR UPDATE' : ''), 'isssss',
        [$packageId, $date, $eventType, $source, $source, $source]);
    return $stmt->get_result()->fetch_assoc() === null;
}

function ce_booking_query(mysqli $con, string $sql, string $types, array $values): mysqli_stmt
{
    $stmt = $con->prepare($sql);
    if (!$stmt || !$stmt->bind_param($types, ...$values) || !$stmt->execute()) {
        throw new RuntimeException('Could not complete the booking query.', $con->errno);
    }
    return $stmt;
}

/** A service represents one reservable team for an event day. Call within the
 *  confirmation transaction after locking the selected catalogue item rows. */
function ce_booking_services_available(mysqli $con, array $services, string $date, bool $lock = false): bool
{
    $ids = array_column($services, 'id');
    if (!$ids) return true;
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = ce_booking_query($con, "SELECT a.id FROM booking_catalogue_addons a
        JOIN booking b ON b.id=a.booking_id WHERE b.date=? AND a.item_id IN ($marks)
        AND b.status NOT IN ('Cancelled','Rejected') LIMIT 1" . ($lock ? ' FOR UPDATE' : ''),
        's'.str_repeat('i',count($ids)), [$date, ...$ids]);
    return $stmt->get_result()->fetch_assoc() === null;
}
