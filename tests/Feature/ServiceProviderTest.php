<?php

declare(strict_types=1);

it('lädt die Paket-Konfiguration', function (): void {
    expect(config('moonshine-analytics'))->toBeArray();
});

it('lädt die deutschen Übersetzungen', function (): void {
    expect(__('moonshine-analytics::messages.title'))->toBe('Auswertungen');
});
