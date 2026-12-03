<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AuditSesi;
use App\Models\Pica;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PicaController extends Controller
{
    /**
     * Display a listing of PICA items for the user's area.
     */
    public function index(Request $request): View
    {
        $userArea = auth()->user()->area;
        if (empty($userArea)) {
            abort(403, 'Akun Anda belum ditugaskan ke area manapun. Hubungi Administrator.');
        }

        $query = AuditSesi::forUserArea($userArea)
            ->whereHas('auditDetails.pica')
            ->with([
                'user',
                'perusahaan',
                'auditDetails' => function ($q) {
                    $q->whereHas('pica');
                },
                'auditDetails.pica',
                'auditDetails.kriteria.subElemen.elemen',
                'auditDetails.kriteria.subElemen.kriterias'
            ]);

        if ($request->filled('status')) {
            $status = $request->status;
            $query->whereHas('auditDetails.pica', function ($q) use ($status) {
                $q->where('status', $status);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('area_audit', 'like', "%{$search}%")
                  ->orWhereHas('auditDetails.pica', function ($qp) use ($search) {
                      $qp->where('deskripsi_temuan', 'like', "%{$search}%")
                        ->orWhere('akar_masalah', 'like', "%{$search}%");
                  });
            });
        }

        $auditSesis = $query->latest()->paginate(10);

        $basePicas = Pica::whereHas('auditDetail.auditSesi', fn ($q) => $q->forUserArea($userArea))
            ->with(['auditDetail.kriteria', 'auditDetail.auditSesi'])->get();

        $groupedSubTemuan = $basePicas->groupBy(function($p) {
            $sesiId = $p->auditDetail->audit_sesi_id ?? 0;
            $subId = $p->auditDetail->kriteria->sub_elemen_id ?? 0;
            return "{$sesiId}_{$subId}";
        });

        $subTotal = $groupedSubTemuan->count();
        $subOpen = 0;
        $subInProgress = 0;
        $subClosed = 0;

        foreach ($groupedSubTemuan as $subGroup) {
            if ($subGroup->contains('status', 'open')) {
                $subOpen++;
            } elseif ($subGroup->contains('status', 'in_progress')) {
                $subInProgress++;
            } else {
                $subClosed++;
            }
        }

        $stats = [
            'total'               => $subTotal,
            'open'                => $subOpen,
            'in_progress'         => $subInProgress,
            'closed'              => $subClosed,
            'total_kriteria'      => $basePicas->count(),
            'open_kriteria'       => $basePicas->where('status', 'open')->count(),
            'in_progress_kriteria'=> $basePicas->where('status', 'in_progress')->count(),
            'closed_kriteria'     => $basePicas->where('status', 'closed')->count(),
        ];

        $activeSesi = null;
        if ($request->filled('audit_sesi_id')) {
            $activeSesi = AuditSesi::forUserArea($userArea)->find($request->integer('audit_sesi_id'));
        }

        return view('auditor.pica.index', compact('auditSesis', 'stats', 'userArea', 'activeSesi'));
    }

    /**
     * Show edit form for Auditee/PIC area to fill root cause and upload proof.
     */
    public function edit(int|string $id): View
    {
        $userArea = auth()->user()->area;
        if (empty($userArea)) {
            abort(403, 'Akun Anda belum ditugaskan ke area manapun. Hubungi Administrator.');
        }

        $pica = Pica::whereHas('auditDetail.auditSesi', fn ($q) => $q->forUserArea($userArea))
            ->with(['auditDetail.kriteria.subElemen.elemen', 'auditDetail.auditSesi'])
            ->findOrFail($id);

        $lastLog = AuditLog::where('modul', 'PICA')
            ->where('tindakan', 'like', "%PICA #{$pica->id}%")
            ->with('user')
            ->latest('waktu_perubahan')
            ->first();

        return view('auditor.pica.edit', compact('pica', 'lastLog'));
    }

    /**
     * Update PICA record by Auditee/PIC Area.
     * Field-level authorization: STRICTLY strip status, tenggat_waktu, catatan_verifikasi_auditor!
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $userArea = auth()->user()->area;
        if (empty($userArea)) {
            abort(403, 'Akun Anda belum ditugaskan ke area manapun. Hubungi Administrator.');
        }

        $pica = Pica::whereHas('auditDetail.auditSesi', fn ($q) => $q->forUserArea($userArea))->findOrFail($id);

        $request->validate([
            'akar_masalah'               => 'nullable|string',
            'tindakan_koreksi'           => 'nullable|string',
            'tindakan_pencegahan'        => 'nullable|string',
            'bukti_perbaikan'            => 'nullable|file|mimes:jpeg,jpg,png,pdf,doc,docx,zip|max:5012',
            'persetujuan_auditi_nama'    => 'nullable|string|max:255',
            'tanggal_persetujuan_auditi' => 'nullable|date',
        ]);

        $originalData = $pica->getOriginal();

        $updatePayload = [
            'akar_masalah'               => $request->akar_masalah,
            'tindakan_koreksi'           => $request->tindakan_koreksi,
            'tindakan_pencegahan'        => $request->tindakan_pencegahan,
            'persetujuan_auditi_nama'    => $request->has('persetujuan_auditi_nama') ? $request->persetujuan_auditi_nama : $pica->persetujuan_auditi_nama,
            'tanggal_persetujuan_auditi' => $request->has('tanggal_persetujuan_auditi') ? ($request->tanggal_persetujuan_auditi ?: null) : $pica->tanggal_persetujuan_auditi,
        ];

        // Handle proof attachment upload to private attachments disk
        if ($request->hasFile('bukti_perbaikan') && $request->file('bukti_perbaikan')->isValid()) {
            if ($pica->bukti_perbaikan) {
                if (Storage::disk('attachments')->exists($pica->bukti_perbaikan)) {
                    Storage::disk('attachments')->delete($pica->bukti_perbaikan);
                } elseif (Storage::disk('public')->exists($pica->bukti_perbaikan)) {
                    Storage::disk('public')->delete($pica->bukti_perbaikan);
                }
            }
            $updatePayload['bukti_perbaikan'] = $request->file('bukti_perbaikan')->store('bukti_pica', 'attachments');
        }

        // Auto-transition from open to in_progress if root cause is provided
        if ($pica->status === 'open' && !empty($request->akar_masalah)) {
            $updatePayload['status'] = 'in_progress';
        }

        // Note: status, tenggat_waktu, catatan_verifikasi_auditor, kategori_temuan, kategori_ditetapkan_manual, justifikasi_kategori are EXPLICITLY NOT in $updatePayload!

        $pica->update($updatePayload);

        if ($pica->wasChanged()) {
            AuditLog::create([
                'user_id'         => auth()->id(),
                'modul'           => 'PICA',
                'tindakan'        => "Responden mengisi/update PICA #{$pica->id}",
                'data_lama'       => $originalData,
                'data_baru'       => $pica->getChanges(),
                'waktu_perubahan' => now(),
            ]);
        }

        return redirect()->route('auditor.pica.index')
            ->with('success', 'Tindak lanjut PICA berhasil diperbarui!');
    }
}
