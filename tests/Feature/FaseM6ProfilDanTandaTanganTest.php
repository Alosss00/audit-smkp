<?php

namespace Tests\Feature;

use App\Models\AuditLaporan;
use App\Models\AuditLaporanTandaTangan;
use App\Models\AuditSesi;
use App\Models\AuditTahapAwal;
use App\Models\Perusahaan;
use App\Models\User;
use Database\Seeders\MasterTemplateLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseM6ProfilDanTandaTanganTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $area = null): User
    {
        $uname = $role . '_' . uniqid();

        return User::create([
            'name'      => strtoupper($role) . ' ' . substr($uname, -4),
            'username'  => $uname,
            'email'     => $uname . '@contoh.test',
            'password'  => Hash::make('Rahasia123!'),
            'role'      => $role,
            'is_active' => true,
            'area'      => $area ?? 'PT Contoh Tambang',
        ]);
    }

    public function test_profil_upload_dan_akses_privat_foto_tanda_tangan(): void
    {
        Storage::fake('attachments');

        $admin = $this->makeUser('admin');
        $auditorSmkp = $this->makeUser('auditor_smkp');
        $auditorSmkpLain = $this->makeUser('auditor_smkp');
        $auditorPic = $this->makeUser('auditor', 'PT Contoh Tambang');

        // Halaman profil bisa dibuka semua user login
        $this->actingAs($auditorSmkp)->get(route('profile.show'))
            ->assertStatus(200)
            ->assertSee('Foto Tanda Tangan Pribadi');

        // Upload foto tanda tangan oleh auditor_smkp -> tersimpan di disk privat attachments
        $file = UploadedFile::fake()->image('ttd.png', 300, 120);
        $this->actingAs($auditorSmkp)->post(route('profile.signature.upload'), [
            'tanda_tangan' => $file,
        ])->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $auditorSmkp->refresh();
        $this->assertNotNull($auditorSmkp->tanda_tangan_path);
        Storage::disk('attachments')->assertExists($auditorSmkp->tanda_tangan_path);

        // Pemilik akun bisa mengakses gambar tanda tangannya
        $this->actingAs($auditorSmkp)->get(route('attachments.show', ['type' => 'tanda_tangan', 'id' => $auditorSmkp->id]))
            ->assertStatus(200);

        // Akun lain non-admin (auditor_smkp lain) ditolak 403
        $this->flushSession();
        $this->actingAs($auditorSmkpLain)->get(route('attachments.show', ['type' => 'tanda_tangan', 'id' => $auditorSmkp->id]))
            ->assertStatus(403);

        // Admin bisa melihat jika diperlukan
        $this->flushSession();
        $this->actingAs($admin)->get(route('attachments.show', ['type' => 'tanda_tangan', 'id' => $auditorSmkp->id]))
            ->assertStatus(200);

        // Role auditor (PIC area) ditolak 403 saat mencoba upload foto tanda tangan
        $this->flushSession();
        $this->actingAs($auditorPic)->post(route('profile.signature.upload'), [
            'tanda_tangan' => UploadedFile::fake()->image('ttd2.png', 200, 100),
        ])->assertStatus(403);

        // Hapus foto tanda tangan
        $this->flushSession();
        $this->actingAs($auditorSmkp)->delete(route('profile.signature.delete'))
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');
        $this->assertNull($auditorSmkp->fresh()->tanda_tangan_path);
    }

    public function test_sign_verifikasi_password_syarat_ditinjau_pembatalan_dan_cetak_tanpa_ttd(): void
    {
        Storage::fake('attachments');
        $this->seed(MasterTemplateLaporanSeeder::class);

        $lead = $this->makeUser('admin');
        $anggota = $this->makeUser('auditor_smkp');
        $bukanTim = $this->makeUser('auditor_smkp');

        $pt = Perusahaan::create([
            'nama_perusahaan'     => 'PT Contoh Tambang',
            'kategori'            => 'Pemegang IUP',
            'alamat_kantor_pusat' => 'Jl. Pusat No. 1',
            'alamat_kantor_site'  => 'Jl. Site No. 2',
            'is_active'           => true,
        ]);

        $sesi = AuditSesi::create([
            'perusahaan_id'   => $pt->id,
            'user_id'         => $lead->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-12-22',
            'tanggal_selesai' => '2025-12-26',
            'area_audit'      => $pt->nama_perusahaan,
            'status'          => 'selesai',
            'skor_akhir'      => 0,
        ]);

        AuditTahapAwal::create([
            'audit_sesi_id'     => $sesi->id,
            'tim_audit_tahap_2' => [
                ['user_id' => $lead->id, 'nama' => $lead->name, 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'R1'],
                ['user_id' => $anggota->id, 'nama' => $anggota->name, 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
            ],
        ]);

        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        // 1. Belum upload foto tanda tangan -> ditolak
        $this->actingAs($lead)->post(route('admin.audit-sesi.laporan.sign', $sesi->id), [
            'password' => 'Rahasia123!',
        ])->assertRedirect(route('admin.audit-sesi.laporan.show', $sesi->id))
            ->assertSessionHas('error');

        // Upload foto TTD untuk kedua penandatangan
        $leadPath = UploadedFile::fake()->image('lead.png', 200, 80)->store('tanda_tangan', 'attachments');
        $anggotaPath = UploadedFile::fake()->image('anggota.png', 200, 80)->store('tanda_tangan', 'attachments');
        $lead->update(['tanda_tangan_path' => $leadPath, 'tanda_tangan_updated_at' => now()]);
        $anggota->update(['tanda_tangan_path' => $anggotaPath, 'tanda_tangan_updated_at' => now()]);

        // 2. Password salah -> ditolak
        $this->actingAs($lead)->post(route('admin.audit-sesi.laporan.sign', $sesi->id), [
            'password' => 'SalahPassword!',
        ])->assertSessionHas('error');
        $this->assertEquals(0, AuditLaporanTandaTangan::where('audit_laporan_id', $laporan->id)->aktif()->count());

        // 3. Bukan anggota tim penandatangan -> ditolak
        $this->flushSession();
        $this->actingAs($bukanTim)->post(route('admin.audit-sesi.laporan.sign', $sesi->id), [
            'password' => 'Rahasia123!',
        ])->assertSessionHas('error');

        // 4. Lead menandatangani -> berhasil, tetapi submitReview masih ditolak karena anggota belum TTD
        $this->flushSession();
        $this->actingAs($lead)->post(route('admin.audit-sesi.laporan.sign', $sesi->id), [
            'password' => 'Rahasia123!',
        ])->assertSessionHas('success');

        $this->actingAs($lead)->post(route('admin.audit-sesi.laporan.submit-review', $sesi->id))
            ->assertSessionHas('error');
        $this->assertSame('draft', $laporan->fresh()->status);

        // 5. Mengubah isi draft otomatis membatalkan tanda tangan yang sudah ada
        $this->actingAs($lead)->put(route('admin.audit-sesi.laporan.penutup-lampiran', $sesi->id), [
            'tempat_penutup'     => 'Site Baru',
            'tanggal_penutup'    => '2025-12-30',
            'lampiran_checklist' => ['formulir_kriteria'],
        ])->assertSessionHas('success');
        $this->assertEquals(0, AuditLaporanTandaTangan::where('audit_laporan_id', $laporan->id)->aktif()->count());

        // 6. Kedua penandatangan menandatangani isi terbaru -> submitReview berhasil
        $this->actingAs($lead)->post(route('admin.audit-sesi.laporan.sign', $sesi->id), [
            'password' => 'Rahasia123!',
        ])->assertSessionHas('success');

        $this->flushSession();
        $this->actingAs($anggota)->post(route('admin.audit-sesi.laporan.sign', $sesi->id), [
            'password' => 'Rahasia123!',
        ])->assertSessionHas('success');

        // Cetak normal menampilkan gambar tanda tangan privat; ?tanpa_ttd=1 menyembunyikannya
        $cetakWithTtd = $this->actingAs($anggota)->get(route('admin.audit-sesi.laporan.cetak', $sesi->id));
        $cetakWithTtd->assertStatus(200);
        $cetakWithTtd->assertSee('attachments/tanda_tangan_laporan/');

        $cetakTanpaTtd = $this->actingAs($anggota)->get(route('admin.audit-sesi.laporan.cetak', $sesi->id) . '?tanpa_ttd=1');
        $cetakTanpaTtd->assertStatus(200);
        $cetakTanpaTtd->assertDontSee('attachments/tanda_tangan_laporan/');

        // Ajukan tinjauan -> berhasil ke status ditinjau
        $this->actingAs($anggota)->post(route('admin.audit-sesi.laporan.submit-review', $sesi->id))
            ->assertSessionHas('success');
        $this->assertSame('ditinjau', $laporan->fresh()->status);
    }
}
