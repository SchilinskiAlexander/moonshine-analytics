<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Components;

use MoonShine\UI\Components\Metrics\Wrapped\Metric;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;

/**
 * Kennzahl mit Veränderung gegenüber Vergleichszeiträumen (z. B. Vorperiode, Vorjahr).
 */
final class KpiMetric extends Metric
{
    protected string $view = 'moonshine-analytics::components.kpi';

    private string $value = '';

    private ?string $hint = null;

    /** @var list<array{label: string, change: float|null, inverse: bool}> */
    private array $comparisons = [];

    public function value(string $value): self
    {
        $this->value = $value;

        return $this;
    }

    public function hint(?string $hint): self
    {
        $this->hint = $hint;

        return $this;
    }

    /**
     * Vergleich mit einem früheren Wert; $inverse = true, wenn ein Rückgang gut ist (z. B. Stornos).
     */
    public function compare(string $label, int|float $current, int|float $previous, bool $inverse = false): self
    {
        $this->comparisons[] = ['label' => $label, 'change' => SalesQuery::change($current, $previous), 'inverse' => $inverse];

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        return [
            'value' => $this->value,
            'hint' => $this->hint,
            'comparisons' => $this->comparisons,
        ];
    }
}
