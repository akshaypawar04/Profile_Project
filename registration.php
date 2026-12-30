<?php
require __DIR__ . '/app/bootstrap.php';
$errors = [];
$signIn = 'login.php' . (isset($_GET['next']) ? '?next='.rawurlencode(ce_next($_GET['next'])) : '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ce_csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $first = trim($_POST['nm'] ?? '');
        $last = trim($_POST['surnm'] ?? '');
        $username = trim($_POST['unm'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = (string) ($_POST['pswd'] ?? '');
        $mobile = trim($_POST['mo'] ?? '');
        $address = trim($_POST['adrs'] ?? '');
        if (!preg_match('/^[A-Za-z][A-Za-z ]{1,19}$/', $first) || !preg_match('/^[A-Za-z][A-Za-z ]{1,19}$/', $last)) {
            $errors[] = 'Enter a valid first and surname.';
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
            $errors[] = 'Username must be 3–30 letters, numbers, dots, underscores or hyphens.';
        }
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors[] = 'Password must be at least 8 characters and at most 72 bytes, with uppercase, lowercase and a number.';
        }
        if (!preg_match('/^[6-9][0-9]{9}$/', $mobile)) {
            $errors[] = 'Enter a valid 10-digit Indian mobile number.';
        }
        if ($address === '' || mb_strlen($address) > 255) {
            $errors[] = 'Enter an address.';
        }
        if (!$errors) {
            $check = mysqli_prepare($con, 'SELECT id FROM registration WHERE unm = ? OR email = ? LIMIT 1');
            mysqli_stmt_bind_param($check, 'ss', $username, $email);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            if (mysqli_stmt_num_rows($check) > 0) {
                $errors[] = 'That username or email is already registered.';
            } else {
                mysqli_begin_transaction($con);
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $gender = 0;
                $stmt = mysqli_prepare($con, 'INSERT INTO registration (nm,surnm,unm,email,pswd,mo,gen,adrs) VALUES (?,?,?,?,?,?,?,?)');
                mysqli_stmt_bind_param($stmt, 'ssssssis', $first, $last, $username, $email, $hash, $mobile, $gender, $address);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_commit($con);
                    $_SESSION['flash'] = 'Account created. Please sign in.';
                    ce_redirect($signIn);
                }
                mysqli_rollback($con);
                $errors[] = 'Registration could not be completed. Please try again.';
            }
        }
    }
}
include __DIR__ . '/header.php';
?>
<main class="ce-auth-page"><section class="ce-auth-card">
    <div class="ce-auth-image">
      <img src="images/ceremony.webp" alt="Newlyweds sharing a moment beneath the trees">
      <div>
        <img src="images/monogram.svg" width="52" height="50" alt="">
        <p>Classic Events</p>
        <h2>A new chapter<br> <em>begins here.</em></h2>
      </div>
    </div>
    <div class="ce-auth-form"><div><p class="ce-kicker">Customer registration</p><h1>Create your account</h1><p>Create an account to begin planning.</p><?php foreach ($errors as $error): ?><div class="ce-alert error" role="alert"><?= ce_e($error) ?></div><?php endforeach; ?>
      <form method="post" class="account-form enroll"><input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>"><div class="ce-form-grid">
        <label>First name<svg class="icon" aria-hidden="true"><use href="images/marks.svg#user"/></svg><input name="nm" autocomplete="given-name" maxlength="20" value="<?= ce_e($_POST['nm'] ?? '') ?>" required></label>
        <label>Surname<svg class="icon" aria-hidden="true"><use href="images/marks.svg#user"/></svg><input name="surnm" autocomplete="family-name" maxlength="20" value="<?= ce_e($_POST['surnm'] ?? '') ?>" required></label></div>
        <label>Username<svg class="icon" aria-hidden="true"><use href="images/marks.svg#user"/></svg><input name="unm" autocomplete="username" maxlength="30" value="<?= ce_e($_POST['unm'] ?? '') ?>" required></label>
        <label>Email<svg class="icon" aria-hidden="true"><use href="images/marks.svg#mail"/></svg><input type="email" name="email" autocomplete="email" maxlength="190" value="<?= ce_e($_POST['email'] ?? '') ?>" required></label>
        <label>Password<svg class="icon" aria-hidden="true"><use href="images/marks.svg#lock"/></svg><input type="password" name="pswd" autocomplete="new-password" minlength="8" aria-describedby="password-guide" required></label>
        <label>Mobile<svg class="icon" aria-hidden="true"><use href="images/marks.svg#phone"/></svg><input type="tel" name="mo" autocomplete="tel" maxlength="10" value="<?= ce_e($_POST['mo'] ?? '') ?>" required></label>
        <small id="password-guide">Use at least 8 characters with uppercase, lowercase and a number.</small>
        <label>Address<svg class="icon" aria-hidden="true"><use href="images/marks.svg#pin"/></svg><textarea name="adrs" autocomplete="street-address" maxlength="255" required><?= ce_e($_POST['adrs'] ?? '') ?></textarea></label>
        <button class="ce-button ce-button-gold" type="submit" name="submit">Create account <svg class="icon" aria-hidden="true"><use href="images/marks.svg#arrow"/></svg></button>
      </form>
      <p class="ce-auth-switch">Already have an account? <a href="<?=ce_e($signIn)?>">Sign in</a></p>
    </div></div>
  </section>
</main>
<?php include __DIR__ . '/footer.php'; ?>
