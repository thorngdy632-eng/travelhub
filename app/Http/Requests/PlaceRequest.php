<?php

namespace App\Http\Requests;

use App\Models\Place;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $place = $this->route('place');

        return $place instanceof Place
            ? $this->user()->can('update', $place)
            : $this->user()->can('create', Place::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('type'))) {
            $this->merge(['type' => Place::normalizeType($this->input('type'))]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'province' => ['required', Rule::in(config('travel.provinces'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'required_if:type,emergency', 'string', 'max:30'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
