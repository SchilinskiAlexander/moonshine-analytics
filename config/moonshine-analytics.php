<?php

declare(strict_types=1);

return [
    // Erstes Jahr mit Bestellungen (Zeitraum „Alles“).
    'first_year' => (int) env('ANALYTICS_FIRST_YEAR', 2021),

    // Unbezahlte Bestellungen gelten nach so vielen Tagen als überfällig.
    'overdue_after_days' => (int) env('ANALYTICS_OVERDUE_AFTER_DAYS', 14),

    // Zwischenspeicher der Auswertungen in Minuten (0 = aus).
    'cache_minutes' => (int) env('ANALYTICS_CACHE_MINUTES', 10),
];
