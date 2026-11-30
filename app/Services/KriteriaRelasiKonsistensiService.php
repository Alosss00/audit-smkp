<?php

namespace App\Services;

use App\Models\AuditSesi;
use App\Models\Kriteria;
use App\Models\KriteriaRelasi;
use Illuminate\Support\Collection;

class KriteriaRelasiKonsistensiService
{
    /**
     * Metadata dari Sheet 3 (Catatan) Matriks Hubungan Antar Elemen SMKP.
     */
    public const CATATAN_MATRIKS = [
        'basis'     => 'Formulir Kriteria Audit SMKP TT-MGT-FRS-026B, revisi 01, tanggal terbit 07 Mei 2025.',
        'tujuan'    => 'Membantu auditor/penanggung jawab menelusuri hubungan antar-elemen saat memeriksa bukti, temuan, akar masalah, dan tindak lanjut.',
        'status'    => 'Pemetaan ini adalah hubungan operasional berdasarkan struktur checklist, bukan kutipan ketentuan yang menyatakan hubungan formal antar-elemen.',
        'cara_pakai'=> 'Gunakan kolom Berhubungan Dengan untuk cross-reference. Saat menemukan temuan pada satu elemen, telusuri elemen terkait untuk melihat kemungkinan dampak, bukti pendukung, dan kebutuhan tindak lanjut.',
        'contoh'    => 'II.2.4 -> IV.1 berarti pengendalian risiko harus dapat ditelusuri ke penerapan pengendalian dalam prosedur operasi/kerja; selanjutnya IV.1 -> V.2/V.1.4 dapat digunakan untuk memeriksa inspeksi dan pengukuran kinerja.',
    ];

