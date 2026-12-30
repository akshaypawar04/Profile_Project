<?php
require_once __DIR__ . '/bootstrap.php';

function ce_catalog_upload(array $file): array
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'A valid image upload is required.'];
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $info = getimagesize($file['tmp_name']);
    $mime = is_array($info) ? ($info['mime'] ?? '') : '';
    if (!isset($allowed[$mime])) {
        return [null, 'Only JPG, PNG or WebP images are allowed.'];
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        return [null, 'Image size must be 3 MB or less.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = dirname(__DIR__) . '/images/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return [null, 'Image could not be stored.'];
    }
    return [$name, null];
}

function ce_catalog_optional_upload(array $file, string $existing): array
{
    if (empty($file['name'])) {
        return [$existing, null];
    }
    return ce_catalog_upload($file);
}

function ce_catalog_post_values(): array
{
    $name = trim((string)($_POST['nm'] ?? ''));
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (strlen($name) < 2 || strlen($name) > 200) {
        return [null, null, 'Package name must be between 2 and 200 characters.'];
    }
    if ($price === false) {
        return [null, null, 'Enter a valid positive whole-number price.'];
    }
    return [$name, (int)$price, null];
}
