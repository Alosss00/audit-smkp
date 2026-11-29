<?php

namespace Tests\Feature;

use App\Models\AuditDetail;
use App\Models\AuditLaporan;
use App\Models\AuditSesi;
use App\Models\AuditTahapAwal;
use App\Models\Elemen;
use App\Models\Kriteria;
use App\Models\Perusahaan;
use App\Models\SubElemen;
use App\Models\User;
use Database\Seeders\MasterTemplateLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaseM5Bab5LampiranPenutupTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $area = null): User
    {
        $uname = $role . '_' . uniqid();

        return User::create([
            'name'      => strtoupper($role) . ' Uji',
            'username'  => $uname,
            'email'     => $uname . '@contoh.test',
            'password'  => Hash::make('Password123!'),
            'role'      => $role,
            'is_active' => true,
            'area'      => $area ?? 'PT Contoh Tambang',
        ]);
    }

    public function test_bab_5_checklist_lampiran_dan_halaman_penutup(): void
    {
        $this->seed(MasterTemplateLaporanSeeder::class);

        $auditorSmkp = $this->makeUser('auditor_smkp');
        $auditorPic = $this->makeUser('auditor', 'PT Contoh Tambang');

        $pt = Perusahaan::create([
            'nama_perusahaan'     => 'PT Contoh Tambang',
            'kategori'            => 'Pemegang IUP',
            'alamat_kantor_pusat' => 'Jl. Pusat No. 1',
            'alamat_kantor_site'  => 'Jl. Site No. 2',
            'is_active'           => true,
        ]);

        $sesi = AuditSesi::create([
            'perusahaan_id'   => $pt->id,
            'user_id'         => $auditorSmkp->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-12-22',
            'tanggal_selesai' => '2025-12-26',
            'area_audit'      => $pt->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        $elemen = Elemen::create(['kode_elemen' => 'I', 'nama_elemen' => 'Kebijakan', 'bobot' => 100]);
        $sub = SubElemen::create(['elemen_id' => $elemen->id, 'kode_sub' => 'I.1', 'nama_sub' => 'Penyusunan', 'bobot' => 100, 'is_na' => false]);
        $krit = Kriteria::create(['sub_elemen_id' => $sub->id, 'kode_kriteria' => 'I.1.1', 'deskripsi' => 'Kriteria uji', 'nilai_maksimal' => 4]);
        AuditDetail::create([
            'audit_sesi_id' => $sesi->id,
            'kriteria_id'   => $krit->id,
            'nilai'         => 3,
            'is_na'         => false,
        ]);

        AuditTahapAwal::create([
            'audit_sesi_id'     => $sesi->id,
            'tim_audit_tahap_2' => [
                ['nama' => 'Auditor Anggota', 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
                ['nama' => 'Ketua Tim Penutup', 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'R1', 'user_id' => $auditorSmkp->id],
            ],
        ]);

        // Role auditor (PIC area) ditolak 403
        $this->actingAs($auditorPic)->put(route('admin.audit-sesi.laporan.penutup-lampiran', $sesi->id), [
            'tempat_penutup' => 'Terlarang',
        ])->assertStatus(403);

        // Kunci checklist tidak valid ditolak validasi
        $this->flushSession();
        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.laporan.penutup-lampiran', $sesi->id), [
            'lampiran_checklist' => ['butir_palsu'],
        ])->assertSessionHasErrors('lampiran_checklist.0');

        // Simpan checklist 5 butir (3 dicentang) + tempat & tanggal penutup
        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.laporan.penutup-lampiran', $sesi->id), [
            'lampiran_checklist' => ['formulir_kriteria', 'tindak_lanjut', 'respon_manajemen'],
            'tempat_penutup'     => 'Site Contoh <b>XSS</b>',
            'tanggal_penutup'    => '2025-12-30',
        ])->assertRedirect(route('admin.audit-sesi.laporan.show', $sesi->id))
            ->assertSessionHas('success');

        $laporan = AuditLaporan::where('audit_sesi_id', $sesi->id)->firstOrFail();
        $this->assertCount(3, $laporan->lampiran_checklist);
        $this->assertSame('Site Contoh <b>XSS</b>', $laporan->tempat_penutup);
        $this->assertSame('2025-12-30', $laporan->tanggal_penutup->format('Y-m-d'));

        // Cetak laporan -> verifikasi Bab V, Bab VI checklist 5 butir, dan Bab VII penutup
        $cetak = $this->actingAs($auditorSmkp)->get(route('admin.audit-sesi.laporan.cetak', $sesi->id));
        $cetak->assertStatus(200);

        // Bab V memakai hasil_audit_pengantar & tingkat_pencapaian + radar SVG
        $cetak->assertSee('audit internal sejak 22 Desember 2025 sampai dengan 26 Desember 2025');
        $cetak->assertSee('75,00 (tujuh puluh lima) persen.');
        $cetak->assertSee('<svg ', false);

        // Bab VI hanya 5 butir checklist
        $cetak->assertSee('Formulir Kriteria Audit');
        $cetak->assertSee('Tindak Lanjut Hasil Audit');
        $cetak->assertSee('Daftar Hadir Peserta Pertemuan Pembukaan Audit');
        $cetak->assertSee('Daftar Hadir Peserta Pertemuan Penutupan Audit');
        $cetak->assertSee('Respon Perusahaan Terhadap Pelaksanaan Audit');
        $cetak->assertSee('&#9745; Ada', false);
        $cetak->assertSee('&#9744; Tidak', false);

        // Bab VII penutup: tempat ter-escape, tanggal panjang Indonesia, pengantar kapital, urutan tim
        $cetak->assertSee('Site Contoh &lt;b&gt;XSS&lt;/b&gt;, 30 Desember 2025', false);
        $cetak->assertDontSee('<b>XSS</b>', false);
        $cetak->assertSee('TIM INTERNAL AUDITOR PT CONTOH TAMBANG:');

        $html = $cetak->getContent();
        $posClosing = strpos($html, 'VII. &nbsp;&nbsp;Halaman Penutup');
        $this->assertNotFalse($posClosing);
        $closingHtml = substr($html, $posClosing);
        $posLead = strpos($closingHtml, 'Ketua Tim Penutup');
        $posAnggota = strpos($closingHtml, 'Auditor Anggota');
        $this->assertNotFalse($posLead);
        $this->assertNotFalse($posAnggota);
        $this->assertLessThan($posAnggota, $posLead);
    }
}
