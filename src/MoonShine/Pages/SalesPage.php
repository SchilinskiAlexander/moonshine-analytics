<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages;

use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Components\Layout\Grid;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Components\KpiMetric;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;

/**
 * Umsatz und Bestellungen im gewählten Zeitraum mit Vorperiode und Vorjahr.
 */
#[Group('moonshine-analytics::messages.title', 'chart-bar', translatable: true)]
#[Order(2)]
#[Icon('presentation-chart-line')]
final class SalesPage extends AnalyticsPage
{
    /** @var list<string> */
    protected array $exports = ['orders'];

    protected function titleKey(): string
    {
        return 'sales';
    }

    protected function data(Period $period): array
    {
        $current = new SalesQuery($period);
        $previous = new SalesQuery($period->previous());
        $previousYear = new SalesQuery($period->previousYear());

        return [
            'buckets' => $period->buckets(),
            'totals' => $current->totals(),
            'previous' => $previous->totals(),
            'previous_year' => $previousYear->totals(),
            'revenue' => $current->revenueSeries(),
            'revenue_previous_year' => $previousYear->revenueSeries(),
            'orders' => $current->orderSeries(),
            'orders_previous_year' => $previousYear->orderSeries(),
            'placed' => $current->placed(),
            'placed_previous' => $previous->placed(),
        ];
    }

    protected function build(array $data, Period $period): array
    {
        $m = static fn (string $key): string => (string) __('moonshine-analytics::messages.'.$key);

        /** @var array<string, int> $totals */
        $totals = $data['totals'];
        /** @var array<string, int> $previous */
        $previous = $data['previous'];
        /** @var array<string, int> $previousYear */
        $previousYear = $data['previous_year'];
        /** @var array{count: int, value: int, cancelled: int, cancel_rate: float, by_status: array<string, array{label: string, count: int}>} $placed */
        $placed = $data['placed'];
        /** @var array{count: int, value: int, cancelled: int, cancel_rate: float} $placedPrevious */
        $placedPrevious = $data['placed_previous'];
        /** @var array<string, string> $buckets */
        $buckets = $data['buckets'];

        $kpi = static fn (string $label, string $key, string $value): KpiMetric => KpiMetric::make($label)
            ->value($value)
            ->compare($m('vs_previous_period'), $totals[$key], $previous[$key])
            ->compare($m('vs_previous_year'), $totals[$key], $previousYear[$key])
            ->columnSpan(3, 6);

        $statuses = [];
        foreach ($placed['by_status'] as $status) {
            $statuses[$status['label']] = $status['count'];
        }

        return [
            Grid::make([
                $kpi($m('revenue_gross'), 'gross', self::money($totals['gross'])),
                $kpi($m('revenue_net'), 'net', self::money($totals['net'])),
                $kpi($m('paid_orders'), 'orders', number_format($totals['orders'], 0, ',', '.')),
                $kpi($m('average_order'), 'average', self::money($totals['average'])),
            ]),
            Grid::make([
                self::trend($m('revenue'), $buckets, (array) $data['revenue'], (array) $data['revenue_previous_year'], $m('previous_year')),
                self::trend($m('paid_orders'), $buckets, (array) $data['orders'], (array) $data['orders_previous_year'], $m('previous_year'), cents: false),
            ]),
            Grid::make([
                KpiMetric::make($m('placed_orders'))
                    ->value(number_format($placed['count'], 0, ',', '.'))
                    ->hint($m('order_value').': '.self::money($placed['value']))
                    ->compare($m('vs_previous_period'), $placed['count'], $placedPrevious['count'])
                    ->columnSpan(3, 6),
                KpiMetric::make($m('cancel_rate'))
                    ->value(self::percent($placed['cancel_rate']))
                    ->hint(trans_choice('moonshine-analytics::messages.orders_count', $placed['cancelled'], ['count' => $placed['cancelled']]))
                    ->compare($m('vs_previous_period'), $placed['cancel_rate'], $placedPrevious['cancel_rate'], inverse: true)
                    ->columnSpan(3, 6),
                KpiMetric::make($m('refunds'))
                    ->value(self::money($totals['refunds']))
                    ->compare($m('vs_previous_period'), $totals['refunds'], $previous['refunds'], inverse: true)
                    ->columnSpan(3, 6),
                KpiMetric::make($m('tax'))
                    ->value(self::money($totals['tax']))
                    ->compare($m('vs_previous_period'), $totals['tax'], $previous['tax'])
                    ->columnSpan(3, 6),
            ]),
            Grid::make([
                self::donut($m('orders_by_status'), $statuses, cents: false, span: 12),
            ]),
        ];
    }
}
