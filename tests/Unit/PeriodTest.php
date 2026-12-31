<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use SchilinskiAlexander\MoonShineAnalytics\Support\Period;

it('vergleicht Monat bis heute mit demselben Abschnitt des Vormonats und Vorjahres', function (): void {
    $period = Period::preset('month', CarbonImmutable::parse('2026-11-18 15:00', 'Europe/Berlin'));

    expect($period->from->format('Y-m-d'))->toBe('2026-11-01')
        ->and($period->to->format('Y-m-d'))->toBe('2026-11-18')
        ->and($period->grouping)->toBe('day')
        ->and($period->previous()->from->format('Y-m-d'))->toBe('2026-10-01')
        ->and($period->previous()->to->format('Y-m-d'))->toBe('2026-10-18')
        ->and($period->previousYear()->from->format('Y-m-d'))->toBe('2025-11-01');
});

it('liefert für den letzten Monat den ganzen Vormonat als Vergleich', function (): void {
    $previous = Period::preset('last_month', CarbonImmutable::parse('2026-03-31 10:00'))->previous();

    expect($previous->from->format('Y-m-d'))->toBe('2026-01-01')
        ->and($previous->to->format('Y-m-d'))->toBe('2026-01-31');
});

it('vergleicht eigene Zeiträume mit dem gleich langen Zeitraum davor', function (): void {
    $period = Period::custom('2026-03-10', '2026-03-19');

    expect($period->previous()->from->format('Y-m-d'))->toBe('2026-02-28')
        ->and($period->previous()->to->format('Y-m-d'))->toBe('2026-03-09');
});

it('vertauscht Von und Bis und wählt die Gruppierung passend zur Länge', function (): void {
    expect(Period::custom('2026-12-31', '2026-01-01')->from->format('Y-m-d'))->toBe('2026-01-01')
        ->and(Period::custom('2026-01-01', '2026-01-20')->grouping)->toBe('day')
        ->and(Period::custom('2026-01-01', '2026-03-31')->grouping)->toBe('week')
        ->and(Period::custom('2026-01-01', '2026-12-31')->grouping)->toBe('month')
        ->and(Period::custom('2021-01-01', '2026-12-31')->grouping)->toBe('year')
        ->and(Period::custom('kein Datum', '')->preset)->toBe('year');
});

it('erzeugt lückenlose Abschnitte mit Beschriftung', function (): void {
    $buckets = Period::custom('2026-01-01', '2026-12-31')->buckets();

    expect($buckets)->toHaveCount(12)
        ->and(array_key_first($buckets))->toBe('2026-01')
        ->and($buckets['2026-03'])->toStartWith('Mär')->toEndWith('26');
});
