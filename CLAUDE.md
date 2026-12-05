# BODA STORE

Premium Egyptian home decor e-commerce (curtains, Ramadan decor, fanous lanterns, copper & brass, accessories).
Brand name is always **BODA STORE**.

## Stack (do not change)
Laravel 13, PHP 8.3+ (dev: 8.5), MySQL/MariaDB, Blade, Livewire 4 (class-based components in `app/Livewire`),
Tailwind 4, Alpine (bundled by Livewire; never load twice), GSAP + ScrollTrigger + Lenis, Vite, Filament 5.
No React/Next, no second repository, no paid services.

## Brand
Ivory #F4EFE6, Forest #183B35, Copper #B8734D, Gold #C5A66A, Charcoal #292722. Fraunces / IBM Plex Sans / Alexandria.
Default locale `ar` (RTL); `en` (LTR). Every UI string goes in `lang/{ar,en}`; content models use `_ar`/`_en` columns.
Use logical CSS properties (`start`/`end`, `ps`/`pe`) so RTL works.

## Rules
- Money is calculated server-side only (`PricingService`, `CheckoutService`). Never trust client values.
- Stock changes go through `InventoryService` (conditional updates, no overselling).
- Order status changes go through `CheckoutService::transition()`.
- `order_items` are immutable snapshots. COD only; never fake an online payment.
- No secrets in tracked files. Never commit `.env` or `_db/`.

## Commands
- DB: `powershell -ExecutionPolicy Bypass -File scripts/db.ps1 start|stop|status|cli`
- Serve: `php artisan serve` · Assets: `npm run build` · Tests: `php artisan test` · Health: `php artisan boda:doctor`

## Working style
Read PROJECT_STATUS.md first, then `git status`. Targeted reads; skip vendor/node_modules/public/build.
Do not claim a feature works until a test or a browser check shows it.
