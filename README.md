# BODA STORE

Premium Egyptian home decor e-commerce: curtains, Ramadan decorations, fanous lanterns, copper and brass, home accessories. Arabic (default, RTL) and English, prices in EGP, Cash on Delivery.

One Laravel 13 application: Blade, Livewire 4, Tailwind 4, Alpine, GSAP, and a Filament 5 admin panel.

## Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `intl`, `gd` (with WebP), `exif`, `fileinfo`, `openssl`, `zip`
- Composer 2
- Node.js 22 and npm
- MySQL 8 or MariaDB 10.6+

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edit `.env`: database credentials, `APP_URL`, and `ADMIN_EMAIL` / `ADMIN_PASSWORD`. If the password is left blank the seeder generates one and prints it once.

## Database

Create the database (and a second one for tests):

```sql
CREATE DATABASE boda_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE boda_store_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run build
```

Seeding creates roles and the first administrator, settings, the 27 governorates with cities and shipping rates, categories, demo products, CMS pages, FAQs and sample coupons. Outside production it also adds demo customers and reviews. Seeders only create what is missing, so running them again does not overwrite admin edits.

### Local database on this Windows machine

A portable MariaDB lives in `_db/` (not in Git). Set `DB_ROOT_PASSWORD` in `.env`, then:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/db.ps1 start
```

`stop`, `status` and `cli` are the other actions.

## Running

```bash
php artisan serve
npm run dev
```

- Storefront: http://localhost:8000
- Admin panel: http://localhost:8000/admin

## Tests

```bash
php artisan test
```

Tests run against `boda_store_testing`, which is wiped on every run. Never point it at real data.

## Useful commands

| Command | Purpose |
|---|---|
| `php artisan boda:doctor` | Check database, catalogue, media and translations |
| `php artisan boda:artwork` | Generate any missing placeholder artwork (`--force` **overwrites** existing files, including uploads at the same path) |

## Before going live

The shop ships with **placeholder content** that must be replaced:

- Product, category and banner images are generated abstract artwork, not photographs.
- Products, prices, stock, reviews, testimonials and the "eleven workshops" copy are illustrative.
- Phone, email, address and social links are examples (Admin → Store settings).
- Policy pages (shipping, returns, privacy, terms) are drafts and need legal review.

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md), [ARCHITECTURE.md](ARCHITECTURE.md) and [DECISIONS.md](DECISIONS.md).
