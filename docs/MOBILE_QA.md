# Mobile QA — Android emulator, 25 November 2026

## Environment

| | |
|---|---|
| Emulator | Existing AVD `Pixel_7_API_35` (Pixel 7 profile, 1080×2400, 420 dpi), launched with `-no-snapshot-save` |
| Android | 15 (API 35), Google APIs x86_64 |
| Browser | Chrome 124.0.6367.219, viewport 412×783 CSS px, 2.625× |
| Graphics | SwiftShader (software rendering) |
| App | `php artisan serve` on port 8001 with `APP_URL=http://10.0.2.2:8001`; account flows over `adb reverse` on `localhost:8001` |
| Input | Real OS touches and swipes (`adb input`), device keyboard for typing; Chrome DevTools for inspection, console and network |

Nothing was installed or reconfigured. Chrome had never been opened: with the owner's approval its terms were accepted, usage reporting was switched off, no Google account was added and notifications were declined. `OneMoreRep` was not touched.

Native `<select>` pickers (governorate, city, sort) were set by script rather than tapped.

## Flows completed on the device

- Home (Arabic and English), mobile menu with category expansion, language switch, search with results.
- Shop and category pages: search, on-sale filter, price sorting both ways, pagination, clearing filters.
- Product: gallery thumbnails, variant selection with price change, quantity, add to cart, accordions, tap-to-zoom and pan, review submission.
- Cart drawer and cart page: quantity up and down, invalid coupon, valid coupon with cap, coupon removal.
- Checkout: empty-form and invalid-phone validation, governorate → city lists, standard and express fees for two governorates, two guest and account COD orders, confirmation.
- Tracking: wrong phone rejected, correct phone opens the signed page.
- Accounts: registration (with guest cart carried over), address creation, prefilled checkout, order list and detail, password change (wrong then right), sign out, old password rejected, new password accepted, reset-link request.
- Contact form, newsletter signup, FAQ, 404 page.
- 21 pages × 2 languages: no horizontal scroll, overflowing elements or broken images.
- Home scrolled to the end by swiping: all 54 animated elements appeared; no layout shift.
- Reduced motion and landscape (DevTools emulation, not device settings): content visible, no overflow.

## Issues found and fixed

Screenshots are in `qa/mobile/screens/` (not committed). "Before → after" gives the numbers of the evidence files.

| # | Issue | Cause | Fix | Evidence |
|---|---|---|---|---|
| 1 | Arabic never used the brand font, on any device | Only the Latin subset of Alexandria was downloaded | Request the `arabic` subset | 02 → 08 |
| 2 | Phones set to English opened the shop in English | Browser language overrode the Arabic default | Ignore `Accept-Language` | 01 → 08 |
| 3 | Bottom of "g" cut off in the hero | Line box clipping | Extra room under each line | 01 → 09 |
| 4 | 14 font files preloaded on every page | Plugin default | Preload 4 | measured |
| 5 | Star ratings rendered as a dash | Stars forced into a 12px square | Size from font size | 10 → 15 |
| 6 | Top-level categories showed 0 products | Subcategory products not counted | Count the tree | 12 → 14 |
| 7 | Arabic showed "20%-" and "500-" | Right-to-left reordering of the minus | LTR badge and mark | 05, 23 → 10, 25 |
| 8 | Filter panel hid the results; paging returned to the filters | No way out of the long panel | Pinned "Show results"; scroll to results | 13 → 15–17 |
| 9 | Category URL repeated `?category=` | Locked category stored as a filter | Keep it separate | log |
| 10 | "Add to cart" stayed in hover colour | Hover styles apply to touch | Hover only where a pointer hovers | 20 → check |
| 11 | No image zoom on touch | Mouse-only zoom | Tap to zoom, drag to pan | 21 |
| 12 | Remove link 19×20px; steppers 32px | Small controls | Larger hit areas | 22 → 25 |
| 13 | Dots cut off Arabic names in the cart drawer | Truncated line too tight | More leading | 22 → 25 |
| 14 | Variant options listed in random order | Sorted by value position | Sort by option | 22 → 25 |
| 15 | "Place order" with errors appeared to do nothing | First error 1,782px above | Scroll to and focus it | 27 → 32 |
| 16 | Corrected fields kept their error | Livewire 4 `.blur` sends nothing | `.live.blur` | 28 → device check |
| 17 | English invalid phone showed a raw translation key | Missing English message | Add it | 38 |
| 18 | Arabic heading lines collided; checkout heading squeezed | Latin line height; no wrap | Looser leading; wrap | 26 → 31, 34 |
| 19 | Arabic placeholders lost their dots | Chrome clips placeholders | Allow overflow, align right | 34 → 35 |
| 20 | "22 Test Avenue" shown as "Test Avenue 22" | Bidirectional reordering | `plaintext` inputs, `<bdi>` output | 28, 40 → 33, 46 |
| 21 | Account menu filled the first screen | Vertical sidebar on phones | Swipeable tab row | 39 → 45 |
| 22 | Order status badge floated out of line | End alignment when wrapped | Align from `sm` up | 42 → 48 |
| 23 | Signing out switched an English user to Arabic | Session cleared | Keep the language | test + device |
| 24 | Small "Forgot password" and "Keep me signed in" targets | Small rows | Larger | 37 |

