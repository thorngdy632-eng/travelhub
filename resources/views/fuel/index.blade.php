@extends('layouts.travel')
@section('content')
<div class="th-page-head">
    <div>
        <span class="th-eyebrow"><i class="bi bi-fuel-pump" aria-hidden="true"></i>{{ __('Fuel Prices') }}</span>
        <h1 class="th-page-title">{{ __('Fuel prices in :place', ['place' => $province]) }}</h1>
        <p class="th-page-sub">{{ __('Riel per litre') }}</p>
    </div>
    @can('create', App\Models\FuelPrice::class)
        <a class="glass-btn-primary th-btn th-btn-primary" href="{{ route('fuel.create') }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('Add price') }}
        </a>
    @endcan
</div>

<form class="glass-card th-card th-filter-card">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6 col-xl-3">
            <label class="th-label" for="fuel-province">{{ __('Province') }}</label>
            <select id="fuel-province" name="province" class="glass-input th-input" aria-label="{{ __('Province') }}">
                @foreach (config('travel.provinces') as $p)
                    <option @selected($p === $province)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <label class="th-label" for="fuel-type">{{ __('Fuel type') }}</label>
            <select id="fuel-type" name="fuel_type" class="glass-input th-input" aria-label="{{ __('Fuel type') }}">
                <option value="">{{ __('All fuel types') }}</option>
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected(request('fuel_type') === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-4 col-xl-2">
            <label class="th-label" for="fuel-date">{{ __('Date') }}</label>
            <input id="fuel-date" type="date" name="date" value="{{ request('date') }}" class="glass-input th-input" aria-label="{{ __('Date') }}">
        </div>
        <div class="col-12 col-md-4 col-xl-2">
            <label class="th-label" for="fuel-period">{{ __('Fuel price trend') }}</label>
            @php($periodKeys = ['daily' => 'Daily trend', 'weekly' => 'Weekly trend', 'monthly' => 'Monthly trend', 'yearly' => 'Yearly trend'])
            <select id="fuel-period" name="period" class="glass-input th-input" aria-label="{{ __('Fuel price trend') }}">
                @foreach ($periodKeys as $p => $label)
                    <option value="{{ $p }}" @selected($p === $period)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-4 col-xl-2">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-block">
                <i class="bi bi-funnel" aria-hidden="true"></i>{{ __('Show') }}
            </button>
        </div>
    </div>
</form>

<div class="th-fuel-cards">
    @foreach ($cards as $c)
        <div class="glass-card th-card th-card-hover th-fuel-card">
            <div class="th-fuel-head">
                <span class="th-fuel-name">
                    <span class="th-fuel-icon" aria-hidden="true"><i class="bi bi-fuel-pump"></i></span>
                    {{ $c['label'] }}
                </span>
                @if ($c['change'] !== null && $c['change'] !== 0)
                    <span class="glass-pill th-badge {{ $c['change'] > 0 ? 'th-badge-warning' : 'th-badge-success' }}">
                        <i class="bi {{ $c['change'] > 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}" aria-hidden="true"></i>
                    </span>
                @endif
            </div>
            <div class="th-fuel-price">{{ $c['price'] !== null ? number_format($c['price']).' ៛' : __('No data') }}</div>
            @if ($c['change'] !== null && $c['change'] !== 0)
                <div class="th-fuel-change {{ $c['change'] > 0 ? 'text-danger' : 'text-success' }}">{{ $c['change'] > 0 ? '+' : '-' }} {{ number_format(abs($c['change'])) }}</div>
            @elseif ($c['change'] === 0)
                <div class="th-fuel-change text-muted">{{ __('No change') }}</div>
            @endif
            @if ($c['high'] !== null)
                <small class="th-fuel-meta">{{ __('High :high, low :low, avg :avg (30 days)', ['high' => number_format($c['high']), 'low' => number_format($c['low']), 'avg' => number_format($c['avg'])]) }}</small>
            @endif
            @if ($c['date'])
                <small class="th-fuel-meta"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $c['date']->format('d M Y') }}</small>
            @endif
        </div>
    @endforeach
</div>

<div class="glass-card th-card th-chart-card">
    <div class="th-section-head">
        <div>
            <h2 class="th-card-title"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i>{{ __('Fuel price trend') }}</h2>
        </div>
    </div>
    <div class="th-chart-wrap">
        <canvas id="trend" height="100" role="img" aria-label="{{ __('Fuel price trend') }}"></canvas>
    </div>
</div>

<div class="glass-card th-card th-table-wrap">
    <div class="table-responsive">
        <table class="table th-table align-middle">
            <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Fuel') }}</th>
                    <th>{{ __('Price (riel per litre)') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($history as $row)
                    <tr>
                        <td class="text-nowrap">{{ $row->record_date->format('d M Y') }}</td>
                        <td><span class="glass-pill th-badge th-badge-neutral">{{ $row->fuel_type->label() }}</span></td>
                        <td class="fw-semibold">{{ number_format($row->price) }} ៛</td>
                        <td class="text-end text-nowrap">
                            @can('update', $row)
                                <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('fuel.edit', $row) }}">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>{{ __('Edit') }}
                                </a>
                                <form class="d-inline" method="POST" action="{{ route('fuel.destroy', $row) }}" data-confirm="{{ __('Delete this price?') }}" onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="th-btn th-btn-sm th-btn-danger">
                                        <i class="bi bi-trash" aria-hidden="true"></i>{{ __('Delete') }}
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="th-empty">
                                <i class="bi bi-inbox" aria-hidden="true"></i>
                                <p>{{ __('No prices match. Clear the date or search.') }}</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $history->links('pagination::bootstrap-5') }}
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const data = @json($chart);
data.datasets.forEach((d, i) => d.borderColor = d.backgroundColor = ['#2563eb', '#10b981', '#d97706', '#7c3aed'][i]);
new Chart(document.getElementById('trend'), {
    type: 'line',
    data,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 18 } } },
        scales: { y: { grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
    }
});
</script>
@endpush
