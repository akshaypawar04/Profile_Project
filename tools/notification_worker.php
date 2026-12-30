<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../Database/connect.php';

$limit = 100;
$result = mysqli_query($con, "SELECT * FROM notifications
    WHERE status='Pending' AND (next_attempt_at IS NULL OR next_attempt_at<=NOW())
    ORDER BY id LIMIT $limit");
while ($row = $result ? mysqli_fetch_assoc($result) : null) {
    $id = (int)$row['id'];
    $dryRun = getenv('CE_NOTIFICATION_DRY_RUN') !== '0';
    if ($dryRun) {
        $stmt = mysqli_prepare($con, "UPDATE notifications
            SET status='Delivered',provider='mock',attempts=attempts+1,sent_at=NOW(),provider_message_id=CONCAT('MOCK-',id)
            WHERE id=?");
        mysqli_stmt_bind_param($stmt,'i',$id);
        mysqli_stmt_execute($stmt);
        continue;
    }
    $attempts = (int)$row['attempts'] + 1;
    $retry = date('Y-m-d H:i:s', time() + min(3600, 60 * (2 ** min($attempts, 6))));
    $stmt = mysqli_prepare($con,"UPDATE notifications SET attempts=?,next_attempt_at=? WHERE id=?");
    mysqli_stmt_bind_param($stmt,'isi',$attempts,$retry,$id);
    mysqli_stmt_execute($stmt);
}
echo "Notification worker completed.\n";
