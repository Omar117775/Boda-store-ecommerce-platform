# Deployment guide

Nothing has been deployed. This is the procedure for when you decide to.

## Before the code leaves this computer

**Do not push this repository as it is.** Old commits contain credentials. They were rotated on 25 Nov 2026 and no longer open anything on this PC, but they should not be published:

| What | Where in history | Status |
|---|---|---|
| Database password for the app user | `scripts/db.ps1`, from `02dbe0f` | rotated |
| Database root password | `scripts/db.ps1`, from `02dbe0f` | rotated |
| First administrator password | `database/seeders/RoleSeeder.php`, from `17a4360` | rotated |
| Demo customer password | `database/seeders/ReviewSeeder.php`, `17a4360` | replaced on all 3 accounts with random values that are stored nowhere |

The current files contain none of them, `.env` was never committed, `APP_KEY` is not in history and the repository has no remote. The database listens on `127.0.0.1` only.

### 1. Credentials

- The current database, root and administrator passwords are only in `.env` on this PC (`DB_PASSWORD`, `DB_ROOT_PASSWORD`, `ADMIN_PASSWORD`). Copy them to a password manager.
- Sign in to `/admin` with `ADMIN_EMAIL` and `ADMIN_PASSWORD`. If you change the password in the admin, `.env` is not updated; it is only read when seeding a new database.
- **Never restore a dump taken before the rotation as it is** (see "Local recovery point" below).
- A server gets its own new passwords. Never copy the local `.env` or `_db/` to it. A production seed does not create the demo customers.
- To rotate the database passwords again, run `ALTER USER` for `boda@127.0.0.1` and for `root` at `localhost`, `127.0.0.1` and `::1`, update `.env`, and restart any `php artisan serve --no-reload` process.

### Windows permissions on `.env`

Since 25 Nov 2026 only the owner's Windows account, `SYSTEM` and `Administrators` can read or write `.env`; inheritance is off and the `Users` group has no entry. PHP and MariaDB run as the owner's account, so the application is unaffected.

Copying over, recreating or "save by rename" editing can give the file the folder's permissions again. Check with `icacls .env`, and reapply from the project folder:

```powershell
icacls .env /inheritance:r /grant:r "*$([Security.Principal.WindowsIdentity]::GetCurrent().User.Value):(F)" "*S-1-5-18:(F)" "*S-1-5-32-544:(F)"
```

This covers `.env` only. The rest of the project folder, including `_db/` and the backups, is still readable by other accounts on the PC, and they can add or change files in it. On a shared PC restrict the whole folder.

### Local recovery point

**Trusted:** `qa/final/rotation/after-rotation.sql` (taken 25 Nov 2026 after the rotation). `after-rotation-accounts.sql` beside it holds the database server accounts and is only needed on a rebuilt server.

| File | SHA-256 |
|---|---|
| `after-rotation.sql` | `8faaefdba9ad89a5798dedee8da08cbd70c4c237c53ae6827d0a24ed1cfa0630` |
| `after-rotation-accounts.sql` | `c47d30bb684ca87582d8b180e43846060a80b3193275331e6cbee3a5b9ed0a3e` |

Verified on 25 Nov 2026: it restores into `boda_store_testing`, all 41 data tables matched the live database (sessions and cache aside), the administrator password in `.env` matches, no former password opens any account, and the application ran from the restored copy (admin sign-in, product and order lists, a product page).

To restore, from the project folder. First check the file and try it in the disposable test database:

```powershell
Get-FileHash qa\final\rotation\after-rotation.sql -Algorithm SHA256
```
```powershell
.\_db\mariadb-11.4.5-winx64\bin\mariadb.exe -u boda -p -h 127.0.0.1 --default-character-set=utf8mb4 boda_store_testing -e "source qa/final/rotation/after-rotation.sql"
```

Then run the same command with `boda_store` instead of `boda_store_testing`. This replaces the live data with the state at the time of the backup.

Limits: it does not include uploaded images (`storage/app/public`) or `.env`; it is a single copy on the same disk, inside a folder Git ignores, so `git clean -x` or a disk failure would lose it. Keep another private copy elsewhere.

**Unsafe:** everything in `qa/final/UNSAFE-pre-rotation-backups/` predates the rotation. Restoring one brings back passwords that are readable in Git history. Follow `DO-NOT-RESTORE.txt` in that folder.

### 2. Clean the history

**Recommended: publish a single fresh commit.** No extra tools; the old commits are never sent. Rehearsed on a throwaway clone: nothing reachable from the new branch contained any of the four secrets.

```powershell
git clone --no-local "D:\boda store" D:\boda-publish
```
```powershell
cd D:\boda-publish
git checkout --orphan publish
git commit -m "BODA STORE"
git remote set-url origin <new repository URL>
git push origin publish:main
```

