<?php
// Presentation helpers shared by the staff sign-in and management views.
function ce_staff_head(string $title): void
{
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101112">
    <title><?=ce_e($title)?> | Classic Events</title>
    <link rel="icon" type="image/svg+xml" href="../images/monogram.svg">
    <link rel="stylesheet" href="../css/bootstrap.css">
    <link rel="stylesheet" href="../css/font-awesome.css">
    <link rel="stylesheet" href="../css/identity.css?v=5">
    <link rel="stylesheet" href="../css/management.css?v=20261230">
    <script src="../js/forms.js?v=1" defer></script>
    <script src="../js/management.js?v=20261230" defer></script>
</head>
<?php
}

function ce_staff_sign_in(string $error, bool $vendor = false): void
{
    $role = $vendor ? 'Vendor' : 'Admin';
    ce_staff_head($role . ' sign in');
?>
<body class="staff-login">
    <main class="staff-entry">
        <div class="entry-scene">
            <picture aria-hidden="true">
                <source type="image/webp" srcset="../images/palace-mobile.webp 1x, ../images/palace.webp 2x">
                <img src="../images/cs_wedding_mandap.JPG" alt="">
            </picture>
            <a class="admin-brand" href="../index.php"><img src="../images/monogram.svg" alt="">Classic Events</a>
            <div><p class="admin-overline">Classic Events</p><p class="entry-title"><?= $vendor ? 'Your craft, their celebration.' : 'Behind every celebration.' ?></p></div>
        </div>
        <section class="staff-form" aria-labelledby="staff-title">
            <a href="../index.php"><i class="fa fa-angle-left" aria-hidden="true"></i> Back to website</a>
            <div>
                <p class="admin-overline"><?= $role ?> access</p>
                <h1 id="staff-title">Welcome back</h1>
                <p><?= $vendor ? 'Sign in to review and update your event assignments.' : 'Sign in to manage bookings, customers and services.' ?></p>
            </div>
            <?php if ($error !== ''): ?><p class="alert alert-danger" role="alert"><?=ce_e($error)?></p><?php endif ?>
            <form method="post" class="staff-access">
                <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
                <label for="staff-login"><?= $vendor ? 'Email' : 'Username' ?></label>
                <div class="staff-identity"><svg class="icon" aria-hidden="true"><use href="../images/marks.svg#user"/></svg><input type="<?= $vendor ? 'email' : 'text' ?>" name="<?= $vendor ? 'email' : 'nm' ?>" id="staff-login" value="<?=ce_e($_POST[$vendor ? 'email' : 'nm'] ?? '')?>" autocomplete="username" required></div>
                <label for="staff-password">Password</label>
                <div class="staff-password"><svg class="icon" aria-hidden="true"><use href="../images/marks.svg#lock"/></svg>
                    <input type="password" name="<?= $vendor ? 'password' : 'pwd' ?>" id="staff-password" autocomplete="current-password" required>
                    <button hidden type="button" aria-label="Show password" aria-controls="staff-password" aria-pressed="false" data-password><i class="fa fa-eye" aria-hidden="true"></i></button>
                </div>
                <button type="submit" name="submit" value="Sign in">Sign in <i class="fa fa-arrow-right" aria-hidden="true"></i></button>
            </form>
        </section>
    </main>
</body>
</html>
<?php
}

function ce_staff_status($value): string
{
    $tone = match ((string)$value) {
        'Confirmed', 'Completed', 'Captured', 'Paid', 'Recorded', 'Processed', 'Active', 'Delivered', 'Sent', 'Accepted' => 'positive',
        'Pending', 'Authorized', 'Pay Later', 'Created', 'In Progress' => 'pending',
        'Cancelled', 'Failed', 'Rejected', 'Refund Required', 'Expired' => 'negative',
        default => 'neutral',
    };
    return '<span class="ce-status ' . $tone . '">' . ce_e($value ?: 'Unknown') . '</span>';
}

function ce_staff_failure(int $status, string $message): void
{
    http_response_code($status);
    require __DIR__ . '/header.php';
    ?>
    <section class="staff-empty">
        <h1>Unable to load this page</h1>
        <p role="alert"><?= ce_e($message) ?></p>
        <a class="ce-button" href="index.php">Go to dashboard</a>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}
