<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages;

use Illuminate\Support\Facades\Cache;
use MoonShine\Apexcharts\Components\DonutChartMetric;
use MoonShine\Apexcharts\Components\LineChartMetric;
use MoonShine\Apexcharts\Support\SeriesItem;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Pages\Page;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\Heading;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineShop\Support\Price;

/**
 * Gemeinsame Basis der Auswertungsseiten: Zeitraum aus der Anfrage,
 * zwischengespeicherte Daten, Bausteine für Diagramme und Tabellen.
 */
abstract class AnalyticsPage extends Page
{
    protected string $defaultPeriod = 'year';

    /** @var list<string> */
    protected array $exports = [];

    abstract protected function titleKey(): string;

    /**
     * Berechnete Werte (nur skalare Daten, damit sie zwischengespeichert werden können).
     *
     * @return array<string, mixed>
     */
    abstract protected function data(Period $period): array;

    /**
     * @param  array<string, mixed>  $data
     * @return list<ComponentContract>
     */
    abstract protected function build(array $data, Period $period): array;

    public function getTitle(): string
    {
        return $this->title ?: (string) __('moonshine-analytics::messages.pages.'.$this->titleKey());
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return ['#' => $this->getTitle()];
    }

    /**
     * @return list<ComponentContract>
     */
    protected function components(): iterable
    {
        $period = Period::fromRequest(request(), $this->defaultPeriod);
        $data = $this->cached($period);

        $exports = [];
        foreach ($this->exports as $type) {
            $exports[$type] = (string) __('moonshine-analytics::messages.exports.'.$type);
        }

        return [
            FlexibleRender::make(view('moonshine-analytics::styles')),
            ...($this->withFilter() ? [Box::make([
                FlexibleRender::make(view('moonshine-analytics::filter', [
                    'period' => $period,
                    'url' => $this->getUrl(),
                    'exports' => $exports,
                ])),
            ])] : []),
            ...$this->build($data, $period),
        ];
    }

    protected function withFilter(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function cached(Period $period): array
    {
        $minutes = (int) config('moonshine-analytics.cache_minutes', 10);

        if ($minutes <= 0) {
            return $this->data($period);
        }

        $key = 'moonshine-analytics:'.static::class.':'.$period->from->format('YmdHi').'-'.$period->to->format('YmdHi').'-'.$period->grouping;

        /** @var array<string, mixed> */
        return Cache::remember($key, now()->addMinutes($minutes), fn (): array => $this->data($period));
    }

    // Bausteine ----------------------------------------------------------------

    protected static function money(int $cents): string
    {
        return Price::format($cents);
    }

    protected static function percent(float $share): string
    {
        return number_format($share * 100, 1, ',', '.').' %';
    }

    /**
     * Abschnitt mit Überschrift über die volle Breite.
     *
     * @param  list<ComponentContract>  $components
     */
    protected static function section(string $title, array $components, int $span = 12, int $adaptive = 12): Column
    {
        return Column::make([
            Box::make($title, $components),
        ])->columnSpan($span, $adaptive);
    }

    /**
     * Verlauf als Linien-/Flächendiagramm; Vergleichsreihe wird positionsgleich auf die Beschriftungen gelegt.
     *
     * @param  array<string, string>  $buckets  Schlüssel => Beschriftung
     * @param  array<string, int|float>  $current
     * @param  array<string, int|float>|null  $comparison
     */
    protected static function trend(string $label, array $buckets, array $current, ?array $comparison = null, string $comparisonLabel = '', bool $cents = true, int $span = 12): LineChartMetric
    {
        $toValue = static fn (int|float $value): int|float => $cents ? (int) round($value / 100) : $value;

        $currentSeries = [];
        foreach ($buckets as $key => $bucketLabel) {
            $currentSeries[$bucketLabel] = $toValue($current[$key] ?? 0);
        }

        $series = [SeriesItem::make($label, $currentSeries)->area()->color('#7c3aed')];

        if ($comparison !== null) {
            $values = array_values($comparison);
            $comparisonSeries = [];
            $i = 0;
            foreach ($buckets as $bucketLabel) {
                $comparisonSeries[$bucketLabel] = $toValue($values[$i++] ?? 0);
            }
            $series[] = SeriesItem::make($comparisonLabel, $comparisonSeries)->line()->color('#94a3b8');
        }

        return LineChartMetric::make($label.($cents ? ' (€)' : ''))
            ->series($series)
            ->withoutSortKeys()
            ->columnSpan($span);
    }

    /**
     * @param  array<string, int|float>  $values  Beschriftung => Wert
     */
    protected static function donut(string $label, array $values, bool $cents = true, int $span = 6): DonutChartMetric
    {
        $chart = [];
        foreach ($values as $name => $value) {
            $chart[(string) $name] = $cents ? round($value / 100, 2) : $value;
        }

        return DonutChartMetric::make($label.($cents ? ' (€)' : ''))
            ->values($chart)
            ->columnSpan($span, 12);
    }

    /**
     * Einfache Tabelle aus Zeilen-Arrays; Spalten: Schlüssel => Beschriftung.
     * Spalten, deren Schlüssel auf "_html" endet, werden unverändert ausgegeben.
     *
     * @param  array<string, string>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    protected static function table(array $columns, array $rows): TableBuilder
    {
        $fields = [];
        foreach ($columns as $key => $label) {
            $field = Text::make($label, $key);
            $fields[] = str_ends_with($key, '_html') ? $field->unescape() : $field;
        }

        return TableBuilder::make($fields, $rows)
            ->simple()
            ->preview();
    }

    protected static function link(string $url, string $label): string
    {
        return '<a class="text-primary underline" href="'.e($url).'">'.e($label).'</a>';
    }

    /**
     * Zeile mit Kennzahlen.
     *
     * @param  list<ComponentContract>  $metrics
     */
    protected static function row(array $metrics): Grid
    {
        return Grid::make($metrics);
    }

    protected static function heading(string $text): Heading
    {
        return Heading::make($text)->h(2);
    }
}
