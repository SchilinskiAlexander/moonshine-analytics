@props([
    'label' => '',
    'columnSpanValue' => 12,
    'adaptiveColumnSpanValue' => 12,
    'value' => '',
    'hint' => null,
    'comparisons' => [],
])
<x-moonshine::layout.column :colSpan="$columnSpanValue" :adaptiveColSpan="$adaptiveColumnSpanValue">
    <x-moonshine::layout.box class="h-full">
        <div {{ $attributes->merge(['class' => 'analytics-kpi']) }}>
            <h5 class="analytics-kpi__label">{{ $label }}</h5>
            <div class="analytics-kpi__value">{{ $value }}</div>
            @if($hint)
                <div class="analytics-kpi__hint">{{ $hint }}</div>
            @endif
            @if($comparisons !== [])
                <ul class="analytics-kpi__changes">
                    @foreach($comparisons as $comparison)
                        @php
                            $change = $comparison['change'];
                            $good = $change !== null && ($comparison['inverse'] ? $change < 0 : $change > 0);
                            $bad = $change !== null && ($comparison['inverse'] ? $change > 0 : $change < 0);
                        @endphp
                        <li>
                            <span @class(['analytics-kpi__delta', 'is-good' => $good, 'is-bad' => $bad])>
                                @if($change === null)
                                    –
                                @else
                                    {{ $change > 0 ? '▲' : ($change < 0 ? '▼' : '') }}
                                    {{ \Illuminate\Support\Number::percentage(abs($change) * 100, precision: 0, maxPrecision: 1, locale: 'de') }}
                                @endif
                            </span>
                            <span class="analytics-kpi__vs">{{ $comparison['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-moonshine::layout.box>
</x-moonshine::layout.column>
