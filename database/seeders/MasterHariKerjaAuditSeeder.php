<?php

namespace Database\Seeders;

use App\Models\MasterHariKerjaAudit;
use Illuminate\Database\Seeder;

class MasterHariKerjaAuditSeeder extends Seeder
{
    /**
     * Seed 33 rentang acuan Waktu Audit (hari kerja auditor) Tahap I dan Tahap II
     * berdasarkan tabel acuan Kepdirjen Minerba 185.K/37.04/DJB/2019.
     */
    public function run(): void
    {
        $sumber = 'Kepdirjen Minerba 185.K/37.04/DJB/2019';

        $rows = [
            ['jumlah_min' => 1,     'jumlah_max' => 5,     'hari_tinggi' => 3.0,  'hari_menengah' => 2.5,  'hari_rendah' => 2.5],
            ['jumlah_min' => 6,     'jumlah_max' => 10,    'hari_tinggi' => 3.5,  'hari_menengah' => 3.0,  'hari_rendah' => 3.0],
            ['jumlah_min' => 11,    'jumlah_max' => 15,    'hari_tinggi' => 4.5,  'hari_menengah' => 3.5,  'hari_rendah' => 3.0],
            ['jumlah_min' => 16,    'jumlah_max' => 25,    'hari_tinggi' => 5.5,  'hari_menengah' => 4.5,  'hari_rendah' => 3.5],
            ['jumlah_min' => 26,    'jumlah_max' => 45,    'hari_tinggi' => 7.0,  'hari_menengah' => 5.5,  'hari_rendah' => 4.0],
            ['jumlah_min' => 46,    'jumlah_max' => 65,    'hari_tinggi' => 8.0,  'hari_menengah' => 6.0,  'hari_rendah' => 4.5],
            ['jumlah_min' => 66,    'jumlah_max' => 85,    'hari_tinggi' => 9.0,  'hari_menengah' => 7.0,  'hari_rendah' => 5.0],
            ['jumlah_min' => 86,    'jumlah_max' => 125,   'hari_tinggi' => 11.0, 'hari_menengah' => 8.0,  'hari_rendah' => 5.5],
            ['jumlah_min' => 126,   'jumlah_max' => 175,   'hari_tinggi' => 12.0, 'hari_menengah' => 9.0,  'hari_rendah' => 6.0],
            ['jumlah_min' => 176,   'jumlah_max' => 275,   'hari_tinggi' => 13.0, 'hari_menengah' => 10.0, 'hari_rendah' => 7.0],
            ['jumlah_min' => 276,   'jumlah_max' => 425,   'hari_tinggi' => 15.0, 'hari_menengah' => 11.0, 'hari_rendah' => 8.0],
            ['jumlah_min' => 426,   'jumlah_max' => 625,   'hari_tinggi' => 16.0, 'hari_menengah' => 12.0, 'hari_rendah' => 9.0],
            ['jumlah_min' => 626,   'jumlah_max' => 875,   'hari_tinggi' => 17.0, 'hari_menengah' => 13.0, 'hari_rendah' => 10.0],
            ['jumlah_min' => 876,   'jumlah_max' => 1175,  'hari_tinggi' => 19.0, 'hari_menengah' => 15.0, 'hari_rendah' => 11.0],
            ['jumlah_min' => 1176,  'jumlah_max' => 1550,  'hari_tinggi' => 20.0, 'hari_menengah' => 16.0, 'hari_rendah' => 12.0],
            ['jumlah_min' => 1551,  'jumlah_max' => 2025,  'hari_tinggi' => 21.0, 'hari_menengah' => 17.0, 'hari_rendah' => 12.0],
            ['jumlah_min' => 2026,  'jumlah_max' => 2675,  'hari_tinggi' => 23.0, 'hari_menengah' => 18.0, 'hari_rendah' => 13.0],
            ['jumlah_min' => 2676,  'jumlah_max' => 3450,  'hari_tinggi' => 25.0, 'hari_menengah' => 19.0, 'hari_rendah' => 14.0],
            ['jumlah_min' => 3451,  'jumlah_max' => 4350,  'hari_tinggi' => 27.0, 'hari_menengah' => 20.0, 'hari_rendah' => 15.0],
            ['jumlah_min' => 4351,  'jumlah_max' => 5450,  'hari_tinggi' => 28.0, 'hari_menengah' => 21.0, 'hari_rendah' => 16.0],
            ['jumlah_min' => 5451,  'jumlah_max' => 6800,  'hari_tinggi' => 30.0, 'hari_menengah' => 23.0, 'hari_rendah' => 17.0],
            ['jumlah_min' => 6801,  'jumlah_max' => 8500,  'hari_tinggi' => 32.0, 'hari_menengah' => 25.0, 'hari_rendah' => 19.0],
            ['jumlah_min' => 8501,  'jumlah_max' => 10700, 'hari_tinggi' => 34.0, 'hari_menengah' => 27.0, 'hari_rendah' => 20.0],
            ['jumlah_min' => 10701, 'jumlah_max' => 12950, 'hari_tinggi' => 35.0, 'hari_menengah' => 29.0, 'hari_rendah' => 21.0],
            ['jumlah_min' => 12951, 'jumlah_max' => 15300, 'hari_tinggi' => 37.0, 'hari_menengah' => 31.0, 'hari_rendah' => 22.0],
            ['jumlah_min' => 15301, 'jumlah_max' => 17800, 'hari_tinggi' => 39.0, 'hari_menengah' => 33.0, 'hari_rendah' => 23.0],
            ['jumlah_min' => 17801, 'jumlah_max' => 20500, 'hari_tinggi' => 41.0, 'hari_menengah' => 35.0, 'hari_rendah' => 25.0],
            ['jumlah_min' => 20501, 'jumlah_max' => 23250, 'hari_tinggi' => 42.0, 'hari_menengah' => 36.0, 'hari_rendah' => 26.0],
            ['jumlah_min' => 23251, 'jumlah_max' => 26250, 'hari_tinggi' => 44.0, 'hari_menengah' => 38.0, 'hari_rendah' => 27.0],
            ['jumlah_min' => 26251, 'jumlah_max' => 29250, 'hari_tinggi' => 46.0, 'hari_menengah' => 40.0, 'hari_rendah' => 29.0],
            ['jumlah_min' => 29251, 'jumlah_max' => 32450, 'hari_tinggi' => 48.0, 'hari_menengah' => 42.0, 'hari_rendah' => 30.0],
            ['jumlah_min' => 32451, 'jumlah_max' => 35700, 'hari_tinggi' => 49.0, 'hari_menengah' => 43.0, 'hari_rendah' => 31.0],
            ['jumlah_min' => 35701, 'jumlah_max' => 39050, 'hari_tinggi' => 51.0, 'hari_menengah' => 45.0, 'hari_rendah' => 33.0],
        ];

        foreach ($rows as $row) {
            MasterHariKerjaAudit::updateOrCreate(
                [
                    'jumlah_min' => $row['jumlah_min'],
                    'jumlah_max' => $row['jumlah_max'],
                ],
                [
                    'hari_tinggi'   => $row['hari_tinggi'],
                    'hari_menengah' => $row['hari_menengah'],
                    'hari_rendah'   => $row['hari_rendah'],
                    'is_verified'   => true,
                    'sumber'        => $sumber,
                ]
            );
        }
    }
}
