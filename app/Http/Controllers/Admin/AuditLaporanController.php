<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditDokumenAcuan;
use App\Models\AuditLaporan;
use App\Models\AuditLaporanDistribusi;
use App\Models\AuditLaporanTandaTangan;
use App\Models\AuditLog;
use App\Models\AuditRencana;
use App\Models\AuditRencanaJadwal;
use App\Models\AuditSesi;
use App\Services\LaporanAuditWorkflowService;
use App\Services\LaporanDataResolver;
use App\Services\RadarChartSvg;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class AuditLaporanController extends Controller
{
    public function __construct(
        protected LaporanAuditWorkflowService $workflow,
        protected LaporanDataResolver $resolver
    ) {
    }

    /**
     * Halaman kelola Laporan Audit Internal SMKP (status, pengesahan, snapshot, distribusi, jadwal).
     */
    public function show(int|string $id): View
    {
        $sesi = AuditSesi::with(['perusahaan', 'user', 'rencana.jadwals', 'rencana.areas', 'dokumenAcuans.pengunggah'])->findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);
        $laporan->load(['pengaju', 'peninjau', 'pengesah', 'snapshots.pembuat', 'distribusis.pencatat']);

        $statusSelesai = $laporan->auditDinyatakanSelesai();
        $integrity = $laporan->verifyLatestSnapshotIntegrity();
        $kelengkapanDokumen = $sesi->getKelengkapanDokumenWajib();
        $resolverPeringatan = $this->resolver->peringatan($laporan);
        $resolverTim = $this->resolver->timAuditor($sesi);
        $penandatanganList = $this->resolver->penandatangan($sesi);
        $tandaTanganAktif = AuditLaporanTandaTangan::where('audit_laporan_id', $laporan->id)
            ->aktif()
            ->get()
            ->keyBy('user_id');
        $draftContentHash = $laporan->status === 'draft'
            ? $this->workflow->computeDraftContentHash($laporan)
            : null;
        $sampul = $this->resolver->sampul($laporan);
        $rencanaAreaList = $sesi->rencana?->areas?->pluck('nama_area')->filter()->values()->all() ?? [];
        $isReadOnly = false;

        return view('admin.audit-sesi.laporan', compact(
            'sesi',
            'laporan',
            'statusSelesai',
            'integrity',
            'kelengkapanDokumen',
            'resolverPeringatan',
            'resolverTim',
            'penandatanganList',
            'tandaTanganAktif',
            'draftContentHash',
            'sampul',
            'rencanaAreaList',
            'isReadOnly'
        ));
    }

    /**
     * Halaman read-only Laporan Audit untuk role auditor (area-scoped).
     */
    public function showForAuditor(int|string $id): View
    {
        $userArea = auth()->user()->area;
        if (empty($userArea)) {
            abort(403, 'Akun Anda belum ditugaskan ke area kerja manapun. Hubungi Administrator.');
        }

        $sesi = AuditSesi::with(['perusahaan', 'user', 'rencana.jadwals', 'dokumenAcuans.pengunggah'])
            ->forUserArea($userArea)
            ->findOrFail($id);

        $laporan = AuditLaporan::where('audit_sesi_id', $sesi->id)
            ->with(['pengaju', 'peninjau', 'pengesah', 'snapshots.pembuat', 'distribusis.pencatat'])
            ->first();

        if (! $laporan) {
            abort(404, 'Laporan Audit untuk sesi ini belum disusun.');
        }

        $statusSelesai = $laporan->auditDinyatakanSelesai();
        $integrity = $laporan->verifyLatestSnapshotIntegrity();
        $kelengkapanDokumen = $sesi->getKelengkapanDokumenWajib();
        $sampul = $this->resolver->sampul($laporan);
        $isReadOnly = true;

        return view('admin.audit-sesi.laporan', compact(
            'sesi',
            'laporan',
            'statusSelesai',
            'integrity',
            'kelengkapanDokumen',
            'sampul',
            'isReadOnly'
        ));
    }

    /**
     * Simpan metadata laporan (hanya saat status draft).
     */
    public function updateMetadata(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        if ($laporan->status !== 'draft') {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Metadata laporan hanya dapat diubah saat status Draft.');
        }

        $validated = $request->validate([
            'nomor_laporan'           => 'nullable|string|max:120',
            'tanggal_laporan'         => 'nullable|date',
            'periode_diaudit_mulai'   => 'nullable|date',
            'periode_diaudit_selesai' => 'nullable|date|after_or_equal:periode_diaudit_mulai',
            'tempat_penerbitan'       => 'nullable|string|max:150',
            'penanggung_jawab_nama'   => 'nullable|string|max:150',
            'batas_waktu_pelaporan'   => 'nullable|date',
        ], [
            'periode_diaudit_selesai.after_or_equal' => 'Tanggal selesai periode yang diaudit tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $old = $laporan->toArray();
        $laporan->update([
            'nomor_laporan'           => isset($validated['nomor_laporan']) && trim((string) $validated['nomor_laporan']) !== '' ? trim((string) $validated['nomor_laporan']) : null,
            'tanggal_laporan'         => $validated['tanggal_laporan'] ?? null,
            'periode_diaudit_mulai'   => array_key_exists('periode_diaudit_mulai', $validated) ? $validated['periode_diaudit_mulai'] : $laporan->periode_diaudit_mulai,
            'periode_diaudit_selesai' => array_key_exists('periode_diaudit_selesai', $validated) ? $validated['periode_diaudit_selesai'] : $laporan->periode_diaudit_selesai,
            'tempat_penerbitan'       => isset($validated['tempat_penerbitan']) && trim((string) $validated['tempat_penerbitan']) !== '' ? trim((string) $validated['tempat_penerbitan']) : null,
            'penanggung_jawab_nama'   => isset($validated['penanggung_jawab_nama']) && trim((string) $validated['penanggung_jawab_nama']) !== '' ? trim((string) $validated['penanggung_jawab_nama']) : null,
            'batas_waktu_pelaporan'   => $validated['batas_waktu_pelaporan'] ?? $laporan->batas_waktu_pelaporan,
        ]);

        AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Laporan Audit',
            'tindakan'        => "Memperbarui metadata Laporan Audit #{$laporan->id} (sesi #{$sesi->id})",
            'data_lama'       => $old,
            'data_baru'       => $laporan->fresh()->toArray(),
            'waktu_perubahan' => now(),
        ]);

        $this->workflow->batalkanTandaTanganDraft($laporan, 'Perubahan metadata laporan');

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', 'Metadata laporan berhasil disimpan.');
    }

    /**
     * Simpan isian manual Bab II (Gambaran Umum bertingkat) & Bab III (Daftar Poin Lingkup Audit).
     * Hanya diperbolehkan saat status Draft.
     */
    public function updateKontenBab(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        if ($laporan->status !== 'draft') {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Isian manual Bab II & Bab III hanya dapat diubah saat status Draft.');
        }

        $validated = $request->validate([
            'gambaran_umum_items'              => 'nullable|array|max:30',
            'gambaran_umum_items.*.judul'      => 'nullable|string|max:200',
            'gambaran_umum_items.*.isi'        => 'nullable|string|max:5000',
            'gambaran_umum_items.*.sub_poin'   => 'nullable|array|max:30',
            'gambaran_umum_items.*.sub_poin.*' => 'nullable|string|max:2000',
            'lingkup_items'                    => 'nullable|array|max:50',
            'lingkup_items.*'                  => 'nullable|string|max:500',
        ], [
            'gambaran_umum_items.max'            => 'Maksimal 30 poin utama untuk Gambaran Umum Perusahaan.',
            'gambaran_umum_items.*.judul.max'    => 'Judul poin Gambaran Umum maksimal 200 karakter.',
            'gambaran_umum_items.*.isi.max'      => 'Uraian poin Gambaran Umum maksimal 5000 karakter.',
            'gambaran_umum_items.*.sub_poin.max' => 'Maksimal 30 sub-poin per poin Gambaran Umum.',
            'lingkup_items.max'                  => 'Maksimal 50 poin Lingkup Audit.',
            'lingkup_items.*.max'                => 'Setiap poin Lingkup Audit maksimal 500 karakter.',
        ]);

        $cleanGambaran = [];
        foreach ((array) ($validated['gambaran_umum_items'] ?? []) as $item) {
            $judul = trim((string) ($item['judul'] ?? ''));
            $isi = trim((string) ($item['isi'] ?? ''));
            $subs = [];
            foreach ((array) ($item['sub_poin'] ?? []) as $sp) {
                $spTrim = trim((string) $sp);
                if ($spTrim !== '') {
                    $subs[] = $spTrim;
                }
            }
            if ($judul !== '' || $isi !== '' || ! empty($subs)) {
                $cleanGambaran[] = [
                    'judul'    => $judul,
                    'isi'      => $isi,
                    'sub_poin' => $subs,
                ];
            }
        }

        $cleanLingkup = [];
        foreach ((array) ($validated['lingkup_items'] ?? []) as $lk) {
            $lkTrim = trim((string) $lk);
            if ($lkTrim !== '') {
                $cleanLingkup[] = $lkTrim;
            }
        }

        $old = [
            'gambaran_umum_items' => $laporan->gambaran_umum_items,
            'lingkup_items'       => $laporan->lingkup_items,
        ];

        $laporan->update([
            'gambaran_umum_items' => ! empty($cleanGambaran) ? $cleanGambaran : null,
            'lingkup_items'       => ! empty($cleanLingkup) ? $cleanLingkup : null,
        ]);

        AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Laporan Audit',
            'tindakan'        => "Memperbarui isian manual Bab II & Bab III Laporan Audit #{$laporan->id} (sesi #{$sesi->id})",
            'data_lama'       => $old,
            'data_baru'       => [
                'gambaran_umum_items' => $cleanGambaran,
                'lingkup_items'       => $cleanLingkup,
            ],
            'waktu_perubahan' => now(),
        ]);

        $this->workflow->batalkanTandaTanganDraft($laporan, 'Perubahan isian manual Bab II/III');

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', 'Isian manual Bab II (Gambaran Umum) & Bab III (Lingkup Audit) berhasil disimpan.');
    }

    /**
     * Simpan Checklist 5 Butir Lampiran (Bab VI) dan Tempat/Tanggal Penutup (Bab VII).
     * Hanya diperbolehkan saat status Draft.
     */
    public function updatePenutupLampiran(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        if ($laporan->status !== 'draft') {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Checklist lampiran dan data halaman penutup hanya dapat diubah saat status Draft.');
        }

        $validChecklistKeys = array_keys(AuditLaporan::LAMPIRAN_CHECKLIST_ITEMS);

        $validated = $request->validate([
            'lampiran_checklist'   => 'nullable|array',
            'lampiran_checklist.*' => ['string', Rule::in($validChecklistKeys)],
            'tempat_penutup'       => 'nullable|string|max:100',
            'tanggal_penutup'      => 'nullable|date',
        ], [
            'lampiran_checklist.*.in' => 'Butir checklist lampiran tidak valid.',
            'tempat_penutup.max'      => 'Nama tempat penutup maksimal 100 karakter.',
            'tanggal_penutup.date'    => 'Format tanggal penutup tidak valid.',
        ]);

        $checklist = array_values(array_unique((array) ($validated['lampiran_checklist'] ?? [])));
        $tempat = isset($validated['tempat_penutup']) && trim((string) $validated['tempat_penutup']) !== ''
            ? trim((string) $validated['tempat_penutup'])
            : null;
        $tanggal = $validated['tanggal_penutup'] ?? null;

        $old = [
            'lampiran_checklist' => $laporan->lampiran_checklist,
            'tempat_penutup'     => $laporan->tempat_penutup,
            'tanggal_penutup'    => $laporan->tanggal_penutup?->format('Y-m-d'),
        ];

        $laporan->update([
            'lampiran_checklist' => $checklist,
            'tempat_penutup'     => $tempat,
            'tanggal_penutup'    => $tanggal,
        ]);

        AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Laporan Audit',
            'tindakan'        => "Memperbarui checklist lampiran & halaman penutup Laporan Audit #{$laporan->id} (sesi #{$sesi->id})",
            'data_lama'       => $old,
            'data_baru'       => [
                'lampiran_checklist' => $checklist,
                'tempat_penutup'     => $tempat,
                'tanggal_penutup'    => $tanggal,
            ],
            'waktu_perubahan' => now(),
        ]);

        $this->workflow->batalkanTandaTanganDraft($laporan, 'Perubahan checklist lampiran/penutup');

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', 'Checklist lampiran (Bab VI) dan data halaman penutup (Bab VII) berhasil disimpan.');
    }

    /**
     * Tanda tangani laporan dengan verifikasi ulang password akun & pengikatan hash SHA-256 isi draft (Fase M6).
     */
    public function signPenutup(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        if ($laporan->status !== 'draft') {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Penandatanganan laporan hanya dapat dilakukan saat status Draft.');
        }

        $request->validate([
            'password' => 'required|string',
        ], [
            'password.required' => 'Password akun wajib diisi untuk verifikasi penandatanganan.',
        ]);

        $user = auth()->user();
        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Verifikasi gagal: password akun yang Anda masukkan tidak sesuai.');
        }

        $penandatangan = $this->resolver->penandatangan($sesi);
        $matchedSigner = null;
        foreach ($penandatangan as $p) {
            if ((int) ($p['user_id'] ?? 0) === (int) $user->id) {
                $matchedSigner = $p;
                break;
            }
        }

        if (! $matchedSigner) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Akun Anda tidak terdaftar sebagai penandatangan tertaut pada Tim Auditor sesi ini.');
        }

        if (empty($user->tanda_tangan_path) || ! Storage::disk('attachments')->exists($user->tanda_tangan_path)) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Anda belum mengunggah foto tanda tangan pada halaman Profil Akun.');
        }

        $contentHash = $this->workflow->computeDraftContentHash($laporan);

        // Nonaktifkan tanda tangan lama milik user ini pada laporan yang sama sebelum menyimpan yang baru
        AuditLaporanTandaTangan::where('audit_laporan_id', $laporan->id)
            ->where('user_id', $user->id)
            ->aktif()
            ->update(['revoked_at' => now()]);

        $ttd = AuditLaporanTandaTangan::create([
            'audit_laporan_id'    => $laporan->id,
            'user_id'             => $user->id,
            'jabatan'             => (string) ($matchedSigner['label_jabatan'] ?? 'Auditor'),
            'nama_penandatangan'  => (string) $user->name,
            'tanda_tangan_path'   => (string) $user->tanda_tangan_path,
            'content_hash_sha256' => $contentHash,
            'ip_address'          => $request->ip(),
            'user_agent'          => substr((string) $request->userAgent(), 0, 255),
            'signed_at'           => now(),
        ]);

        AuditLog::create([
            'user_id'         => $user->id,
            'modul'           => 'Tanda Tangan Laporan',
            'tindakan'        => "Menandatangani Laporan Audit #{$laporan->id} sebagai {$ttd->jabatan} (hash " . substr($contentHash, 0, 12) . '...)',
            'data_lama'       => null,
            'data_baru'       => $ttd->toArray(),
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', 'Laporan berhasil ditandatangani dengan verifikasi password dan terikat pada hash isi saat ini.');
    }

    /**
     * Ajukan tinjauan (draft -> ditinjau).
     */
    public function submitReview(int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        if (! $laporan->periode_diaudit_mulai || ! $laporan->periode_diaudit_selesai) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Periode yang diaudit (tanggal mulai dan selesai) wajib diisi sebelum mengajukan tinjauan.');
        }

        // Revisi M6: jika terdapat penandatangan tertaut akun, seluruhnya wajib menandatangani isi terbaru sebelum ditinjau
        $penandatangan = $this->resolver->penandatangan($sesi);
        if (! empty($penandatangan)) {
            $currentHash = $this->workflow->computeDraftContentHash($laporan);
            $validSignedUserIds = AuditLaporanTandaTangan::where('audit_laporan_id', $laporan->id)
                ->aktif()
                ->where('content_hash_sha256', $currentHash)
                ->pluck('user_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            $belumTtd = [];
            foreach ($penandatangan as $p) {
                if (! in_array((int) $p['user_id'], $validSignedUserIds, true)) {
                    $belumTtd[] = $p['nama'] . ' (' . $p['label_jabatan'] . ')';
                }
            }

            if (! empty($belumTtd)) {
                return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                    ->with('error', 'Semua penandatangan wajib menandatangani laporan sebelum diajukan untuk ditinjau. Belum menandatangani: ' . implode(', ', $belumTtd) . '.');
            }
        }

        try {
            $this->workflow->ajukanTinjauan($laporan, auth()->user());

            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('success', 'Laporan Audit berhasil diajukan untuk ditinjau.');
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Sahkan laporan (ditinjau -> disahkan) & buat snapshot SHA-256.
     */
    public function approve(int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        try {
            $snapshot = $this->workflow->sahkan($laporan, auth()->user());

            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('success', 'Laporan Audit berhasil disahkan dan snapshot SHA-256 (' . substr($snapshot->hash_sha256, 0, 12) . '...) telah dikunci.');
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Catat distribusi laporan (disahkan -> didistribusikan).
     */
    public function storeDistribusi(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        $validated = $request->validate([
            'penerima_nama'      => 'required|string|max:150',
            'penerima_jabatan'   => 'nullable|string|max:150',
            'penerima_instansi'  => 'nullable|string|max:200',
            'jenis_penerima'     => ['required', Rule::in(array_keys(AuditLaporanDistribusi::JENIS_PENERIMA_OPTIONS))],
            'tanggal_distribusi' => 'required|date',
            'metode'             => ['required', Rule::in(array_keys(AuditLaporanDistribusi::METODE_OPTIONS))],
            'nomor_tanda_terima' => 'nullable|string|max:100',
            'catatan'            => 'nullable|string|max:2000',
            'bukti'              => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'penerima_nama.required'      => 'Nama penerima distribusi wajib diisi.',
            'jenis_penerima.required'     => 'Jenis penerima wajib dipilih.',
            'tanggal_distribusi.required' => 'Tanggal distribusi wajib diisi.',
            'metode.required'             => 'Metode distribusi wajib dipilih.',
            'bukti.mimes'                 => 'Berkas bukti distribusi harus berformat PDF, JPG, JPEG, atau PNG.',
            'bukti.max'                   => 'Ukuran berkas bukti distribusi maksimal 5 MB.',
        ]);

        $buktiPath = null;
        if ($request->hasFile('bukti')) {
            $buktiPath = $request->file('bukti')->store('distribusi_laporan', 'attachments');
        }

        try {
            $this->workflow->catatDistribusi($laporan, [
                'penerima_nama'      => trim($validated['penerima_nama']),
                'penerima_jabatan'   => isset($validated['penerima_jabatan']) && trim((string) $validated['penerima_jabatan']) !== '' ? trim((string) $validated['penerima_jabatan']) : null,
                'penerima_instansi'  => isset($validated['penerima_instansi']) && trim((string) $validated['penerima_instansi']) !== '' ? trim((string) $validated['penerima_instansi']) : null,
                'jenis_penerima'     => $validated['jenis_penerima'],
                'tanggal_distribusi' => $validated['tanggal_distribusi'],
                'metode'             => $validated['metode'],
                'nomor_tanda_terima' => isset($validated['nomor_tanda_terima']) && trim((string) $validated['nomor_tanda_terima']) !== '' ? trim((string) $validated['nomor_tanda_terima']) : null,
                'catatan'            => isset($validated['catatan']) && trim((string) $validated['catatan']) !== '' ? trim((string) $validated['catatan']) : null,
                'bukti_path'         => $buktiPath,
            ], auth()->user());

            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('success', 'Catatan distribusi laporan berhasil disimpan.');
        } catch (InvalidArgumentException $e) {
            if ($buktiPath && Storage::disk('attachments')->exists($buktiPath)) {
                Storage::disk('attachments')->delete($buktiPath);
            }

            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Hapus (soft delete) catatan distribusi.
     */
    public function destroyDistribusi(int|string $id, int|string $distId): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::where('audit_sesi_id', $sesi->id)->firstOrFail();
        $dist = AuditLaporanDistribusi::where('audit_laporan_id', $laporan->id)->findOrFail($distId);
        $old = $dist->toArray();
        $dist->delete();

        AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Distribusi Laporan Audit',
            'tindakan'        => "Menghapus (Soft Delete) catatan distribusi #{$dist->id} pada Laporan Audit #{$laporan->id}",
            'data_lama'       => $old,
            'data_baru'       => null,
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', 'Catatan distribusi berhasil dihapus.');
    }

    /**
     * Tandai laporan telah disampaikan/dilaporkan ke instansi (KaIT / ESDM).
     */
    public function markReported(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        $validated = $request->validate([
            'tanggal_dilaporkan' => 'required|date',
        ], [
            'tanggal_dilaporkan.required' => 'Tanggal penyampaian laporan wajib diisi.',
        ]);

        try {
            $this->workflow->catatPelaporan($laporan, $validated['tanggal_dilaporkan'], auth()->user());

            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('success', 'Status laporan diperbarui menjadi Dilaporkan.');
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Buka revisi laporan (khusus Administrator).
     */
    public function reopenRevision(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        $validated = $request->validate([
            'catatan_revisi' => 'required|string|max:2000',
        ], [
            'catatan_revisi.required' => 'Catatan alasan revisi wajib diisi.',
        ]);

        try {
            $updated = $this->workflow->bukaRevisi($laporan, trim($validated['catatan_revisi']), auth()->user());

            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('success', "Revisi ke-{$updated->revisi_ke} dibuka. Laporan kembali ke status Draft dan snapshot sebelumnya tetap tersimpan.");
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Perbarui status_pelaksanaan tiap baris jadwal pada Rencana Audit sesi.
     */
    public function updateJadwalStatus(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $rencana = AuditRencana::where('audit_sesi_id', $sesi->id)->first();

        if (! $rencana) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('error', 'Rencana Audit belum disusun untuk sesi ini.');
        }

        $validated = $request->validate([
            'statuses'   => 'required|array',
            'statuses.*' => ['required', Rule::in(array_keys(AuditRencanaJadwal::STATUS_PELAKSANAAN_OPTIONS))],
        ]);

        $updatedCount = 0;
        foreach ($validated['statuses'] as $jadwalId => $newStatus) {
            $jadwal = AuditRencanaJadwal::where('audit_rencana_id', $rencana->id)->find((int) $jadwalId);
            if ($jadwal && $jadwal->status_pelaksanaan !== $newStatus) {
                $jadwal->update(['status_pelaksanaan' => $newStatus]);
                $updatedCount++;
            }
        }

        if ($updatedCount > 0) {
            AuditLog::create([
                'user_id'         => auth()->id(),
                'modul'           => 'Laporan Audit',
                'tindakan'        => "Memperbarui status pelaksanaan {$updatedCount} kegiatan jadwal pada sesi #{$sesi->id}",
                'data_lama'       => null,
                'data_baru'       => $validated['statuses'],
                'waktu_perubahan' => now(),
            ]);
        }

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', "Status pelaksanaan jadwal ({$updatedCount} perubahan) berhasil disimpan.");
    }

    /**
     * Penyuntingan teks template per laporan (teks_override) dinonaktifkan (Revisi M2).
     * Teks template hanya boleh diubah oleh Administrator melalui Master Template Laporan.
     */
    public function updateTeksOverride(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('error', 'Penyuntingan teks template per laporan telah dinonaktifkan. Perubahan teks template hanya dapat dilakukan oleh Administrator melalui Master Template Laporan.');
    }

    /**
     * Verifikasi integritas hash SHA-256 snapshot terbaru.
     */
    public function verifyHash(int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $laporan = AuditLaporan::getOrCreateForSesi($sesi);
        $result = $laporan->verifyLatestSnapshotIntegrity();

        if (! $result['has_snapshot']) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('info', 'Belum ada snapshot pengesahan untuk diverifikasi.');
        }

        if ($result['valid']) {
            return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
                ->with('success', 'Verifikasi SHA-256 VALID (Revisi #' . $result['revisi_ke'] . '): ' . $result['hash_stored']);
        }

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('error', 'PERINGATAN INTEGRITAS: Hash SHA-256 snapshot tidak cocok dengan payload tersimpan!');
    }

    /**
     * Halaman cetak Laporan Audit Internal SMKP (A4 Portrait).
     * - Sebelum disahkan: dirender dari data hidup + watermark DRAFT.
     * - Setelah disahkan: dirender sepenuhnya dari snapshot JSON tersimpan.
     */
    public function cetak(Request $request, int|string $id, RadarChartSvg $radarSvg): View
    {
        $query = AuditSesi::with(['perusahaan.legalitas', 'user']);

        if (auth()->check() && auth()->user()->role === 'auditor') {
            $userArea = auth()->user()->area;
            if (empty($userArea)) {
                abort(403, 'Akun Anda belum ditugaskan ke area kerja manapun. Hubungi Administrator.');
            }
            $query->forUserArea($userArea);
        }

        $sesi = $query->findOrFail($id);
        $laporan = AuditLaporan::where('audit_sesi_id', $sesi->id)->first();

        if (! $laporan) {
            if (auth()->user()->role === 'auditor') {
                abort(404, 'Laporan Audit untuk sesi ini belum disusun.');
            }
            $laporan = AuditLaporan::getOrCreateForSesi($sesi);
        }

        if (auth()->check() && auth()->user()->role === 'auditor' && ! $laporan->isDisahkanAtauLebih()) {
            abort(403, 'Laporan Audit hanya dapat dicetak oleh Auditor setelah status Disahkan.');
        }

        $isFromSnapshot = false;
        $snapshot = null;
        $integrity = null;

        if ($laporan->isDisahkanAtauLebih()) {
            $snapshot = $laporan->latestSnapshot()->first();
            if ($snapshot) {
                $payload = $snapshot->payload;
                $isFromSnapshot = true;
                $integrity = $laporan->verifyLatestSnapshotIntegrity();
            } else {
                $payload = $this->workflow->buildCanonicalSnapshotPayload($laporan);
            }
        } else {
            $payload = $this->workflow->buildCanonicalSnapshotPayload($laporan);
        }

        $sampul = (isset($payload['sampul']) && is_array($payload['sampul']))
            ? $payload['sampul']
            : $this->resolver->sampul($laporan);
        $tanpaTtd = $request->boolean('tanpa_ttd');
        $rekapElemen = $payload['pencapaian']['rekap_elemen'] ?? [];
        $radarChartSvg = $radarSvg->render($rekapElemen);

        return view('laporan.cetak_laporan_audit', compact(
            'sesi',
            'laporan',
            'payload',
            'sampul',
            'tanpaTtd',
            'isFromSnapshot',
            'snapshot',
            'integrity',
            'radarChartSvg'
        ));
    }

    /**
     * Unggah Dokumen Acuan Wajib (RKAB, SOP Audit, Manual SMKP, Dokumen Lainnya).
     */
    public function storeDokumenAcuan(Request $request, int|string $id): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);

        $validated = $request->validate([
            'jenis_dokumen'   => ['required', Rule::in(array_keys(AuditDokumenAcuan::JENIS_OPTIONS))],
            'judul'           => 'required|string|max:200',
            'nomor_dokumen'   => 'nullable|string|max:100',
            'tanggal_dokumen' => 'nullable|date',
            'catatan'         => 'nullable|string|max:2000',
            'berkas'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'jenis_dokumen.required' => 'Jenis dokumen wajib dipilih.',
            'judul.required'         => 'Judul dokumen acuan wajib diisi.',
            'berkas.mimes'           => 'Berkas dokumen acuan harus berformat PDF, JPG, JPEG, atau PNG.',
            'berkas.max'             => 'Ukuran berkas dokumen acuan maksimal 5 MB.',
        ]);

        $filePath = null;
        if ($request->hasFile('berkas')) {
            $filePath = $request->file('berkas')->store('dokumen_acuan', 'attachments');
        }

        $doc = AuditDokumenAcuan::create([
            'audit_sesi_id'   => $sesi->id,
            'jenis_dokumen'   => $validated['jenis_dokumen'],
            'judul'           => trim($validated['judul']),
            'nomor_dokumen'   => isset($validated['nomor_dokumen']) && trim((string) $validated['nomor_dokumen']) !== '' ? trim((string) $validated['nomor_dokumen']) : null,
            'tanggal_dokumen' => $validated['tanggal_dokumen'] ?? null,
            'file_path'       => $filePath,
            'catatan'         => isset($validated['catatan']) && trim((string) $validated['catatan']) !== '' ? trim((string) $validated['catatan']) : null,
            'diunggah_oleh'   => auth()->id(),
        ]);

        AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Dokumen Acuan Audit',
            'tindakan'        => "Menambahkan dokumen acuan ({$doc->jenis_dokumen}): {$doc->judul} pada sesi #{$sesi->id}",
            'data_lama'       => null,
            'data_baru'       => $doc->toArray(),
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', "Dokumen acuan '{$doc->judul}' berhasil disimpan.");
    }

    /**
     * Hapus (soft delete) Dokumen Acuan Wajib.
     */
    public function destroyDokumenAcuan(int|string $id, int|string $docId): RedirectResponse
    {
        $sesi = AuditSesi::findOrFail($id);
        $doc = AuditDokumenAcuan::where('audit_sesi_id', $sesi->id)->findOrFail($docId);
        $old = $doc->toArray();
        $judul = $doc->judul;
        $doc->delete();

        AuditLog::create([
            'user_id'         => auth()->id(),
            'modul'           => 'Dokumen Acuan Audit',
            'tindakan'        => "Menghapus (Soft Delete) dokumen acuan '{$judul}' pada sesi #{$sesi->id}",
            'data_lama'       => $old,
            'data_baru'       => null,
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('admin.audit-sesi.laporan.show', $sesi->id)
            ->with('success', "Dokumen acuan '{$judul}' berhasil dihapus.");
    }

    /**
     * Menu Laporan Audit untuk role Auditor: HANYA menampilkan laporan berstatus disahkan/didistribusikan/dilaporkan
     * pada area kerja auditor yang login.
     */
    public function indexForAuditor(): View
    {
        $userArea = auth()->user()->area;
        if (empty($userArea)) {
            abort(403, 'Akun Anda belum ditugaskan ke area kerja manapun. Hubungi Administrator.');
        }

        $laporans = AuditLaporan::with(['auditSesi.perusahaan', 'latestSnapshot'])
            ->whereIn('status', ['disahkan', 'didistribusikan', 'dilaporkan'])
            ->whereHas('auditSesi', fn ($q) => $q->forUserArea($userArea))
            ->orderByDesc('tanggal_pengesahan')
            ->orderByDesc('id')
            ->get();

        return view('auditor.laporan.index', compact('laporans'));
    }
}
