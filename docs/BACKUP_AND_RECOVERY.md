# Database Backup & Disaster Recovery Guide

---

## 1. Automated Daily MySQL / MariaDB Backups

Create `/usr/local/bin/backup-toolforge.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="/var/backups/toolforge"
TIMESTAMP="$(date +%Y-%m-%d_%H-%M-%S)"
mkdir -p "${BACKUP_DIR}"

mysqldump --single-transaction --routines --triggers --quick \
  -u toolforge_backup -p"${DB_BACKUP_PASS}" toolforge \
  | gzip -9 > "${BACKUP_DIR}/toolforge_${TIMESTAMP}.sql.gz"

# Archive uploaded assets & avatars
tar -czf "${BACKUP_DIR}/uploads_${TIMESTAMP}.tar.gz" -C /var/www/toolforge/public uploads

# Retain 30 days of backups
find "${BACKUP_DIR}" -type f -mtime +30 -delete
```

Schedule daily at `02:30` via root cron (`crontab -e`):
```cron
30 2 * * * DB_BACKUP_PASS='...' /usr/local/bin/backup-toolforge.sh >> /var/log/toolforge-backup.log 2>&1
```

---

## 2. Recovery Verification & Restore Procedure

1. Verify archive integrity before restoring:
   ```bash
   gzip -t /var/backups/toolforge/toolforge_YYYY-MM-DD_HH-MM-SS.sql.gz
   ```
2. Enable Laravel maintenance mode during restore:
   ```bash
   cd /var/www/toolforge
   php artisan down
   ```
3. Restore database snapshot:
   ```bash
   gunzip -c /var/backups/toolforge/toolforge_YYYY-MM-DD_HH-MM-SS.sql.gz | mysql -u root -p toolforge
   ```
4. Restore uploads if needed, clear caches, and bring site back up:
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan up
   ```
