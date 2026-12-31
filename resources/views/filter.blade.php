@php
    /** @var \SchilinskiAlexander\MoonShineAnalytics\Support\Period $period */
    $presetLabels = __('moonshine-analytics::messages.presets');
    $groupingLabels = __('moonshine-analytics::messages.groupings');
@endphp
<div class="analytics-filter">
    <nav class="analytics-filter__presets" aria-label="{{ __('moonshine-analytics::messages.period') }}">
        @foreach(array_diff(\SchilinskiAlexander\MoonShineAnalytics\Support\Period::PRESETS, ['custom']) as $preset)
            <a href="{{ $url }}?period={{ $preset }}" @if($period->preset === $preset) aria-current="true" @endif>{{ $presetLabels[$preset] ?? $preset }}</a>
        @endforeach
    </nav>
    <form class="analytics-filter__custom" method="get" action="{{ $url }}">
        <input type="hidden" name="period" value="custom">
        <label>{{ __('moonshine-analytics::messages.from') }}
            <input class="form-input" type="date" name="from" value="{{ $period->from->format('Y-m-d') }}" required>
        </label>
        <label>{{ __('moonshine-analytics::messages.to') }}
            <input class="form-input" type="date" name="to" value="{{ $period->to->format('Y-m-d') }}" required>
        </label>
        <label>{{ __('moonshine-analytics::messages.grouping') }}
            <select class="form-select" name="group">
                @foreach(\SchilinskiAlexander\MoonShineAnalytics\Support\Period::GROUPINGS as $grouping)
                    <option value="{{ $grouping }}" @selected($period->grouping === $grouping)>{{ $groupingLabels[$grouping] ?? $grouping }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary" type="submit">{{ __('moonshine-analytics::messages.apply') }}</button>
    </form>
</div>
<p class="analytics-period">{{ $period->label() }} · {{ __('moonshine-analytics::messages.grouped_by') }} {{ $groupingLabels[$period->grouping] ?? $period->grouping }}</p>
@if($exports ?? [])
    <div class="analytics-filter" style="margin-top:.75rem">
        @foreach($exports as $type => $exportLabel)
            <a class="btn" href="{{ route('moonshine-analytics.export', ['type' => $type, ...$period->query()]) }}">{{ $exportLabel }}</a>
        @endforeach
    </div>
@endif
