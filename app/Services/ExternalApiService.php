<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalApiService
{
    /**
     * Geocode a location query via OpenStreetMap Nominatim (using Laravel HTTP Client).
     * Handles timeouts, HTTP errors, connection errors, and empty payloads gracefully.
     */
    public function geocode(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [
                'success' => false,
                'message' => 'Location query cannot be empty.',
                'data' => [],
            ];
        }

        $baseUrl = rtrim((string) config('services.geocoding.base_url', 'https://nominatim.openstreetmap.org'), '/');
        $timeout = (int) config('services.geocoding.timeout', 5);
        $userAgent = (string) config('services.geocoding.user_agent', 'CargoTrace/1.0');
        $apiKey = config('services.geocoding.api_key');

        try {
            $params = [
                'q' => $query,
                'format' => 'json',
                'limit' => 5,
            ];

            if (! empty($apiKey)) {
                $params['api_key'] = $apiKey;
            }

            $response = Http::timeout($timeout)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/search", $params);

            if (! $response->successful()) {
                Log::warning('Geocoding API returned non-success status', [
                    'status' => $response->status(),
                    'query' => $query,
                ]);

                return [
                    'success' => false,
                    'message' => 'Geocoding service temporarily unavailable (HTTP ' . $response->status() . ').',
                    'data' => [],
                ];
            }

            $payload = $response->json();
            if (! is_array($payload) || count($payload) === 0) {
                return [
                    'success' => false,
                    'message' => 'No coordinates found for the specified location.',
                    'data' => [],
                ];
            }

            $results = array_map(fn (array $item) => [
                'display_name' => $item['display_name'] ?? $query,
                'latitude' => isset($item['lat']) ? (float) $item['lat'] : null,
                'longitude' => isset($item['lon']) ? (float) $item['lon'] : null,
                'type' => $item['type'] ?? null,
            ], $payload);

            return [
                'success' => true,
                'message' => 'Geocoding lookup succeeded.',
                'provider' => config('services.geocoding.provider', 'nominatim'),
                'data' => $results,
            ];
        } catch (ConnectionException $e) {
            Log::warning('Geocoding API timeout or connection failure', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Geocoding request timed out or could not reach provider.',
                'data' => [],
            ];
        } catch (Throwable $e) {
            Log::error('Unexpected geocoding error', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Unable to process geocoding response.',
                'data' => [],
            ];
        }
    }

    /**
     * Fetch current weather conditions for shipment coordinates (Open-Meteo or OpenWeatherMap).
     * Weather is strictly for operational visibility and is not claimed as a delay prediction.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $provider = (string) config('services.weather.provider', 'open-meteo');
        $baseUrl = rtrim((string) config('services.weather.base_url', 'https://api.open-meteo.com/v1'), '/');
        $timeout = (int) config('services.weather.timeout', 5);
        $apiKey = config('services.weather.api_key');

        try {
            if ($provider === 'openweathermap' && ! empty($apiKey)) {
                $response = Http::timeout($timeout)->get("{$baseUrl}/weather", [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'appid' => $apiKey,
                    'units' => 'metric',
                ]);

                if (! $response->successful()) {
                    return $this->weatherError('Weather service returned HTTP ' . $response->status() . '.');
                }

                $data = $response->json();
                if (! is_array($data) || empty($data['main'])) {
                    return $this->weatherError('Weather service returned empty data.');
                }

                return [
                    'success' => true,
                    'provider' => 'openweathermap',
                    'disclaimer' => 'Pengamatan cuaca saat ini hanya untuk visibilitas operasional dan bukan prediksi keterlambatan pengiriman.',
                    'data' => [
                        'temperature_c' => (float) ($data['main']['temp'] ?? 0),
                        'wind_speed_kmh' => round(((float) ($data['wind']['speed'] ?? 0)) * 3.6, 1),
                        'condition' => $data['weather'][0]['description'] ?? 'Tidak diketahui',
                        'observed_at' => now()->toIso8601String(),
                    ],
                ];
            }

            $response = Http::timeout($timeout)->get("{$baseUrl}/forecast", [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,wind_speed_10m,weather_code',
            ]);

            if (! $response->successful()) {
                Log::warning('Weather API returned non-success status', ['status' => $response->status()]);

                return $this->weatherError('Layanan cuaca sementara tidak tersedia (HTTP ' . $response->status() . ').');
            }

            $data = $response->json();
            $current = $data['current'] ?? null;

            if (! is_array($current) || ! array_key_exists('temperature_2m', $current)) {
                return $this->weatherError('Layanan cuaca mengembalikan data pengamatan kosong.');
            }

            $code = (int) ($current['weather_code'] ?? -1);

            return [
                'success' => true,
                'provider' => 'open-meteo',
                'disclaimer' => 'Pengamatan cuaca saat ini hanya untuk visibilitas operasional dan bukan prediksi keterlambatan pengiriman.',
                'data' => [
                    'temperature_c' => (float) $current['temperature_2m'],
                    'wind_speed_kmh' => (float) ($current['wind_speed_10m'] ?? 0),
                    'weather_code' => $code,
                    'condition' => $this->describeWmoCode($code),
                    'observed_at' => $current['time'] ?? now()->toIso8601String(),
                ],
            ];
        } catch (ConnectionException $e) {
            Log::warning('Weather API timeout or connection failure', ['error' => $e->getMessage()]);

            return $this->weatherError('Permintaan cuaca melebihi batas waktu atau gagal terhubung ke penyedia layanan.');
        } catch (Throwable $e) {
            Log::error('Unexpected weather API error', ['error' => $e->getMessage()]);

            return $this->weatherError('Gagal memproses respons dari layanan cuaca.');
        }
    }

    private function weatherError(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'disclaimer' => 'Pengamatan cuaca saat ini hanya untuk visibilitas operasional dan bukan prediksi keterlambatan pengiriman.',
            'data' => null,
        ];
    }

    private function describeWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Cerah',
            in_array($code, [1, 2, 3], true) => 'Berawan sebagian / Mendung',
            in_array($code, [45, 48], true) => 'Berkabut',
            in_array($code, [51, 53, 55, 56, 57], true) => 'Gerimis',
            in_array($code, [61, 63, 65, 66, 67], true) => 'Hujan',
            in_array($code, [71, 73, 75, 77], true) => 'Salju',
            in_array($code, [80, 81, 82], true) => 'Hujan deras',
            in_array($code, [95, 96, 99], true) => 'Badai petir',
            default => 'Kondisi berubah-ubah',
        };
    }
}
