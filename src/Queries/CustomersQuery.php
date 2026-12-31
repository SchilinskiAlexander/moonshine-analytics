<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Queries;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Kunden: Neu- und Stammkunden, Wiederkaufrate, Top-Kunden, Gast- und Kontobestellungen, Länder.
 * Ein Kunde ist ein Kundenkonto, bei Gastbestellungen die E-Mail-Adresse.
 */
final class CustomersQuery
{
    /** @var array<string, string>|null erste bezahlte Bestellung je Kunde */
    private ?array $firstPaid = null;

    public function __construct(private readonly SalesQuery $sales) {}

    public static function key(Order $order): string
    {
        return $order->user_id !== null ? 'u'.$order->user_id : 'e'.mb_strtolower($order->email);
    }

    /**
     * @return array{customers: int, new: int, returning: int, guest_orders: int, account_orders: int}
     */
    public function summary(): array
    {
        $paid = $this->sales->paidOrders();
        $first = $this->firstPaid();
        $customers = $paid->groupBy(static fn (Order $order): string => self::key($order));
        $new = $customers->filter(fn (Collection $orders, string $key): bool => isset($first[$key]) && $this->sales->period->contains(new \DateTimeImmutable($first[$key])))->count();

        return [
            'customers' => $customers->count(),
            'new' => $new,
            'returning' => $customers->count() - $new,
            'guest_orders' => $paid->whereNull('user_id')->count(),
            'account_orders' => $paid->whereNotNull('user_id')->count(),
        ];
    }

    /**
     * Anteil der Kunden mit mindestens zwei bezahlten Bestellungen (gesamter Bestand).
     */
    public function repeatRate(): float
    {
        $counts = Order::query()->whereNotNull('paid_at')
            ->get(['user_id', 'email'])
            ->countBy(static fn (Order $order): string => self::key($order));

        return $counts->isNotEmpty() ? $counts->filter(static fn (int $count): bool => $count >= 2)->count() / $counts->count() : 0.0;
    }

    /**
     * @return list<array{key: string, user_id: int|null, name: string, email: string, orders: int, revenue: int}>
     */
    public function top(int $limit = 15): array
    {
        return $this->sales->paidOrders()
            ->groupBy(static fn (Order $order): string => self::key($order))
            ->map(static function (Collection $orders, string $key): array {
                /** @var Order $last */
                $last = $orders->sortByDesc('paid_at')->first();
                $name = trim(($last->billing['first_name'] ?? '').' '.($last->billing['last_name'] ?? ''));

                return [
                    'key' => $key,
                    'user_id' => $last->user_id,
                    'name' => $name !== '' ? $name : $last->email,
                    'email' => $last->email,
                    'orders' => $orders->count(),
                    'revenue' => (int) $orders->sum('total'),
                ];
            })
            ->sortByDesc('revenue')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Umsatz je Land (Rechnungsland).
     *
     * @return array<string, int>
     */
    public function countries(): array
    {
        $countries = $this->sales->paidOrders()
            ->groupBy(static fn (Order $order): string => (string) ($order->billing_country ?: '–'))
            ->map(static fn (Collection $orders): int => (int) $orders->sum('total'))
            ->sortDesc()
            ->all();

        $named = [];
        foreach ($countries as $code => $amount) {
            $label = $code === '–' ? 'Ohne Angabe' : (\Locale::getDisplayRegion('-'.$code, 'de') ?: $code);
            $named[$label] = $amount;
        }

        return $named;
    }

    /**
     * @return array<string, string>
     */
    private function firstPaid(): array
    {
        if ($this->firstPaid !== null) {
            return $this->firstPaid;
        }

        $first = [];

        foreach (Order::query()->whereNotNull('paid_at')->orderBy('paid_at')->toBase()->get(['user_id', 'email', 'paid_at']) as $row) {
            $key = $row->user_id !== null ? 'u'.$row->user_id : 'e'.mb_strtolower((string) $row->email);
            $first[$key] ??= (string) $row->paid_at;
        }

        return $this->firstPaid = $first;
    }

    /**
     * Für Tests und Exporte: Datenbankverbindung der Bestellungen.
     */
    public static function connection(): string
    {
        return (string) DB::connection((new Order)->getConnectionName())->getName();
    }
}
