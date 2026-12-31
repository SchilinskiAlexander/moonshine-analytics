<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages;

use Carbon\CarbonImmutable;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Components\Layout\Grid;
use SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Components\KpiMetric;
use SchilinskiAlexander\MoonShineAnalytics\Queries\PaymentsQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineShop\Models\Order as ShopOrder;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;

/**
 * Übersicht (Startseite des Admins): Kennzahlen heute/Monat/Jahr, Umsatzverlauf, offene Zahlungen, neueste Bestellungen.
 */
#[Group('moonshine-analytics::messages.title', 'chart-bar', translatable: true)]
#[Order(1)]
#[Icon('home')]
final class DashboardPage extends AnalyticsPage
{
    protected function titleKey(): string
    {
        return 'dashboard';
    }

    protected function withFilter(): bool
    {
        return false;
    }

    protected function data(Period $period): array
    {
        $now = CarbonImmutable::now();
        $result = [];

        foreach (['today', 'month', 'year'] as $preset) {
            $current = Period::preset($preset, $now);
            $result[$preset] = [
                'current' => (new SalesQuery($current))->totals(),
                'previous' => (new SalesQuery($current->previous()))->totals(),
                'previous_year' => (new SalesQuery($current->previousYear()))->totals(),
            ];
        }

        $months = new Period($now->subMonthsNoOverflow(11)->startOfMonth(), $now->endOfDay(), 'month');
        $result['chart'] = [
            'buckets' => $months->buckets(),
            'current' => (new SalesQuery($months))->revenueSeries(),
            'previous' => (new SalesQuery($months->previousYear()))->revenueSeries(),
        ];

        $payments = new PaymentsQuery(new SalesQuery($period));
        $open = $payments->open();
        $overdue = $payments->overdue();
        $result['open'] = ['count' => $open->count(), 'amount' => (int) $open->sum('total')];
        $result['overdue'] = ['count' => $overdue->count(), 'amount' => (int) $overdue->sum('total')];

        $resource = app(OrderResource::class);
        $result['latest'] = ShopOrder::query()->latest()->limit(10)->get()->map(static fn (ShopOrder $order): array => [
            'number_html' => self::link($resource->getDetailPageUrl($order->getKey()), (string) $order->number),
            'date' => $order->created_at->format('d.m.Y H:i'),
            'customer' => trim(($order->billing['first_name'] ?? '').' '.($order->billing['last_name'] ?? '')) ?: $order->email,
            'method' => PaymentsQuery::methodLabel($order),
            'status' => $order->status->toString(),
            'payment' => $order->payment_status->toString(),
            'total' => self::money($order->total),
        ])->all();

        return $result;
    }

    protected function build(array $data, Period $period): array
    {
        $m = static fn (string $key): string => (string) __('moonshine-analytics::messages.'.$key);

        $kpis = [];
        foreach (['today' => 'previous_day', 'month' => 'previous_month', 'year' => null] as $preset => $previousLabel) {
            /** @var array{current: array<string, int>, previous: array<string, int>, previous_year: array<string, int>} $values */
            $values = $data[$preset];
            $metric = KpiMetric::make($m('revenue_'.$preset))
                ->value(self::money($values['current']['gross']))
                ->hint(trans_choice('moonshine-analytics::messages.orders_count', $values['current']['orders'], ['count' => $values['current']['orders']]))
                ->columnSpan(3, 6);

            if ($previousLabel !== null) {
                $metric->compare($m('vs_'.$previousLabel), $values['current']['gross'], $values['previous']['gross']);
            }

            $kpis[] = $metric->compare($m('vs_previous_year'), $values['current']['gross'], $values['previous_year']['gross']);
        }

        /** @var array{count: int, amount: int} $open */
        $open = $data['open'];
        /** @var array{count: int, amount: int} $overdue */
        $overdue = $data['overdue'];
        $kpis[] = KpiMetric::make($m('open_payments'))
            ->value(self::money($open['amount']))
            ->hint(trans_choice('moonshine-analytics::messages.orders_count', $open['count'], ['count' => $open['count']])
                .($overdue['count'] > 0 ? ' · '.__('moonshine-analytics::messages.overdue_count', ['count' => $overdue['count']]) : ''))
            ->columnSpan(3, 6);

        /** @var array{buckets: array<string, string>, current: array<string, int>, previous: array<string, int>} $chart */
        $chart = $data['chart'];

        $widgets = collect(app()->tagged('moonshine-analytics.dashboard'))
            ->filter(static fn (mixed $widget): bool => $widget instanceof DashboardWidget)
            ->sortBy(static fn (DashboardWidget $widget): int => $widget->position())
            ->flatMap(static fn (DashboardWidget $widget): array => $widget->components())
            ->values()
            ->all();

        /** @var list<array<string, mixed>> $latest */
        $latest = $data['latest'];

        return [
            Grid::make($kpis),
            Grid::make([
                self::trend($m('revenue_12_months'), $chart['buckets'], $chart['current'], $chart['previous'], $m('previous_year')),
            ]),
            ...$widgets,
            Grid::make([
                self::section($m('latest_orders'), [
                    self::table([
                        'number_html' => $m('col.number'),
                        'date' => $m('col.date'),
                        'customer' => $m('col.customer'),
                        'method' => $m('col.method'),
                        'status' => $m('col.status'),
                        'payment' => $m('col.payment'),
                        'total' => $m('col.total'),
                    ], $latest),
                ]),
            ]),
        ];
    }
}
