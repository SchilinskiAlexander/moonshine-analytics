<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineAnalytics\Queries\PaymentsQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\TaxQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Csv;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\OrderRefund;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV-Exporte der Auswertungen (Zeitraum wie auf der Seite gewählt).
 */
final class ExportController
{
    public function __invoke(Request $request, string $type): StreamedResponse
    {
        $period = Period::fromRequest($request);
        $suffix = $period->from->format('Y-m-d').'_'.$period->to->format('Y-m-d');

        return match ($type) {
            'orders' => $this->orders($period, $suffix),
            'invoices' => $this->invoices($period, $suffix),
            'tax' => $this->tax($period, $suffix),
            default => abort(404),
        };
    }

    private function orders(Period $period, string $suffix): StreamedResponse
    {
        $sales = new SalesQuery($period);

        $rows = $sales->paidOrders()->sortBy('paid_at')->map(static fn (Order $order): array => [
            $order->number,
            $order->created_at->format('d.m.Y'),
            $order->paid_at?->format('d.m.Y'),
            trim(($order->billing['first_name'] ?? '').' '.($order->billing['last_name'] ?? '')),
            $order->billing['company'] ?? '',
            $order->email,
            $order->billing_country,
            PaymentsQuery::methodLabel($order),
            Csv::money($order->total - $order->tax_total),
            Csv::money($order->tax_total),
            Csv::money($order->total),
            $order->status->toString(),
        ]);

        $refunds = $sales->refunds()->map(static fn (OrderRefund $refund): array => [
            $refund->order?->number,
            $refund->order?->created_at->format('d.m.Y'),
            $refund->created_at?->format('d.m.Y'),
            'Erstattung'.($refund->reason ? ': '.$refund->reason : ''),
            '',
            $refund->order?->email,
            $refund->order?->billing_country,
            $refund->order !== null ? PaymentsQuery::methodLabel($refund->order) : '',
            Csv::money(-($refund->amount - SalesQuery::refundTax($refund))),
            Csv::money(-SalesQuery::refundTax($refund)),
            Csv::money(-$refund->amount),
            '',
        ]);

        return Csv::download(
            "zahlungseingaenge_{$suffix}.csv",
            ['Bestellung', 'Bestelldatum', 'Zahlungsdatum', 'Name', 'Firma', 'E-Mail', 'Land', 'Zahlart', 'Netto', 'Steuer', 'Brutto', 'Status'],
            $rows->concat($refunds)->values()->all(),
        );
    }

    private function invoices(Period $period, string $suffix): StreamedResponse
    {
        abort_unless(TaxQuery::available(), 404);

        $rows = (new TaxQuery($period))->invoices()->map(static function (Model $invoice): array {
            /** @var array<string, string|null> $billing */
            $billing = (array) $invoice->getAttribute('billing');
            /** @var \DateTimeInterface $issued */
            $issued = $invoice->getAttribute('issued_at');
            $total = (int) $invoice->getAttribute('total');
            $tax = (int) $invoice->getAttribute('tax_total');

            return [
                (string) $invoice->getAttribute('number'),
                $invoice->getAttribute('type') === 'cancellation' ? 'Storno' : 'Rechnung',
                $issued->format('d.m.Y'),
                trim(($billing['first_name'] ?? '').' '.($billing['last_name'] ?? '')),
                $billing['company'] ?? '',
                $billing['country'] ?? '',
                (string) $invoice->getAttribute('payment_method_title'),
                Csv::money($total - $tax),
                Csv::money($tax),
                Csv::money($total),
            ];
        });

        return Csv::download(
            "rechnungen_{$suffix}.csv",
            ['Nummer', 'Art', 'Datum', 'Name', 'Firma', 'Land', 'Zahlart', 'Netto', 'Steuer', 'Brutto'],
            $rows->all(),
        );
    }

    private function tax(Period $period, string $suffix): StreamedResponse
    {
        abort_unless(TaxQuery::available(), 404);

        $rows = [];
        foreach ((new TaxQuery($period))->byMonthAndRate()['months'] as $month => $rates) {
            foreach ($rates as $rate => $amounts) {
                $rows[] = [$month, $rate, Csv::money($amounts['net']), Csv::money($amounts['tax']), Csv::money($amounts['gross'])];
            }
        }

        return Csv::download("umsatzsteuer_{$suffix}.csv", ['Monat', 'Steuersatz', 'Netto', 'Steuer', 'Brutto'], $rows);
    }
}
