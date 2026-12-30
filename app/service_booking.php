<?php
require_once __DIR__ . '/service_catalogue.php';

function ce_service_load_session_addons(mysqli $con, bool $lockRows = false): array
{
    $selection = $_SESSION['service_addons'] ?? [];
    if (!is_array($selection)) {
        return ['items' => [], 'total' => 0.0, 'error' => 'The selected service list is invalid. Please add the services again.'];
    }

    $quantities = [];
    foreach ($selection as $rawId => $entry) {
        $id = filter_var((string)$rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = is_array($entry) ? filter_var($entry['quantity'] ?? null, FILTER_VALIDATE_INT) : false;
        if ($id === false || $quantity === false || $quantity < 1) {
            return ['items' => [], 'total' => 0.0, 'error' => 'A selected service has invalid booking details. Please remove it and add it again.'];
        }
        $quantities[(int)$id] = (int)$quantity;
    }
    if (!$quantities) {
        return ['items' => [], 'total' => 0.0, 'error' => ''];
    }

    $ids = array_keys($quantities);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = 'SELECT ci.*,cc.code AS category_code FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE ci.id IN (' . $placeholders . ') AND cc.code IN (\'CATERING\',\'PHOTOGRAPHY\',\'ADDITIONAL\') AND ci.active=1 AND cc.active=1 AND ci.availability_status<>\'Unavailable\' ORDER BY ci.id';
    if ($lockRows) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        error_log('Service booking lookup prepare failed: ' . mysqli_error($con));
        return ['items' => [], 'total' => 0.0, 'error' => 'Selected services could not be checked. Please try again.'];
    }
    $types = str_repeat('i', count($ids));
    mysqli_stmt_bind_param($stmt, $types, ...$ids);
    if (!mysqli_stmt_execute($stmt)) {
        error_log('Service booking lookup failed: ' . mysqli_stmt_error($stmt));
        return ['items' => [], 'total' => 0.0, 'error' => 'Selected services could not be checked. Please try again.'];
    }

    $rows = mysqli_stmt_get_result($stmt);
    $items = [];
    $total = 0.0;
    while ($item = mysqli_fetch_assoc($rows)) {
        $id = (int)$item['id'];
        $info = ce_service_for_item($item);
        $quantity = $quantities[$id] ?? 0;
        if (!$info || $info['category'] !== $item['category_code']) {
            return ['items' => [], 'total' => 0.0, 'error' => 'A selected service is no longer available. Please remove it and choose another.'];
        }
        if ($info['category'] === 'CATERING') {
            if ($quantity < (int)$info['minimum_guests'] || $quantity > 1000) {
                return ['items' => [], 'total' => 0.0, 'error' => 'Catering guest counts must meet the package minimum and not exceed 1,000 guests.'];
            }
        } elseif ($quantity !== 1) {
            return ['items' => [], 'total' => 0.0, 'error' => 'Photography and additional services must be selected one unit at a time.'];
        }

        $unitPrice = (float)$item['starting_price'];
        $lineTotal = round($unitPrice * $quantity, 2);
        if ($unitPrice < 0 || $lineTotal > PHP_INT_MAX || $total > PHP_INT_MAX - $lineTotal) {
            return ['items' => [], 'total' => 0.0, 'error' => 'The selected service total is outside the supported booking range.'];
        }
        $total += $lineTotal;
        $item['quantity'] = $quantity;
        $item['unit_price'] = $unitPrice;
        $item['line_total'] = $lineTotal;
        $item['display_name'] = $info['name'];
        $item['unit'] = $info['unit'];
        $items[] = $item;
    }

    if (count($items) !== count($quantities)) {
        return ['items' => [], 'total' => 0.0, 'error' => 'A selected service is no longer available. Please remove it and choose another.'];
    }

    return ['items' => $items, 'total' => $total, 'error' => ''];
}
