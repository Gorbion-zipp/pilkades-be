<?php

namespace App\Services;

use App\Models\Region;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class BaliRegionSyncService
{
    private const BASE_URL = 'https://www.emsifa.com/api-wilayah-indonesia/api';

    private const BALI_PROVINCE_CODE = '51';

    /**
     * Sinkronkan data Kabupaten/Kota, Kecamatan, dan Kelurahan/Desa se-Bali
     * dari API Wilayah Indonesia (Emsifa) secara idempoten tanpa menghapus Banjar.
     *
     * @return array<string, mixed>
     */
    public function sync(): array
    {
        $regenciesResp = Http::timeout(20)->get(self::BASE_URL.'/regencies/'.self::BALI_PROVINCE_CODE.'.json');
        if (! $regenciesResp->successful() || ! is_array($regenciesResp->json())) {
            throw new RuntimeException('Gagal mengambil data Kabupaten/Kota Bali dari API wilayah.');
        }

        $regencies = $regenciesResp->json();

        // Ambil seluruh region yang sudah ada untuk pencocokan cepat tanpa N+1 query.
        $existingRegions = Region::all();
        $byKey = [];
        $byCode = [];
        foreach ($existingRegions as $region) {
            $key = $this->makeKey((string) $region->level, $region->parent_id ? (string) $region->parent_id : null, (string) $region->name);
            $byKey[$key] = $region;
            if ($region->code) {
                $byCode[(string) $region->level.':'.(string) $region->code] = $region;
            }
        }

        $stats = [
            'kabupaten' => ['created' => 0, 'existing' => 0],
            'kecamatan' => ['created' => 0, 'existing' => 0],
            'kelurahan' => ['created' => 0, 'existing' => 0],
        ];

        // 1. Sinkron Kabupaten/Kota & ambil Kecamatan secara paralel.
        $kabupatenModels = [];
        foreach ($regencies as $reg) {
            $code = (string) ($reg['id'] ?? '');
            $rawName = (string) ($reg['name'] ?? '');
            if ($code === '' || $rawName === '') {
                continue;
            }

            $formattedName = $this->formatRegencyName($rawName);
            [$kabModel, $created] = $this->findOrCreateRegion(
                level: Region::LEVEL_KABUPATEN,
                name: $formattedName,
                code: $code,
                parentId: null,
                kabupatenId: null,
                kecamatanId: null,
                kelurahanId: null,
                byKey: $byKey,
                byCode: $byCode,
            );

            $stats['kabupaten'][$created ? 'created' : 'existing']++;
            $kabupatenModels[$code] = $kabModel;
        }

        $districtResponses = Http::pool(function (Pool $pool) use ($kabupatenModels) {
            foreach (array_keys($kabupatenModels) as $regCode) {
                $pool->as((string) $regCode)->timeout(20)->get(self::BASE_URL."/districts/{$regCode}.json");
            }
        });

        // 2. Sinkron Kecamatan & siapkan request Kelurahan/Desa paralel.
        $kecamatanModels = [];
        foreach ($kabupatenModels as $regCode => $kabModel) {
            $resp = $districtResponses[(string) $regCode] ?? null;
            if (! $resp || ! $resp->successful() || ! is_array($resp->json())) {
                continue;
            }

            $kabId = (string) $kabModel->_id;
            foreach ($resp->json() as $dist) {
                $distCode = (string) ($dist['id'] ?? '');
                $rawDistName = (string) ($dist['name'] ?? '');
                if ($distCode === '' || $rawDistName === '') {
                    continue;
                }

                $formattedDistName = 'Kecamatan '.Str::title(mb_strtolower($rawDistName));
                [$kecModel, $created] = $this->findOrCreateRegion(
                    level: Region::LEVEL_KECAMATAN,
                    name: $formattedDistName,
                    code: $distCode,
                    parentId: $kabId,
                    kabupatenId: $kabId,
                    kecamatanId: null,
                    kelurahanId: null,
                    byKey: $byKey,
                    byCode: $byCode,
                );

                $stats['kecamatan'][$created ? 'created' : 'existing']++;
                $kecamatanModels[$distCode] = [
                    'model' => $kecModel,
                    'kab_id' => $kabId,
                ];
            }
        }

        // Ambil Kelurahan/Desa secara paralel per batch agar aman terhadap koneksi HTTP.
        foreach (array_chunk(array_keys($kecamatanModels), 20, true) as $chunk) {
            $villageResponses = Http::pool(function (Pool $pool) use ($chunk) {
                foreach ($chunk as $distCode) {
                    $pool->as((string) $distCode)->timeout(20)->get(self::BASE_URL."/villages/{$distCode}.json");
                }
            });

            foreach ($chunk as $distCode) {
                $resp = $villageResponses[(string) $distCode] ?? null;
                if (! $resp || ! $resp->successful() || ! is_array($resp->json())) {
                    continue;
                }

                $kecInfo = $kecamatanModels[$distCode];
                $kecId = (string) $kecInfo['model']->_id;
                $kabId = $kecInfo['kab_id'];

                foreach ($resp->json() as $vil) {
                    $vilCode = (string) ($vil['id'] ?? '');
                    $rawVilName = (string) ($vil['name'] ?? '');
                    if ($vilCode === '' || $rawVilName === '') {
                        continue;
                    }

                    $formattedVilName = 'Desa '.Str::title(mb_strtolower($rawVilName));
                    [, $created] = $this->findOrCreateRegion(
                        level: Region::LEVEL_KELURAHAN,
                        name: $formattedVilName,
                        code: $vilCode,
                        parentId: $kecId,
                        kabupatenId: $kabId,
                        kecamatanId: $kecId,
                        kelurahanId: null,
                        byKey: $byKey,
                        byCode: $byCode,
                    );

                    $stats['kelurahan'][$created ? 'created' : 'existing']++;
                }
            }
        }

        return $stats;
    }

    /**
     * @param  array<string, Region>  $byKey
     * @param  array<string, Region>  $byCode
     * @return array{0: Region, 1: bool}
     */
    private function findOrCreateRegion(
        string $level,
        string $name,
        string $code,
        ?string $parentId,
        ?string $kabupatenId,
        ?string $kecamatanId,
        ?string $kelurahanId,
        array &$byKey,
        array &$byCode,
    ): array {
        $codeKey = $level.':'.$code;
        if (isset($byCode[$codeKey])) {
            return [$byCode[$codeKey], false];
        }

        $key = $this->makeKey($level, $parentId, $name);
        if (isset($byKey[$key])) {
            $existing = $byKey[$key];
            if (! $existing->code && $code !== '') {
                $existing->update(['code' => $code]);
            }
            $byCode[$codeKey] = $existing;

            return [$existing, false];
        }

        $created = Region::create([
            'name' => $name,
            'level' => $level,
            'parent_id' => $parentId,
            'code' => $code,
            'kabupaten_id' => $kabupatenId,
            'kecamatan_id' => $kecamatanId,
            'kelurahan_id' => $kelurahanId,
        ]);

        $byKey[$key] = $created;
        $byCode[$codeKey] = $created;

        return [$created, true];
    }

    private function makeKey(string $level, ?string $parentId, string $name): string
    {
        return $level.'|'.($parentId ?? '').'|'.Region::normalizeName($name, $level);
    }

    private function formatRegencyName(string $raw): string
    {
        $titled = Str::title(mb_strtolower(trim($raw)));

        return str_replace('Karang Asem', 'Karangasem', $titled);
    }
}
