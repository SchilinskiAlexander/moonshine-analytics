<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Contracts;

use MoonShine\Contracts\UI\ComponentContract;

/**
 * Baustein für die Übersicht, den andere Plugins beisteuern (Tag „moonshine-analytics.dashboard“).
 */
interface DashboardWidget
{
    /**
     * Reihenfolge auf der Übersicht (kleiner = weiter oben).
     */
    public function position(): int;

    /**
     * @return list<ComponentContract>
     */
    public function components(): array;
}
