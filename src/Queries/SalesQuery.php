<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Queries;

use Illuminate\Database\Eloquent\Collection;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderRefund;

/**
 * Umsatz und Bestellungen eines Zeitraums.
 *
 * Umsatz = bezahlte Bestellungen nach Zahlungsdatum minus Erstattungen nach
 * Erstattungsdatum (brutto; Steueranteil der Erstattung anteilig).
 * Bestellwert = aufgegebene Bestellungen nach Bestelldatum ohne Stornos.
 */
final class SalesQuery
{
    /** @var Collection<int, Order>|null */
    private ?Collection $paid = null;

    /** @var Collection<int, Order>|null */
    private ?Collection $placed = null;

    /** @var Collection<int, OrderRefund>|null */
    private ?Collection $refunds = null;

    public function __construct(public readonly Period $period) {}

    /**
     * Im Zeitraum bezahlte Bestellungen.
     *
     * @return Collection<int, Order>
     */
    public function paidOrders(): Collection
    {
        return $this->paid ??= Order::query()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$this->period->from, $this->period->to])
            ->get();
    }

    /**
     * Im Zeitraum aufgegebene Bestellungen (alle Status).
     *
     * @return Collection<int, Order>
     */
    public function placedOrders(): Collection
    {
        return $this->placed ??= Order::query()
            ->whereBetween('created_at', [$this->period->from, $this->period->to])
            ->get();
    }

    /**
     * Im Zeitraum gebuchte Erstattungen (mit Bestellung für den Steueranteil).
     *
     * @return Collection<int, OrderRefund>
     */
    public function refunds(): Collection
    {
        return $this->refunds ??= OrderRefund::query()
            ->with('order')
            ->whereBetween('created_at', [$this->period->from, $this->period->to])
            ->get();
    }

    /**
     * @return array{gross: int, net: int, tax: int, refunds: int, orders: int, average: int}
     */
    public function totals(): array
    {
        $paid = $this->paidOrders();
        $refunds = $this->refunds();

        $refundGross = (int) $refunds->sum('amount');
        $refundTax = (int) $refunds->sum(static fn (OrderRefund $refund): int => self::refundTax($refund));

        $gross = (int) $paid->sum('total') - $refundGross;
        $tax = (int) $paid->sum('tax_total') - $refundTax;
        $count = $paid->count();

        return [
            'gross' => $gross,
            'net' => $gross - $tax,
            'tax' => $tax,
            'refunds' => $refundGross,
            'orders' => $count,
            'average' => $count > 0 ? (int) round($paid->sum('total') / $count) : 0,
        ];
    }

    /**
     * Umsatz (brutto, nach Erstattungen) je Abschnitt des Zeitraums.
     *
     * @return array<string, int>
     */
    public function revenueSeries(): array
    {
        $series = array_fill_keys(array_keys($this->period->buckets()), 0);

        foreach ($this->paidOrders() as $order) {
            $key = $this->period->bucketKey($order->paid_at);
            $series[$key] = ($series[$key] ?? 0) + $order->total;
        }

        foreach ($this->refunds() as $refund) {
            $key = $this->period->bucketKey($refund->created_at);
            $series[$key] = ($series[$key] ?? 0) - $refund->amount;
        }

        return $series;
    }

    /**
     * Anzahl bezahlter Bestellungen je Abschnitt.
     *
     * @return array<string, int>
     */
    public function orderSeries(): array
    {
        $series = array_fill_keys(array_keys($this->period->buckets()), 0);

        foreach ($this->paidOrders() as $order) {
            $key = $this->period->bucketKey($order->paid_at);
            $series[$key] = ($series[$key] ?? 0) + 1;
        }

        return $series;
    }

    /**
     * Aufgegebene Bestellungen: Anzahl, Bestellwert, Stornoquote, Verteilung nach Status.
     *
     * @return array{count: int, value: int, cancelled: int, cancel_rate: float, by_status: array<string, array{label: string, count: int}>}
     */
    public function placed(): array
    {
        $orders = $this->placedOrders();
        $cancelled = $orders->filter(static fn (Order $order): bool => in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Failed], true));

        $byStatus = [];
        foreach (OrderStatus::cases() as $status) {
            $count = $orders->filter(static fn (Order $order): bool => $order->status === $status)->count();

            if ($count > 0) {
                $byStatus[$status->value] = ['label' => $status->toString(), 'count' => $count];
            }
        }

        return [
            'count' => $orders->count(),
            'value' => (int) $orders->diff($cancelled)->sum('total'),
            'cancelled' => $cancelled->count(),
            'cancel_rate' => $orders->isNotEmpty() ? $cancelled->count() / $orders->count() : 0.0,
            'by_status' => $byStatus,
        ];
    }

    /**
     * Steueranteil einer Erstattung (anteilig zur Bestellung).
     */
    public static function refundTax(OrderRefund $refund): int
    {
        $order = $refund->order;

        return $order !== null && $order->total > 0
            ? (int) round($refund->amount * $order->tax_total / $order->total)
            : 0;
    }

    /**
     * Veränderung in Prozent gegenüber einem Vergleichswert (null ohne Vergleichsbasis).
     */
    public static function change(int|float $current, int|float $previous): ?float
    {
        return $previous != 0 ? ($current - $previous) / abs($previous) : null;
    }
}