Push that one branch only: never `--all` or `--mirror` from this clone, which still holds the old branch. Afterwards clone the new repository, copy `.env` and `_db/` into it, and work there.

**Alternative, if the commit history must be kept:** install `git-filter-repo`, write a `replacements.txt` *outside* the repository with one `oldvalue==>REMOVED` line per secret, run `git filter-repo --replace-text ..\replacements.txt` in a fresh clone, then delete that file. Check before pushing, with the old values one per line in `oldvalues.txt`; this must print nothing:

```bash
git grep -n -F -f ../oldvalues.txt $(git rev-list --all)
```

## Server

- PHP 8.3+ (FPM) with `pdo_mysql mbstring intl gd exif fileinfo openssl zip opcache`
- MySQL 8 or MariaDB 10.6+
- Nginx or Apache with the document root set to `public/` (never the project root)
- HTTPS certificate
- Composer 2; Node 22 only where assets are built

## Environment (`.env` on the server, never in Git)

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain   # must be the real host: other Host headers get a 400
APP_TIMEZONE=Africa/Cairo
APP_KEY=            # php artisan key:generate

DB_CONNECTION=mysql
DB_HOST=...
DB_DATABASE=...
DB_USERNAME=...     # a user limited to this database
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
LOG_STACK=daily
LOG_LEVEL=warning

MAIL_MAILER=smtp    # order confirmations and password resets need real SMTP
MAIL_HOST=...
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=orders@your-domain

ADMIN_EMAIL=you@your-domain
ADMIN_PASSWORD=     # set a strong one, or leave blank to have it printed once
TRUSTED_PROXIES=    # only if behind a load balancer or CDN
```

## PHP settings

- `upload_max_filesize` at least `6M` and `post_max_size` at least `8M`. The application accepts photos up to 5 MB; **this development PC is set to `upload_max_filesize=2M`**, so larger phone photos fail locally.
- `expose_php = Off`, `display_errors = Off`.

## Mail, cache and queue

- Mail is sent during the request (order confirmation, password reset); no queue worker is needed. A mail outage is logged and does not break checkout or the reset form, but a slow SMTP server makes both requests slow.
- Set `MAIL_FROM_ADDRESS` to a real address on your domain (the example value is a placeholder) and set up SPF, DKIM and DMARC with the mail provider.
- Cache and sessions use the database. After changing `.env` or deploying run `php artisan optimize:clear && php artisan optimize`.
- There are no scheduled tasks; no cron entry is required.

## First release

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
php artisan filament:optimize
```

`APP_ENV=production` skips the demo customers and reviews. It still seeds **demo products, testimonials and coupons** (`WELCOME10`, `RAMADAN250`): delete or deactivate them in the admin before opening the shop.

Make `storage/` and `bootstrap/cache/` writable by the web server user.

## Later releases

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan filament:optimize
php artisan up
```

## Uploads

Uploaded images live in `storage/app/public`. Keep that directory on persistent disk. Limit request bodies to about 8 MB (`client_max_body_size`, `upload_max_filesize`, `post_max_size`); the application accepts JPEG, PNG and WebP up to 5 MB. Do not allow PHP execution under `public/storage`.

Cache `/build/*` and `/storage/*` with long lifetimes and enable gzip or Brotli.

## Backups

- Database: nightly, kept for at least 14 days, stored off the server.
- Files: nightly copy of `storage/app/public`.
- Secrets: keep `.env` (especially `APP_KEY`) in a password manager.
- Rehearse a restore before launch, and take a backup before every migration.
- A dump contains customer data and password hashes: keep it out of the repository (`*.sql` is ignored).

Back up. `--result-file` avoids PowerShell re-encoding the Arabic text:

```bash
mysqldump -u USER -p --single-transaction --default-character-set=utf8mb4 --result-file=boda.sql boda_store
```

Restore into an empty database first and check it before pointing the application at it:

```bash
mysql -u USER -p --default-character-set=utf8mb4 boda_restore -e "source boda.sql"
```

Locally the same tools are in `_db/mariadb-11.4.5-winx64/bin/` (`mariadb-dump.exe`, `mariadb.exe`). This dump-and-restore was rehearsed on 25 Nov 2026 with Arabic text intact. Automatic backups are not set up.

## Launch checklist

- [ ] Real product photography, catalogue and prices
- [ ] Store contact details and social links
- [ ] Policy pages reviewed by a lawyer
- [ ] Shipping rates and delivery estimates confirmed with the courier
- [ ] Demo coupons removed
- [ ] Credentials rotated and history cleaned (top of this page)
- [ ] `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS redirect
- [ ] Backup scheduled and a restore rehearsed on the server
- [ ] Test order placed and confirmation email received
- [ ] `https://your-domain/robots.txt` allows crawling (non-production environments block it)
- [ ] Monitoring and error alerts configured
