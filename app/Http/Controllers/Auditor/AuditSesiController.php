<?php

namespace App\Http\Controllers\Auditor;

use App\Exports\AuditSesiExport;
use App\Http\Controllers\Controller;
use App\Models\AuditSesi;
use App\Models\Perusahaan;
use App\Models\Pica;
use App\Services\KriteriaRelasiKonsistensiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditSesiController extends Controller
{
    /**
     * Display a listing of audit sessions scoped to the auditor/auditee's area.
     */
    public function index(Request $request): View
    {
        $userArea = auth()->user()->area;
        if (empty($userArea)) {
            abort(403, 'Akun Anda belum ditugaskan ke area kerja manapun. Hubungi Administrator.');
        }

        $query = AuditSesi::with(['user', 'perusahaan'])
            ->forUserArea($userArea)
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tahun_periode')) {
            $query->where('tahun_periode', $request->tahun_periode);
        }

        if ($request->filled('perusahaan_id')) {
            $query->where('perusahaan_id', $request->perusahaan_id);
        }

        $auditSesis = $query->paginate(10);
        $perusahaans = Perusahaan::where('is_active', true)->orderBy('nama_perusahaan')->get();
        $tahunPeriodes = AuditSesi::select('tahun_periode')->whereNotNull('tahun_periode')->distinct()->pluck('tahun_periode')->sortDesc();

        return view('auditor.audit.index', compact('auditSesis', 'userArea', 'perusahaans', 'tahunPeriodes'));
    }

    /**
     * Display audit summary rekap (read-only) for auditor/auditee.
     */
    public function rekap(int|string $id): View
    {
        $sesi      = $this->findAuditorSession($id);
        $rekap     = $sesi->getRekapPerElemen();
        $hierarki  = $sesi->getRekapHierarkis();
        $skorAkhir = $sesi->hitungSkorAkhir();

        return view('auditor.audit.rekap', compact('sesi', 'rekap', 'hierarki', 'skorAkhir'));
    }

    /**
     * Display printable report view according to Kepdirjen 185.
     */
    public function cetak(int|string $id): View
    {
        $sesi      = $this->findAuditorSession($id);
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
        $sesi = $this->findAuditorSession($id);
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
     * Export Formulir Lampiran 2 PICA to Excel (.xlsx) for Auditor.
     */
    public function exportKetidaksesuaianExcel(int|string $id): StreamedResponse
    {
        $sesi = $this->findAuditorSession($id);
        return \App\Exports\PicaExport::downloadExcel($sesi, request('tahun_periode'), request('filter'));
    }

    /**
     * Export Formulir Lampiran 2 PICA to Word (.doc) for Auditor.
     */
    public function exportKetidaksesuaianWord(int|string $id): \Illuminate\Http\Response
    {
        $sesi = $this->findAuditorSession($id);
        return \App\Exports\PicaExport::downloadWord($sesi, request('tahun_periode'), request('filter'));
    }

    /**
     * Display compact 3-column printable PICA report (No | Deskripsi | Kategori, merged per sub-elemen) for Auditor.
     */
    public function cetakPicaRingkas(int|string $id): View
    {
        $sesi = $this->findAuditorSession($id);
        $groups = \App\Exports\PicaExport::getGroupedBySubElemen($sesi);

        return view('laporan.cetak_pica_ringkas', compact('sesi', 'groups'));
    }

    /**
     * Export compact PICA report to Excel (.xlsx) for Auditor.
     */
    public function exportPicaRingkasExcel(int|string $id): StreamedResponse
    {
        $sesi = $this->findAuditorSession($id);
        return \App\Exports\PicaExport::downloadRingkasExcel($sesi);
    }

    /**
     * Export compact PICA report to Word (.doc) for Auditor.
     */
    public function exportPicaRingkasWord(int|string $id): \Illuminate\Http\Response
    {
        $sesi = $this->findAuditorSession($id);
        return \App\Exports\PicaExport::downloadRingkasWord($sesi);
    }

    /**
     * Export audit session rekap & criteria matrix to official Excel (.xlsx) file.
     */
    public function exportExcel(int|string $id): StreamedResponse
    {
        $sesi = $this->findAuditorSession($id);
        $safeArea = preg_replace('/[^A-Za-z0-9_\-]/', '_', $sesi->area_audit);
        $fileName = 'TT-MGT-FRS-026B_Audit_SMKP_' . $safeArea . '_' . ($sesi->tanggal_mulai ? $sesi->tanggal_mulai->format('Y-m-d') : date('Y-m-d')) . '.xlsx';

        return AuditSesiExport::downloadTemplateWithScores($sesi, $fileName);
    }

    /**
     * Display comprehensive audit detail report (Tree Matrix, Best Practices, PICA findings) for Auditor.
     */
    public function laporanDetail(int|string $id): View
    {
        $sesi           = $this->findAuditorSession($id);
        $tahunFilter    = request('tahun_periode', $sesi->tahun_periode);

        $companyReport  = AuditSesi::getCompanyAggregatedReport($sesi, $tahunFilter);
        $rekapElemen    = $companyReport['rekapElemen'];
        $hierarki       = $companyReport['hierarki'];
        $praktekBaik    = $companyReport['praktekBaik'];
        $temuanKategori = $companyReport['temuanKategori'];
        $skorAkhir      = $companyReport['skorAkhir'];
        $availableYears = $companyReport['availableYears'];
        $selectedYear   = $companyReport['selectedYear'];
        $isReadOnly     = true;

        $tahunFilterInt = (!empty($selectedYear) && $selectedYear !== 'semua' && is_numeric($selectedYear)) ? (int)$selectedYear : null;
        $chartData      = AuditSesi::getAccumulatedChartData($tahunFilterInt);
        $userArea       = auth()->user()->area;
        $semuaSesi      = AuditSesi::with('perusahaan')
            ->forUserArea($userArea)
            ->orderBy('tahun_periode', 'desc')
            ->latest()
            ->get();

        return view('laporan.detail', compact(
            'sesi', 'rekapElemen', 'hierarki', 'praktekBaik', 'temuanKategori', 
            'skorAkhir', 'isReadOnly', 'chartData', 'semuaSesi', 'availableYears', 'selectedYear'
        ));
    }

    /**
     * Display printable full comprehensive report (Tabel Penilaian Audit + Tabel Praktik Terbaik + Tabel PICA) for Auditor.
     */
    public function cetakLengkap(int|string $id): View
    {
        $sesi           = $this->findAuditorSession($id);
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
     * Render printable Formulir Kesesuaian Audit (TT-MGT-FRS-026E) scoped to auditor area.
     */
    public function cetakKesesuaian(Request $request, int|string $id): View
    {
        $sesi = $this->findAuditorSession($id);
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
     * Helper to find audit session scoped to auditor's area.
     */
    private function findAuditorSession(int|string $id): AuditSesi
    {
        $userArea = auth()->user()->area;
        if (empty($userArea)) {
            abort(403, 'Akun Anda belum ditugaskan ke area kerja manapun. Hubungi Administrator.');
        }

        return AuditSesi::with(['user', 'perusahaan', 'tahapAwal', 'auditDetails.kriteria.subElemen.elemen', 'auditDetails.pica'])
            ->forUserArea($userArea)
            ->findOrFail($id);
    }
}
