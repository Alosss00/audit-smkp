<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kriteria;
use App\Models\KriteriaRelasi;
use Illuminate\Http\JsonResponse;

/**
 * KriteriaRelasiController
 *
 * Menyediakan endpoint API untuk mengambil data relasi antar kriteria SMKP
 * (mencakup relasi langsung pada kode kriteria maupun warisan dari Sub-Elemen induk).
 */
class KriteriaRelasiController extends Controller
{
    /**
     * GET /api/kriteria/{kode}/relasi
     */
    public function show(string $kode): JsonResponse
    {
        $kodeDecoded = trim(urldecode($kode));
        $lookupCodes = [$kodeDecoded];

        // Sertakan kode_sub induk agar kriteria seperti III.2.1..III.2.3 & IV.1.1.. tetap terhubung
        $kriteria = Kriteria::with('subElemen')->where('kode_kriteria', $kodeDecoded)->first();
        if ($kriteria && $kriteria->subElemen) {
            $kodeSub = trim((string) $kriteria->subElemen->kode_sub);
            if ($kodeSub !== '' && ! in_array($kodeSub, $lookupCodes, true)) {
                $lookupCodes[] = $kodeSub;
            }
        }

        $relasi = KriteriaRelasi::whereIn('kriteria_asal_kode', $lookupCodes)
            ->orderBy('jenis_relasi')
            ->orderBy('kriteria_tujuan_kode')
            ->get(['kriteria_asal_kode', 'kriteria_tujuan_kode', 'jenis_relasi', 'deskripsi_keterkaitan'])
            ->unique(fn ($r) => $r->jenis_relasi . '|' . $r->kriteria_tujuan_kode)
            ->values();

        $grouped = $relasi->groupBy('jenis_relasi');

        return response()->json([
            'kode'      => $kodeDecoded,
            'kunci'     => $grouped->get('kunci', collect())
                ->map(fn ($r) => [
                    'kriteria_tujuan_kode'  => $r->kriteria_tujuan_kode,
                    'deskripsi_keterkaitan' => $r->deskripsi_keterkaitan,
                ])->values(),
            'referensi' => $grouped->get('referensi', collect())
                ->map(fn ($r) => [
                    'kriteria_tujuan_kode'  => $r->kriteria_tujuan_kode,
                    'deskripsi_keterkaitan' => $r->deskripsi_keterkaitan,
                ])->values(),
            'total'     => $relasi->count(),
        ]);
    }
}