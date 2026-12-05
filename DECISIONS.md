# Decisions

| Decision | Why |
|---|---|
| MariaDB 11.4 portable in `_db/` for development | No MySQL on the machine; approved by the owner. Production may use MySQL 8 or MariaDB. |
| Tests run on MariaDB, not SQLite | Row locks, conditional updates and the fulltext index behave as in production. |
| Class-based Livewire components | Clearer than Livewire 4 single-file components at this size. |
| Stock columns plus a movement log, no `inventory` table | One source of truth that can be updated atomically; the log gives history. |
| Conditional `UPDATE` plus row locks | Prevents overselling under concurrent checkout. |
| Terminal `cancelled` / `returned` states | Guarantees stock is released once. |
| Free shipping is a per-method threshold | A global fallback had made express delivery free. |
| Policies generated from permissions | Filament allows abilities with no policy method, so every ability is defined. |
| Product page / listing data is not cached | Queries are bounded and eager-loaded; admin edits show immediately. Settings are cached. |
| WebP siblings via GD | No extra image library. Views emit a source only if the file exists. |
| Generated placeholder artwork | No product photography was available; no third-party images are used. |
| Laravel Boost not installed | The scaffold's stub `CLAUDE.md` asked for it; it is outside the approved stack. It was replaced by the project instructions. |
| No `TRUSTED_PROXIES` by default | Trusting every proxy allows IP spoofing past rate limits. |
| Native CSS view transitions | Page transitions without extra JavaScript; unsupported browsers just navigate. |
| COD only | No payment provider is configured; online payment is not simulated. |
