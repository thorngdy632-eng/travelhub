<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Place extends Model
{
    public const TYPES = ['attraction' => 'Tourist attraction', 'hotel' => 'Hotel', 'emergency' => 'Emergency contact'];

    protected $fillable = ['type', 'name', 'province', 'description', 'phone', 'price_usd'];

    public static function typeLabel(string $type): string
    {
        return __(self::TYPES[$type] ?? $type);
    }

    public function fans(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites');
    }
}
