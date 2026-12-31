<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use SchilinskiAlexander\MoonShineAnalytics\Queries\CustomersQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\PaymentsQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\TaxQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineInvoices\Models\Invoice;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderRefund;

function paidOrder(string $paidAt, int $total, int $tax, string $email = 'a@example.test', string $method = 'paypal'): Order
{
    return Order::factory()->create([
        'email' => $email,
        'status' => OrderStatus::Completed,
        'payment_status' => PaymentStatus::Paid,
        'payment_method' => $method,
        'total' => $total,
        'tax_total' => $tax,
        'paid_at' => Carbon::parse($paidAt),
        'created_at' => Carbon::parse($paidAt)->subDay(),
    ]);
}

beforeEach(function (): void {
    $this->period = Period::custom('2026-01-01', '2026-03-31');
});

it('rechnet Umsatz nach Zahlungsdatum abzüglich Erstattungen mit anteiliger Steuer', function (): void {
    $order = paidOrder('2026-01-15', 11900, 1900);
    paidOrder('2026-02-10', 5950, 950, 'b@example.test', 'bacs');
    paidOrder('2025-12-31 23:00', 99900, 15950); // außerhalb
    OrderRefund::query()->create(['order_id' => $order->id, 'amount' => 5950])->forceFill(['created_at' => Carbon::parse('2026-03-01')])->save();

    $totals = (new SalesQuery($this->period))->totals();

    expect($totals)->toMatchArray([
        'gross' => 11900 + 5950 - 5950,
        'tax' => 1900 + 950 - 950,
        'net' => 10000,
        'refunds' => 5950,
        'orders' => 2,
        'average' => 8925,
    ]);

    $monthly = new Period($this->period->from, $this->period->to, 'month');

    expect((new SalesQuery($monthly))->revenueSeries())
        ->toMatchArray(['2026-01' => 11900, '2026-02' => 5950, '2026-03' => -5950]);
});

it('zählt Stornos und offene, überfällige Zahlungen', function (): void {
    paidOrder('2026-01-15', 10000, 1597);
    Order::factory()->create(['status' => OrderStatus::Cancelled, 'total' => 3000, 'created_at' => Carbon::parse('2026-02-01')]);
    Order::factory()->create(['status' => OrderStatus::OnHold, 'payment_status' => PaymentStatus::Unpaid, 'total' => 4000, 'created_at' => Carbon::now()->subDays(20)]);
    Order::factory()->create(['status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Unpaid, 'total' => 2000, 'created_at' => Carbon::now()->subDay()]);

    $placed = (new SalesQuery($this->period))->placed();
    $payments = new PaymentsQuery(new SalesQuery($this->period));

    expect($placed['count'])->toBe(2)
        ->and($placed['cancelled'])->toBe(1)
        ->and($placed['value'])->toBe(10000)
        ->and($placed['cancel_rate'])->toBe(0.5)
        ->and($payments->open())->toHaveCount(2)
        ->and($payments->overdue())->toHaveCount(1)
        ->and($payments->byMethod()[0])->toMatchArray(['label' => 'PayPal', 'count' => 1, 'amount' => 10000]);
});

it('unterscheidet Neu- und Stammkunden über die erste bezahlte Bestellung', function (): void {
    paidOrder('2025-06-01', 1000, 160, 'stamm@example.test');
    paidOrder('2026-02-01', 2000, 319, 'stamm@example.test');
    paidOrder('2026-02-02', 3000, 479, 'neu@example.test');

    $customers = new CustomersQuery(new SalesQuery($this->period));

    expect($customers->summary())->toMatchArray(['customers' => 2, 'new' => 1, 'returning' => 1, 'guest_orders' => 2])
        ->and($customers->repeatRate())->toBe(0.5)
        ->and($customers->top()[0]['email'])->toBe('neu@example.test');
});

it('summiert Umsatzsteuer je Monat und Steuersatz einschließlich Stornorechnungen', function (): void {
    $base = ['currency' => 'EUR', 'billing' => [], 'items' => [], 'subtotal' => 0, 'discount_total' => 0];

    Invoice::query()->create([...$base, 'type' => 'invoice', 'number' => 'R-1', 'issued_at' => '2026-01-10', 'taxes' => [1900 => ['net' => 10000, 'tax' => 1900, 'gross' => 11900]], 'tax_total' => 1900, 'total' => 11900]);
    Invoice::query()->create([...$base, 'type' => 'invoice', 'number' => 'R-2', 'issued_at' => '2026-01-20', 'taxes' => [700 => ['net' => 1000, 'tax' => 70, 'gross' => 1070]], 'tax_total' => 70, 'total' => 1070]);
    Invoice::query()->create([...$base, 'type' => 'cancellation', 'number' => 'S-1', 'issued_at' => '2026-02-05', 'taxes' => [1900 => ['net' => -10000, 'tax' => -1900, 'gross' => -11900]], 'tax_total' => -1900, 'total' => -11900]);

    $result = (new TaxQuery($this->period))->byMonthAndRate();

    expect($result['months']['2026-01']['19 %'])->toBe(['net' => 10000, 'tax' => 1900, 'gross' => 11900])
        ->and($result['months']['2026-01']['7 %']['tax'])->toBe(70)
        ->and($result['months']['2026-02']['19 %']['tax'])->toBe(-1900)
        ->and($result['totals']['19 %'])->toBe(['net' => 0, 'tax' => 0, 'gross' => 0]);
});
