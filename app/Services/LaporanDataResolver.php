<?php

namespace App\Services;

use App\Models\AuditLaporan;
use App\Models\AuditSesi;
use App\Models\MasterTemplateLaporan;
use App\Models\User;
use App\Support\TanggalIndonesia;

class LaporanDataResolver
{
    public const DEFAULT_SAMPUL_JUDUL = 'LAPORAN INTERNAL AUDIT PENERAPAN SISTEM MANAJEMEN KESELAMATAN PERTAMBANGAN MINERAL DAN BATUBARA';

    /**
     * Data sampul laporan (nilai mentah; escape dilakukan saat render di view).
     *
     * @return array<string, mixed>
     */
    public function sampul(AuditLaporan $laporan): array
    {
        $laporan->loadMissing('auditSesi.perusahaan');
        $sesi = $laporan->auditSesi;
        $perusahaan = $sesi?->perusahaan;

        $tplJudul = MasterTemplateLaporan::where('bagian', 'sampul_judul')
            ->where('is_active', true)
            ->value('isi_template');
        $judul = trim((string) ($tplJudul ?: self::DEFAULT_SAMPUL_JUDUL));

        $namaRaw = trim((string) ($perusahaan?->nama_perusahaan ?? $sesi?->area_audit ?? ''));
        $namaKapital = $namaRaw !== '' ? mb_strtoupper($namaRaw, 'UTF-8') : '';

        $kategoriJobsite = (array) config('laporan.kategori_jobsite', ['Kontraktor', 'Subkontraktor']);
        $jobsiteRaw = trim((string) ($perusahaan?->nama_jobsite ?? ''));
        $isKategoriJobsite = $perusahaan && in_array((string) $perusahaan->kategori, $kategoriJobsite, true);
        $jobsiteKapital = ($isKategoriJobsite && $jobsiteRaw !== '')
            ? mb_strtoupper($jobsiteRaw, 'UTF-8')
            : null;

        $alamatLines = [];
        $alamatPusat = trim((string) ($perusahaan?->alamat_kantor_pusat ?? ''));
        if ($alamatPusat !== '') {
            $alamatLines[] = [
                'label' => 'KANTOR PUSAT',
                'nilai' => mb_strtoupper($alamatPusat, 'UTF-8'),
            ];
        }
        $alamatSite = trim((string) ($perusahaan?->alamat_kantor_site ?? ''));
        if ($alamatSite !== '') {
            $alamatLines[] = [
                'label' => 'KANTOR SITE',
                'nilai' => mb_strtoupper($alamatSite, 'UTF-8'),
            ];
        }

        $pelaksanaan = $sesi ? $this->tanggalPelaksanaan($sesi) : [
            'rentang_kapital' => '',
        ];

        return [
            'judul'               => mb_strtoupper($judul, 'UTF-8'),
            'nama_perusahaan'     => $namaKapital,
            'jobsite'             => $jobsiteKapital,
            'alamat_lines'        => $alamatLines,
            'tanggal_pelaksanaan' => $pelaksanaan['rentang_kapital'],
        ];
    }

    /**
     * Tanggal pelaksanaan audit dari audit_sesis.tanggal_mulai dan tanggal_selesai.
     *
     * @return array{mulai: ?string, selesai: ?string, mulai_panjang: string, selesai_panjang: string, rentang: string, rentang_kapital: string, sama: bool}
     */
    public function tanggalPelaksanaan(AuditSesi $sesi): array
    {
        $mulai = $sesi->tanggal_mulai;
        $selesai = $sesi->tanggal_selesai;
        $sama = ($mulai && $selesai && $mulai->isSameDay($selesai));

        return [
            'mulai'           => $mulai ? $mulai->format('Y-m-d') : null,
            'selesai'         => $selesai ? $selesai->format('Y-m-d') : null,
            'mulai_panjang'   => TanggalIndonesia::panjang($mulai),
            'selesai_panjang' => TanggalIndonesia::panjang($selesai),
            'rentang'         => TanggalIndonesia::rentang($mulai, $selesai, false),
            'rentang_kapital' => TanggalIndonesia::rentang($mulai, $selesai, true),
            'sama'            => $sama,
        ];
    }

    /**
     * Periode yang diaudit dari kolom periode_diaudit_mulai & periode_diaudit_selesai di audit_laporans.
     *
     * @return array{mulai: ?string, selesai: ?string, mulai_panjang: string, selesai_panjang: string, lengkap: bool}
     */
    public function periodeDiaudit(AuditLaporan $laporan): array
    {
        $mulai = $laporan->periode_diaudit_mulai;
        $selesai = $laporan->periode_diaudit_selesai;

        return [
            'mulai'           => $mulai ? $mulai->format('Y-m-d') : null,
            'selesai'         => $selesai ? $selesai->format('Y-m-d') : null,
            'mulai_panjang'   => TanggalIndonesia::panjang($mulai),
            'selesai_panjang' => TanggalIndonesia::panjang($selesai),
            'lengkap'         => ($mulai !== null && $selesai !== null),
        ];
    }

