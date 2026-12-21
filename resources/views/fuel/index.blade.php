@extends('layouts.travel')
@section('content')
<div class="d-flex justify-content-between mb-3">
    <h1 class="h4">Fuel prices in {{ $province }} (riel per litre)</h1>
    @can('create', App\Models\FuelPrice::class) <a class="btn btn-primary" href="{{ route('fuel.create') }}">Add price</a> @endcan
</div>
<form class="row g-2 mb-3">
    <div class="col-md-3"><select name="province" class="form-select" aria-label="Province">
        @foreach (config('travel.provinces') as $p) <option @selected($p === $province)>{{ $p }}</option> @endforeach
    </select></div>
    <div class="col-md-3"><select name="fuel_type" class="form-select" aria-label="Fuel type">
        <option value="">All fuel types</option>
        @foreach ($types as $t) <option value="{{ $t->value }}" @selected(request('fuel_type') === $t->value)>{{ $t->label() }}</option> @endforeach
    </select></div>
    <div class="col-md-2"><input type="date" name="date" value="{{ request('date') }}" class="form-control" aria-label="Date"></div>
    <div class="col-md-2"><select name="period" class="form-select" aria-label="Trend">
        @foreach (['daily', 'weekly', 'monthly', 'yearly'] as $p) <option value="{{ $p }}" @selected($p === $period)>{{ ucfirst($p) }} trend</option> @endforeach
    </select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Show</button></div>
</form>
<div class="row g-2 mb-3">
    @foreach ($cards as $c)
    <div class="col-6 col-md-3"><div class="card card-body h-100">
        <div>{{ $c['label'] }}</div>
        <div class="h4">{{ $c['price'] ? number_format($c['price']).' ៛' : 'No data' }}</div>
        @if ($c['change'] !== null)
            <div class="{{ $c['change'] > 0 ? 'text-danger' : 'text-success' }}">{{ $c['change'] > 0 ? '▲' : ($c['change'] < 0 ? '▼' : '=') }} {{ number_format(abs($c['change'])) }}</div>
        @endif
        @if ($c['high']) <small class="text-muted">30 days: high {{ number_format($c['high']) }}, low {{ number_format($c['low']) }}, average {{ number_format($c['avg']) }}</small> @endif
        @if ($c['date']) <small class="text-muted">{{ $c['date']->format('d M Y') }}</small> @endif
    </div></div>
    @endforeach
</div>
<div class="card card-body mb-3"><canvas id="trend" height="100"></canvas></div>
<div class="table-responsive"><table class="table bg-white">
    <tr><th>Date</th><th>Fuel</th><th>Price</th><th></th></tr>
    @forelse ($history as $row)
    <tr><td>{{ $row->record_date->format('d M Y') }}</td><td>{{ $row->fuel_type->label() }}</td><td>{{ number_format($row->price) }}</td>
        <td class="text-end">@can('update', $row)
            <a class="btn btn-sm btn-outline-primary" href="{{ route('fuel.edit', $row) }}">Edit</a>
            <form class="d-inline" method="POST" action="{{ route('fuel.destroy', $row) }}" onsubmit="return confirm('Delete this price?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
        @endcan</td></tr>
    @empty
    <tr><td colspan="4">No prices match these filters.</td></tr>
    @endforelse
</table></div>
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
