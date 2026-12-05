# Architecture

## Shape

One Laravel 13 application, server-rendered with Blade. Interactive parts are Livewire 4 components; Alpine (bundled with Livewire) handles local UI state; GSAP/ScrollTrigger/Lenis handle motion. The admin panel is Filament 5 in the same codebase.

```
app/
  Concerns/          HasLocalizedAttributes (name_en / name_ar -> $model->name)
  Console/Commands/  boda:doctor, boda:artwork
  Enums/             OrderStatus (state machine), PaymentStatus, CouponType, InventoryMovementType
  Filament/          Resources, Pages (settings), Widgets, Concerns
  Http/              Controllers (thin), Middleware (SetLocale, SecurityHeaders, account active)
  Livewire/          Cart, Shop, Product, Checkout, Account, Search, Contact, Newsletter
  Mail/              OrderPlaced
  Models/            Eloquent models
  Policies/          One per model, mapped to permissions
  Rules/             EgyptianPhone
  Services/          Business logic (below)
  Support/           Money, Media (WebP siblings), ArtworkGenerator
lang/{ar,en}/        All interface strings
resources/views/     components/, livewire/, page views
routes/web.php       All storefront routes
```

## Services (the only places business rules live)

| Service | Responsibility |
|---|---|
| `CartService` | Guest and account carts, merge on login, clamp to stock, drop unavailable lines |
| `PricingService` | Subtotal, coupon discount, shipping, grand total, from the database only |
| `CouponService` | Validity window, active flag, minimum, global and per-customer limits |
| `ShippingService` | Per-governorate rates, per-method free threshold, delivery estimates |
| `InventoryService` | Conditional stock updates, movement log, admin adjustments |
| `CheckoutService` | Transactional order creation and order status transitions |

### Placing an order

1. A replayed `idempotency_key` returns the existing order.
2. The cart is reconciled; changes are reported to the customer instead of ordering something different.
3. In one transaction: lock product, variant and coupon rows; recheck stock and coupon; compute totals; write the order, item snapshots, stock deductions (`UPDATE ... WHERE stock_quantity >= n`), coupon usage, payment record and first history entry; empty the cart.
4. After commit, send the confirmation email; a mail failure never fails the order.

### Order status

```
pending -> confirmed -> processing -> shipped -> delivered -> returned
pending/confirmed/processing/shipped -> cancelled
shipped -> returned
```

`cancelled` and `returned` are terminal. Entering either restores stock once; cancelling also gives the coupon use back. Delivering a COD order marks it paid.

### Payments

Cash on Delivery only. `payments` already stores `gateway`, `gateway_reference`, `status` and `payload` for a future Egyptian gateway. Checkout rejects any other method; nothing simulates an online payment.

## Authentication and authorisation

- Session authentication on the `web` guard; passwords hashed; login throttled; session regenerated on login.
- A password change signs out other devices.
- Roles (spatie/laravel-permission): `admin`, `manager` (no staff accounts, cannot change settings), `staff` (read catalogue, adjust stock, work orders), `customer`.
- Only active admin/manager/staff accounts enter `/admin`. Every model has a policy mapping abilities to `resource.ability` permissions.
- Customer pages check ownership. Guest order tracking needs order number **and** phone, then a signed, expiring URL.

## Localisation

`SetLocale` resolves: `?lang=` → session → account preference → `ar` (the browser language is deliberately ignored). Content models store `_ar`/`_en` columns; orders snapshot both.

## Security

CSRF on all state changes, server-side validation, per-action rate limits on Livewire actions, locked component identifiers, MIME and size limits on uploads, sanitised CMS HTML, security headers, no client-supplied prices or totals.

## Database

```mermaid
erDiagram
    users ||--o{ addresses : has
    users ||--o{ orders : places
    users ||--o{ carts : owns
    users }o--o{ roles : assigned
    roles }o--o{ permissions : grants

    categories ||--o{ categories : parent
    categories ||--o{ products : contains
    products ||--o{ product_images : has
    products ||--o{ product_options : has
    product_options ||--o{ product_option_values : has
    products ||--o{ product_variants : has
    product_variants }o--o{ product_option_values : "product_variant_values"
    products ||--o{ product_specifications : has
    products ||--o{ inventory_movements : logs
    products ||--o{ reviews : receives

    carts ||--o{ cart_items : holds
    cart_items }o--|| products : refers
    cart_items }o--o| product_variants : refers
    coupons ||--o{ carts : applied

    orders ||--|{ order_items : contains
    orders ||--o{ order_status_history : records
    orders ||--o{ payments : has
    coupons ||--o{ coupon_usages : counted
    orders ||--o{ coupon_usages : uses

    governorates ||--o{ cities : has
    governorates ||--o{ shipping_rates : priced
    shipping_methods ||--o{ shipping_rates : has
    governorates ||--o{ orders : destination
```

Standalone content tables: `settings`, `banners`, `pages`, `faqs`, `testimonials`, `newsletter_subscribers`, `contact_messages`.

Notes:

- Inventory is not a separate table: current stock is `products.stock_quantity` / `product_variants.stock_quantity`, and `inventory_movements` is the audit trail. For products with variants the parent column holds the sum of active variants.
- `order_items` copies names, SKU, variant label, image and prices, so history survives catalogue changes.
- Money columns are `decimal(12,2)`. Products, categories and orders are soft-deleted.
