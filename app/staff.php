<?php
declare(strict_types=1);

require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/../Admin/layout.php';

function staff_stmt(string $sql, array $params = []): mysqli_stmt
{
    global $con;
    $stmt = $con->prepare($sql);
    if (!$stmt) throw new RuntimeException('Query is unavailable.');
    if ($params) {
        $types = implode('', array_map(fn($value) => is_int($value) ? 'i' : 's', $params));
        if (!$stmt->bind_param($types, ...$params)) throw new RuntimeException('Parameter mismatch.');
    }
    if (!$stmt->execute()) throw new RuntimeException('Unable to save changes.', $stmt->errno);
    return $stmt;
}

function staff_rows(string $sql, array $params = []): array
{
    return staff_stmt($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function staff_one(string $sql, array $params = []): ?array
{
    return staff_stmt($sql, $params)->get_result()->fetch_assoc();
}

function staff_require($valid, string $message): void
{
    if (!$valid) throw new DomainException($message);
}

function staff_post(callable $save, string $redirect): string
{
    global $con;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return '';
    if (!ce_csrf_verify()) {
        http_response_code(403);
        return 'Session expired. Reload this page before trying again.';
    }
    try {
        // Persist failed password attempt counters even if the editing transaction rolls back.
        if (($_POST['action'] ?? '') === 'password') {
            $scope = isset($_SESSION['vendor_id']) ? 'vendor-'.$_SESSION['vendor_id'] : 'admin-'.$_SESSION['admin_id'];
            staff_require(ce_rate_allowed('staff-password-'.$scope),'Too many password changes attempted. Please wait 15 minutes.');
        }
        if (!$con->begin_transaction()) throw new RuntimeException();
        $message = $save();
        if (!$con->commit()) throw new RuntimeException();
        $_SESSION['staff_notice'] = $message;
        ce_redirect($redirect);
    } catch (Throwable $e) {
        $con->rollback();
        if ($e instanceof DomainException) return $e->getMessage();
        if ($e->getCode() === 1062) return 'This entry already exists. Check for a duplicate and try again.';
        error_log('Staff update failed: '.get_class($e).' ('.$e->getCode().')');
        return 'Your changes could not be saved. Please reload and try again.';
    }
    return '';
}

function staff_text(string $field, int $max=255, int $min=0): string
{
    $value = $_POST[$field] ?? '';
    staff_require(is_string($value), 'Check the form values.');
    $value = trim($value);
    $label = ucfirst(str_replace('_', ' ', $field));
    staff_require(mb_check_encoding($value, 'UTF-8') && mb_strlen($value) >= $min && mb_strlen($value) <= $max, "$label must contain $min to $max characters.");
    return $value;
}

function staff_price(string $field): string
{
    $price = staff_text($field, 13);
    staff_require(preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $price) && (float)$price > 0, 'Enter a positive rupee amount with up to two decimal places.');
    return $price;
}

function staff_int(string $field): int
{
    $value = filter_var($_POST[$field] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    staff_require($value, 'Choose a valid record.');
    return $value;
}

function staff_day(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

function staff_csrf(): void
{
    echo '<input type="hidden" name="csrf_token" value="'.ce_e(ce_csrf_token()).'">';
}

function staff_money($value): string
{
    return '₹'.number_format((float)$value, (float)$value == (int)$value ? 0 : 2);
}

function staff_password_change(bool $vendor): string
{
    $id = $_SESSION[$vendor ? 'vendor_id' : 'admin_id'];
    $sql = $vendor ? "SELECT password_hash AS hash FROM users WHERE id=? AND role='vendor' AND active=1" : "SELECT pswd AS hash FROM admin WHERE id=?";
    $account = staff_one($sql.' FOR UPDATE', [$id]);
    $current = $_POST['current_password'] ?? null;
    $password = $_POST['new_password'] ?? null;
    staff_require($account && is_string($current) && ce_verify_password($current, $account['hash']), 'Current password is incorrect.');
    staff_require(is_string($password) && ce_password_valid($password) && $password === ($_POST['repeat_password'] ?? null) && $password !== $current, 'Use a different password that meets the requirements and repeat it exactly.');
    $hash = password_hash($password, PASSWORD_DEFAULT);
    staff_stmt($vendor ? "UPDATE users SET password_hash=? WHERE id=? AND role='vendor'" : 'UPDATE admin SET pswd=? WHERE id=?', [$hash, $id]);
    ce_refresh_auth($hash);
    return 'Password updated.';
}

function staff_password_form(): void
{
?>
<h2>Change password</h2>
<form class="ce-premium-form" method="post">
    <?php staff_csrf() ?>
    <input type="hidden" name="action" value="password">
    <label class="full">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
    <label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="10" maxlength="72" required><small>Use 10–72 bytes with uppercase and lowercase letters and a number.</small></label>
    <label>Repeat new password<input type="password" name="repeat_password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
    <div class="staff-actions"><button>Change password</button></div>
</form>
<?php
}

function staff_kpi(string $label, $value, string $icon, string $link=''): void
{
    $tag = $link ? 'a' : 'div';
    echo '<'.$tag.' class="ce-kpi"'.($link?' href="'.ce_e($link).'"':'').'><span><i class="fa fa-'.ce_e($icon).'" aria-hidden="true"></i>'.ce_e($label).'</span><strong>'.ce_e($value).'</strong></'.$tag.'>';
}
