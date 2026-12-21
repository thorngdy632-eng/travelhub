<?php
namespace App\Http\Controllers;

use App\Http\Requests\PlaceRequest;
use App\Models\Place;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlaceController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user()->id;
        $places = Place::query()
            ->withExists(['fans as is_favorite' => fn ($q) => $q->where('users.id', $me)])
            ->when($request->string('q')->trim()->value(), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->query('province'), fn ($q, $v) => $q->where('province', $v))
            ->when($request->boolean('favorites'), fn ($q) => $q->whereHas('fans', fn ($f) => $f->where('users.id', $me)))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('places.index', compact('places'));
    }

    public function create()
    {
        Gate::authorize('create', Place::class);
        return view('places.form', ['place' => new Place]);
    }

    public function store(PlaceRequest $request)
    {
        Place::create($request->validated());
        return to_route('places.index')->with('status', 'Saved.');
    }

    public function edit(Place $place)
    {
        Gate::authorize('update', $place);
        return view('places.form', compact('place'));
    }

    public function update(PlaceRequest $request, Place $place)
    {
        $place->update($request->validated());
        return to_route('places.index')->with('status', 'Saved.');
    }

    public function destroy(Place $place)
    {
        Gate::authorize('delete', $place);
        $place->delete();
        return back()->with('status', 'Deleted.');
    }

    public function favorite(Request $request, Place $place)
    {
        $place->fans()->toggle($request->user()->id);
        return back();
    }
}
