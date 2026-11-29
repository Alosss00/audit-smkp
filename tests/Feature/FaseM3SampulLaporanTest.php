<?php

namespace Tests\Feature;

use App\Models\AuditLaporan;
use App\Models\AuditSesi;
use App\Models\Perusahaan;
use App\Models\User;
use Database\Seeders\MasterTemplateLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaseM3SampulLaporanTest extends TestCase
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

    public function test_sampul_pemegang_iup_kontraktor_jobsite_alamat_kosong_dan_tanggal_satu_hari(): void
    {
        $this->seed(MasterTemplateLaporanSeeder::class);
        $admin = $this->makeUser('admin');

        // 1. Pemegang IUP (punya nama_jobsite tetapi tidak boleh tampil, alamat site kosong -> dihilangkan, tanggal satu hari)
        $ptIup = Perusahaan::create([
            'nama_perusahaan'     => 'PT Contoh Tambang Utama',
            'kategori'            => 'Pemegang IUP',
            'nama_jobsite'        => 'Jobsite Harusnya Tidak Tampil',
            'alamat_kantor_pusat' => 'Jl. Sudirman No. 1 Jakarta',
            'alamat_kantor_site'  => '',
            'is_active'           => true,
        ]);
        $sesiIup = AuditSesi::create([
            'perusahaan_id'   => $ptIup->id,
            'user_id'         => $admin->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-12-22',
            'tanggal_selesai' => '2025-12-22',
            'area_audit'      => $ptIup->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        $resIup = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.cetak', $sesiIup->id));
        $resIup->assertStatus(200);
        $resIup->assertSee('LAPORAN INTERNAL AUDIT PENERAPAN SISTEM MANAJEMEN KESELAMATAN PERTAMBANGAN MINERAL DAN BATUBARA');
        $resIup->assertSee('PT CONTOH TAMBANG UTAMA');
        $resIup->assertDontSee('JOBSITE');
        $resIup->assertSee('KANTOR PUSAT: JL. SUDIRMAN NO. 1 JAKARTA');
        $resIup->assertDontSee('KANTOR SITE:');
        $resIup->assertSee('22 DESEMBER 2025');
        $resIup->assertDontSee('22 DESEMBER 2025 -');

        // 2. Kontraktor DENGAN jobsite + rentang tanggal + dua alamat
        $ptKon = Perusahaan::create([
            'nama_perusahaan'     => 'PT Kontraktor Contoh',
            'kategori'            => 'Kontraktor',
            'nama_jobsite'        => 'Site Utara',
            'alamat_kantor_pusat' => 'Jl. Pusat No. 2',
            'alamat_kantor_site'  => 'Jl. Site No. 3',
            'is_active'           => true,
        ]);
        $sesiKon = AuditSesi::create([
            'perusahaan_id'   => $ptKon->id,
            'user_id'         => $admin->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-12-22',
            'tanggal_selesai' => '2025-12-26',
            'area_audit'      => $ptKon->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        $resKon = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.cetak', $sesiKon->id));
        $resKon->assertStatus(200);
        $resKon->assertSee('PT KONTRAKTOR CONTOH');
        $resKon->assertSee('JOBSITE SITE UTARA');
        $resKon->assertSee('KANTOR PUSAT: JL. PUSAT NO. 2');
        $resKon->assertSee('KANTOR SITE: JL. SITE NO. 3');
        $resKon->assertSee('22 DESEMBER 2025 - 26 DESEMBER 2025');

        // 3. Kontraktor TANPA jobsite -> peringatan tampil di editor, TIDAK tampil di cetak
        $ptKonKosong = Perusahaan::create([
            'nama_perusahaan'     => 'PT Kontraktor Tanpa Site',
            'kategori'            => 'Kontraktor',
            'nama_jobsite'        => null,
            'alamat_kantor_pusat' => 'Jl. Pusat No. 9',
            'alamat_kantor_site'  => null,
            'is_active'           => true,
        ]);
        $sesiKonKosong = AuditSesi::create([
            'perusahaan_id'   => $ptKonKosong->id,
            'user_id'         => $admin->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-11-10',
            'tanggal_selesai' => '2025-11-12',
            'area_audit'      => $ptKonKosong->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        $editorRes = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.show', $sesiKonKosong->id));
        $editorRes->assertStatus(200);
        $editorRes->assertSee('Pratinjau Sampul');
        $editorRes->assertSee('PT KONTRAKTOR TANPA SITE');
        $editorRes->assertSee('belum memiliki Nama Jobsite di Master Perusahaan');
        $editorRes->assertDontSee('Cetak sampul saja');

        $cetakKonKosong = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.cetak', $sesiKonKosong->id));
        $cetakKonKosong->assertStatus(200);
        $cetakKonKosong->assertDontSee('JOBSITE');
        $cetakKonKosong->assertDontSee('belum memiliki Nama Jobsite di Master Perusahaan');
    }

    public function test_sampul_escapes_html_and_auditor_rejected_before_disahkan_and_scoped_by_area(): void
    {
        $this->seed(MasterTemplateLaporanSeeder::class);
        $auditorSmkp = $this->makeUser('auditor_smkp');

        $ptXss = Perusahaan::create([
            'nama_perusahaan'     => 'PT Contoh <script>alert(1)</script>',
            'kategori'            => 'Subkontraktor',
            'nama_jobsite'        => '<b>Site XSS</b>',
            'alamat_kantor_pusat' => '<img src=x onerror=alert(1)>',
            'alamat_kantor_site'  => '',
            'is_active'           => true,
        ]);
        $sesiXss = AuditSesi::create([
            'perusahaan_id'   => $ptXss->id,
            'user_id'         => $auditorSmkp->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-10-01',
            'tanggal_selesai' => '2025-10-03',
            'area_audit'      => $ptXss->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        $ptLain = Perusahaan::create([
            'nama_perusahaan' => 'PT Area Lain',
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
        ]);
        $sesiLain = AuditSesi::create([
            'perusahaan_id'   => $ptLain->id,
            'user_id'         => $auditorSmkp->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-10-01',
            'tanggal_selesai' => '2025-10-03',
            'area_audit'      => $ptLain->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        // Cek escaping di editor & cetak
        $editorRes = $this->actingAs($auditorSmkp)->get(route('admin.audit-sesi.laporan.show', $sesiXss->id));
        $editorRes->assertStatus(200);
        $editorRes->assertDontSee('<script>alert(1)</script>', false);
        $editorRes->assertDontSee('<img src=x onerror=alert(1)>', false);
        $editorRes->assertSee('&lt;SCRIPT&gt;ALERT(1)&lt;/SCRIPT&gt;', false);

        $cetakRes = $this->actingAs($auditorSmkp)->get(route('admin.audit-sesi.laporan.cetak', $sesiXss->id));
        $cetakRes->assertStatus(200);
        $cetakRes->assertDontSee('<script>alert(1)</script>', false);
        $cetakRes->assertDontSee('<b>SITE XSS</b>', false);
        $cetakRes->assertSee('&lt;B&gt;SITE XSS&lt;/B&gt;', false);

        // Role auditor: ditolak sebelum disahkan (403), area lain (404), setelah disahkan diizinkan (200)
        $laporanXss = AuditLaporan::getOrCreateForSesi($sesiXss);
        $laporanLain = AuditLaporan::getOrCreateForSesi($sesiLain);
        $laporanLain->update(['status' => 'disahkan', 'tanggal_pengesahan' => now()]);

        $auditorPic = $this->makeUser('auditor', $ptXss->nama_perusahaan);
        $this->flushSession();

        // Draft di area sendiri -> 403
        $this->actingAs($auditorPic)->get(route('auditor.audit-sesi.laporan.cetak', $sesiXss->id))
            ->assertStatus(403);

        // Ditinjau di area sendiri -> tetap 403
        $laporanXss->update(['status' => 'ditinjau']);
        $this->actingAs($auditorPic)->get(route('auditor.audit-sesi.laporan.cetak', $sesiXss->id))
            ->assertStatus(403);

        // Disahkan di area lain -> 404
        $this->actingAs($auditorPic)->get(route('auditor.audit-sesi.laporan.cetak', $sesiLain->id))
            ->assertStatus(404);

        // Disahkan di area sendiri -> 200
        $laporanXss->update(['status' => 'disahkan', 'tanggal_pengesahan' => now()]);
        $this->actingAs($auditorPic)->get(route('auditor.audit-sesi.laporan.cetak', $sesiXss->id))
            ->assertStatus(200)
            ->assertSee('JOBSITE &lt;B&gt;SITE XSS&lt;/B&gt;', false);
    }
}
