# Changelog

Maintained by Platform team. One section per release tag on `develop`: v0.1 (week-2 checkpoint) and v1.0 (final demo).

## v0.0 — Starter code
- Laravel project with 12 module folders, shared contracts and events
- Working path: browse → cart → COD checkout → stock deducted → email logged → order history → admin dashboard
- `StarterFlowTest` integration test and CI workflow

## v0.1 — 2026-12-23 (checkpoint)
### Added
- [Orders] Order detail page, customer cancel for pending orders, admin order list with status updates, stock re-check before placing an order (#29)
- [Inventory] Restore stock once when an order is cancelled; fire `StockLow` when a sale takes stock to or below the threshold (#30)
- [Dashboard] Orders by status, top 5 products, sales report with date range and CSV export (#31)
- [Users] Forgot/reset password pages, profile editing, address book with default address (#32)
- [Cart] Update quantity and remove cart items, wishlist page and product-page toggle (#33)
- [Catalog][Search] Category pages, admin product management, category and price-range filters (#34)
- [Payments] Payment success and failed return pages (#35)
- [Payments] Signed webhook verification, idempotent payment updates firing `PaymentConfirmed`, and online checkout tests (#36)
- [Platform] Integration tests for cancel/restore stock, online payment to paid order, and low stock to admin dashboard; FAQ setup entries

### Known issues
- Payments PR #36 needs a README conflict resolved after #35 is merged
- Platform releases `v0.1` / `v1.0` tags are pushed by the Platform group after instructor merge
