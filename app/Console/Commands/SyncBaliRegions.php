<?php

namespace App\Console\Commands;

use App\Services\BaliRegionSyncService;
use Illuminate\Console\Command;

class SyncBaliRegions extends Command
{
    protected $signature = 'regions:sync-bali';

    protected $description = 'Sinkronkan data Kabupaten/Kota, Kecamatan, dan Kelurahan/Desa se-Bali dari API Emsifa';

    public function handle(BaliRegionSyncService $syncService): int
    {
        $this->info('Mengambil data wilayah Bali dari API Emsifa...');

        $stats = $syncService->sync();

        $this->table(
            ['Level', 'Ditambahkan', 'Sudah Ada'],
            [
                ['Kabupaten / Kota', $stats['kabupaten']['created'], $stats['kabupaten']['existing']],
                ['Kecamatan', $stats['kecamatan']['created'], $stats['kecamatan']['existing']],
                ['Kelurahan / Desa', $stats['kelurahan']['created'], $stats['kelurahan']['existing']],
            ]
        );

        $this->info('Sinkronisasi wilayah Bali selesai.');

        return self::SUCCESS;
    }
}
