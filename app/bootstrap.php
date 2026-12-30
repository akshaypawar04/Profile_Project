<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../Database/connect.php';
require_once __DIR__ . '/access.php';

function ce_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ce_csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function ce_csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function ce_redirect(string $path): void
{
    header('Location: ' . $path, true, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 303 : 302);
    exit;
}

function ce_require_customer(): void
{
    if (empty($_SESSION['customer_id'])) {
        $path = ce_next(basename($_SERVER['SCRIPT_NAME']).(empty($_SERVER['QUERY_STRING'])?'':'?'.$_SERVER['QUERY_STRING']));
        ce_redirect('login.php?next='.rawurlencode($path));
    }
}
function ce_require_admin(): void
{
    if (empty($_SESSION['admin_id'])) ce_redirect('login.php');
}
function ce_require_vendor(): void
{
    if (empty($_SESSION['vendor_id'])) ce_redirect('login.php');
}

ce_validate_session();
