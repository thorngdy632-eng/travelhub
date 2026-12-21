<?php

namespace App\Models;

use App\Enums\FuelType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FuelPrice extends Model
{
    /** @use HasFactory<\Database\Factories\FuelPriceFactory> */
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = ['province', 'fuel_type', 'price', 'record_date'];

    protected $casts = ['fuel_type' => FuelType::class, 'record_date' => 'date:Y-m-d', 'price' => 'integer'];
}
