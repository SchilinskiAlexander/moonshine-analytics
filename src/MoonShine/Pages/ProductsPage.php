<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages;

use MoonShine\Apexcharts\Components\LineChartMetric;
use MoonShine\Apexcharts\Support\SeriesItem;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\UI\Components\Layout\Grid;
use SchilinskiAlexander\MoonShineAnalytics\Queries\ProductsQuery;
use SchilinskiAlexander\MoonShineAnalytics\Queries\SalesQuery;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;

/**
 * Produkte und Kategorien: Bestseller, Haupt- und Unterkategorien mit Saisonverlauf, Produktarten, Gutscheine.
 */
#[Group('moonshine-analytics::messages.title', 'chart-bar', translatable: true)]
#[Order(4)]
#[Icon('cube')]
final class ProductsPage extends AnalyticsPage
{
    protected function titleKey(): string
    {
        return 'products';
    }

    protected function data(Period $period): array
    {
        $products = new ProductsQuery(new SalesQuery($period));
        $resource = app(ProductResource::class);
        $categories = $products->byCategory();

        return [
            'buckets' => $period->buckets(),
            'bestsellers' => array_map(static fn (array $row): array => [
                'name_html' => $row['product_id'] !== null
                    ? self::link($resource->getFormPageUrl($row['product_id']), $row['name'])
                    : e($row['name']),
                'category' => $row['category'] ?? '–',
                'quantity' => number_format($row['quantity'], 0, ',', '.'),
                'revenue' => self::money($row['revenue']),
            ], $products->bestsellers(20)),
            'roots' => $categories['roots'],
            'children' => $categories['children'],
            'kinds' => $products->byKind(),
            'occasions' => $products->occasionSeries(6),
            'coupons' => array_map(static fn (array $row): array => [
                'code' => $row['code'],
                'uses' => number_format($row['uses'], 0, ',', '.'),
                'discount' => self::money($row['discount']),
            ], $products->coupons()),
        ];
    }

    protected function build(array $data, Period $period): array
    {
        $m = static fn (string $key): string => (string) __('moonshine-analytics::messages.'.$key);

        /** @var array<string, int> $roots */
        $roots = $data['roots'];
        /** @var array<string, int> $children */
        $children = $data['children'];
        /** @var array<string, string> $buckets */
        $buckets = $data['buckets'];
        /** @var array<string, array<string, int>> $occasions */
        $occasions = $data['occasions'];

        $rootTotal = max(1, array_sum($roots));
        $childRows = [];
        foreach ($children as $name => $revenue) {
            $childRows[] = ['name' => $name, 'revenue' => self::money($revenue), 'share' => self::percent($revenue / $rootTotal)];
        }

        $palette = ['#7c3aed', '#0ea5e9', '#f59e0b', '#10b981', '#ef4444', '#64748b'];
        $series = [];
        $i = 0;
        foreach ($occasions as $name => $values) {
            $points = [];
            foreach ($buckets as $key => $label) {
                $points[$label] = (int) round(($values[$key] ?? 0) / 100);
            }
            $series[] = SeriesItem::make($name, $points)->line()->color($palette[$i++ % count($palette)]);
        }

        return [
            Grid::make([
                self::donut($m('revenue_by_root'), $roots),
                self::donut($m('revenue_by_kind'), (array) $data['kinds']),
            ]),
            Grid::make([
                LineChartMetric::make($m('season').' (€)')
                    ->series($series)
                    ->withoutSortKeys(),
            ]),
            Grid::make([
                self::section($m('bestsellers'), [
                    self::table([
                        'name_html' => $m('col.product'),
                        'category' => $m('col.category'),
                        'quantity' => $m('col.quantity'),
                        'revenue' => $m('col.revenue'),
                    ], (array) $data['bestsellers']),
                ], 7),
                self::section($m('revenue_by_occasion'), [
                    self::table([
                        'name' => $m('col.occasion'),
                        'revenue' => $m('col.revenue'),
                        'share' => $m('col.share'),
                    ], $childRows),
                ], 5),
            ]),
            Grid::make([
                self::section($m('coupons'), [
                    self::table([
                        'code' => $m('col.coupon'),
                        'uses' => $m('col.uses'),
                        'discount' => $m('col.discount'),
                    ], (array) $data['coupons']),
                ]),
            ]),
        ];
    }
}
