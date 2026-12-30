# Backup & restore

- `php artisan tm:backup` dumps MySQL to `storage/backups/*.sql.gz`, keeps 14 days.
  Scheduled daily 03:30 via `schedule:run`. Targets: 15-min RPO (add binlog/replica), 4-h RTO.
- Off-site: sync `storage/backups` to object storage (e.g. rclone cron) — required for real DR.
- Restore: `zcat backup.sql.gz | mysql -uUSER -p DBNAME`, then `php artisan migrate --force`.
- Drill: restore into a scratch DB monthly and spot-check orders/bills tables.
- Rollback: keep previous release directory + last pre-deploy dump; swap docroot symlink back.
