<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AuditSesiExport;
use App\Http\Controllers\Controller;
use App\Models\AuditDetail;
use App\Models\AuditLog;
use App\Models\AuditSesi;
use App\Models\Elemen;
use App\Models\Kriteria;
use App\Models\Perusahaan;
use App\Models\Pica;
use App\Services\GatingRuleService;
use App\Services\KriteriaRelasiKonsistensiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditSesiAdminController extends Controller
{
    /**
     * Display listing of all audit sessions for Administrator.
     */
    public function index(Request $request): View
    {
        $query = AuditSesi::with(['user', 'perusahaan'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('perusahaan_id')) {
            $query->where('perusahaan_id', $request->perusahaan_id);
        } elseif ($request->filled('area_selection')) {
            $sel = $request->area_selection;
            $pId = str_starts_with($sel, 'p:') ? substr($sel, 2) : $sel;
            $query->where('perusahaan_id', $pId);
        }

        $auditSesis = $query->paginate(10);
        $trashedSesis = AuditSesi::onlyTrashed()->with(['user', 'perusahaan'])->latest()->get();
        $perusahaans = Perusahaan::where('is_active', true)->orderBy('nama_perusahaan')->get();

        return view('admin.audit-sesi.index', compact('auditSesis', 'trashedSesis', 'perusahaans'));
    }

    /**
     * Display list of audit sessions grouped by company for a specific workflow step (1, 2, 3, 5, 6).
     */
    public function daftarPerLangkah(Request $request, string $langkah): View
    {
        $stepMetaMap = [
            'tahap-awal' => [
                'no'           => 1,
                'judul'        => '1. Tahap Awal Audit',
                'deskripsi'    => 'Pilih sesi audit pada masing-masing perusahaan untuk menyusun atau meninjau Dokumen Tahap Awal (TT-MGT-FRS-026L).',
                'icon'         => 'bi-journal-bookmark',
                'badge_class'  => 'bg-primary',
                'button_label' => 'Buka Tahap Awal',
                'button_icon'  => 'bi-journal-bookmark-fill',
                'button_class' => 'btn-primary',
                'target_route' => 'admin.audit-sesi.tahap-awal',
            ],
            'matriks' => [
                'no'           => 2,
                'judul'        => '2. Matriks Penilaian Audit SMKP',
                'deskripsi'    => 'Pilih sesi audit pada masing-masing perusahaan untuk mengisi atau meninjau Matriks Penilaian Kriteria SMKP.',
                'icon'         => 'bi-grid-3x3-gap',
                'badge_class'  => 'bg-danger',
                'button_label' => 'Buka Matriks Penilaian',
                'button_icon'  => 'bi-pencil-square',
                'button_class' => 'btn-danger',
                'target_route' => 'admin.audit-sesi.matrix',
            ],
            'kesesuaian' => [
                'no'           => 3,
                'judul'        => '3. Formulir Kesesuaian Audit',
                'deskripsi'    => 'Pilih sesi audit pada masing-masing perusahaan untuk melihat atau mencetak Formulir Kesesuaian (TT-MGT-FRS-026E).',
                'icon'         => 'bi-patch-check',
                'badge_class'  => 'bg-success',
                'button_label' => 'Lihat Kesesuaian',
                'button_icon'  => 'bi-patch-check-fill',
                'button_class' => 'btn-success',
                'target_route' => 'admin.audit-sesi.cetak-kesesuaian',
            ],
            'pica' => [
                'no'           => 4,
                'judul'        => '4. Ketidaksesuaian & PICA',
                'deskripsi'    => 'Pilih sesi audit pada masing-masing perusahaan untuk mengelola temuan ketidaksesuaian, tindak lanjut PICA, atau mencetak formulir PICA.',
                'icon'         => 'bi-exclamation-triangle',
                'badge_class'  => 'bg-warning text-dark',
                'button_label' => 'Buka PICA',
                'button_icon'  => 'bi-tools',
                'button_class' => 'btn-warning text-dark',
                'target_route' => 'admin.pica.index',
            ],
            'rekap' => [
                'no'           => 5,
                'judul'        => '5. Rekap Hasil Audit SMKP',
                'deskripsi'    => 'Pilih sesi audit pada masing-masing perusahaan untuk melihat rekap nilai per elemen, cetak PDF, atau export Excel.',
                'icon'         => 'bi-bar-chart-line',
                'badge_class'  => 'bg-info text-dark',
                'button_label' => 'Buka Rekap',
                'button_icon'  => 'bi-bar-chart-line-fill',
                'button_class' => 'btn-info text-dark',
                'target_route' => 'admin.audit-sesi.rekap',
            ],
            'laporan' => [
                'no'           => 6,
                'judul'        => '6. Laporan Audit Internal SMKP',
                'deskripsi'    => 'Pilih sesi audit pada masing-masing perusahaan untuk menyusun, meninjau, mengesahkan, atau mencetak Laporan Audit.',
                'icon'         => 'bi-file-earmark-check',
                'badge_class'  => 'bg-dark',
                'button_label' => 'Buka Laporan',
                'button_icon'  => 'bi-file-earmark-text-fill',
                'button_class' => 'btn-dark',
                'target_route' => 'admin.audit-sesi.laporan.show',
            ],
        ];

        $meta = $stepMetaMap[$langkah] ?? abort(404);

        $query = AuditSesi::with(['perusahaan', 'user', 'tahapAwal'])
            ->orderByDesc('tahun_periode')
            ->latest('id');

        if ($request->filled('perusahaan_id')) {
            $query->where('perusahaan_id', $request->perusahaan_id);
        }
        if ($request->filled('tahun_periode')) {
            $query->where('tahun_periode', $request->tahun_periode);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sesis = $query->get();
        $totalSesi = $sesis->count();

        $groupedByPerusahaan = $sesis
            ->groupBy(fn ($s) => $s->perusahaan?->nama_perusahaan ?? ($s->area_audit ?: 'Perusahaan Lainnya'))
            ->sortByDesc(function ($group) {
                $latest = $group->sortByDesc(fn ($s) => sprintf(
                    '%010d-%04d-%010d',
                    $s->created_at ? $s->created_at->timestamp : 0,
                    (int) ($s->tahun_periode ?? 0),
                    (int) $s->id
                ))->first();

                return sprintf(
                    '%010d-%04d-%010d',
                    $latest && $latest->created_at ? $latest->created_at->timestamp : 0,
                    (int) ($latest->tahun_periode ?? 0),
                    (int) ($latest->id ?? 0)
                );
            });

        $perusahaans = Perusahaan::where('is_active', true)->orderBy('nama_perusahaan')->get();
        $tahunPeriodes = AuditSesi::select('tahun_periode')
            ->whereNotNull('tahun_periode')
            ->distinct()
            ->pluck('tahun_periode')
            ->sortDesc()
            ->values();

        return view('admin.audit-sesi.daftar-langkah', compact(
            'langkah',
            'meta',
            'groupedByPerusahaan',
            'perusahaans',
            'tahunPeriodes',
            'totalSesi'
        ));
    }

    /**
     * Show the form for creating a new audit session.
     */
    public function create(): View
    {
        $perusahaans = Perusahaan::where('is_active', true)->orderBy('nama_perusahaan')->get();
        return view('admin.audit-sesi.create', compact('perusahaans'));
    }

    /**
     * Store a newly created audit session.
     */
    public function store(Request $request): RedirectResponse
    {
        // Support both perusahaan_id directly or area_selection
        if ($request->filled('area_selection') && !$request->filled('perusahaan_id')) {
            $sel = $request->area_selection;
            $request->merge([
                'perusahaan_id' => str_starts_with($sel, 'p:') ? substr($sel, 2) : $sel,
            ]);
        }

        $request->validate([
            'perusahaan_id'   => 'required|exists:perusahaans,id',
            'tahun_periode'   => 'required|integer|min:2000|max:2100',
            'tanggal_mulai'   => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ], [
            'perusahaan_id.required'          => 'Perusahaan area audit wajib dipilih.',
            'perusahaan_id.exists'            => 'Perusahaan yang dipilih tidak valid.',
            'tahun_periode.required'          => 'Tahun periode audit wajib dipilih.',
            'tahun_periode.integer'           => 'Tahun periode audit harus berupa angka tahun.',
            'tanggal_selesai.after_or_equal'  => 'Tanggal selesai sesi harus sama atau setelah tanggal mulai.',
        ]);

        $perusahaan = Perusahaan::findOrFail($request->perusahaan_id);
        $areaAudit  = $perusahaan->nama_perusahaan;
        $tglMulai   = $request->input('tanggal_mulai') ?: now()->toDateString();
        $tglSelesai = $request->input('tanggal_selesai') ?: now()->toDateString();

        DB::beginTransaction();
        try {
            $sesi = AuditSesi::create([
                'user_id'         => auth()->id(),
                'perusahaan_id'   => $perusahaan->id,
                'tahun_periode'   => (int) $request->tahun_periode,
                'tanggal_mulai'   => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'area_audit'      => $areaAudit,
                'status'          => 'draft',
                'skor_akhir'      => 0,
            ]);

            \App\Models\AuditTahapAwal::createEmptyForSesi($sesi);

            $subElemens = \App\Models\SubElemen::with('kriterias')->get();
            foreach ($subElemens as $sub) {
                $sub->syncDefaultKriteria();
            }

            $kriterias = Kriteria::with('subElemen')->get();
            foreach ($kriterias as $kriteria) {
                $isNaDefault = (bool) ($kriteria->is_na || ($kriteria->subElemen && $kriteria->subElemen->is_na));
                AuditDetail::create([
                    'audit_sesi_id' => $sesi->id,
                    'kriteria_id'   => $kriteria->id,
                    'nilai'         => 0,
                    'is_na'         => $isNaDefault,
                    'catatan'       => null,
                    'lampiran'      => null,
                ]);
            }

            AuditLog::create([
                'user_id'         => auth()->id(),
                'modul'           => 'Sesi Audit',
                'tindakan'        => "Membuat sesi audit baru: {$sesi->area_audit}",
                'data_lama'       => null,
                'data_baru'       => $sesi->toArray(),
                'waktu_perubahan' => now(),
            ]);

            DB::commit();

            return redirect()->route('admin.audit-sesi.tahap-awal', $sesi->id)
                ->with('success', 'Sesi audit baru berhasil dibuat! Silakan susun Dokumen Tahap Awal Audit (TT-MGT-FRS-026L).');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal membuat sesi audit: ' . $e->getMessage());
        }
    }

    /**
     * Display matrix scoring view for admin.
     */
    public function matrix(int|string $id): View
    {
        $sesi = AuditSesi::with(['user', 'perusahaan'])->findOrFail($id);

        $subElemens = \App\Models\SubElemen::with('kriterias')->get();
        foreach ($subElemens as $sub) {
            $sub->syncDefaultKriteria();
        }

        $existingDetailKriteriaIds = AuditDetail::where('audit_sesi_id', $sesi->id)->pluck('kriteria_id')->toArray();
        $missingKriterias = Kriteria::with('subElemen')->whereNotIn('id', $existingDetailKriteriaIds)->get();
        foreach ($missingKriterias as $k) {
            $isNaDefault = (bool) ($k->is_na || ($k->subElemen && $k->subElemen->is_na));
            AuditDetail::create([
                'audit_sesi_id' => $sesi->id,
                'kriteria_id'   => $k->id,
                'nilai'         => 0,
                'is_na'         => $isNaDefault,
                'catatan'       => null,
                'lampiran'      => null,
            ]);
        }

        $elemens = Elemen::with(['subElemens.kriterias' => function ($query) use ($sesi) {
            $query->with([
                'auditDetails' => function ($q) use ($sesi) {
                    $q->where('audit_sesi_id', $sesi->id);
                },
                'relasiKunci', // Relasi kunci (Sheet 2): banner & peringatan konsistensi
            ]);
        }])->orderBy('kode_elemen')->get();

        // Wariskan relasi KUNCI (Sheet 2) dari kode_sub induk (mis. IV.1 -> IV.1.1.., IV.2 -> IV.2.1..)
        $subCodes = $elemens->flatMap(fn ($e) => $e->subElemens->pluck('kode_sub'))->unique()->filter()->values();
        $subRelasiKunciByKode = \App\Models\KriteriaRelasi::whereIn('kriteria_asal_kode', $subCodes)
            ->where('jenis_relasi', 'kunci')
            ->get()
            ->groupBy('kriteria_asal_kode');

        foreach ($elemens as $el) {
            foreach ($el->subElemens as $sub) {
                $parentKunci = $subRelasiKunciByKode->get($sub->kode_sub);
                if (! $parentKunci || $parentKunci->isEmpty()) {
                    continue;
                }

                foreach ($sub->kriterias as $k) {
                    if ($k->kode_kriteria === $sub->kode_sub) {
                        continue;
                    }
                    $mergedKunci = $k->relasiKunci->concat($parentKunci)->unique('kriteria_tujuan_kode')->values();
                    $k->setRelation('relasiKunci', $mergedKunci);
                }
            }
        }

        $rekap = $sesi->getRekapPerElemen();

        $konsistensiService = app(KriteriaRelasiKonsistensiService::class);
        $relasiWarningsByKriteria = $konsistensiService->evaluateByKriteriaId($sesi);
        $relasiGraphPayload = $konsistensiService->getClientGraphPayload();

        // Cari data Matriks Penilaian tahun sebelumnya untuk perusahaan/area yang sama
        $prevMatrixData = [];
        $prevMatrixTahun = null;
        $tahunSaatIni = (int) ($sesi->tahun_periode ?? ($sesi->tanggal_mulai ? $sesi->tanggal_mulai->format('Y') : date('Y')));

        if ($tahunSaatIni > 0) {
            $prevSesiQuery = AuditSesi::query()
                ->where('id', '!=', $sesi->id)
                ->where('tahun_periode', '<', $tahunSaatIni)
                ->whereHas('auditDetails')
                ->orderByDesc('tahun_periode')
                ->orderByDesc('id');

            if ($sesi->perusahaan_id) {
                $prevSesiQuery->where('perusahaan_id', $sesi->perusahaan_id);
            } else {
                $prevSesiQuery->where('area_audit', $sesi->area_audit);
            }

            $prevSesi = $prevSesiQuery->first();
            if ($prevSesi) {
                $prevMatrixTahun = (string) ($prevSesi->tahun_periode ?? ($prevSesi->tanggal_mulai ? $prevSesi->tanggal_mulai->format('Y') : 'Sebelumnya'));
                $prevDetails = AuditDetail::where('audit_sesi_id', $prevSesi->id)->get();
                foreach ($prevDetails as $pd) {
                    $prevMatrixData[(string) $pd->kriteria_id] = [
                        'nilai'                 => (int) $pd->nilai,
                        'is_na'                 => (bool) $pd->is_na,
                        'catatans'              => $pd->catatan_array,
                        'dokumen_pendukung'     => (string) ($pd->dokumen_pendukung ?? ''),
                        'dokumen_pendukungs'    => $pd->dokumen_pendukung_array,
                        'narasumber_wawancara'  => (string) ($pd->narasumber_wawancara ?? ''),
                        'narasumber_wawancaras' => $pd->narasumber_wawancara_array,
                    ];
                }
            }
        }

        return view('auditor.audit.matrix', compact(
            'sesi',
            'elemens',
            'rekap',
            'relasiWarningsByKriteria',
            'relasiGraphPayload',
            'prevMatrixData',
            'prevMatrixTahun'
        ));
    }

    /**
     * Update matrix scores with AuditLog tracking.
     */
    public function updateMatrix(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);

        if ($sesi->status === 'selesai') {
            return back()->with('error', 'Sesi audit ini telah difinalisasi dan tidak dapat diubah lagi.');
        }

        $request->validate([
            'details'                  => 'nullable|array',
            'details.*.version'        => 'nullable|integer|min:1',
            'details.*.nilai'          => 'nullable|integer|min:0',
            'details.*.is_na'          => 'nullable|boolean',
            'details.*.catatan'        => 'nullable',
            'details.*.catatans'       => 'nullable|array',
            'details.*.catatans.*'     => 'nullable|string',
            'details.*.lampiran'       => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
            'details.*.lampirans'         => 'nullable|array',
            'details.*.lampirans.*'       => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
            'details.*.hapus_lampiran'      => 'nullable|array',
            'details.*.dokumen_pendukung'   => 'nullable|string',
            'details.*.dokumen_pendukungs'     => 'nullable|array',
            'details.*.dokumen_pendukungs.*'   => 'nullable|string|max:500',
            'details.*.narasumber_wawancara'   => 'nullable|string',
            'details.*.narasumber_wawancaras'  => 'nullable|array',
            'details.*.narasumber_wawancaras.*' => 'nullable|string|max:500',
        ]);

        $submittedDetails = is_array($request->input('details')) ? $request->input('details') : [];
        $submittedFiles = is_array($request->file('details')) ? $request->file('details') : [];
        foreach (array_keys($submittedFiles) as $fileDetailId) {
            if (! array_key_exists($fileDetailId, $submittedDetails)) {
                $submittedDetails[$fileDetailId] = [];
            }
        }
        if (empty($submittedDetails)) {
            if ($request->has('save_and_rekap')) {
                return redirect()->route('admin.audit-sesi.rekap', $sesi->id)
                    ->with('info', 'Tidak ada perubahan baru pada matriks penilaian.');
            }
            return back()->with('info', 'Tidak ada perubahan baru pada matriks penilaian.');
        }

        DB::beginTransaction();
        try {
            $changedDetails = [];
            $conflicts = [];

            // Lock only the submitted detail rows inside this transaction to prevent race conditions
            $submittedIds = array_map('intval', array_keys($submittedDetails));
            $existingDetails = AuditDetail::where('audit_sesi_id', $sesi->id)
                ->whereIn('id', $submittedIds)
                ->with(['kriteria', 'pica', 'updatedBy'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($submittedDetails as $detailId => $data) {
                $detail = $existingDetails->get((int) $detailId);
                if ($detail) {
                    $currentVersion = (int) ($detail->version ?: 1);
                    if (isset($data['version']) && $data['version'] !== '' && (int) $data['version'] !== $currentVersion) {
                        $conflicts[] = [
                            'kode_kriteria'   => $detail->kriteria?->kode_kriteria ?? ('#' . $detail->id),
                            'updated_by_name' => $detail->updatedBy?->name ?? 'Auditor lain',
                            'updated_at'      => $detail->updated_at ? $detail->updated_at->format('d/m/Y H:i:s') : '-',
                            'nilai_db'        => $detail->is_na ? 'N/A' : (string) $detail->nilai,
                        ];
                        continue;
                    }

                    $originalValues = $detail->getOriginal();

                    $isNa  = isset($data['is_na']) && $data['is_na'] == 1;
                    $nilai = $isNa ? 0 : (int) ($data['nilai'] ?? 0);
                    $max   = $detail->kriteria ? (int) $detail->kriteria->nilai_maksimal : 4;

                    if ($nilai > $max) {
                        $nilai = $max;
                    }

                    // Collect catatans (supports both array and single string)
                    $catatanList = [];
                    if (!empty($data['catatans']) && is_array($data['catatans'])) {
                        foreach ($data['catatans'] as $c) {
                            if (is_string($c) && trim($c) !== '') {
                                $catatanList[] = trim($c);
                            }
                        }
                    } elseif (isset($data['catatan']) && is_string($data['catatan']) && trim($data['catatan']) !== '') {
                        $catatanList[] = trim($data['catatan']);
                    }

                    $catatanFinal = null;
                    if (count($catatanList) === 1) {
                        $catatanFinal = $catatanList[0];
                    } elseif (count($catatanList) > 1) {
                        $formattedLines = [];
                        foreach ($catatanList as $idx => $txt) {
                            $formattedLines[] = ($idx + 1) . '. ' . $txt;
                        }
                        $catatanFinal = implode("\n", $formattedLines);
                    }

                    // Existing Lampirans (only delete files that genuinely belong to this detail)
                    $existingLampirans = $detail->lampiran_array;
                    if (!empty($data['hapus_lampiran']) && is_array($data['hapus_lampiran'])) {
                        foreach ($data['hapus_lampiran'] as $delPath) {
                            if (is_string($delPath) && in_array($delPath, $existingLampirans, true)) {
                                if (Storage::disk('attachments')->exists($delPath)) {
                                    Storage::disk('attachments')->delete($delPath);
                                } elseif (Storage::disk('public')->exists($delPath)) {
                                    Storage::disk('public')->delete($delPath);
                                }
                                $existingLampirans = array_diff($existingLampirans, [$delPath]);
                            }
                        }
                    }

                    // Upload new Lampirans to private attachments disk (Windows/Laragon safe)
                    $uploadedLampirans = $request->file("details.{$detailId}.lampirans");
                    $uploadedLampiranSingle = $request->file("details.{$detailId}.lampiran");
                    if (!empty($uploadedLampirans) && is_array($uploadedLampirans)) {
                        foreach ($uploadedLampirans as $file) {
                            if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                                $storedPath = $this->storeUploadedLampiran($file);
                                if ($storedPath !== null) {
                                    $existingLampirans[] = $storedPath;
                                }
                            }
                        }
                    } elseif ($uploadedLampiranSingle instanceof \Illuminate\Http\UploadedFile && $uploadedLampiranSingle->isValid()) {
                        $storedPath = $this->storeUploadedLampiran($uploadedLampiranSingle);
                        if ($storedPath !== null) {
                            $existingLampirans[] = $storedPath;
                        }
                    }

                    $existingLampirans = array_values(array_unique(array_filter($existingLampirans)));
                    $lampiranFinal = null;
                    if (count($existingLampirans) === 1) {
                        $lampiranFinal = $existingLampirans[0];
                    } elseif (count($existingLampirans) > 1) {
                        $lampiranFinal = json_encode($existingLampirans);
                    }

                    $dokumenPendukung = $detail->dokumen_pendukung;
                    if (array_key_exists('dokumen_pendukungs', $data) && is_array($data['dokumen_pendukungs'])) {
                        $dokList = [];
                        foreach ($data['dokumen_pendukungs'] as $dokItem) {
                            if (is_string($dokItem) && trim($dokItem) !== '') {
                                $dokList[] = trim($dokItem);
                            }
                        }
                        if (count($dokList) === 0) {
                            $dokumenPendukung = null;
                        } elseif (count($dokList) === 1) {
                            $dokumenPendukung = $dokList[0];
                        } else {
                            $numberedDok = [];
                            foreach ($dokList as $idx => $txt) {
                                $numberedDok[] = ($idx + 1) . '. ' . $txt;
                            }
                            $dokumenPendukung = implode("\n", $numberedDok);
                        }
                    } elseif (array_key_exists('dokumen_pendukung', $data)) {
                        $dokumenPendukung = trim((string) $data['dokumen_pendukung']) !== ''
                            ? trim((string) $data['dokumen_pendukung'])
                            : null;
                    }

                    $narasumberWawancara = $detail->narasumber_wawancara;
                    if (array_key_exists('narasumber_wawancaras', $data) && is_array($data['narasumber_wawancaras'])) {
                        $naraList = [];
                        foreach ($data['narasumber_wawancaras'] as $naraItem) {
                            if (is_string($naraItem) && trim($naraItem) !== '') {
                                $naraList[] = trim($naraItem);
                            }
                        }
                        if (count($naraList) === 0) {
                            $narasumberWawancara = null;
                        } elseif (count($naraList) === 1) {
                            $narasumberWawancara = $naraList[0];
                        } else {
                            $numberedNara = [];
                            foreach ($naraList as $idx => $txt) {
                                $numberedNara[] = ($idx + 1) . '. ' . $txt;
                            }
                            $narasumberWawancara = implode("\n", $numberedNara);
                        }
                    } elseif (array_key_exists('narasumber_wawancara', $data)) {
                        $narasumberWawancara = trim((string) $data['narasumber_wawancara']) !== ''
                            ? trim((string) $data['narasumber_wawancara'])
                            : null;
                    }

                    $detail->fill([
                        'nilai'                => $nilai,
                        'is_na'                => $isNa,
                        'catatan'              => $catatanFinal,
                        'lampiran'             => $lampiranFinal,
                        'dokumen_pendukung'    => $dokumenPendukung,
                        'narasumber_wawancara' => $narasumberWawancara,
                    ]);

                    if ($detail->isDirty(['nilai', 'is_na', 'catatan', 'lampiran', 'dokumen_pendukung', 'narasumber_wawancara'])) {
                        $detail->version = $currentVersion + 1;
                        $detail->updated_by = auth()->id();
                        $detail->save();

                        $changedDetails[$detailId] = [
                            'lama' => $originalValues,
                            'baru' => $detail->getChanges(),
                        ];
                    }

                    // PICA Auto-Trigger & Clean Logic (perubahan nilai tidak masuk Restore Point)
                    if (!$isNa && $nilai < $max) {
                        $pica            = $detail->pica ?? Pica::withTrashed()->where('audit_detail_id', $detail->id)->first();
                        $deskripsiTemuan = !empty($data['catatan'])
                            ? $data['catatan']
                            : ($detail->catatan ?? 'Ketidaksesuaian kriteria ' . ($detail->kriteria ? $detail->kriteria->kode_kriteria : '') . ' (Skor ' . $nilai . ' / ' . $max . ')');

                        $plorParsed = null;
                        if (is_string($deskripsiTemuan) && preg_match('/^Ditemukan\s+(.+?)\s+di\s+(.+?)\s+berdasarkan\s+(.+?)(?:\.\s*Hal ini|,\s*sehingga)\s+tidak sesuai dengan\s+(.+?)\.?$/is', trim($deskripsiTemuan), $pm)) {
                            $plorParsed = [
                                'plor_problem'            => trim($pm[1]) === '[Problem]' ? null : trim($pm[1]),
                                'plor_location'           => trim($pm[2]) === '[Location]' ? null : trim($pm[2]),
                                'plor_objective_evidence' => trim($pm[3]) === '[Objective Evidence]' ? null : trim($pm[3]),
                                'plor_reference'          => trim($pm[4]) === '[Reference]' ? null : trim($pm[4]),
                            ];
                        }

                        if (!$pica) {
                            $newPica = new Pica(array_merge([
                                'audit_detail_id'           => $detail->id,
                                'deskripsi_temuan'          => $deskripsiTemuan,
                                'deskripsi_ketidaksesuaian' => $deskripsiTemuan,
                                'status'                    => 'open',
                            ], $plorParsed ?? []));
                            $newPica->audit_sesi_id = $sesi->id;
                            $newPica->nomor_urut = Pica::nextNomorUrutForSesi($sesi->id);
                            $newPica->save();
                        } else {
                            if ($pica->trashed()) {
                                $pica->restore();
                            }
                            $updatePayload = ['deskripsi_temuan' => $deskripsiTemuan];
                            $currentDesc = trim((string) ($pica->deskripsi_ketidaksesuaian ?? ''));
                            $prevTemuan = trim((string) ($pica->deskripsi_temuan ?? ''));
                            if ($currentDesc === '' || $currentDesc === $prevTemuan) {
                                $updatePayload['deskripsi_ketidaksesuaian'] = $deskripsiTemuan;
                            }
                            if ($plorParsed) {
                                foreach ($plorParsed as $pKey => $pVal) {
                                    if ($pVal !== null && trim((string) ($pica->{$pKey} ?? '')) === '') {
                                        $updatePayload[$pKey] = $pVal;
                                    }
                                }
                            }
                            $pica->update($updatePayload);
                        }
                    } else {
                        $pica = Pica::withTrashed()->where('audit_detail_id', $detail->id)->first();
                        if ($pica && $pica->status === 'open' && empty($pica->akar_masalah)) {
                            $pica->forceDelete();
                        }
                    }
                }
            }

            if ($sesi->status === 'draft') {
                $sesi->status = 'berjalan';
            }

            // Refresh session details to ensure rekap calculation reflects updated values
            $sesi->unsetRelation('auditDetails');

            // Tahap 2: Auto-Klasifikasi PICA (Jalur Mayor #1) per Sub-Elemen
            // Dilakukan setelah seluruh detail ter-update agar persentase sub-elemen akurat
            $subElemenIds = Pica::whereHas('auditDetail', function ($q) use ($sesi) {
                    $q->where('audit_sesi_id', $sesi->id);
                })
                ->whereIn('status', ['open', 'in_progress'])
                ->where('kategori_ditetapkan_manual', false)
                ->with('auditDetail.kriteria')
                ->get()
                ->pluck('auditDetail.kriteria.sub_elemen_id')
                ->filter()
                ->unique();

            foreach ($subElemenIds as $subElemenId) {
                $kategoriMayor = $sesi->hitungKategoriMayorPath1($subElemenId);

                Pica::whereHas('auditDetail.kriteria', fn ($q) => $q->where('sub_elemen_id', $subElemenId))
                    ->whereHas('auditDetail', fn ($q) => $q->where('audit_sesi_id', $sesi->id))
                    ->where('kategori_ditetapkan_manual', false)
                    ->update(['kategori_temuan' => $kategoriMayor]);
            }

            $sesi->hitungSkorAkhir();
            DB::commit();

            if (!empty($changedDetails)) {
                $actorName = auth()->user()?->name ?? 'Sistem';
                AuditLog::create([
                    'user_id'         => auth()->id(),
                    'modul'           => 'Sesi Audit',
                    'tindakan'        => "Perubahan nilai matriks penilaian: {$sesi->area_audit} oleh {$actorName} (" . count($changedDetails) . " kriteria diubah)",
                    'data_lama'       => ['details' => array_column($changedDetails, 'lama')],
                    'data_baru'       => ['details' => array_column($changedDetails, 'baru')],
                    'waktu_perubahan' => now(),
                ]);
            }

            if ($request->has('save_and_rekap') && empty($conflicts)) {
                return redirect()->route('admin.audit-sesi.rekap', $sesi->id)
                    ->with('success', 'Matriks penilaian berhasil disimpan!');
            }

            $response = back();
            if (!empty($changedDetails) || empty($conflicts)) {
                $response->with('success', 'Matriks penilaian audit berhasil diperbarui!');
            }
            if (!empty($conflicts)) {
                $response->with('matrix_conflicts', $conflicts);
            }
            return $response;
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat menyimpan matriks: ' . $e->getMessage());
        }
    }

    /**
     * Store an uploaded lampiran file safely on the private `attachments` disk.
     * Avoids PHP 8.x `ValueError: Path must not be empty` when `getRealPath()` returns false on Windows/Laragon.
     */
    private function storeUploadedLampiran(\Illuminate\Http\UploadedFile $file): ?string
    {
        $sourcePath = $file->getRealPath();
        if (! is_string($sourcePath) || $sourcePath === '') {
            $sourcePath = $file->getPathname();
        }

        if (! is_string($sourcePath) || $sourcePath === '' || ! is_file($sourcePath)) {
            return null;
        }

        $baseName = $file->hashName();
        $relativePath = 'lampiran/' . $baseName;

        $stream = @fopen($sourcePath, 'rb');
        if (is_resource($stream)) {
            try {
                if (Storage::disk('attachments')->put($relativePath, $stream)) {
                    return $relativePath;
                }
            } finally {
                fclose($stream);
            }
        }

        // Fallback: move directly into attachments/lampiran directory
        $targetDir = Storage::disk('attachments')->path('lampiran');
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }
        $file->move($targetDir, $baseName);

        return $relativePath;
    }

    /**
     * Display audit summary rekap for admin.
     */
    public function rekap(int|string $id): View
    {
        $sesi      = AuditSesi::with(['user', 'tahapAwal', 'auditDetails.kriteria.subElemen.elemen', 'auditDetails.pica'])->findOrFail($id);
        $rekap     = $sesi->getRekapPerElemen();
        $hierarki  = $sesi->getRekapHierarkis();
        $skorAkhir = $sesi->hitungSkorAkhir();

        return view('admin.audit-sesi.rekap', compact('sesi', 'rekap', 'hierarki', 'skorAkhir'));
    }

    /**
     * Display printable report.
     */
    public function cetak(int|string $id): View
    {
        $sesi = AuditSesi::with(['user', 'auditDetails.kriteria.subElemen.elemen', 'perusahaan'])->findOrFail($id);
        $rekap     = $sesi->getRekapPerElemen();
        $hierarki  = $sesi->getRekapHierarkis();
        $skorAkhir = $sesi->hitungSkorAkhir();
        $relasiWarnings = app(KriteriaRelasiKonsistensiService::class)->evaluateByKode($sesi);

        return view('auditor.audit.cetak', compact('sesi', 'rekap', 'hierarki', 'skorAkhir', 'relasiWarnings'));
    }

    /**
     * Display printable nonconformity report (Formulir Rencana Tindak Lanjut Ketidaksesuaian / PICA).
     */
    public function cetakKetidaksesuaian(int|string $id): View
    {
        $sesi = AuditSesi::with(['user', 'auditDetails.kriteria.subElemen.elemen', 'perusahaan'])->findOrFail($id);
        $tahunFilter = request('tahun_periode');

        $query = Pica::with(['auditDetail.kriteria.subElemen.elemen', 'auditDetail.auditSesi.perusahaan']);

        if (request('filter') === 'company' || (!empty($tahunFilter) && $tahunFilter === 'semua')) {
            $query->whereHas('auditDetail.auditSesi', function ($q) use ($sesi) {
                if ($sesi->perusahaan_id) {
                    $q->where('perusahaan_id', $sesi->perusahaan_id);
                } else {
                    $q->where('area_audit', $sesi->area_audit);
                }
            });
        } elseif (!empty($tahunFilter) && $tahunFilter !== 'semua') {
            $query->whereHas('auditDetail.auditSesi', function ($q) use ($sesi, $tahunFilter) {
                if ($sesi->perusahaan_id) {
                    $q->where('perusahaan_id', $sesi->perusahaan_id);
                } else {
                    $q->where('area_audit', $sesi->area_audit);
                }
                $q->where('tahun_periode', $tahunFilter);
            });
        } else {
            $query->whereHas('auditDetail', function ($q) use ($sesi) {
                $q->where('audit_sesi_id', $sesi->id);
            });
        }

        $picas = $query->get()->sortBy(function ($pica) {
            $kri = $pica->auditDetail->kriteria ?? null;
            $tahun = (int) ($pica->auditDetail->auditSesi->tahun_periode ?? 0);
            return sprintf('%04d-%s-%010d', $tahun, Pica::kodeSortKey($kri?->kode_kriteria), (int) $pica->id);
        })->values();

        return view('laporan.cetak_ketidaksesuaian', compact('sesi', 'picas', 'tahunFilter'));
    }

    /**
     * Export Formulir Lampiran 2 PICA to Excel (.xlsx).
     */
    public function exportKetidaksesuaianExcel(int|string $id): StreamedResponse
    {
        $sesi = AuditSesi::with(['user', 'tahapAwal', 'perusahaan'])->findOrFail($id);
        return \App\Exports\PicaExport::downloadExcel($sesi, request('tahun_periode'), request('filter'));
    }

    /**
     * Export Formulir Lampiran 2 PICA to Word (.doc).
     */
    public function exportKetidaksesuaianWord(int|string $id): \Illuminate\Http\Response
    {
        $sesi = AuditSesi::with(['user', 'tahapAwal', 'perusahaan'])->findOrFail($id);
        return \App\Exports\PicaExport::downloadWord($sesi, request('tahun_periode'), request('filter'));
    }

    /**
     * Display compact 3-column printable PICA report (No | Deskripsi | Kategori, merged per sub-elemen).
     */
    public function cetakPicaRingkas(int|string $id): View
    {
        $sesi = AuditSesi::with(['user', 'tahapAwal', 'perusahaan'])->findOrFail($id);
        $groups = \App\Exports\PicaExport::getGroupedBySubElemen($sesi);

        return view('laporan.cetak_pica_ringkas', compact('sesi', 'groups'));
    }

    /**
     * Export compact PICA report to Excel (.xlsx).
     */
    public function exportPicaRingkasExcel(int|string $id): StreamedResponse
    {
        $sesi = AuditSesi::with(['user', 'tahapAwal', 'perusahaan'])->findOrFail($id);
        return \App\Exports\PicaExport::downloadRingkasExcel($sesi);
    }

    /**
     * Export compact PICA report to Word (.doc).
     */
    public function exportPicaRingkasWord(int|string $id): \Illuminate\Http\Response
    {
        $sesi = AuditSesi::with(['user', 'tahapAwal', 'perusahaan'])->findOrFail($id);
        return \App\Exports\PicaExport::downloadRingkasWord($sesi);
    }

    /**
     * Export to Excel.
     */
    public function exportExcel(int|string $id): StreamedResponse
    {
        $sesi = AuditSesi::with(['user', 'auditDetails.kriteria.subElemen.elemen', 'perusahaan'])->findOrFail($id);
        $safeArea = preg_replace('/[^A-Za-z0-9_\-]/', '_', $sesi->area_audit);
        $fileName = 'TT-MGT-FRS-026B_Audit_SMKP_' . $safeArea . '_' . ($sesi->tanggal_mulai ? $sesi->tanggal_mulai->format('Y-m-d') : date('Y-m-d')) . '.xlsx';

        return AuditSesiExport::downloadTemplateWithScores($sesi, $fileName);
    }

    /**
     * Display comprehensive audit detail report (Tree Matrix, Best Practices, PICA findings).
     */
    public function laporanDetail(int|string $id): View
    {
        $sesi           = AuditSesi::with(['user', 'perusahaan', 'auditDetails.kriteria.subElemen.elemen'])->findOrFail($id);
        $tahunFilter    = request('tahun_periode', $sesi->tahun_periode);
        
        $companyReport  = AuditSesi::getCompanyAggregatedReport($sesi, $tahunFilter);
        $rekapElemen    = $companyReport['rekapElemen'];
        $hierarki       = $companyReport['hierarki'];
        $praktekBaik    = $companyReport['praktekBaik'];
        $temuanKategori = $companyReport['temuanKategori'];
        $skorAkhir      = $companyReport['skorAkhir'];
        $availableYears = $companyReport['availableYears'];
        $selectedYear   = $companyReport['selectedYear'];
        $isReadOnly     = false;

        $tahunFilterInt = (!empty($selectedYear) && $selectedYear !== 'semua' && is_numeric($selectedYear)) ? (int)$selectedYear : null;
        $chartData      = AuditSesi::getAccumulatedChartData($tahunFilterInt);
        $semuaSesi      = AuditSesi::with('perusahaan')->orderBy('tahun_periode', 'desc')->latest()->get();

        return view('laporan.detail', compact(
            'sesi', 'rekapElemen', 'hierarki', 'praktekBaik', 'temuanKategori', 
            'skorAkhir', 'isReadOnly', 'chartData', 'semuaSesi', 'availableYears', 'selectedYear'
        ));
    }

    /**
     * Display printable full comprehensive report (Tabel Penilaian Audit + Tabel Praktik Terbaik + Tabel PICA).
     */
    public function cetakLengkap(int|string $id): View
    {
        $sesi           = AuditSesi::with(['user', 'perusahaan', 'auditDetails.kriteria.subElemen.elemen'])->findOrFail($id);
        $tahunFilter    = request('tahun_periode', $sesi->tahun_periode);

        $companyReport  = AuditSesi::getCompanyAggregatedReport($sesi, $tahunFilter);
        $rekap          = $companyReport['rekapElemen'];
        $hierarki       = $companyReport['hierarki'];
        $praktekBaik    = $companyReport['praktekBaik'];
        $temuanKategori = $companyReport['temuanKategori'];
        $skorAkhir      = $companyReport['skorAkhir'];
        $selectedYear   = $companyReport['selectedYear'];
        $relasiWarnings = app(KriteriaRelasiKonsistensiService::class)->evaluateByKode($sesi);

        return view('laporan.cetak_lengkap', compact(
            'sesi',
            'rekap',
            'hierarki',
            'praktekBaik',
            'temuanKategori',
            'skorAkhir',
            'selectedYear',
            'relasiWarnings'
        ));
    }

    /**
     * Render printable Formulir Kesesuaian Audit (TT-MGT-FRS-026E).
     */
    public function cetakKesesuaian(Request $request, int|string $id): View
    {
        $sesi = AuditSesi::with(['user', 'perusahaan', 'auditDetails.kriteria.subElemen.elemen'])->findOrFail($id);
        $sesuaiList = $sesi->getSubElemenPraktekTerbaik();
        $noDokumen = config('audit.no_dokumen_kesesuaian', 'TT-MGT-FRS-026E');

        $tanggalTtd = $request->query('tanggal_ttd');
        $tanggalTtdObj = null;
        if (! empty($tanggalTtd)) {
            try {
                $tanggalTtdObj = \Carbon\Carbon::parse($tanggalTtd)->startOfDay();
            } catch (\Throwable $e) {
                $tanggalTtdObj = null;
            }
        }

        $peringatanTanggal = null;
        if ($tanggalTtdObj && $sesi->tanggal_selesai && $tanggalTtdObj->lt($sesi->tanggal_selesai->copy()->startOfDay())) {
            $peringatanTanggal = 'Peringatan: Tanggal tanda tangan formulir (' . $tanggalTtdObj->format('d/m/Y') . ') lebih awal dari tanggal selesai audit sesi (' . $sesi->tanggal_selesai->format('d/m/Y') . ').';
        }

        return view('laporan.cetak_kesesuaian', compact('sesi', 'sesuaiList', 'noDokumen', 'tanggalTtdObj', 'peringatanTanggal'));
    }

    /**
     * Finalize audit session with AuditLog.
     */
    public function finalisasi(int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);

        if ($sesi->status === 'selesai') {
            return back()->with('info', 'Sesi audit ini sudah dalam status selesai.');
        }

        if (config('audit.plor_wajib_saat_finalisasi', false)) {
            $incompletePicas = Pica::whereHas('auditDetail', fn ($q) => $q->where('audit_sesi_id', $sesi->id))
                ->orderBy('nomor_urut')
                ->get()
                ->filter(fn (Pica $p) => ! $p->isPlorLengkap());

            if ($incompletePicas->isNotEmpty()) {
                $nomorList = $incompletePicas->map(fn (Pica $p) => '#' . ($p->nomor_urut ?: $p->id))->implode(', ');
                return back()->with('error', "Finalisasi ditolak: terdapat temuan dengan PLOR belum lengkap ({$nomorList}). Lengkapi PLOR terlebih dahulu.");
            }
        }

        $originalStatus = $sesi->status;
        $sesi->hitungSkorAkhir();
        $sesi->status = 'selesai';
        $sesi->save();

        AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Sesi Audit',
            'tindakan'        => "Finalisasi sesi audit: {$sesi->area_audit} (skor: {$sesi->skor_akhir}%)",
            'data_lama'       => ['status' => $originalStatus],
            'data_baru'       => ['status' => 'selesai', 'skor_akhir' => $sesi->skor_akhir],
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('admin.audit-sesi.rekap', $sesi->id)
            ->with('success', 'Sesi audit berhasil difinalisasi! Data telah terkunci.');
    }

    /**
     * Soft delete audit session (draft/berjalan only).
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $sesiData = $sesi->toArray();

        if ($sesi->status === 'selesai') {
            return back()->with('error', 'Sesi audit yang sudah selesai tidak dapat dihapus.');
        }

        $sesi->delete();

        \App\Models\AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Sesi Audit',
            'tindakan'        => "Menonaktifkan (Soft Delete) Sesi Audit: {$sesiData['area_audit']} ({$sesiData['tanggal_mulai']} s/d {$sesiData['tanggal_selesai']})",
            'data_lama'       => $sesiData,
            'data_baru'       => null,
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('admin.audit-sesi.index')
            ->with('success', 'Sesi audit berhasil dipindahkan ke kotak sampah (Soft Delete).');
    }

    /**
     * Restore soft-deleted audit session.
     */
    public function restore(int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::onlyTrashed()->findOrFail($id);
        $sesi->restore();

        \App\Models\AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Sesi Audit',
            'tindakan'        => "Memulihkan (Restore Point) Sesi Audit: {$sesi->area_audit}",
            'data_lama'       => null,
            'data_baru'       => $sesi->toArray(),
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('admin.audit-sesi.index')
            ->with('success', 'Sesi audit berhasil diaktifkan kembali!');
    }

    /**
     * Permanently delete audit session and its details.
     */
    public function forceDelete(int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::onlyTrashed()->findOrFail($id);
        $sesiData = $sesi->toArray();

        try {
            $sesi->forceDelete();

            \App\Models\AuditLog::create([
                'user_id'         => auth()->id(),
                'modul'           => 'Sesi Audit',
                'tindakan'        => "Menghapus Permanen (Force Delete) Sesi Audit: {$sesiData['area_audit']}",
                'data_lama'       => $sesiData,
                'data_baru'       => null,
                'waktu_perubahan' => now(),
            ]);

            return redirect()->route('admin.audit-sesi.index')
                ->with('success', 'Sesi audit berhasil dihapus secara permanen!');
        } catch (\Exception $e) {
            return redirect()->route('admin.audit-sesi.index')
                ->with('error', 'Gagal menghapus permanen sesi audit: ' . $e->getMessage());
        }
    }
}
