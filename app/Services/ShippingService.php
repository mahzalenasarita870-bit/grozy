<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ShippingService
{
    public function getCities(): array
    {
        return [
            ['city_id' => '501', 'city_name' => 'Yogyakarta', 'province' => 'DI Yogyakarta', 'zone' => 1],
            ['city_id' => '419', 'city_name' => 'Sleman', 'province' => 'DI Yogyakarta', 'zone' => 1],
            ['city_id' => '39', 'city_name' => 'Bantul', 'province' => 'DI Yogyakarta', 'zone' => 1],
            ['city_id' => '399', 'city_name' => 'Semarang', 'province' => 'Jawa Tengah', 'zone' => 2],
            ['city_id' => '445', 'city_name' => 'Surakarta (Solo)', 'province' => 'Jawa Tengah', 'zone' => 2],
            ['city_id' => '23', 'city_name' => 'Bandung', 'province' => 'Jawa Barat', 'zone' => 3],
            ['city_id' => '152', 'city_name' => 'Jakarta Pusat', 'province' => 'DKI Jakarta', 'zone' => 3],
            ['city_id' => '153', 'city_name' => 'Jakarta Selatan', 'province' => 'DKI Jakarta', 'zone' => 3],
            ['city_id' => '444', 'city_name' => 'Surabaya', 'province' => 'Jawa Timur', 'zone' => 3],
            ['city_id' => '256', 'city_name' => 'Malang', 'province' => 'Jawa Timur', 'zone' => 3],
            ['city_id' => '114', 'city_name' => 'Denpasar', 'province' => 'Bali', 'zone' => 4],
            ['city_id' => '278', 'city_name' => 'Medan', 'province' => 'Sumatera Utara', 'zone' => 5],
            ['city_id' => '254', 'city_name' => 'Makassar', 'province' => 'Sulawesi Selatan', 'zone' => 5],
        ];
    }

    public function calculateCost(
        string $originCityId,
        string $destinationCityId,
        int $weightGram = 1000,
        string $courier = 'jne'
    ): array {
        $courier = strtolower(trim($courier));
        $weightKg = max(1, (int) ceil($weightGram / 1000));
        $apiKey = (string) config('grozi.shipping.api_key', '');
        $baseUrl = rtrim((string) config('grozi.shipping.base_url'), '/');

        if ($apiKey !== '' && $courier !== 'instant') {
            try {
                $response = Http::withHeaders(['key' => $apiKey])
                    ->asForm()
                    ->timeout(10)
                    ->post("{$baseUrl}/calculate/domestic-cost", [
                        'origin' => $originCityId,
                        'destination' => $destinationCityId,
                        'weight' => max(100, $weightGram),
                        'courier' => $courier,
                    ]);

                if ($response->successful()) {
                    $items = $response->json('data') ?? [];
                    if (is_array($items) && count($items) > 0) {
                        return [
                            'source' => 'rajaongkir_live',
                            'origin_city_id' => $originCityId,
                            'destination_city_id' => $destinationCityId,
                            'weight_gram' => $weightGram,
                            'courier' => $courier,
                            'services' => collect($items)->map(fn ($row) => [
                                'courier' => strtolower($row['code'] ?? $courier),
                                'courier_name' => $row['name'] ?? strtoupper($courier),
                                'service' => $row['service'] ?? 'REG',
                                'description' => $row['description'] ?? 'Layanan Reguler',
                                'cost' => (int) ($row['cost'] ?? 10000),
                                'etd' => $row['etd'] ?? '1-3 hari',
                            ])->values()->all(),
                        ];
                    }
                }
            } catch (\Throwable) {
                // Fallback gracefully to domestic tariff table
            }
        }

        $cities = collect($this->getCities())->keyBy('city_id');
        $destZone = (int) ($cities->get($destinationCityId)['zone'] ?? 2);
        $baseRate = match ($destZone) {
            1 => 5000,
            2 => 9000,
            3 => 14000,
            4 => 22000,
            default => 30000,
        };

        $catalog = [
            'instant' => [
                ['service' => 'GROZI-INSTANT', 'description' => 'Kurir Toko Grozi (30-60 Menit)', 'mult' => 1.0, 'etd' => '30-60 menit'],
                ['service' => 'SAMEDAY', 'description' => 'Pengiriman Hari yang Sama', 'mult' => 0.8, 'etd' => '2-4 jam'],
            ],
            'jne' => [
                ['service' => 'REG', 'description' => 'Layanan Reguler', 'mult' => 1.0, 'etd' => $destZone === 1 ? '1 hari' : '2-3 hari'],
                ['service' => 'YES', 'description' => 'Yakin Esok Sampai', 'mult' => 1.6, 'etd' => '1 hari'],
                ['service' => 'OKE', 'description' => 'Ongkos Kirim Ekonomis', 'mult' => 0.85, 'etd' => '3-5 hari'],
            ],
            'jnt' => [
                ['service' => 'EZ', 'description' => 'J&T Express Reguler', 'mult' => 1.05, 'etd' => $destZone === 1 ? '1 hari' : '2-3 hari'],
            ],
            'sicepat' => [
                ['service' => 'REG', 'description' => 'SiCepat Reguler', 'mult' => 0.95, 'etd' => $destZone === 1 ? '1 hari' : '2-3 hari'],
                ['service' => 'BEST', 'description' => 'Besok Sampai Tujuan', 'mult' => 1.5, 'etd' => '1 hari'],
            ],
            'pos' => [
                ['service' => 'Pos Reguler', 'description' => 'POS Indonesia Reguler', 'mult' => 0.9, 'etd' => '2-4 hari'],
            ],
            'tiki' => [
                ['service' => 'REG', 'description' => 'TIKI Reguler', 'mult' => 1.0, 'etd' => '2-3 hari'],
                ['service' => 'ONS', 'description' => 'Over Night Service', 'mult' => 1.7, 'etd' => '1 hari'],
            ],
        ];

        $selected = $catalog[$courier] ?? $catalog['jne'];

        return [
            'source' => 'tariff_fallback',
            'note' => $apiKey === '' ? 'Mode estimasi tarif otomatis (isi RAJAONGKIR_API_KEY di .env untuk tarif live).' : 'Fallback estimasi tarif.',
            'origin_city_id' => $originCityId,
            'destination_city_id' => $destinationCityId,
            'weight_gram' => $weightGram,
            'courier' => $courier,
            'services' => array_map(fn ($s) => [
                'courier' => $courier,
                'courier_name' => strtoupper($courier),
                'service' => $s['service'],
                'description' => $s['description'],
                'cost' => (int) (round(($baseRate * $s['mult'] * $weightKg) / 1000) * 1000),
                'etd' => $s['etd'],
            ], $selected),
        ];
    }

    public function trackWaybill(string $courier, string $trackingNumber): array
    {
        return [
            'courier' => strtoupper($courier),
            'tracking_number' => $trackingNumber,
            'status' => 'ON_PROCESS',
            'summary' => 'Paket sedang dalam perjalanan menuju alamat tujuan.',
            'history' => [
                [
                    'time' => now()->subHours(5)->format('Y-m-d H:i'),
                    'location' => 'Gudang Grozi Yogyakarta',
                    'description' => 'Pesanan telah diserahkan ke kurir ' . strtoupper($courier),
                ],
                [
                    'time' => now()->subHours(2)->format('Y-m-d H:i'),
                    'location' => 'Hub Sortir Utama',
                    'description' => 'Paket sedang diproses di fasilitas sortir',
                ],
                [
                    'time' => now()->format('Y-m-d H:i'),
                    'location' => 'Dalam Perjalanan',
                    'description' => 'Kurir menuju alamat penerima',
                ],
            ],
        ];
    }
}
