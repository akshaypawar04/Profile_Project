# Backup and Restore

Create a timestamped project copy and use `mysqldump --single-transaction`. Restore a database dump into an isolated database, verify it, then run migrations. Never restore over production without a rollback snapshot.
