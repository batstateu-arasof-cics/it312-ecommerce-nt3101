# Admin Dashboard & Reports

> [!IMPORTANT]
> **NT 3101 · Group 2** owns this module.
> Your group also owns **Inventory & Stock** (`app/Modules/Inventory`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Inventory & Stock. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 2
| | |
| --- | --- |
| Group GitHub account | _not set yet: add it in your first PR_ |
| Members | 4 (names are in the class tracker) |

## Scope
The admin home page (`/admin`): sales figures, orders by status, top products, low-stock list, and a date-range sales report with CSV export. Also the admin navigation that links to every team's admin pages. Owns no tables.

## Progress
**Difficulty:** Medium–easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `/admin` page with total sales and order count
> - [x] `ReportService::salesSummary()` with optional date range
> - [x] Low-stock panel (shows seeded low-stock products)

**Your work: Must items (graded)**
- [x] 1. Orders by status and top 5 products by quantity sold on the dashboard
- [x] 2. Sales report page with a date range (`/admin/reports/sales`)
- [x] 3. CSV export of the report
- [x] 4. Admin menu partial (`dashboard::partials.admin-menu`) other teams add their links to + feature tests (403 for customers, figures match orders)

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Daily sales chart (Chart.js from a CDN)
- [ ] Average order value and comparison with the previous period

## Interface provided — `App\Contracts\ReportServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `salesSummary` | `?string $from, ?string $to` (Y-m-d) | `array` (total_sales, order_count, …) | Partial |

## Events
- Fires: none
- Listens to: `StockLow` (optional, e.g. flash an alert)

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `admin` middleware | Admin only |
| Catalog team | `Product` | Top products |
| Orders team | `Order`, `OrderItem` | Sales figures |
| Inventory team | `InventoryServiceInterface::lowStock` | Low-stock panel |

## Database
None.

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/admin` | `DashboardController@index` | auth, admin |
| GET | `/admin/reports/sales` | `DashboardController@report` | auth, admin |
| GET | `/admin/reports/sales/export` | `DashboardController@export` | auth, admin |

## Setup and testing
- Manual test: log in as `admin@shop.test`, open `/admin`; place an order as the customer and refresh
- Check the total sales, order count, orders by status, top 5 products, and low-stock list.
- Open /admin/reports/sales, select a start and end date, and click Filter report to check the date-range results.
- Check that the Dashboard and Sales Report navigation links work.
- Automated tests:
- php artisan route:list --path=admin — passed.
- PHP syntax checks for DashboardController.php, ReportService.php, and routes.php — passed.
- php artisan view:cache — passed.
- php artisan view:clear — passed.
- `php artisan test` — passed (46 tests, 241 assertions; 1 integration test skipped pending Orders Must 2 and Inventory Must 1).

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-20 | Implemented Must 1 and Must 2: orders by status, top 5 products, and date-range sales report. Added CSV export and Admin Menu partial. | — | Symhond20 |
| 2026-12-24 | Added Dashboard feature tests for status counts, top 5 products, date-range filtering, CSV export, and customer access restrictions. Fixed date-range filtering in sales summaries. | — | Symhond20 |