    /**
     * Evaluasi ketidaksesuaian penilaian antar-elemen terkait untuk satu sesi audit.
     *
     * Mengembalikan array berindeks `kode_kriteria` (dan juga `kode_sub` jika relevan):
     * [
     *   'I.1' => [
     *     'kode' => 'I.1',
     *     'items' => [
     *       [
     *         'kode_terkait' => 'I.2',
     *         'jenis_relasi' => 'kunci'|'referensi',
     *         'nilai_sendiri' => 1.0,
     *         'maks_sendiri' => 4.0,
     *         'nilai_terkait' => 4.0,
     *         'maks_terkait' => 4.0,
     *         'deskripsi' => '...',
     *         'pesan' => '...',
     *       ],
     *     ],
     *     'ringkasan' => 'Ketidaksesuaian penilaian dengan I.2 (nilai 4/4, sedangkan I.1 bernilai 1/4).',
     *   ],
     * ]
     */
    public function evaluateByKode(AuditSesi $sesi): array
    {
        $details = $sesi->relationLoaded('auditDetails')
            ? $sesi->auditDetails
            : $sesi->auditDetails()->with('kriteria.subElemen')->get();

        // Ensure kriteria and subElemen are always eager-loaded (strict lazy-loading safe)
        if ($details->isNotEmpty()) {
            $details->loadMissing('kriteria.subElemen');
        }

        // 1. Build per-kriteria score map & sub-elemen child mapping
        $kriteriaScores = [];
        $subChildren = [];

        foreach ($details as $detail) {
            $kriteria = $detail->kriteria;
            if (! $kriteria) {
                continue;
            }

            $kode = trim((string) $kriteria->kode_kriteria);
            $kodeSub = $kriteria->subElemen ? trim((string) $kriteria->subElemen->kode_sub) : null;
            $maks = (float) ($kriteria->nilai_maksimal ?: 4);
            $isNa = (bool) $detail->is_na;
            $nilai = $isNa ? 0.0 : (float) $detail->nilai;
            $rasio = ($maks > 0 && ! $isNa) ? ($nilai / $maks) : 0.0;

            $kriteriaScores[$kode] = [
                'kriteria_id' => (int) $kriteria->id,
                'kode'        => $kode,
                'kode_sub'    => $kodeSub,
                'nilai'       => $nilai,
                'maks'        => $maks,
                'is_na'       => $isNa,
                'rasio'       => $rasio,
            ];

            if ($kodeSub && $kodeSub !== $kode) {
                $subChildren[$kodeSub][] = $kode;
            }
        }

        // 2. Build aggregate score map for Sub-Elemen codes (e.g. III.2, IV.1..IV.5, II.2, V.1)
        $nodeScores = $kriteriaScores;
        foreach ($subChildren as $kodeSub => $childKodes) {
            if (isset($nodeScores[$kodeSub])) {
                continue;
            }
            $sumNilai = 0.0;
            $sumMaks = 0.0;
            $activeCount = 0;

            foreach ($childKodes as $ck) {
                $c = $kriteriaScores[$ck];
                if (! $c['is_na']) {
                    $sumNilai += $c['nilai'];
                    $sumMaks += $c['maks'];
                    $activeCount++;
                }
            }

            $nodeScores[$kodeSub] = [
                'kriteria_id' => null,
                'kode'        => $kodeSub,
                'kode_sub'    => $kodeSub,
                'nilai'       => $sumNilai,
                'maks'        => $sumMaks,
                'is_na'       => $activeCount === 0,
                'rasio'       => $sumMaks > 0 ? ($sumNilai / $sumMaks) : 0.0,
                'is_sub'      => true,
            ];
        }

        // 3. Load all inter-element relations (kunci prioritized before referensi)
        $relations = KriteriaRelasi::orderByRaw("CASE WHEN jenis_relasi = 'kunci' THEN 0 ELSE 1 END")
            ->get();

        // Store warnings per node code, keyed by partner code to avoid duplicates
        $warningsMap = [];

        foreach ($relations as $rel) {
            $asal = trim((string) $rel->kriteria_asal_kode);
            $tujuan = trim((string) $rel->kriteria_tujuan_kode);
            $jenis = $rel->jenis_relasi === 'kunci' ? 'kunci' : 'referensi';

            if ($asal === '' || $tujuan === '' || $asal === $tujuan) {
                continue;
            }

            $scoreAsal = $nodeScores[$asal] ?? null;
            $scoreTujuan = $nodeScores[$tujuan] ?? null;

            if (! $scoreAsal || ! $scoreTujuan) {
                continue;
            }

            if ($scoreAsal['is_na'] || $scoreTujuan['is_na']) {
                continue;
            }

            if (! $this->isInconsistentPair($scoreAsal, $scoreTujuan, $jenis)) {
                continue;
            }

            $desc = trim((string) ($rel->deskripsi_keterkaitan ?? ''));

            // Register warning on asal -> references tujuan
            $this->registerWarning($warningsMap, $asal, $scoreAsal, $tujuan, $scoreTujuan, $jenis, $desc, $subChildren);

            // Register reciprocal warning on tujuan -> references asal
            $this->registerWarning($warningsMap, $tujuan, $scoreTujuan, $asal, $scoreAsal, $jenis, $desc, $subChildren);
        }

        // 4. Format final output with concise summary text
        $result = [];
        foreach ($warningsMap as $kode => $partners) {
            $items = array_values($partners);

            // Sort: kunci first, then code naturally
            usort($items, function ($a, $b) {
                if ($a['jenis_relasi'] !== $b['jenis_relasi']) {
                    return $a['jenis_relasi'] === 'kunci' ? -1 : 1;
                }
                return strnatcmp($a['kode_terkait'], $b['kode_terkait']);
            });

            $parts = [];
            foreach (array_slice($items, 0, 3) as $it) {
                $tag = $it['jenis_relasi'] === 'kunci' ? ' [Kunci]' : '';
                $parts[] = sprintf(
                    '%s (nilai %s/%s vs %s: %s/%s)%s',
                    $it['kode_terkait'],
                    $this->formatNum($it['nilai_terkait']),
                    $this->formatNum($it['maks_terkait']),
                    $kode,
                    $this->formatNum($it['nilai_sendiri']),
                    $this->formatNum($it['maks_sendiri']),
                    $tag
                );
            }

            $extra = count($items) > 3 ? ' (+' . (count($items) - 3) . ' elemen terkait lainnya)' : '';
            $ringkasan = 'Ketidaksesuaian penilaian dengan ' . implode('; ', $parts) . $extra . '.';

            $result[$kode] = [
                'kode'      => $kode,
                'items'     => $items,
                'ringkasan' => $ringkasan,
                'count'     => count($items),
            ];
        }

        return $result;
    }

    /**
     * Evaluate and return warnings keyed by kriteria_id for Matrix view convenience.
     */
    public function evaluateByKriteriaId(AuditSesi $sesi): array
    {
        $byKode = $this->evaluateByKode($sesi);
        $kriterias = Kriteria::pluck('kode_kriteria', 'id');

        $byId = [];
        foreach ($kriterias as $id => $kode) {
            $kodeTrim = trim((string) $kode);
            if (isset($byKode[$kodeTrim])) {
                $byId[(int) $id] = $byKode[$kodeTrim];
            }
        }

        return $byId;
    }

