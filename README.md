# moonshine-analytics

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Analytics for the MoonShine shop (`schilinskialexander/moonshine-shop`) in [MoonShine](https://getmoonshine.app) v5 (Laravel 13). Charts via [`moonshine/apexcharts`](https://github.com/moonshine-software/apexcharts).

![moonshine-analytics: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-analytics/main/docs/images/analytics.png)

![moonshine-analytics: Screenshot 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-analytics/main/docs/images/analytics-sales.png)

## Pages (menu “Analytics”)

| Page | Content |
|---|---|
| Overview | Revenue today, this month and this year with comparison, revenue of the last 12 months against the previous year, open payments, latest orders, widgets from other plugins |
| Revenue & orders | Gross, net, count, average order value, trend with previous year, cancellation rate, refunds, status distribution |
| Payments | Amount and count per payment method, open and overdue payments, failed payments |
| Products & categories | Bestsellers, revenue per main category and subcategory, seasonality, product types, coupons |
| Customers | New and returning customers, repeat purchase rate, top customers, guest and account orders, countries |
| Tax & export | VAT per tax rate and month from the invoices, CSV exports |

All pages except the overview have a period selection (presets or from/to) and a grouping by day, week, month or year. Values are compared with the previous period (for month, quarter and year aligned to the calendar, e.g. November 1–18 against October 1–18) and with the previous year.

### Terms

- **Revenue**: paid orders by payment date, less refunds by refund date. The tax portion of a refund is calculated in proportion to the order.
- **Order value**: placed orders by order date, excluding cancellations and failed orders.
- **Customer**: customer account, or the email address for guest orders. New customer = first paid order within the period.
- **VAT**: from invoices and cancellation invoices by invoice date (requires `moonshine-invoices`).

### CSV exports

`/admin/auswertungen/export/{orders|invoices|tax}` with the same period parameters as the pages. UTF-8 with BOM, semicolons, decimal commas, can be read directly in Excel. Only for logged-in admins.

## Installation

```bash
composer require schilinskialexander/moonshine-analytics
```

To use the overview as the admin start page, enter it in `config/moonshine.php`:

```php
'pages' => [
    'dashboard' => \SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\DashboardPage::class,
],
```

### Configuration

| Key | Default | Meaning |
|---|---|---|
| `first_year` (`ANALYTICS_FIRST_YEAR`) | 2021 | Start of the “All time” period |
| `overdue_after_days` (`ANALYTICS_OVERDUE_AFTER_DAYS`) | 14 | Age after which unpaid orders are overdue |
| `cache_minutes` (`ANALYTICS_CACHE_MINUTES`) | 10 | Caching of the reports, 0 = off |

### Extending the overview

Other plugins can show widgets on the overview. To do so, create a class implementing `SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget` and register it with the tag `moonshine-analytics.dashboard`:

```php
$this->app->tag([MeinWidget::class], 'moonshine-analytics.dashboard');
```

### Publishing (optional)

```bash
php artisan vendor:publish --tag=moonshine-analytics-config
php artisan vendor:publish --tag=moonshine-analytics-lang
php artisan vendor:publish --tag=moonshine-analytics-views
```

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | required |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable) | Translatable fields, slugs and locale prefixes for MoonShine | required |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices) | PDF invoices and cancellation invoices | optional |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions) | Revenue sharing for MoonShine: monthly statements for a share of net sales | builds on this package |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm) | Customer relationships: customer record, notes, timeline, tags, segments and tasks | optional integration |
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory) | Inventory with batches, stock movements and article import | optional integration |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos) | Point of sale: create an invoice on your phone and send it by mail | optional integration |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
