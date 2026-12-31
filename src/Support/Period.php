<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineAnalytics\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Auswertungszeitraum mit Gruppierung (Tag, Woche, Monat, Jahr) und Vergleichszeiträumen.
 */
final readonly class Period
{
    public const array PRESETS = ['today', '7d', '30d', 'month', 'last_month', 'quarter', 'year', 'last_year', 'all', 'custom'];

    public const array GROUPINGS = ['day', 'week', 'month', 'year'];

    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public string $grouping,
        public string $preset = 'custom',
    ) {}

    public static function fromRequest(Request $request, string $default = 'year'): self
    {
        $preset = (string) $request->query('period', $default);
        $preset = in_array($preset, self::PRESETS, true) ? $preset : $default;

        $period = $preset === 'custom'
            ? self::custom((string) $request->query('from'), (string) $request->query('to'))
            : self::preset($preset);

        $grouping = (string) $request->query('group', '');

        return in_array($grouping, self::GROUPINGS, true)
            ? new self($period->from, $period->to, $grouping, $period->preset)
            : $period;
    }

    public static function preset(string $preset, ?CarbonImmutable $now = null): self
    {
        $now = ($now ?? CarbonImmutable::now())->setTimezone((string) config('app.timezone'));
        $today = $now->startOfDay();

        [$from, $to] = match ($preset) {
            'today' => [$today, $now->endOfDay()],
            '7d' => [$today->subDays(6), $now->endOfDay()],
            '30d' => [$today->subDays(29), $now->endOfDay()],
            'month' => [$now->startOfMonth(), $now->endOfDay()],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'quarter' => [$now->startOfQuarter(), $now->endOfDay()],
            'last_year' => [$now->subYear()->startOfYear(), $now->subYear()->endOfYear()],
            'all' => [CarbonImmutable::create((int) config('moonshine-analytics.first_year', 2021), 1, 1, 0, 0, 0, (string) config('app.timezone')), $now->endOfDay()],
            default => [$now->startOfYear(), $now->endOfDay()],
        };

        return new self($from, $to, self::autoGrouping($from, $to), $preset);
    }

    public static function custom(string $from, string $to): self
    {
        $tz = (string) config('app.timezone');

        try {
            $start = CarbonImmutable::parse($from, $tz)->startOfDay();
            $end = CarbonImmutable::parse($to, $tz)->endOfDay();
        } catch (\Throwable) {
            return self::preset('year');
        }

        if ($end->lessThan($start)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        return new self($start, $end, self::autoGrouping($start, $end), 'custom');
    }

    public static function autoGrouping(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $days = (int) $from->diffInDays($to) + 1;

        return match (true) {
            $days <= 31 => 'day',
            $days <= 120 => 'week',
            $days <= 1100 => 'month',
            default => 'year',
        };
    }

    /**
     * Vorperiode: bei Monat/Quartal/Jahr derselbe Abschnitt im vorigen Monat/Quartal/Jahr,
     * sonst ein gleich langer Zeitraum unmittelbar davor.
     */
    public function previous(): self
    {
        $months = match ($this->preset) {
            'month', 'last_month' => 1,
            'quarter' => 3,
            'year', 'last_year' => 12,
            default => 0,
        };

        if ($months > 0) {
            $from = $this->from->subMonthsNoOverflow($months);
            $to = $this->preset === 'last_month'
                ? $from->endOfMonth()
                : $this->to->subMonthsNoOverflow($months);

            return new self($from, $to, $this->grouping, 'custom');
        }

        $seconds = (int) $this->from->diffInSeconds($this->to) + 1;
        $to = $this->from->subSecond();

        return new self($to->subSeconds($seconds - 1), $to, $this->grouping, 'custom');
    }

    /**
     * Derselbe Zeitraum ein Jahr früher.
     */
    public function previousYear(): self
    {
        return new self($this->from->subYearNoOverflow(), $this->to->subYearNoOverflow(), $this->grouping, 'custom');
    }

    public function contains(\DateTimeInterface $date): bool
    {
        $date = CarbonImmutable::instance($date);

        return $date->betweenIncluded($this->from, $this->to);
    }

    public function label(): string
    {
        return $this->from->isSameDay($this->to)
            ? $this->from->format('d.m.Y')
            : $this->from->format('d.m.Y').' – '.$this->to->format('d.m.Y');
    }

    /**
     * Schlüssel des Abschnitts, in den ein Datum fällt.
     */
    public function bucketKey(\DateTimeInterface $date): string
    {
        $date = CarbonImmutable::instance($date)->setTimezone((string) config('app.timezone'));

        return match ($this->grouping) {
            'day' => $date->format('Y-m-d'),
            'week' => $date->startOfWeek()->format('Y-m-d'),
            'year' => $date->format('Y'),
            default => $date->format('Y-m'),
        };
    }

    /**
     * Alle Abschnitte des Zeitraums: Schlüssel => Beschriftung.
     *
     * @return array<string, string>
     */
    public function buckets(): array
    {
        $buckets = [];
        $cursor = match ($this->grouping) {
            'day' => $this->from->startOfDay(),
            'week' => $this->from->startOfWeek(),
            'year' => $this->from->startOfYear(),
            default => $this->from->startOfMonth(),
        };

        for ($guard = 0; $cursor->lessThanOrEqualTo($this->to) && $guard < 2000; $guard++) {
            $buckets[$this->bucketKey($cursor)] = match ($this->grouping) {
                'day' => $cursor->format('d.m.'),
                'week' => 'KW '.$cursor->isoWeek(),
                // Kein reiner Zahlentext, sonst wird die Beschriftung zum Array-Index.
                'year' => (string) __('moonshine-analytics::messages.year_label', ['year' => $cursor->format('Y')]),
                default => $cursor->locale('de')->translatedFormat('M y'),
            };

            $cursor = match ($this->grouping) {
                'day' => $cursor->addDay(),
                'week' => $cursor->addWeek(),
                'year' => $cursor->addYear(),
                default => $cursor->addMonthNoOverflow(),
            };
        }

        return $buckets;
    }

    /**
     * Parameter für Links, die den Zeitraum beibehalten.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return $this->preset === 'custom'
            ? ['period' => 'custom', 'from' => $this->from->format('Y-m-d'), 'to' => $this->to->format('Y-m-d'), 'group' => $this->grouping]
            : ['period' => $this->preset, 'group' => $this->grouping];
    }
}