    /**
     * Tim auditor dari AuditTahapAwal sesuai config('laporan.sumber_tim') (tahap_2 | tahap_1 | gabungan).
     * Baris tanpa nama dilewati. 'Ketua Tim Audit' dilabel 'Lead Auditor' dan diurutkan pertama.
     *
     * @return array<int, array{nama: string, jabatan: string, label_jabatan: string, no_registrasi: string, user_id: ?int}>
     */
    public function timAuditor(AuditSesi $sesi): array
    {
        $sesi->loadMissing('tahapAwal');
        $tahapAwal = $sesi->tahapAwal;
        if (! $tahapAwal) {
            return [];
        }

        $sumber = (string) config('laporan.sumber_tim', 'tahap_2');
        $rawList = match ($sumber) {
            'tahap_1'  => (array) ($tahapAwal->tim_audit_tahap_1 ?? []),
            'gabungan' => array_merge(
                (array) ($tahapAwal->tim_audit_tahap_1 ?? []),
                (array) ($tahapAwal->tim_audit_tahap_2 ?? [])
            ),
            default    => (array) ($tahapAwal->tim_audit_tahap_2 ?? []),
        };

        $leads = [];
        $auditors = [];
        $seenKeys = [];

        foreach ($rawList as $row) {
            if (! is_array($row)) {
                continue;
            }
            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }

            $userId = isset($row['user_id']) && is_numeric($row['user_id']) && (int) $row['user_id'] > 0
                ? (int) $row['user_id']
                : null;

            $dedupKey = $sumber === 'gabungan'
                ? ($userId ? 'u:' . $userId : 'n:' . mb_strtolower($nama, 'UTF-8'))
                : null;
            if ($dedupKey !== null) {
                if (isset($seenKeys[$dedupKey])) {
                    continue;
                }
                $seenKeys[$dedupKey] = true;
            }

            $jabatanRaw = trim((string) ($row['jabatan'] ?? 'Auditor'));
            $isKetua = mb_strtolower($jabatanRaw, 'UTF-8') === 'ketua tim audit'
                || mb_strtolower($jabatanRaw, 'UTF-8') === 'lead auditor';

            $item = [
                'nama'          => $nama,
                'jabatan'       => $isKetua ? 'Ketua Tim Audit' : 'Auditor',
                'label_jabatan' => $isKetua ? 'Lead Auditor' : 'Auditor',
                'no_registrasi' => trim((string) ($row['no_registrasi'] ?? '')),
                'user_id'       => $userId,
            ];

            if ($isKetua) {
                $leads[] = $item;
            } else {
                $auditors[] = $item;
            }
        }

        return array_values(array_merge($leads, $auditors));
    }

    /**
     * Subset timAuditor() yang memiliki akun valid, aktif, role diizinkan,
     * dan jabatan termasuk config('laporan.jabatan_penandatangan').
     *
     * @return array<int, array{nama: string, jabatan: string, label_jabatan: string, no_registrasi: string, user_id: int, user_role: string}>
     */
    public function penandatangan(AuditSesi $sesi): array
    {
        $tim = $this->timAuditor($sesi);
        if (empty($tim)) {
            return [];
        }

        $userIds = array_values(array_unique(array_filter(array_column($tim, 'user_id'))));
        if (empty($userIds)) {
            return [];
        }

        $allowedRoles = (array) config('laporan.role_penandatangan', ['admin', 'auditor_smkp']);
        $allowedJabatan = (array) config('laporan.jabatan_penandatangan', ['Lead Auditor', 'Auditor']);

        $validUsers = User::whereIn('id', $userIds)
            ->where('is_active', true)
            ->whereIn('role', $allowedRoles)
            ->get(['id', 'name', 'role'])
            ->keyBy('id');

        $result = [];
        foreach ($tim as $member) {
            $uid = $member['user_id'];
            if (! $uid || ! isset($validUsers[$uid])) {
                continue;
            }
            if (! in_array($member['label_jabatan'], $allowedJabatan, true)) {
                continue;
            }
            $result[] = array_merge($member, [
                'user_id'   => $uid,
                'user_role' => (string) $validUsers[$uid]->role,
            ]);
        }

        return $result;
    }

    /**
     * Daftar pesan peringatan untuk editor laporan (tidak ikut dicetak).
     *
     * @return array<int, string>
     */
    public function peringatan(AuditLaporan $laporan): array
    {
        $laporan->loadMissing('auditSesi.perusahaan', 'auditSesi.tahapAwal');
        $sesi = $laporan->auditSesi;
        $perusahaan = $sesi?->perusahaan;
        $warnings = [];

        if (! $perusahaan || trim((string) $perusahaan->alamat_kantor_pusat) === '') {
            $warnings[] = 'Alamat kantor pusat perusahaan belum diisi di Master Perusahaan.';
        }
        if (! $perusahaan || trim((string) $perusahaan->alamat_kantor_site) === '') {
            $warnings[] = 'Alamat kantor site perusahaan belum diisi di Master Perusahaan.';
        }

        $kategoriJobsite = (array) config('laporan.kategori_jobsite', ['Kontraktor', 'Subkontraktor']);
        if ($perusahaan && in_array((string) $perusahaan->kategori, $kategoriJobsite, true) && trim((string) $perusahaan->nama_jobsite) === '') {
            $warnings[] = 'Perusahaan berkategori ' . $perusahaan->kategori . ' belum memiliki Nama Jobsite di Master Perusahaan.';
        }

        $periode = $this->periodeDiaudit($laporan);
        if (! $periode['lengkap']) {
            $warnings[] = 'Periode yang diaudit (tanggal mulai dan selesai) belum lengkap.';
        }

        $tim = $sesi ? $this->timAuditor($sesi) : [];
        if (empty($tim)) {
            $warnings[] = 'Daftar tim auditor pada Dokumen Tahap Awal (' . config('laporan.sumber_tim', 'tahap_2') . ') masih kosong.';
        } else {
            $unlinked = array_filter($tim, fn ($m) => empty($m['user_id']));
            if (! empty($unlinked)) {
                $warnings[] = 'Terdapat ' . count($unlinked) . ' anggota tim auditor yang belum tertaut ke akun pengguna.';
            }
        }

        return $warnings;
    }
}
