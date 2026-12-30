<?php
// One-time local transition for pre-hash databases. Existing bcrypt/Argon2 hashes stay intact.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../Database/connect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$con->begin_transaction();
$count=0;
try {
    foreach (['admin','registration'] as $table) {
        $rows=$con->query("SELECT id,pswd FROM $table FOR UPDATE");
        $write=$con->prepare("UPDATE $table SET pswd=? WHERE id=?");
        foreach ($rows as $row) {
            $value=$row['pswd'];
            if (password_get_info($value)['algo']) continue;
            if ($value==='' || strlen($value)>72 || str_starts_with($value,'$')) {
                throw new RuntimeException("Review legacy credential in $table for ID ".$row['id']);
            }
            $hash=password_hash($value,PASSWORD_DEFAULT);
            if (!password_verify($value,$hash)) throw new RuntimeException('Password migration failed.');
            $write->bind_param('si',$hash,$row['id']);
            $write->execute();
            $count++;
        }
    }
    $con->commit();
    echo "Updated $count legacy credentials.\n";
} catch(Throwable $error) {
    $con->rollback();
    fwrite(STDERR,"No credential updates were committed. Review unsupported legacy formats.\n");
    exit(1);
}