## Second pass (final QA, same emulator)

The limitations of the first pass were revisited: admin panel, Arabic typing, the emailed reset link, touch quick view, link targets and toasts are now covered.

| # | Issue | Fix |
|---|---|---|
| A1 | Opening a product from the admin list or low-stock widget returned 404 (all sizes) | Use the model's route key |
| A2 | Admin Arabic fell back to a serif face | Load the store fonts in the panel |
| A3 | Phone numbers, slugs and addresses mirrored in the Arabic admin | Left-to-right inputs |
| A4 | Status columns off screen; a copy action blocked tapping an order | Hide secondary columns on phones |
| A5 | Admin sign-ins did not update "last login" | One login listener |
| S1 | No quick view on phones | 44px button on touch screens |
| S2 | Toasts covered content and the cart drawer | Slim at the top; none over the drawer |
| S3 | Small inline links | Larger hit areas |
| S4 | No page transition on Chrome 124 | Fade fallback, off with reduced motion |
| P1 | Password reset email was English, left to right, for Arabic customers | Store template in the customer's language |
| X1 | Errors not tied to fields or announced; dialogs did not hold focus | `aria-invalid`, `aria-describedby`, `role=alert`, focus trap |
| X2 | Muted text down to 2.3:1 contrast | Neutral text raised to at least 4.5:1 |
| X3 | Admin product list had two columns both headed "Name" | Label the category column |

### Results

| Check | Result | Run after the last code change? |
|---|---|---|
| The 24 first-pass fixes | 27/27 assertions, 24/24 defects | yes |
| Storefront (quick view, targets, toasts, motion) | 14/14 | yes |
| Arabic typed on Gboard (search, registration, address, notes, contact, order) | 17/17 | yes |
| Password reset (request, email, link, new/old password, reused and expired links) | 12/12 | yes |
| Search and menu dialogs by touch | 6/6 | yes |
| Admin screens, 18 × Arabic and English | no overflow or raw keys | yes (before the column label) |
| Admin product create with a photo from Android's picker | saved | yes (before the column label) |
| Admin edit, variants, stock adjustment, order confirm/cancel, invoice, customers, coupons, settings, sign-out | passed by hand-driven scripts | **no**: run before the security and accessibility changes; covered since by the automated tests |
| Tablet (820) and desktop (1440) widths, storefront and admin | 60 combinations, no overflow or broken images | yes |

The final regression ran against a throwaway copy of the database, so no test records were added to the real one. Tablet and desktop widths were emulated in the emulator's Chrome and (storefront only, 768 and 1440) in a desktop Chromium; no physical tablet was used.

## Remaining limitations

- Copper text on ivory, and ivory text on copper buttons, measure 3.28:1 (WCAG AA asks 4.5:1 for small text). These are brand colours and were left for the owner to decide; the existing `copper-600` (#9A5C3B) gives 4.62:1.
- Heading levels skip a step on the shop, category and product pages.
- Native `<select>` pickers were set by script, not tapped.
- Chrome 124 shows the fade instead of the cross-page transition.

## Not tested

- Frame rate, load speed, Lighthouse and Core Web Vitals: software graphics and a single-threaded dev server make the numbers meaningless.
- Physical phones, iOS Safari, other Android browsers, screen readers.
- A real mail inbox: messages were read from the `log` mailer.

## Test data

Removed on 25 November 2026 after checking each record's origin: see `PROJECT_STATUS.md`.

## Emulator state

Chrome's "never translate" entry for Arabic added during testing was removed, and the adb port forwards were removed. Two small test images remain in `/sdcard/Download/` (`qa-upload.jpg`, `boda-qa-upload.jpg`).
