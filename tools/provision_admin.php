<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../Database/connect.php';

$username = $argv[1] ?? 'admin';
$password = getenv('CE_ADMIN_PASSWORD');
if (!is_string($username) || !preg_match('/^[A-Za-z0-9_.-]{3,10}$/D', $username)) {
    fwrite(STDERR, "Choose an admin username with 3 to 10 letters, numbers, dots, dashes, or underscores.\n");
    exit(2);
}
if (!is_string($password) || strlen($password) < 10 || strlen($password) > 72
    || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
    || !preg_match('/[0-9]/', $password) || str_contains($password, "\0")) {
    fwrite(STDERR, "Set CE_ADMIN_PASSWORD to a 10 to 72 character password with uppercase, lowercase, and a digit.\n");
    exit(2);
}

$count = $con->query('SELECT COUNT(*) FROM admin')->fetch_row()[0] ?? 0;
if ((int)$count !== 0) {
    fwrite(STDERR, "An admin account already exists. No account was changed. Use Admin Settings to update its password.\n");
    exit(3);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $con->prepare('INSERT INTO admin (id, nm, pswd) VALUES (1, ?, ?)');
$stmt->bind_param('ss', $username, $hash);
if (!$stmt->execute()) {
    fwrite(STDERR, "Admin account could not be created. No credentials were printed.\n");
    exit(1);
}

fwrite(STDOUT, "First admin account provisioned. Sign in with the username supplied to this command.\n");