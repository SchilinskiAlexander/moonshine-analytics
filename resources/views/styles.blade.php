<style>
    /* Abstand unter Kennzahlenzeilen, wie zwischen den übrigen Bausteinen. */
    .grid:has(.analytics-kpi) { margin-bottom: var(--ms-box-margin-bottom, 1rem); }
    .analytics-kpi { display: flex; flex-direction: column; gap: .25rem; }
    .analytics-kpi__label { font-size: .8125rem; font-weight: 500; opacity: .75; }
    .analytics-kpi__value { font-size: 1.625rem; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; letter-spacing: -.01em; }
    .analytics-kpi__hint { font-size: .8125rem; opacity: .7; }
    .analytics-kpi__changes { display: flex; flex-wrap: wrap; gap: .25rem .875rem; margin-top: .375rem; font-size: .8125rem; }
    .analytics-kpi__delta { font-weight: 600; font-variant-numeric: tabular-nums; }
    .analytics-kpi__delta.is-good { color: var(--color-success); }
    .analytics-kpi__delta.is-bad { color: var(--color-error); }
    .analytics-kpi__vs { opacity: .7; }
    .analytics-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .75rem; }
    .analytics-filter__presets { display: flex; flex-wrap: wrap; gap: .25rem; }
    .analytics-filter__presets a { padding: .35rem .75rem; border-radius: .5rem; font-size: .8125rem; border: 1px solid var(--color-base-stroke); white-space: nowrap; }
    .analytics-filter__presets a:hover { border-color: var(--color-primary); }
    .analytics-filter__presets a[aria-current="true"] { background: var(--color-primary); color: var(--color-primary-text); border-color: transparent; }
    .analytics-filter__custom { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .5rem; margin-left: auto; font-size: .8125rem; }
    .analytics-filter__custom label { display: flex; flex-direction: column; gap: .2rem; }
    .analytics-period { margin-top: .5rem; font-size: .8125rem; opacity: .75; }
    .analytics-overdue { color: var(--color-error); font-weight: 600; }
</style>
