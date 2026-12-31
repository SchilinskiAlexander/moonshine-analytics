<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Queries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;

/**
 * Umsatzsteuer aus den Rechnungen (Plugin moonshine-invoices): je Monat und Steuersatz.
 * Stornorechnungen haben negative Beträge und mindern den Monat, in dem sie ausgestellt wurden.
 */
final class TaxQuery
{
    public const string INVOICE_MODEL = 'SchilinskiAlexander\\MoonShineInvoices\\Models\\Invoice';

    /** @var Collection<int, Model>|null */
    private ?Collection $invoices = null;

    public function __construct(private readonly Period $period) {}

    public static function available(): bool
    {
        return class_exists(self::INVOICE_MODEL);
    }

    /**
     * Rechnungen und Stornos des Zeitraums nach Ausstellungsdatum.
     *
     * @return Collection<int, Model>
     */
    public function invoices(): Collection
    {
        if (! self::available()) {
            return new Collection;
        }

        /** @var class-string<Model> $model */
        $model = self::INVOICE_MODEL;

        return $this->invoices ??= $model::query()
            ->whereBetween('issued_at', [$this->period->from, $this->period->to])
            ->orderBy('issued_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Monat => Steuersatz (in Prozent) => Netto, Steuer, Brutto; dazu die Summe je Steuersatz.
     *
     * @return array{months: array<string, array<string, array{net: int, tax: int, gross: int}>>, totals: array<string, array{net: int, tax: int, gross: int}>}
     */
    public function byMonthAndRate(): array
    {
        $months = [];
        $totals = [];

        foreach ($this->invoices() as $invoice) {
            /** @var \DateTimeInterface $issued */
            $issued = $invoice->getAttribute('issued_at');
            $month = $issued->format('Y-m');

            /** @var array<int|string, array{net: int, tax: int, gross: int}> $taxes */
            $taxes = (array) $invoice->getAttribute('taxes');

            foreach ($taxes as $rate => $amounts) {
                $label = self::rateLabel((int) $rate);

                foreach (['net', 'tax', 'gross'] as $part) {
                    $months[$month][$label][$part] = ($months[$month][$label][$part] ?? 0) + (int) $amounts[$part];
                    $totals[$label][$part] = ($totals[$label][$part] ?? 0) + (int) $amounts[$part];
                }
            }
        }

        ksort($months);
        krsort($totals);

        return ['months' => $months, 'totals' => $totals];
    }

    /**
     * Steuersatz in Basispunkten (1900 = 19 %) als Beschriftung.
     */
    public static function rateLabel(int $basisPoints): string
    {
        return rtrim(rtrim(number_format($basisPoints / 100, 2, ',', ''), '0'), ',').' %';
    }
}
