<?php
declare(strict_types=1);

function app_config(string $key, string $default = ''): string
{
    $value = getenv($key);
    return is_string($value) && $value !== '' ? $value : $default;
}

function queue_notification(int $userId, string $channel, string $template, string $recipient, string $body, ?string $subject = null): int
{
    $key = hash('sha256', implode('|', [$userId, $channel, $template, $recipient, $body]));
    try {
        run('INSERT INTO notifications
            (user_id,channel,template_name,recipient,subject,body,status,idempotency_key,next_attempt_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$userId, $channel, $template, $recipient, $subject, $body,
             app_config('CE_NOTIFICATION_DRY_RUN', '1') === '1' ? 'Sent' : 'Pending', $key]);
        return (int)db()->lastInsertId();
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) return 0;
        throw $error;
    }
}

function queue_email(int $userId, string $template, string $recipient, string $subject, string $html, string $text): int
{
    $key = hash('sha256', implode('|', [$userId, $template, $recipient, $subject]));
    try {
        run('INSERT INTO notifications
            (user_id,channel,template_name,recipient,subject,body,status,idempotency_key,next_attempt_at)
            VALUES (?, \'email\', ?, ?, ?, ?, \'Pending\', ?, NOW())',
            [$userId, $template, $recipient, $subject, json_encode(['html'=>$html,'text'=>$text], JSON_UNESCAPED_UNICODE), $key]);
        return (int)db()->lastInsertId();
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) return 0;
        throw $error;
    }
}

function audit_log(int $actorId, string $action, string $entityType, ?string $entityId, array $details = []): void
{
    run('INSERT INTO audit_logs(actor_id,action,entity_type,entity_id,details,ip_address)
         VALUES (?, ?, ?, ?, ?, ?)',
        [$actorId ?: null, $action, $entityType, $entityId,
         json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
         substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
}
