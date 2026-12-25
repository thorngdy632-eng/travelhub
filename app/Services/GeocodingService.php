<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeocodingService
{
    private const ALPHABET = '23456789CFGHJMPQRVWX';

    private const PAIR_RESOLUTION = 8000.0;

    /**
     * Resolve an address or Google Plus Code into latitude/longitude.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function resolve(string $address, ?string $province = null, ?float $latitude = null, ?float $longitude = null): ?array
    {
        $address = trim(preg_replace('/\s+/', ' ', $address) ?? '');

        if ($address === '') {
            return null;
        }

        if ($this->extractPlusCode($address, $code, $locality)) {
            $reference = $this->plusCodeReference($locality, $province, $latitude, $longitude);
            $coordinates = $this->decodePlusCode($code, $reference['lat'], $reference['lng']);

            if ($coordinates !== null) {
                return $coordinates;
            }
        }

        return $this->geocodeAddress($address, $province);
    }

    /**
     * Decode a full or short Open Location Code (Plus Code).
     *
     * @return array{lat: float, lng: float}|null
     */
    public function decodePlusCode(string $code, float $referenceLat, float $referenceLng): ?array
    {
        $code = strtoupper(trim($code));
        $parts = explode('+', $code);

        if (count($parts) !== 2) {
            return null;
        }

        [$prefix, $suffix] = $parts;

        if (strlen($prefix) % 2 !== 0 || strlen($prefix) > 8 || ! in_array(strlen($suffix), [2, 3], true)) {
            return null;
        }

        $digits = $prefix.$suffix;

        if (! in_array(strlen($digits), [10, 11], true)) {
            $paddingLength = 8 - strlen($prefix);

            if ($paddingLength < 2 || $paddingLength > 6 || $paddingLength % 2 !== 0) {
                return null;
            }

            $referenceCode = str_replace('+', '', $this->encodePlusCode($referenceLat, $referenceLng));
            $digits = substr($referenceCode, 0, $paddingLength).$digits;
        }

        $area = $this->decodeFullPlusCode($digits);

        if ($area === null) {
            return null;
        }

        $lat = $area['lat'];
        $lng = $area['lng'];

        if (strlen($prefix) < 8) {
            $paddingLength = 8 - strlen($prefix);
            $resolution = pow(20, 2 - ($paddingLength / 2));
            $halfResolution = $resolution / 2;

            if ($referenceLat + $halfResolution < $lat && $lat - $resolution >= -90) {
                $lat -= $resolution;
            } elseif ($referenceLat - $halfResolution > $lat && $lat + $resolution <= 90) {
                $lat += $resolution;
            }

            if ($referenceLng + $halfResolution < $lng) {
                $lng -= $resolution;
            } elseif ($referenceLng - $halfResolution > $lng) {
                $lng += $resolution;
            }
        }

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return ['lat' => round($lat, 6), 'lng' => round($lng, 6)];
    }

    /**
     * Encode latitude/longitude into a full 10-digit Open Location Code.
     */
    public function encodePlusCode(float $latitude, float $longitude): string
    {
        $latitude = max(-90.0, min(90.0, $latitude));
        $longitude = fmod($longitude + 180.0, 360.0);

        if ($longitude < 0) {
            $longitude += 360.0;
        }
        $longitude -= 180.0;

        $latInteger = min((int) floor(($latitude + 90.0) * self::PAIR_RESOLUTION), 180 * 8000 - 1);
        $lngInteger = min((int) floor(($longitude + 180.0) * self::PAIR_RESOLUTION), 360 * 8000 - 1);

        $latDigits = [];
        $lngDigits = [];

        for ($i = 0; $i < 5; $i++) {
            $latDigits[] = $latInteger % 20;
            $lngDigits[] = $lngInteger % 20;
            $latInteger = intdiv($latInteger, 20);
            $lngInteger = intdiv($lngInteger, 20);
        }

        $code = '';

        for ($i = 4; $i >= 0; $i--) {
            $code .= self::ALPHABET[$latDigits[$i]].self::ALPHABET[$lngDigits[$i]];
        }

        return substr($code, 0, 8).'+'.substr($code, 8, 2);
    }

    /**
     * Extract the first Plus Code and any trailing locality name from an address string.
     */
    private function extractPlusCode(string $address, ?string &$code, ?string &$locality): bool
    {
        $pattern = '/(?<![0-9A-Za-z])([23456789CFGHJMPQRVWX]{2,8}\+[23456789CFGHJMPQRVWX]{2,3})(?![0-9A-Za-z])/i';

        if (! preg_match($pattern, $address, $matches, PREG_OFFSET_CAPTURE)) {
            $code = null;
            $locality = null;

            return false;
        }

        $code = strtoupper($matches[1][0]);
        $offset = $matches[1][1];
        $trailing = trim(substr($address, $offset + strlen($matches[1][0])));

        $locality = trim($trailing, " \t\n\r\0\x0B,");

        return true;
    }

    /**
     * @return array{lat: float, lng: float}
     */
    private function plusCodeReference(?string $locality, ?string $province, ?float $latitude, ?float $longitude): array
    {
        if ($locality) {
            $resolvedLocality = $this->geocodeQuery($locality);

            if ($resolvedLocality !== null) {
                return $resolvedLocality;
            }
        }

        if ($province) {
            $provinceCoordinates = config('travel.province_coordinates', [])[$province] ?? null;

            if (is_array($provinceCoordinates) && isset($provinceCoordinates['lat'], $provinceCoordinates['lng'])) {
                return [
                    'lat' => (float) $provinceCoordinates['lat'],
                    'lng' => (float) $provinceCoordinates['lng'],
                ];
            }
        }

        if ($latitude !== null && $longitude !== null) {
            return ['lat' => $latitude, 'lng' => $longitude];
        }

        return ['lat' => 12.5657, 'lng' => 104.9910];
    }

    /**
     * @return array{lat: float, lng: float, latPrecision: float, lngPrecision: float}|null
     */
    private function decodeFullPlusCode(string $digits): ?array
    {
        $length = strlen($digits);

        if (! in_array($length, [10, 11], true)) {
            return null;
        }

        $placeValues = [160000, 8000, 400, 20, 1];
        $lat = -90.0;
        $lng = -180.0;

        for ($i = 0; $i < 5; $i++) {
            $latIndex = strpos(self::ALPHABET, $digits[$i * 2]);
            $lngIndex = strpos(self::ALPHABET, $digits[$i * 2 + 1]);

            if ($latIndex === false || $lngIndex === false) {
                return null;
            }

            $lat += $latIndex * $placeValues[$i] / self::PAIR_RESOLUTION;
            $lng += $lngIndex * $placeValues[$i] / self::PAIR_RESOLUTION;
        }

        $latPrecision = 0.000125;
        $lngPrecision = 0.000125;

        if ($length === 11) {
            $gridIndex = strpos(self::ALPHABET, $digits[10]);

            if ($gridIndex === false) {
                return null;
            }

            $row = intdiv($gridIndex, 4);
            $column = $gridIndex % 4;
            $lat += $row * (0.000125 / 5);
            $lng += $column * (0.000125 / 4);
            $latPrecision = 0.000125 / 5;
            $lngPrecision = 0.000125 / 4;
        }

        return [
            'lat' => $lat + $latPrecision / 2,
            'lng' => $lng + $lngPrecision / 2,
            'latPrecision' => $latPrecision,
            'lngPrecision' => $lngPrecision,
        ];
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function geocodeAddress(string $address, ?string $province): ?array
    {
        $query = $address;
        $lowerAddress = mb_strtolower($address);

        if ($province && ! str_contains($lowerAddress, mb_strtolower($province))) {
            $query .= ', '.$province;
        }

        if (! str_contains($lowerAddress, 'cambodia')) {
            $query .= ', Cambodia';
        }

        return $this->geocodeQuery($query);
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function geocodeQuery(string $query): ?array
    {
        $query = trim(preg_replace('/\s+/', ' ', $query) ?? '');

        if ($query === '') {
            return null;
        }

        $cacheKey = 'geocode:'.sha1(mb_strtolower($query));
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && isset($cached['lat'], $cached['lng'])) {
            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => (string) config('travel.geocoding_user_agent', 'TravelHub Cambodia (Laravel travel guide)'),
            ])
                ->acceptJson()
                ->timeout(8)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'format' => 'jsonv2',
                    'limit' => 1,
                    'countrycodes' => 'kh',
                    'q' => $query,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $result = $response->json('0');

            if (! is_array($result) || ! isset($result['lat'], $result['lon'])) {
                return null;
            }

            $lat = (float) $result['lat'];
            $lng = (float) $result['lon'];

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                return null;
            }

            $coordinates = ['lat' => round($lat, 6), 'lng' => round($lng, 6)];
            Cache::put($cacheKey, $coordinates, now()->addDays(30));

            return $coordinates;
        } catch (\Throwable) {
            return null;
        }
    }
}
