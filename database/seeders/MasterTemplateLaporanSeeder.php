<?php

namespace Database\Seeders;

use App\Models\MasterTemplateLaporan;
use Illuminate\Database\Seeder;

class MasterTemplateLaporanSeeder extends Seeder
{
    /**
     * Seed template narasi awal untuk bagian-bagian Laporan Audit Internal SMKP.
     * Seluruh entri ditandai is_verified = false agar ditinjau & diverifikasi oleh Administrator.
     */
    public function run(): void
    {
        foreach (MasterTemplateLaporan::defaultTemplates() as $item) {
            MasterTemplateLaporan::firstOrCreate(
                ['bagian' => $item['bagian']],
                array_merge($item, [
                    'is_active'   => true,
                    'is_verified' => false,
                ])
            );
        }
    }
}
