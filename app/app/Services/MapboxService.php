<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MapboxService
{
    public function configured(): bool
    {
        return filled(config('services.mapbox.access_token'));
    }

    /**
     * @return array{latitude:float,longitude:float,place_name:string}|null
     */
    public function geocodeAddress(string $address): ?array
    {
        $query = trim($address);
        if ($query === '' || ! $this->configured()) {
            return null;
        }

        $baseUrl = rtrim((string) config('services.mapbox.geocoding_url', 'https://api.mapbox.com/geocoding/v5/mapbox.places'), '/');
        $url = $baseUrl.'/'.rawurlencode($query).'.json';

        $response = Http::acceptJson()
            ->timeout((int) config('services.mapbox.timeout', 12))
            ->get($url, [
                'access_token' => (string) config('services.mapbox.access_token'),
                'autocomplete' => 'false',
                'limit' => 1,
                'language' => 'pt-BR',
                'country' => 'br',
            ]);

        if (! $response->successful()) {
            return null;
        }

        $feature = data_get($response->json(), 'features.0');
        $longitude = data_get($feature, 'center.0');
        $latitude = data_get($feature, 'center.1');

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
            'place_name' => (string) (data_get($feature, 'place_name') ?? $query),
        ];
    }

    public function estimateEtaMinutes(float $fromLat, float $fromLng, float $toLat, float $toLng): ?int
    {
        if (! $this->configured()) {
            return null;
        }

        $coords = $fromLng.','.$fromLat.';'.$toLng.','.$toLat;
        // Perfil driving-traffic considera trânsito ao vivo → ETA muito mais realista.
        $baseUrl = rtrim((string) config('services.mapbox.directions_url', 'https://api.mapbox.com/directions/v5/mapbox/driving-traffic'), '/');
        $url = $baseUrl.'/'.$coords;

        $response = Http::acceptJson()
            ->timeout((int) config('services.mapbox.timeout', 12))
            ->get($url, [
                'access_token' => (string) config('services.mapbox.access_token'),
                'alternatives' => 'false',
                'geometries' => 'geojson',
                'overview' => 'simplified',
                'steps' => 'false',
            ]);

        if (! $response->successful()) {
            return null;
        }

        $duration = data_get($response->json(), 'routes.0.duration');
        if (! is_numeric($duration)) {
            return null;
        }

        return max(1, (int) round(((float) $duration) / 60));
    }
}
