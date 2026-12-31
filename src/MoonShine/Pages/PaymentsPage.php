<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages;

use Illuminate\Support\Carbon;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Components\Layout\Grid;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Components\KpiMetric;
use SchilinskiAlexander\MoonShineAnalytics\Queries\PaymentsQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineShop\Models\Order as ShopOrder;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;

/**
 * Zahlungen: Zahlarten, offene und überfällige Zahlungen, fehlgeschlagene Zahlungen.
 */
#[Group('moonshine-analytics::messages.title', 'chart-bar', translatable: true)]
#[Order(3)]
#[Icon('credit-card')]
final class PaymentsPage extends AnalyticsPage
{
    protected function titleKey(): string
    {
        return 'payments';
    }

    protected function data(Period $period): array
    {
        $sales = new SalesQuery($period);
        $payments = new PaymentsQuery($sales);
        $previous = new PaymentsQuery(new SalesQuery($period->previous()));
        $overdueDays = (int) config('moonshine-analytics.overdue_after_days', 14);
        $resource = app(OrderResource::class);

        return [
            'methods' => $payments->byMethod(),
            'total' => (int) $sales->paidOrders()->sum('total'),
            'failed' => $payments->failedCount(),
            'failed_previous' => $previous->failedCount(),
            'open' => $payments->open()->map(static function (ShopOrder $order) use ($overdueDays, $resource): array {
                $age = (int) $order->created_at->diffInDays(Carbon::now());

                return [
                    'number_html' => self::link($resource->getDetailPageUrl($order->getKey()), (string) $order->number),
                    'date' => $order->created_at->format('d.m.Y'),
                    'customer' => trim(($order->billing['first_name'] ?? '').' '.($order->billing['last_name'] ?? '')) ?: $order->email,
                    'method' => PaymentsQuery::methodLabel($order),
                    'total' => self::money($order->total),
                    'age_html' => $age > $overdueDays
                        ? '<span class="analytics-overdue">'.e(trans_choice('moonshine-analytics::messages.days', $age, ['count' => $age])).'</span>'
                        : e(trans_choice('moonshine-analytics::messages.days', $age, ['count' => $age])),
                    'amount' => $order->total,
                    'overdue' => $age > $overdueDays,
                ];
            })->values()->all(),
        ];
    }

    protected function build(array $data, Period $period): array
    {
        $m = static fn (string $key): string => (string) __('moonshine-analytics::messages.'.$key);

        /** @var list<array{label: string, count: int, amount: int}> $methods */
        $methods = $data['methods'];
        /** @var list<array<string, mixed>> $open */
        $open = $data['open'];
        $total = (int) $data['total'];

        $overdue = array_filter($open, static fn (array $row): bool => (bool) $row['overdue']);
        $amounts = [];
        $counts = [];
        $rows = [];

        foreach ($methods as $method) {
            $amounts[$method['label']] = $method['amount'];
            $counts[$method['label']] = $method['count'];
            $rows[] = [
                'label' => $method['label'],
                'count' => number_format($method['count'], 0, ',', '.'),
                'amount' => self::money($method['amount']),
                'share' => $total > 0 ? self::percent($method['amount'] / $total) : '–',
                'average' => self::money($method['count'] > 0 ? (int) round($method['amount'] / $method['count']) : 0),
            ];
        }

        return [
            Grid::make([
                KpiMetric::make($m('payments_received'))
                    ->value(self::money($total))
                    ->hint(trans_choice('moonshine-analytics::messages.orders_count', array_sum($counts), ['count' => array_sum($counts)]))
                    ->columnSpan(3, 6),
                KpiMetric::make($m('open_payments'))
                    ->value(self::money((int) array_sum(array_column($open, 'amount'))))
                    ->hint(trans_choice('moonshine-analytics::messages.orders_count', count($open), ['count' => count($open)]))
                    ->columnSpan(3, 6),
                KpiMetric::make($m('overdue_payments'))
                    ->value(self::money((int) array_sum(array_column($overdue, 'amount'))))
                    ->hint(__('moonshine-analytics::messages.overdue_hint', ['days' => config('moonshine-analytics.overdue_after_days', 14)]))
                    ->columnSpan(3, 6),
                KpiMetric::make($m('failed_payments'))
                    ->value(number_format((int) $data['failed'], 0, ',', '.'))
                    ->compare($m('vs_previous_period'), (int) $data['failed'], (int) $data['failed_previous'], inverse: true)
                    ->columnSpan(3, 6),
            ]),
            Grid::make([
                self::donut($m('amount_by_method'), $amounts),
                self::donut($m('count_by_method'), $counts, cents: false),
            ]),
            Grid::make([
                self::section($m('payment_methods'), [
                    self::table([
                        'label' => $m('col.method'),
                        'count' => $m('col.orders'),
                        'amount' => $m('col.amount'),
                        'share' => $m('col.share'),
                        'average' => $m('col.average'),
                    ], $rows),
                ]),
                self::section($m('open_payments_list'), [
                    self::table([
                        'number_html' => $m('col.number'),
                        'date' => $m('col.date'),
                        'customer' => $m('col.customer'),
                        'method' => $m('col.method'),
                        'total' => $m('col.total'),
                        'age_html' => $m('col.age'),
                    ], $open),
                ]),
            ]),
        ];
    }
}
