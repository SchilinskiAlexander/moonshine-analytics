<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages;

use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Components\Layout\Grid;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Components\KpiMetric;
use SchilinskiAlexander\MoonShineAnalytics\Queries\CustomersQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\CustomerResource;

/**
 * Kunden: Neu- und Stammkunden, Wiederkaufrate, Top-Kunden, Gast- und Kontobestellungen, Länder.
 */
#[Group('moonshine-analytics::messages.title', 'chart-bar', translatable: true)]
#[Order(5)]
#[Icon('user-group')]
final class CustomersPage extends AnalyticsPage
{
    protected function titleKey(): string
    {
        return 'customers';
    }

    protected function data(Period $period): array
    {
        $customers = new CustomersQuery(new SalesQuery($period));
        $previous = new CustomersQuery(new SalesQuery($period->previous()));
        $resource = app(CustomerResource::class);

        return [
            'summary' => $customers->summary(),
            'previous' => $previous->summary(),
            'repeat_rate' => $customers->repeatRate(),
            'countries' => $customers->countries(),
            'top' => array_map(static fn (array $row): array => [
                'name_html' => $row['user_id'] !== null
                    ? self::link($resource->getDetailPageUrl($row['user_id']), $row['name'])
                    : e($row['name']).' <span style="opacity:.6">('.e((string) __('moonshine-analytics::messages.guest')).')</span>',
                'email' => $row['email'],
                'orders' => number_format($row['orders'], 0, ',', '.'),
                'revenue' => self::money($row['revenue']),
            ], $customers->top(20)),
        ];
    }

    protected function build(array $data, Period $period): array
    {
        $m = static fn (string $key): string => (string) __('moonshine-analytics::messages.'.$key);

        /** @var array{customers: int, new: int, returning: int, guest_orders: int, account_orders: int} $summary */
        $summary = $data['summary'];
        /** @var array{customers: int, new: int, returning: int, guest_orders: int, account_orders: int} $previous */
        $previous = $data['previous'];
        $number = static fn (int $value): string => number_format($value, 0, ',', '.');

        return [
            Grid::make([
                KpiMetric::make($m('buying_customers'))
                    ->value($number($summary['customers']))
                    ->compare($m('vs_previous_period'), $summary['customers'], $previous['customers'])
                    ->columnSpan(3, 6),
                KpiMetric::make($m('new_customers'))
                    ->value($number($summary['new']))
                    ->hint($m('new_customers_hint'))
                    ->compare($m('vs_previous_period'), $summary['new'], $previous['new'])
                    ->columnSpan(3, 6),
                KpiMetric::make($m('returning_customers'))
                    ->value($number($summary['returning']))
                    ->compare($m('vs_previous_period'), $summary['returning'], $previous['returning'])
                    ->columnSpan(3, 6),
                KpiMetric::make($m('repeat_rate'))
                    ->value(self::percent((float) $data['repeat_rate']))
                    ->hint($m('repeat_rate_hint'))
                    ->columnSpan(3, 6),
            ]),
            Grid::make([
                self::donut($m('new_vs_returning'), [$m('new_customers') => $summary['new'], $m('returning_customers') => $summary['returning']], cents: false),
                self::donut($m('guest_vs_account'), [$m('guest_orders') => $summary['guest_orders'], $m('account_orders') => $summary['account_orders']], cents: false),
            ]),
            Grid::make([
                self::section($m('top_customers'), [
                    self::table([
                        'name_html' => $m('col.customer'),
                        'email' => $m('col.email'),
                        'orders' => $m('col.orders'),
                        'revenue' => $m('col.revenue'),
                    ], (array) $data['top']),
                ], 8),
                self::donut($m('revenue_by_country'), (array) $data['countries'], span: 4),
            ]),
        ];
    }
}
