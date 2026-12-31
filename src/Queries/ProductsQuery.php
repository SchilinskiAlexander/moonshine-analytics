<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Queries;

use Illuminate\Support\Collection;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\OrderCoupon;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Produkte und Kategorien: Bestseller, Umsatz je Hauptkategorie und
 * Unterkategorie, Produktarten, Gutscheine.
 */
final class ProductsQuery
{
    /** @var Collection<int, OrderItem>|null */
    private ?Collection $items = null;

    /** @var array<int, array{root: string, child: string|null}>|null */
    private ?array $placement = null;

    public function __construct(private readonly SalesQuery $sales) {}

    /**
     * Positionen der im Zeitraum bezahlten Bestellungen.
     *
     * @return Collection<int, OrderItem>
     */
    public function items(): Collection
    {
        return $this->items ??= OrderItem::query()
            ->whereIn('order_id', $this->sales->paidOrders()->modelKeys())
            ->get();
    }

    /**
     * @return list<array{product_id: int|null, name: string, category: string|null, quantity: int, revenue: int}>
     */
    public function bestsellers(int $limit = 15): array
    {
        $placement = $this->placement();

        return $this->items()
            ->groupBy(static fn (OrderItem $item): string => $item->product_id !== null ? 'p'.$item->product_id : 'n'.$item->name)
            ->map(static fn (Collection $items): array => [
                'product_id' => $items->first()?->product_id,
                'name' => (string) $items->last()?->name,
                'category' => $placement[(int) $items->first()?->product_id]['root'] ?? null,
                'quantity' => (int) $items->sum('quantity'),
                'revenue' => (int) $items->sum('total'),
            ])
            ->sortByDesc('revenue')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Umsatz je Hauptkategorie und je Unterkategorie (Name).
     *
     * @return array{roots: array<string, int>, children: array<string, int>}
     */
    public function byCategory(): array
    {
        $placement = $this->placement();
        $roots = [];
        $children = [];

        foreach ($this->items() as $item) {
            $place = $placement[(int) $item->product_id] ?? ['root' => 'Ohne Kategorie', 'child' => null];
            $roots[$place['root']] = ($roots[$place['root']] ?? 0) + $item->total;

            if ($place['child'] !== null) {
                $children[$place['child']] = ($children[$place['child']] ?? 0) + $item->total;
            }
        }

        arsort($roots);
        arsort($children);

        return ['roots' => $roots, 'children' => $children];
    }

    /**
     * Umsatz nach Art: Sets (inkl. Set-Teile), Designs in Unterkategorien, Zubehör (Hauptkategorie ohne Unterkategorien).
     *
     * @return array<string, int>
     */
    public function byKind(): array
    {
        $placement = $this->placement();
        $bundles = Product::withTrashed()->where('type', 'bundle')->pluck('id')->flip();
        $kinds = ['Sets' => 0, 'Designs' => 0, 'Zubehör' => 0];

        foreach ($this->items() as $item) {
            $kind = match (true) {
                $item->parent_item_id !== null || isset($bundles[(int) $item->product_id]) => 'Sets',
                ($placement[(int) $item->product_id]['child'] ?? null) !== null => 'Designs',
                default => 'Zubehör',
            };
            $kinds[$kind] += $item->total;
        }

        return array_filter($kinds);
    }

    /**
     * Saisonverlauf: Umsatz der umsatzstärksten Unterkategorien (Anlässe) je Abschnitt des Zeitraums.
     *
     * @return array<string, array<string, int>> Unterkategorie => Abschnitt => Umsatz
     */
    public function occasionSeries(int $top = 5): array
    {
        $names = array_slice(array_keys($this->byCategory()['children']), 0, $top);
        $placement = $this->placement();
        $paidAt = $this->sales->paidOrders()->mapWithKeys(fn ($order): array => [$order->id => $this->sales->period->bucketKey($order->paid_at)]);
        $empty = array_fill_keys(array_keys($this->sales->period->buckets()), 0);
        $series = array_fill_keys($names, $empty);

        foreach ($this->items() as $item) {
            $child = $placement[(int) $item->product_id]['child'] ?? null;

            if ($child !== null && isset($series[$child])) {
                $bucket = (string) $paidAt->get($item->order_id);
                $series[$child][$bucket] = ($series[$child][$bucket] ?? 0) + $item->total;
            }
        }

        return $series;
    }

    /**
     * @return list<array{code: string, uses: int, discount: int}>
     */
    public function coupons(): array
    {
        return OrderCoupon::query()
            ->whereIn('order_id', $this->sales->paidOrders()->modelKeys())
            ->get()
            ->groupBy('code')
            ->map(static fn (Collection $coupons, string $code): array => [
                'code' => mb_strtoupper($code),
                'uses' => $coupons->count(),
                'discount' => (int) $coupons->sum('discount'),
            ])
            ->sortByDesc('uses')
            ->values()
            ->all();
    }

    /**
     * Haupt- und Unterkategorie je Produkt (Hauptkategorie der Zuordnung bevorzugt).
     *
     * @return array<int, array{root: string, child: string|null}>
     */
    private function placement(): array
    {
        if ($this->placement !== null) {
            return $this->placement;
        }

        $ids = $this->items()->pluck('product_id')->filter()->unique();
        $products = Product::withTrashed()->whereKey($ids)->with('categories.parent')->get();
        $placement = [];

        foreach ($products as $product) {
            /** @var Category|null $category */
            $category = $product->categories->first(static fn (Category $c): bool => (bool) $c->getRelationValue('pivot')?->getAttribute('is_primary'))
                ?? $product->categories->first(static fn (Category $c): bool => $c->parent_id !== null)
                ?? $product->categories->first();

            $placement[$product->id] = $category === null
                ? ['root' => 'Ohne Kategorie', 'child' => null]
                : ($category->parent !== null
                    ? ['root' => $category->parent->name, 'child' => $category->name]
                    : ['root' => $category->name, 'child' => null]);
        }

        return $this->placement = $placement;
    }
}
