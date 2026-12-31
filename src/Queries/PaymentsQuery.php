<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Queries;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Zahlungen: Verteilung nach Zahlart, offene Überweisungen, fehlgeschlagene Zahlungen.
 */
final readonly class PaymentsQuery
{
    public function __construct(private SalesQuery $sales) {}

    /**
     * Bezahlte Bestellungen je Zahlart (absteigend nach Betrag).
     *
     * @return list<array{label: string, count: int, amount: int}>
     */
    public function byMethod(): array
    {
        return $this->sales->paidOrders()
            ->groupBy(static fn (Order $order): string => self::methodLabel($order))
            ->map(static fn (Collection $orders, string $label): array => [
                'label' => $label,
                'count' => $orders->count(),
                'amount' => (int) $orders->sum('total'),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /**
     * Noch nicht bezahlte, nicht stornierte Bestellungen (unabhängig vom Zeitraum), älteste zuerst.
     *
     * @return Collection<int, Order>
     */
    public function open(): Collection
    {
        return Order::query()
            ->where('payment_status', PaymentStatus::Unpaid)
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::OnHold])
            ->oldest()
            ->get();
    }

    /**
     * Offene Bestellungen, die älter als die Frist sind.
     *
     * @return Collection<int, Order>
     */
    public function overdue(): Collection
    {
        $days = (int) config('moonshine-analytics.overdue_after_days', 14);

        return $this->open()->filter(static fn (Order $order): bool => $order->created_at->lt(Carbon::now()->subDays($days)))->values();
    }

    public function failedCount(): int
    {
        return $this->sales->placedOrders()
            ->filter(static fn (Order $order): bool => $order->payment_status === PaymentStatus::Failed || $order->status === OrderStatus::Failed)
            ->count();
    }

    public static function methodLabel(Order $order): string
    {
        return match ($order->payment_method) {
            'bacs' => 'Überweisung',
            'paypal' => 'PayPal',
            'stripe' => 'Stripe (Karte, Klarna …)',
            null, '' => 'Ohne Angabe',
            default => (string) ($order->payment_method_title ?: $order->payment_method),
        };
    }
}
