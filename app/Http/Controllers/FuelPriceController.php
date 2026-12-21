<?php
namespace App\Http\Controllers;

use App\Enums\FuelType;
use App\Http\Requests\FuelPriceRequest;
use App\Models\FuelPrice;
use App\Services\FuelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FuelPriceController extends Controller
{
    public function index(Request $request, FuelService $service)
    {
        $f = $request->validate([
            'province' => ['nullable', 'in:'.implode(',', config('travel.provinces'))],
            'fuel_type' => ['nullable', 'in:regular,premium,diesel,lpg'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'period' => ['nullable', 'in:daily,weekly,monthly,yearly'],
        ]);
        $province = $f['province'] ?? config('travel.city');
        $period = $f['period'] ?? 'daily';

        return view('fuel.index', [
            'province' => $province, 'period' => $period, 'types' => FuelType::cases(),
            'cards' => $service->cards($province),
            'chart' => $service->trend($province, $period),
            'history' => FuelPrice::where('province', $province)
                ->when($f['fuel_type'] ?? null, fn ($q, $t) => $q->where('fuel_type', $t))
                ->when($f['date'] ?? null, fn ($q, $d) => $q->whereDate('record_date', $d))
                ->latest('record_date')->orderBy('fuel_type')->paginate(12)->withQueryString(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', FuelPrice::class);
        return view('fuel.form', ['fuel' => new FuelPrice(['record_date' => today()]), 'types' => FuelType::cases()]);
    }

    public function store(FuelPriceRequest $request)
    {
        $fuel = FuelPrice::create($request->validated());
        return to_route('fuel.index', ['province' => $fuel->province])->with('status', 'Price saved.');
    }

    public function edit(FuelPrice $fuel)
    {
        Gate::authorize('update', $fuel);
        return view('fuel.form', ['fuel' => $fuel, 'types' => FuelType::cases()]);
    }

    public function update(FuelPriceRequest $request, FuelPrice $fuel)
    {
        $fuel->update($request->validated());
        return to_route('fuel.index', ['province' => $fuel->province])->with('status', 'Price updated.');
    }

    public function destroy(FuelPrice $fuel)
    {
        Gate::authorize('delete', $fuel);
        $fuel->delete();
        return back()->with('status', 'Price deleted.');
    }
}
