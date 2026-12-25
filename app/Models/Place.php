<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Place extends Model
{
    public const TYPES = ['attraction' => 'Tourist attraction', 'hotel' => 'Hotel', 'emergency' => 'Emergency contact'];

    protected $fillable = ['user_id', 'type', 'name', 'province', 'description', 'address', 'phone', 'image', 'latitude', 'longitude'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];

    public static function typeLabel(string $type): string
    {
        return __(self::TYPES[$type] ?? $type);
    }

    /** Map a human readable or localized built-in type back to its key; custom text is kept as typed. */
    public static function normalizeType(string $type): string
    {
        $trimmed = trim($type);
        $value = mb_strtolower($trimmed);

        foreach (self::TYPES as $key => $label) {
            if (in_array($value, [
                mb_strtolower($key),
                mb_strtolower($label),
                mb_strtolower(__($label)),
            ], true)) {
                return $key;
            }
        }

        return $trimmed;
    }

    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'images/')) {
            return asset($this->image);
        }

        return Storage::disk('public')->url($this->image);
    }

    /** Place coordinates, falling back to the province/capital center when none are stored. */
    public function coordinates(): ?array
    {
        if ($this->latitude !== null && $this->longitude !== null) {
            return ['lat' => (float) $this->latitude, 'lng' => (float) $this->longitude];
        }

        $fallback = config('travel.province_coordinates', [])[$this->province] ?? null;

        return is_array($fallback) && isset($fallback['lat'], $fallback['lng']) ? $fallback : null;
    }

    public function fans(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
