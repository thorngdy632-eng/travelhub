<?php
namespace App\Http\Requests;

use App\Enums\FuelType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FuelPriceRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->role === 'admin'; }

    public function rules(): array
    {
        return [
            'province' => ['required', Rule::in(config('travel.provinces'))],
            'fuel_type' => ['required', Rule::enum(FuelType::class)],
            'price' => ['required', 'integer', 'min:1', 'max:100000'],
            'record_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today',
                Rule::unique('fuel_prices')->where('province', $this->input('province'))
                    ->where('fuel_type', $this->input('fuel_type'))->ignore($this->route('fuel'))],
        ];
    }
}
