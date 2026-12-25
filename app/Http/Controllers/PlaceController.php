<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceRequest;
use App\Models\Place;
use App\Services\GeocodingService;
use App\Services\PlaceInsightService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PlaceController extends Controller
{
    public function index(Request $request, PlaceInsightService $insights)
    {
        $me = $request->user()->id;
        $places = Place::query()
            ->with('owner')
            ->withExists(['fans as is_favorite' => fn ($q) => $q->where('users.id', $me)])
            ->when($request->string('q')->trim()->value(), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->query('province'), fn ($q, $v) => $q->where('province', $v))
            ->when($request->boolean('favorites'), fn ($q) => $q->whereHas('fans', fn ($f) => $f->where('users.id', $me)))
            ->orderBy('name')->paginate(12)->withQueryString();

        $placeInsights = $insights->forPlaces($places->getCollection(), $request->user());
        $customTypes = Place::query()
            ->whereNotIn('type', array_keys(Place::TYPES))
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        return view('places.index', compact('places', 'placeInsights', 'customTypes'));
    }

    public function show(Request $request, Place $place, PlaceInsightService $insights)
    {
        $place->load('owner');
        $insight = $insights->forPlaces(collect([$place]), $request->user())[$place->id] ?? null;
        $isFavorite = $place->fans()->whereKey($request->user()->id)->exists();

        return view('places.show', compact('place', 'insight', 'isFavorite'));
    }

    public function geocode(Request $request, GeocodingService $geocoder)
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'max:255'],
            'province' => ['nullable', Rule::in(config('travel.provinces'))],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $coordinates = $geocoder->resolve(
            $validated['address'],
            $validated['province'] ?? null,
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
        );

        if ($coordinates === null) {
            return response()->json([
                'message' => __('Could not find coordinates for this address. You can enter them manually or use your current location.'),
            ], 422);
        }

        return response()->json($coordinates);
    }

    public function create()
    {
        Gate::authorize('create', Place::class);

        return view('places.form', ['place' => new Place]);
    }

    public function store(PlaceRequest $request)
    {
        $data = $request->validated();
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('places', 'public');
        }

        $data['user_id'] = $request->user()->id;
        Place::create($data);

        return to_route('places.index')->with('status', 'Saved.');
    }

    public function edit(Place $place)
    {
        Gate::authorize('update', $place);

        return view('places.form', compact('place'));
    }

    public function update(PlaceRequest $request, Place $place)
    {
        $data = $request->validated();
        unset($data['image']);
        $oldImage = $place->image;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('places', 'public');
        }

        $place->update($data);

        if (isset($data['image']) && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return to_route('places.index')->with('status', 'Saved.');
    }

    public function destroy(Place $place)
    {
        Gate::authorize('delete', $place);
        $image = $place->image;
        $place->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        $previous = url()->previous();
        $appRoot = rtrim(url('/'), '/').'/';
        $target = str_starts_with($previous, $appRoot) && $previous !== url()->current()
            ? $previous
            : route('places.index');

        return redirect()->to($target)->with('status', 'Deleted.');
    }

    public function favorite(Request $request, Place $place)
    {
        $place->fans()->toggle($request->user()->id);

        return back();
    }
}