    /**
     * Build lightweight JSON-serializable relation graph for client-side live evaluation in Matrix UI.
     */
    public function getClientGraphPayload(): array
    {
        $relations = KriteriaRelasi::select([
            'kriteria_asal_kode',
            'kriteria_tujuan_kode',
            'jenis_relasi',
        ])
            ->orderByRaw("CASE WHEN jenis_relasi = 'kunci' THEN 0 ELSE 1 END")
            ->get()
            ->map(fn ($r) => [
                'a' => trim((string) $r->kriteria_asal_kode),
                't' => trim((string) $r->kriteria_tujuan_kode),
                'j' => $r->jenis_relasi === 'kunci' ? 'k' : 'r',
            ])
            ->values()
            ->all();

        return [
            'relations' => $relations,
            'catatan'   => self::CATATAN_MATRIKS,
        ];
    }

    /**
     * Determine whether an upstream (asal) -> downstream (tujuan) score pair is inconsistent.
     *
     * Rules:
     * - Hubungan Kunci (Sheet 2, 19 pasangan):
     *   Upstream rendah & downstream jauh lebih tinggi:
     *   (rasio_tujuan - rasio_asal >= 0.50) DAN (rasio_tujuan >= 0.50).
     *   Contoh: I.1 = 1/4 (25%) & I.2 = 4/4 (100%) -> selisih 75% -> WARNING.
     *   Contoh: I.1 = 0/4 (0%) & I.2 = 3/4 (75%) -> selisih 75% -> WARNING.
     * - Hubungan Referensi (Sheet 1, 699 pasangan):
     *   Kedua elemen sudah terisi (> 0) DAN salah satu rendah (<= 25%) sementara pasangannya tinggi (>= 75%),
     *   sehingga selisih rasio >= 0.50.
     *   Contoh: I.1 = 1/4 (25%) & I.3 = 4/4 (100%) -> WARNING.
     */
    protected function isInconsistentPair(array $asal, array $tujuan, string $jenis): bool
    {
        $rasioAsal = (float) $asal['rasio'];
        $rasioTujuan = (float) $tujuan['rasio'];

        if ($jenis === 'kunci') {
            return $rasioTujuan >= 0.50 && ($rasioTujuan - $rasioAsal) >= 0.50;
        }

        // Referensi: require both sides scored > 0 to avoid noisy alerts while filling a fresh form
        if ((float) $asal['nilai'] <= 0 || (float) $tujuan['nilai'] <= 0) {
            return false;
        }

        return ($rasioAsal <= 0.25 && $rasioTujuan >= 0.75)
            || ($rasioTujuan <= 0.25 && $rasioAsal >= 0.75);
    }

    /**
     * Register warning on target node and propagate to child criteria if node is a Sub-Elemen.
     */
    protected function registerWarning(
        array &$warningsMap,
        string $selfKode,
        array $selfScore,
        string $partnerKode,
        array $partnerScore,
        string $jenis,
        string $desc,
        array $subChildren
    ): void {
        $entry = [
            'kode_terkait'  => $partnerKode,
            'jenis_relasi'  => $jenis,
            'nilai_sendiri' => $selfScore['nilai'],
            'maks_sendiri'  => $selfScore['maks'],
            'nilai_terkait' => $partnerScore['nilai'],
            'maks_terkait'  => $partnerScore['maks'],
            'deskripsi'     => $desc,
        ];

        $this->mergePartnerEntry($warningsMap, $selfKode, $partnerKode, $entry);

        // If selfKode is a Sub-Elemen with child criteria (e.g. III.2 -> III.2.1..III.2.3, IV.1 -> IV.1.1..),
        // propagate the warning to each active child criteria so it shows in Matrix, PDF, and Excel.
        if (! empty($subChildren[$selfKode])) {
            foreach ($subChildren[$selfKode] as $childKode) {
                $this->mergePartnerEntry($warningsMap, $childKode, $partnerKode, $entry);
            }
        }
    }

    /**
     * Merge partner entry, prioritizing 'kunci' over 'referensi'.
     */
    protected function mergePartnerEntry(array &$warningsMap, string $targetKode, string $partnerKode, array $entry): void
    {
        if (! isset($warningsMap[$targetKode][$partnerKode])) {
            $warningsMap[$targetKode][$partnerKode] = $entry;
            return;
        }

        // Upgrade referensi -> kunci if a kunci relation exists for the same pair
        if ($warningsMap[$targetKode][$partnerKode]['jenis_relasi'] !== 'kunci' && $entry['jenis_relasi'] === 'kunci') {
            $warningsMap[$targetKode][$partnerKode] = $entry;
        }
    }

    protected function formatNum(float $num): string
    {
        return fmod($num, 1.0) === 0.0 ? (string) (int) $num : number_format($num, 1);
    }
}
