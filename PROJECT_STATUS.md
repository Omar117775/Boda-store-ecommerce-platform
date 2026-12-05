# Project status

**Verdict (25 Nov 2026): ready for local final review.** Not ready to push until a clean history is published (the old commits hold rotated, now dead, passwords). Not deployed, never pushed, no remote configured.

## Done

- Storefront: home, shop with search/filters/sort/pagination, categories, product (variants, gallery, zoom, reviews), quick view (mouse and touch), cart, coupons, shipping, COD checkout, confirmation email, order tracking, CMS pages, FAQ, contact, newsletter, sitemap, robots, structured data, error pages.
- Accounts: register, sign in, password reset and change, profile, addresses, orders.
- Admin (`/admin`): dashboard, products, categories, inventory adjustments and history, orders with status flow and invoice, customers, staff, coupons, reviews, shipping, banners, pages, FAQ, testimonials, subscribers, messages, settings including homepage copy.
- Arabic (RTL) and English (LTR), storefront and admin.
- Docs: README, ARCHITECTURE (with ERD), DECISIONS, IMPLEMENTATION_PLAN, docs/DEPLOYMENT, docs/MOBILE_QA.

## Final QA pass (25 Nov 2026)

Fixed, beyond the mobile and admin items in `docs/MOBILE_QA.md`:

- Password reset email follows the customer's language; the reset form no longer reveals which addresses have accounts; a mail outage no longer errors only for real accounts.
- Outside local development only `APP_URL`'s host is accepted, so reset links cannot be pointed elsewhere.
- Dates use `Africa/Cairo` (`APP_TIMEZONE`). Rows written earlier in UTC now read 2 hours early.
- Temporary admin uploads are private; `public/robots.txt` no longer overrides the route that blocks indexing outside production; PHP version header removed.
- Form errors announced and tied to fields; dialogs hold keyboard focus; muted text contrast raised.
- Product page loads related photos in one query.
- `scripts/db.ps1` keeps passwords off the command line; `.gitignore` covers `.env.*`, `*.sql`, `*.pem`.

## Credential rotation (25 Nov 2026)

Database app user, database root, administrator and the 3 demo customers have new, distinct, random passwords. No string from Git history opens any of them (checked with a positive control against the pre-rotation copy). Administrator sign-in was verified on the emulator; 81 tests pass. The trusted recovery point is `qa/final/rotation/after-rotation.sql`.

## Local hardening (25 Nov 2026)

- `.env` is readable and writable only by the owner's Windows account, `SYSTEM` and `Administrators`.
- The post-rotation backup was verified and documented as the recovery point; the five older dumps were moved to `qa/final/UNSAFE-pre-rotation-backups/`. Details: `docs/DEPLOYMENT.md`.
- `.env`, dumps, screenshots, logs, uploads and build output are ignored by Git; none is tracked or was ever committed.
- Health checks: 81 tests passed, 10 migrations ran and none pending, `boda:doctor` clean, both dev servers answered, database app and root logins work, admin sign-in worked on the emulator against the restored copy.

## Database

Schema unchanged since the initial migrations (10 ran, 0 pending).

Test data was removed after checking each record's origin: 4 orders (cancelled through `CheckoutService` first, so stock and sales counts were restored) with their stock movements, 5 `@example.test` accounts, 1 review, 2 contact messages, 1 newsletter address, 2 reset tokens and 1 temporary product with its images. Integrity queries found no orphans or mismatched totals.

Kept: the administrator, 3 demo customers, 40 seeded reviews, 13 products, 3 coupons. Also kept: 6 carts (the administrator's and anonymous ones), because their origin cannot be proved; they are harmless and can be left to be deleted by hand.

The backup taken before the cleanup predates the credential rotation: it is in `qa/final/UNSAFE-pre-rotation-backups/` and must not be restored as it is.

## Tests

`php artisan test`: 81 passed, 514 assertions (MariaDB `boda_store_testing`). `composer audit` and `npm audit`: no advisories. `config`, `route`, `view` and `event` caches build and the main pages answer; caches cleared afterwards.

A temporary production-mode server (`APP_ENV=production`, `APP_DEBUG=false`) gave: foreign Host header 400, POST without CSRF token 419, `/.env` 404, a plain 500 page with no details when the database is down.

## Measured and inspected

- Measured: queries per page (home 25, shop 13, product 26, admin lists 8–11, admin categories 21); images 25 MB on disk with WebP copies, largest file about 380 KB; built JS 137 KB (51 KB gzipped), CSS 84 KB (15 KB gzipped); text contrast; labels, alt text, duplicate ids, keyboard focus in dialogs.
- By code reading only: cache invalidation, session cookie settings.
- Not measured: Lighthouse, Core Web Vitals, frame rate, load or concurrency.

## Open risks

**High (before any push or deployment)**
- Old commits still contain the former passwords. They no longer work, but the history should not be published. See `docs/DEPLOYMENT.md`.
- No real SMTP; `MAIL_FROM_ADDRESS` is a placeholder. No customer receives anything.
- All imagery, catalogue text, reviews, testimonials, contact details, policies and coupons are placeholders.
- No automatic backups; the one recovery point is on the same disk and excludes uploaded images.

**Medium**
- Brand copper text and buttons are 3.28:1 contrast (owner decision).
- This PC's PHP `upload_max_filesize` is 2 MB, below the 5 MB the application accepts.
- Apart from `.env`, other Windows accounts on this PC can read the project folder, including the database files and backups.
- No physical device, iOS, screen reader, performance or load testing.
- Mail is sent during the request; response time could still hint whether a reset address exists.
- Cash on delivery only.

**Low**
- Admin category list runs one extra query per row.
- Heading levels skip on shop, category and product pages.
- Removing a product image does not remove its files (no model hook).
- Customers cannot cancel their own order; the newsletter has no unsubscribe link.
- Only the first active banner per placement is shown.
- Commit `e483cb3` has a fuller message than its content (it only removed `public/robots.txt`); `1dd89b6` holds the code.

## Next

1. Owner review of the site and admin, including the greyer-to-darker muted text and the copper contrast decision.
2. Publish a clean history (docs/DEPLOYMENT.md).
3. Real photography, products, contact details, legal text.
4. Choose hosting and SMTP; stage; test on real phones.
5. Payment gateway integration.
