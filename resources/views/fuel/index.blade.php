@extends('layouts.travel')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-0">{{ __('Fuel prices in :place', ['place' => $province]) }}</h1>
        <small class="text-muted">{{ __('Riel per litre') }}</small>
    </div>
    @can('create', App\Models\FuelPrice::class)
        <a class="btn btn-primary" href="{{ route('fuel.create') }}">{{ __('Add price') }}</a>
    @endcan
</div>
<form class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="province" class="form-select" aria-label="{{ __('Province') }}">
            @foreach (config('travel.provinces') as $p)
                <option @selected($p === $province)>{{ $p }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <select name="fuel_type" class="form-select" aria-label="{{ __('Fuel type') }}">
            <option value="">{{ __('All fuel types') }}</option>
            @foreach ($types as $t)
                <option value="{{ $t->value }}" @selected(request('fuel_type') === $t->value)>{{ $t->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="date" value="{{ request('date') }}" class="form-control" aria-label="{{ __('Date') }}">
    </div>
    <div class="col-md-2">
        @php($periodKeys = ['daily' => 'Daily trend', 'weekly' => 'Weekly trend', 'monthly' => 'Monthly trend', 'yearly' => 'Yearly trend'])
        <select name="period" class="form-select" aria-label="{{ __('Fuel price trend') }}">
            @foreach ($periodKeys as $p => $label)
                <option value="{{ $p }}" @selected($p === $period)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100">{{ __('Show') }}</button></div>
</form>
<div class="row g-2 mb-3">
    @foreach ($cards as $c)
    <div class="col-6 col-md-3">
        <div class="card card-body h-100">
            <div>{{ $c['label'] }}</div>
            <div class="h4">{{ $c['price'] !== null ? number_format($c['price']).' ៛' : __('No data') }}</div>
            @if ($c['change'] !== null && $c['change'] !== 0)
                <div class="{{ $c['change'] > 0 ? 'text-danger' : 'text-success' }}">{{ $c['change'] > 0 ? '+' : '-' }} {{ number_format(abs($c['change'])) }}</div>
            @elseif ($c['change'] === 0)
                <div class="text-muted">{{ __('No change') }}</div>
            @endif
            @if ($c['high'] !== null)
                <small class="text-muted">{{ __('High :high, low :low, avg :avg (30 days)', ['high' => number_format($c['high']), 'low' => number_format($c['low']), 'avg' => number_format($c['avg'])]) }}</small>
            @endif
            @if ($c['date'])
                <small class="text-muted d-block">{{ $c['date']->format('d M Y') }}</small>
            @endif
        </div>
    </div>
    @endforeach
</div>
<div class="card card-body mb-3">
    <canvas id="trend" height="100" role="img" aria-label="{{ __('Fuel price trend') }}"></canvas>
</div>
<div class="table-responsive">
    <table class="table bg-white align-middle">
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
                <td>{{ $row->record_date->format('d M Y') }}</td>
                <td>{{ $row->fuel_type->label() }}</td>
                <td>{{ number_format($row->price) }}</td>
                <td class="text-end">
                    @can('update', $row)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('fuel.edit', $row) }}">{{ __('Edit') }}</a>
                        <form class="d-inline" method="POST" action="{{ route('fuel.destroy', $row) }}" onsubmit='return confirm(@js(__('Delete this price?')))'>
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                        </form>
                    @endcan
                </td>
            </tr>
            @empty
            <tr><td colspan="4">{{ __('No prices match. Clear the date or search.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $history->links('pagination::bootstrap-5') }}
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const data = @json($chart);
data.datasets.forEach((d, i) => d.borderColor = d.backgroundColor = ['#0b4f8a', '#17936b', '#d9822b', '#7a4fb5'][i]);
new Chart(document.getElementById('trend'), { type: 'line', data });
</script>
@endpush
