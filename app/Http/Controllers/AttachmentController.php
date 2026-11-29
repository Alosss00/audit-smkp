<?php

namespace App\Http\Controllers;

use App\Models\AuditDaftarHadir;
use App\Models\AuditDetail;
use App\Models\AuditDokumenAcuan;
use App\Models\AuditLaporanDistribusi;
use App\Models\AuditLaporanIujp;
use App\Models\AuditLaporanProfil;
use App\Models\AuditLaporanTandaTangan;
use App\Models\AuditResponManajemen;
use App\Models\Perusahaan;
use App\Models\Pica;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttachmentController extends Controller
{
    /**
     * Safely deliver uploaded audit attachments and PICA proofs behind authentication & authorization.
     */
    public function show(Request $request, string $type, int|string $id, ?string $filename = null): BinaryFileResponse
    {
        $user = auth()->user();

        if ($type === 'pica') {
            $pica = Pica::with('auditDetail.auditSesi')->findOrFail($id);

            // Scoping check for Auditor Perusahaan
            if ($user->role === 'auditor') {
                $sesi = $pica->auditDetail?->auditSesi;
                if (!$sesi || !$sesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat bukti temuan area ini.');
                }
            }

            $path = $pica->bukti_perbaikan;
            if (!$path) {
                abort(404, 'File bukti perbaikan tidak ditemukan.');
            }

            $fullPath = $this->resolveFilePath($path);
            if (!$fullPath) {
                abort(404, 'File bukti perbaikan tidak ditemukan pada storage.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'lampiran') {
            $detail = AuditDetail::with('auditSesi')->findOrFail($id);

            // Scoping check for Auditor Perusahaan
            if ($user->role === 'auditor') {
                $sesi = $detail->auditSesi;
                if (!$sesi || !$sesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat lampiran sesi audit ini.');
                }
            }

            // Find matching path in lampiran_array
            $matchedPath = null;
            foreach ($detail->lampiran_array as $p) {
                if ($filename && basename($p) === $filename) {
                    $matchedPath = $p;
                    break;
                }
            }

            // If no exact filename provided or not matched, use first attachment
            if (!$matchedPath && !empty($detail->lampiran_array)) {
                $matchedPath = $detail->lampiran_array[0];
            }

            if (!$matchedPath) {
                abort(404, 'File lampiran kriteria tidak ditemukan.');
            }

            $fullPath = $this->resolveFilePath($matchedPath);
            if (!$fullPath) {
                abort(404, 'File lampiran kriteria tidak ditemukan pada storage.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'struktur_organisasi') {
            $profil = AuditLaporanProfil::with('laporan.auditSesi')->findOrFail($id);

            if ($user->role === 'auditor') {
                $sesi = $profil->laporan?->auditSesi;
                if (!$sesi || !$sesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat berkas struktur organisasi sesi audit ini.');
                }
            }

            $path = $profil->struktur_organisasi_path;
            if (!$path) {
                abort(404, 'Berkas struktur organisasi belum diunggah.');
            }

            $fullPath = $this->resolveFilePath($path);
            if (!$fullPath) {
                abort(404, 'Berkas struktur organisasi tidak ditemukan pada storage.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'distribusi_laporan') {
            $distribusi = AuditLaporanDistribusi::with('laporan.auditSesi')->findOrFail($id);

            if ($user->role === 'auditor') {
                $sesi = $distribusi->laporan?->auditSesi;
                if (!$sesi || !$sesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat bukti distribusi laporan sesi audit ini.');
                }
            }

            $path = $distribusi->bukti_path;
            if (!$path) {
                abort(404, 'Berkas bukti distribusi tidak ditemukan.');
            }

            $fullPath = $this->resolveFilePath($path);
            if (!$fullPath) {
                abort(404, 'Berkas bukti distribusi tidak ditemukan pada storage.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'daftar_hadir_scan') {
            $dh = AuditDaftarHadir::with('auditSesi')->findOrFail($id);
            if ($user->role === 'auditor') {
                if (!$dh->auditSesi || !$dh->auditSesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat scan daftar hadir sesi audit ini.');
                }
            }
            if (!$dh->scan_path || !($fullPath = $this->resolveFilePath($dh->scan_path))) {
                abort(404, 'Berkas scan daftar hadir tidak ditemukan.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'respon_manajemen') {
            $rm = AuditResponManajemen::with('auditSesi')->findOrFail($id);
            if ($user->role === 'auditor') {
                if (!$rm->auditSesi || !$rm->auditSesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumen respon manajemen sesi audit ini.');
                }
            }
            if (!$rm->dokumen_path || !($fullPath = $this->resolveFilePath($rm->dokumen_path))) {
                abort(404, 'Berkas respon manajemen tidak ditemukan.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'laporan_iujp') {
            $iujp = AuditLaporanIujp::with('laporan.auditSesi')->findOrFail($id);
            if ($user->role === 'auditor') {
                $sesi = $iujp->laporan?->auditSesi;
                if (!$sesi || !$sesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumen hasil audit IUJP sesi ini.');
                }
            }
            if (!$iujp->dokumen_path || !($fullPath = $this->resolveFilePath($iujp->dokumen_path))) {
                abort(404, 'Berkas hasil audit IUJP tidak ditemukan.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'dokumen_acuan') {
            $doc = AuditDokumenAcuan::with('auditSesi')->findOrFail($id);
            if ($user->role === 'auditor') {
                if (!$doc->auditSesi || !$doc->auditSesi->matchesUserArea($user->area)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumen acuan sesi audit ini.');
                }
            }
            if (!$doc->file_path || !($fullPath = $this->resolveFilePath($doc->file_path))) {
                abort(404, 'Berkas dokumen acuan tidak ditemukan.');
            }

            return $this->buildSecureFileResponse($fullPath);
        }

        if ($type === 'tanda_tangan') {
            $targetUser = User::findOrFail($id);
            if ($user->id !== $targetUser->id && ! $user->isAdmin()) {
                abort(403, 'Anda tidak memiliki hak akses untuk melihat foto tanda tangan akun lain.');
            }
            if (! $targetUser->tanda_tangan_path || ! Storage::disk('attachments')->exists($targetUser->tanda_tangan_path)) {
                abort(404, 'Foto tanda tangan tidak ditemukan.');
            }

            return $this->buildSecureFileResponse(Storage::disk('attachments')->path($targetUser->tanda_tangan_path));
        }

        if ($type === 'tanda_tangan_laporan') {
            $ttd = AuditLaporanTandaTangan::with('laporan.auditSesi')->findOrFail($id);
            $laporan = $ttd->laporan;
            $sesi = $laporan?->auditSesi;

            if ($user->role === 'auditor') {
                if (! $sesi || ! $sesi->matchesUserArea($user->area) || ! $laporan || ! $laporan->isDisahkanAtauLebih()) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat tanda tangan laporan ini.');
                }
            }

            if (! $ttd->tanda_tangan_path || ! Storage::disk('attachments')->exists($ttd->tanda_tangan_path)) {
                abort(404, 'Berkas foto tanda tangan laporan tidak ditemukan.');
            }

            return $this->buildSecureFileResponse(Storage::disk('attachments')->path($ttd->tanda_tangan_path));
        }

        if ($type === 'logo_perusahaan') {
            $pt = Perusahaan::findOrFail($id);
            if ($user->role === 'auditor') {
                $userArea = trim((string) $user->area);
                if ($userArea === '' || mb_strtolower($userArea, 'UTF-8') !== mb_strtolower((string) $pt->nama_perusahaan, 'UTF-8')) {
                    abort(403, 'Anda tidak memiliki hak akses untuk melihat logo perusahaan area lain.');
                }
            }
            if (! $pt->logo_path || ! Storage::disk('attachments')->exists($pt->logo_path)) {
                abort(404, 'Logo perusahaan tidak ditemukan.');
            }

            return $this->buildSecureFileResponse(Storage::disk('attachments')->path($pt->logo_path));
        }

        if ($type === 'logo_archi') {
            $privatePath = 'logo_perusahaan/logo_archi.png';
            if (Storage::disk('attachments')->exists($privatePath)) {
                return $this->buildSecureFileResponse(Storage::disk('attachments')->path($privatePath));
            }
            $publicPath = public_path('images/logo_archi.png');
            if (is_file($publicPath)) {
                return $this->buildSecureFileResponse($publicPath);
            }
            abort(404, 'Logo Archi Indonesia tidak ditemukan.');
        }

        abort(404, 'Tipe berkas tidak dikenali.');
    }

    /**
     * Resolve absolute file path, prioritizing private attachments disk with fallback to public disk.
     */
    protected function resolveFilePath(string $relativePath): ?string
    {
        if (Storage::disk('attachments')->exists($relativePath)) {
            return Storage::disk('attachments')->path($relativePath);
        }

        if (Storage::disk('public')->exists($relativePath)) {
            return Storage::disk('public')->path($relativePath);
        }

        return null;
    }

    /**
     * Build secure BinaryFileResponse with proper Content-Type, X-Content-Type-Options, and Content-Disposition.
     */
    protected function buildSecureFileResponse(string $fullPath): BinaryFileResponse
    {
        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $basename = basename($fullPath);

        $mimeType = @mime_content_type($fullPath);
        if (!$mimeType || $mimeType === 'application/x-empty') {
            $extensionMap = [
                'pdf'  => 'application/pdf',
                'png'  => 'image/png',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif'  => 'image/gif',
                'webp' => 'image/webp',
                'svg'  => 'image/svg+xml',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'zip'  => 'application/zip',
                'txt'  => 'text/plain',
            ];
            $mimeType = $extensionMap[$extension] ?? 'application/octet-stream';
        }

        $inlineExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        $disposition = in_array($extension, $inlineExtensions, true)
            ? 'inline; filename="' . addcslashes($basename, '"') . '"'
            : 'attachment; filename="' . addcslashes($basename, '"') . '"';

        $headers = [
            'Content-Type'           => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition'    => $disposition,
        ];

        return response()->file($fullPath, $headers);
    }
}

