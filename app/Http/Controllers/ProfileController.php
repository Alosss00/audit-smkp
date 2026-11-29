<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();
        $allowedRoles = (array) config('laporan.role_penandatangan', ['admin', 'auditor_smkp']);
        $canManageSignature = in_array($user->role, $allowedRoles, true);
        $hasSignature = ! empty($user->tanda_tangan_path) && Storage::disk('attachments')->exists($user->tanda_tangan_path);

        return view('profile.show', compact('user', 'canManageSignature', 'hasSignature'));
    }

    public function uploadSignature(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $allowedRoles = (array) config('laporan.role_penandatangan', ['admin', 'auditor_smkp']);
        if (! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Role akun Anda tidak memiliki kewenangan mengunggah tanda tangan penandatangan laporan.');
        }

        $request->validate([
            'tanda_tangan' => 'required|file|image|mimes:png,jpg,jpeg|max:2048|dimensions:max_width=2000,max_height=2000',
        ], [
            'tanda_tangan.required'   => 'Berkas foto tanda tangan wajib dipilih.',
            'tanda_tangan.image'      => 'Berkas harus berupa gambar yang valid.',
            'tanda_tangan.mimes'      => 'Format foto tanda tangan harus PNG, JPG, atau JPEG.',
            'tanda_tangan.max'        => 'Ukuran foto tanda tangan maksimal 2 MB.',
            'tanda_tangan.dimensions' => 'Dimensi gambar tanda tangan maksimal 2000x2000 piksel.',
        ]);

        $file = $request->file('tanda_tangan');
        $oldPath = $user->tanda_tangan_path;
        $storedPath = $file->store('tanda_tangan', 'attachments');

        $user->update([
            'tanda_tangan_path'       => $storedPath,
            'tanda_tangan_updated_at' => now(),
        ]);

        if ($oldPath && $oldPath !== $storedPath && Storage::disk('attachments')->exists($oldPath)) {
            Storage::disk('attachments')->delete($oldPath);
        }

        AuditLog::create([
            'user_id'         => $user->id,
            'modul'           => 'Profil & Tanda Tangan',
            'tindakan'        => "Mengunggah/memperbarui foto tanda tangan akun ({$user->username})",
            'data_lama'       => ['tanda_tangan_path' => $oldPath],
            'data_baru'       => ['tanda_tangan_path' => $storedPath],
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('profile.show')
            ->with('success', 'Foto tanda tangan berhasil disimpan secara privat.');
    }

    public function deleteSignature(): RedirectResponse
    {
        $user = auth()->user();
        $allowedRoles = (array) config('laporan.role_penandatangan', ['admin', 'auditor_smkp']);
        if (! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Role akun Anda tidak memiliki kewenangan menghapus tanda tangan penandatangan laporan.');
        }

        $oldPath = $user->tanda_tangan_path;
        if ($oldPath && Storage::disk('attachments')->exists($oldPath)) {
            Storage::disk('attachments')->delete($oldPath);
        }

        $user->update([
            'tanda_tangan_path'       => null,
            'tanda_tangan_updated_at' => null,
        ]);

        AuditLog::create([
            'user_id'         => $user->id,
            'modul'           => 'Profil & Tanda Tangan',
            'tindakan'        => "Menghapus foto tanda tangan akun ({$user->username})",
            'data_lama'       => ['tanda_tangan_path' => $oldPath],
            'data_baru'       => ['tanda_tangan_path' => null],
            'waktu_perubahan' => now(),
        ]);

        return redirect()->route('profile.show')
            ->with('success', 'Foto tanda tangan berhasil dihapus.');
    }
}
