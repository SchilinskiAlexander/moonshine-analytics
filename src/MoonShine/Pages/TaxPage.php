<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages;

use Carbon\CarbonImmutable;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Components\Alert;
use MoonShine\UI\Components\Layout\Grid;
use SchilinskiAlexander\MoonShineAnalytics\MoonShine\Components\KpiMetric;
use SchilinskiAlexander\MoonShineAnalytics\Queries\TaxQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;

/**
 * Umsatzsteuer je Monat und Steuersatz aus den Rechnungen; CSV-Exporte für den Steuerberater.
 */
#[Group('moonshine-analytics::messages.title', 'chart-bar', translatable: true)]
#[Order(6)]
#[Icon('receipt-percent')]
final class TaxPage extends AnalyticsPage
{
    /** @var list<string> */
    protected array $exports = ['tax', 'invoices', 'orders'];

    protected function titleKey(): string
    {
        return 'tax';
    }

    protected function data(Period $period): array
    {
        $tax = new TaxQuery($period);
        $invoices = $tax->invoices();

        return [
            'available' => TaxQuery::available(),
            'table' => $tax->byMonthAndRate(),
            'invoices' => $invoices->where('type', 'invoice')->count(),
            'cancellations' => $invoices->where('type', 'cancellation')->count(),
        ];
    }

    protected function build(array $data, Period $period): array
    {
        $m = static fn (string $key): string => (string) __('moonshine-analytics::messages.'.$key);

        if (! $data['available']) {
            return [Alert::make(type: 'warning')->content($m('invoices_missing'))];
        }

        /** @var array{months: array<string, array<string, array{net: int, tax: int, gross: int}>>, totals: array<string, array{net: int, tax: int, gross: int}>} $table */
        $table = $data['table'];

        $sum = ['net' => 0, 'tax' => 0, 'gross' => 0];
        foreach ($table['totals'] as $amounts) {
            foreach ($sum as $part => $value) {
                $sum[$part] = $value + $amounts[$part];
            }
        }

        $rateRows = [];
        foreach ($table['totals'] as $rate => $amounts) {
            $rateRows[] = ['rate' => $rate, 'net' => self::money($amounts['net']), 'tax' => self::money($amounts['tax']), 'gross' => self::money($amounts['gross'])];
        }

        $monthRows = [];
        foreach ($table['months'] as $month => $rates) {
            $label = CarbonImmutable::createFromFormat('Y-m', $month)?->locale('de')->translatedFormat('F Y') ?? $month;

            foreach ($rates as $rate => $amounts) {
                $monthRows[] = ['month' => $label, 'rate' => $rate, 'net' => self::money($amounts['net']), 'tax' => self::money($amounts['tax']), 'gross' => self::money($amounts['gross'])];
            }
        }

        $columns = ['rate' => $m('col.rate'), 'net' => $m('col.net'), 'tax' => $m('col.tax'), 'gross' => $m('col.gross')];

        return [
            Grid::make([
                KpiMetric::make($m('col.net'))->value(self::money($sum['net']))->columnSpan(3, 6),
                KpiMetric::make($m('col.tax'))->value(self::money($sum['tax']))->columnSpan(3, 6),
                KpiMetric::make($m('col.gross'))->value(self::money($sum['gross']))->columnSpan(3, 6),
                KpiMetric::make($m('invoices_count'))
                    ->value(number_format((int) $data['invoices'], 0, ',', '.'))
                    ->hint(__('moonshine-analytics::messages.cancellations_count', ['count' => $data['cancellations']]))
                    ->columnSpan(3, 6),
            ]),
            Grid::make([
                self::section($m('tax_by_rate'), [self::table($columns, $rateRows)]),
                self::section($m('tax_by_month'), [self::table(['month' => $m('col.month'), ...$columns], $monthRows)]),
            ]),
            Alert::make(type: 'info')->content($m('tax_note')),
        ];
    }
}
