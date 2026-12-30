# Deployment

Run Apache with PHP, MariaDB port 3307 locally or host MariaDB at the configured host/port. Set environment variables rather than committing credentials. Apply migrations only after a schema backup. Schedule `php tools/notification_worker.php` using Task Scheduler or cron.
