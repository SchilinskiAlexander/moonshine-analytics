<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV für Excel und Steuerberater: UTF-8 mit BOM, Semikolon, Beträge mit Dezimalkomma.
 */
final class Csv
{
    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, string|int|float|null>>  $rows
     */
    public static function download(string $fileName, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(static function () use ($header, $rows): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, array_map(static fn (string|int|float|null $value): string => (string) $value, $row), ';', '"', '');
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Cent-Betrag als Dezimalzahl mit Komma, ohne Tausenderpunkt und Währung.
     */
    public static function money(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
