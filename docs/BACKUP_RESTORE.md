# Backup and Restore

Applies to the Contabo server (see `docs/DEPLOYMENT.md` §1). Paths assume the release layout `/var/www/eagleglobalhub/shared/`; for the current single-folder layout, use `<app>/storage` and `<app>/.env` instead.

**Status: BUILT, NOT YET SWITCHED ON.**
- The application makes the backup itself: `php artisan app:backup`. This is the only backup procedure. The earlier `age` / `egh-backup.sh` shell script was never installed and is no longer used.
- A real backup and restore passed on MariaDB 10.11 with test data on a development computer (25 Dec 2026). It has **not** been rehearsed on the server, and the off-server storage has not been tested with a real account.
- Contabo **Auto Backup is not subscribed** (owner, 15 Nov 2026).
- A manual Contabo snapshot **`before-release-2026-11-15`** was taken on 15 Nov 2026. Check its expiry date in the Contabo panel; snapshots are not kept indefinitely.
- A snapshot is a whole-server restore point stored with the same provider. It does not replace §3.

## 1. What to back up

| Data | Location | Sensitivity |
|---|---|---|
| Database | MySQL/MariaDB (engine to confirm) | Personal data: students, users, payments |
| Student documents | `storage/app/private/student-documents` | **Highly sensitive** (passports, transcripts) |
| Payment receipts and refund proofs | `storage/app/private/payment-receipts` | Sensitive |
| Quotation, invoice and money receipt PDFs | `storage/app/private/billing-documents` | Sensitive |
| Legal documents (original and redacted review copies) | `storage/app/private/legal-documents` | **Highly sensitive** (directors' NIDs, TINs, addresses, signatures) |
| Public uploads | `storage/app/public`: media library, team photos, destination images, content covers | Public |
| `.env` | `shared/.env` | **Secret**: contains APP_KEY and passwords. Store it separately (password manager or secret store), never next to the data backups |

`app:backup` saves everything in `storage/app/private` and `storage/app/public` and the whole database. It does **not** save `.env`.

Without the original **APP_KEY**, two-factor secrets, encrypted sessions and other encrypted columns cannot be read. Keep a copy of it in the owner's password manager.

## 2. Pre-release backup (mandatory before every deployment)

```bash
php artisan app:backup            # must end with "saved on backup_offsite"
php artisan app:backup-restore-test
git rev-parse HEAD                # write down the running commit, so the old code can be checked out again
```

**First release only:** the version on the server does not have these commands yet. Make the first backup by hand, before the new code is installed. Copy both files off the server, check that they open, then delete them from the server:

```bash
umask 077; STAMP=$(date +%F-%H%M)
mysqldump --single-transaction --quick --no-tablespaces <db_name> | gzip | gpg --symmetric --cipher-algo AES256 -o ~/db-$STAMP.sql.gz.gpg
tar -C <app>/storage -czf - app | gpg --symmetric --cipher-algo AES256 -o ~/files-$STAMP.tar.gz.gpg
```

Also take a **Contabo snapshot** of the VPS from the customer panel just before the release, if the plan includes snapshots.

## 3. Automated daily backups

The Laravel scheduler runs `app:backup` at 02:30 and `backup:monitor` at 09:00, Dhaka time. It needs the scheduler cron and the queue worker from `docs/DEPLOYMENT.md`, and these values in `.env`:

| Value | Meaning |
|---|---|
| `BACKUP_ENABLED=true` | Switches on the daily schedule |
| `BACKUP_ARCHIVE_PASSWORD` | At least 20 characters; use a long random one. Without it no archive is made. **Keep a copy in the password manager.** After a change, older archives still need the old password |
| `BACKUP_S3_BUCKET`, `BACKUP_S3_KEY`, `BACKUP_S3_SECRET`, `BACKUP_S3_REGION`, `BACKUP_S3_ENDPOINT` | Any S3-compatible storage **outside this server**. Use a private bucket and a key for that one bucket that may list, read, write and delete. Switch on versioning or object lock if offered, so a hacked server cannot erase the history |
| `BACKUP_S3_PATH_STYLE=true` | Only if the storage provider asks for path-style addresses |
| `BACKUP_KEEP_LOCAL_COPY=true` | Optional second copy in `storage/app/backups` |
| `BACKUP_ALERT_EMAIL` | Who receives alerts, separated by commas. Empty: every super admin |
| `DB_DUMP_BINARY_PATH` | Folder of `mysqldump` / `mariadb-dump`, only if it is not on the PATH |

| Topic | How it works |
|---|---|
| Encryption | Every file in the archive uses AES-256 before upload. File names and sizes inside the archive are not hidden. The plain database dump exists in `storage/app/backup-temp` only while the backup runs |
| Retention | 14 daily, 8 weekly and 12 monthly copies (`BACKUP_KEEP_DAILY`, `_WEEKLY`, `_MONTHLY`). The newest copy is never deleted |
| Alerting | An email when a backup fails, when the newest copy is older than 24 hours, or when old copies cannot be deleted. If the whole server or its cron stops, no email can be sent: add an outside uptime check too |
| Status | Admin › Backups shows the last time, size, status and restore test. A super admin can press "Back up now"; it runs in the queue, so other queued emails wait for those minutes. There is no restore in the browser |
| SFTP | Not built in. It needs one more package, `league/flysystem-sftp-v3` |

Do not run the package command `backup:run` directly. It works and is encrypted too, but it leaves no history in Admin.

## 4. Restore procedure

Always rehearse on **staging** first (`docs/DEPLOYMENT.md` §3). Never restore over production without owner approval.

**Rehearsal.** Create a separate, empty database with its own user, set `BACKUP_RESTORE_DB_DATABASE`, `BACKUP_RESTORE_DB_USERNAME` and `BACKUP_RESTORE_DB_PASSWORD`, and run `php artisan app:backup-restore-test`. It downloads the newest archive, reads every file in it, restores the database, compares the row counts and deletes the restored tables again. It refuses a database that is not empty or has the live name. `--keep` keeps the tables; `--file=` tests one archive.

**Real restore:**

1. Put the target app in maintenance mode: `php artisan down`.
2. Download the archive and unpack it in a folder only you can read, using the archive password (7-Zip or `7z x <archive>.zip`; the plain `unzip` program cannot open AES-256). It contains `db-dumps/`, `private/`, `public/` and `backup-info.json` with the row counts.
3. Restore the database into an **empty** database:
   ```bash
   mysql -e "CREATE DATABASE egh_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql egh_restore < db-dumps/<file>.sql
   ```
   Switch production to `egh_restore` by changing `DB_DATABASE` (then run `php artisan config:cache`) **only after** step 6 passes. Keep the old database until the owner confirms.
4. Restore the files into `shared/storage/app`:
   ```bash
   cp -a private public /var/www/eagleglobalhub/shared/storage/app/
   sudo chown -R www-data:www-data /var/www/eagleglobalhub/shared/storage
   find /var/www/eagleglobalhub/shared/storage -type d -exec chmod 750 {} \;
   find /var/www/eagleglobalhub/shared/storage -type f -exec chmod 640 {} \;
   ```
5. Run `php artisan migrate --force`, in case the backup predates the release, then `php artisan storage:link`.
6. Verify:
   - `php artisan app:production-readiness` passes.
   - The row counts of `users`, `students`, `student_applications`, `student_documents` and `payment_records` match `backup-info.json`.
   - A student can download their own document, and another user gets 403 or 404.
   - The homepage and admin load.
7. Run `php artisan up`, then delete the unpacked folder.

## 5. Restore verification record

After every rehearsal, write down:
- the date
- the backup used
- the time taken
- the row counts
- the result
- who ran it

| Date | Backup | Result | By |
|---|---|---|---|
| 25 Dec 2026 | Test data, development computer, MariaDB 10.11.20 | Passed: 77 tables, 525 rows, 5 s | Claude Code |

**A backup that has never been restored is not a verified backup.** Rehearse once before go-live and then quarterly.

## 6. Storage permissions

- The private folders `storage/app/private/*` are never inside `public/`, and the private disks are not served (`serve => false`). Only `storage/app/public` is linked at `public/storage`.
- `.env` should be mode `640` (owner deploy user, group `www-data`). `storage` and `bootstrap/cache` must be writable by `www-data`; everything else should be read-only to it.
- Check: `curl -I https://eagleglobalhub.com/.env` and `curl -I https://eagleglobalhub.com/storage/student-documents/` must return 403 or 404. Both returned 404 or 403 on the live site on 15 Nov 2026.
