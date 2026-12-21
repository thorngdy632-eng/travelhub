<?php
namespace App\Http\Requests;

use App\Models\Place;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->role === 'admin'; }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(Place::TYPES))],
            'name' => ['required', 'string', 'max:150'],
            'province' => ['required', Rule::in(config('travel.provinces'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'required_if:type,emergency', 'string', 'max:30'],
            'price_usd' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }
}
