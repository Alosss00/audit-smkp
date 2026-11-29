<?php

namespace Tests\Feature;

use App\Models\AuditLaporan;
use App\Models\AuditSesi;
use App\Models\Perusahaan;
use App\Models\User;
use Database\Seeders\MasterTemplateLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogoDinamisPerusahaanTest extends TestCase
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

    public function test_logo_dinamis_upload_cetak_dan_tanpa_hardcode(): void
    {
        Storage::fake('attachments');
        $this->seed(MasterTemplateLaporanSeeder::class);

        $admin = $this->makeUser('admin');
        $auditorSmkp = $this->makeUser('auditor_smkp');

        // 1. Perusahaan tanpa logo -> cetak polos tanpa logo & tanpa hardcode MSM/TTN/Archi/Toka Tindung
        $ptPolos = Perusahaan::create([
            'nama_perusahaan' => 'PT Contoh Polos',
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
        ]);
        $sesiPolos = AuditSesi::create([
            'perusahaan_id'   => $ptPolos->id,
            'user_id'         => $admin->id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-12-22',
            'tanggal_selesai' => '2025-12-26',
            'area_audit'      => $ptPolos->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        $resPolos = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.cetak', $sesiPolos->id));
        $resPolos->assertStatus(200);
        $resPolos->assertDontSee('TOKA TINDUNG PROJECT');
        $resPolos->assertDontSee('logo_msm.jpg');
        $resPolos->assertDontSee('logo_ttn.jpg');
        $resPolos->assertDontSee('logo_archi.png');
        $resPolos->assertDontSee('attachments/logo_perusahaan/');

        // 2. Non-admin (auditor_smkp) ditolak 403 saat mengubah logo perusahaan
        $this->flushSession();
        $this->actingAs($auditorSmkp)->put(route('admin.perusahaans.update', $ptPolos->id), [
            'nama_perusahaan' => $ptPolos->nama_perusahaan,
            'kategori'        => 'Pemegang IUP',
            'logo'            => UploadedFile::fake()->image('logo.png', 200, 80),
        ])->assertStatus(403);

        // 3. Admin mengunggah logo perusahaan -> disimpan di disk attachments & tampil di cetakan
        $this->flushSession();
        $this->actingAs($admin)->put(route('admin.perusahaans.update', $ptPolos->id), [
            'nama_perusahaan' => $ptPolos->nama_perusahaan,
            'kategori'        => 'Pemegang IUP',
            'is_active'       => 1,
            'logo'            => UploadedFile::fake()->image('logo_contoh.png', 200, 80),
        ])->assertRedirect(route('admin.perusahaans.index'));

        $ptPolos->refresh();
        $this->assertNotNull($ptPolos->logo_path);
        Storage::disk('attachments')->assertExists($ptPolos->logo_path);

        // Endpoint privat attachments menyajikan logo perusahaan
        $this->actingAs($admin)->get(route('attachments.show', ['type' => 'logo_perusahaan', 'id' => $ptPolos->id]))
            ->assertStatus(200);

        // Cetak sekarang menampilkan logo dinamis perusahaan (bukan hardcode)
        $resLogo = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.cetak', $sesiPolos->id));
        $resLogo->assertStatus(200);
        $resLogo->assertSee('attachments/logo_perusahaan/' . $ptPolos->id);
        $resLogo->assertDontSee('TOKA TINDUNG PROJECT');
        $resLogo->assertDontSee('logo_archi.png');

        // 4. Admin menghapus logo dengan hapus_logo=1 -> cetakan kembali polos
        $oldPath = $ptPolos->logo_path;
        $this->actingAs($admin)->put(route('admin.perusahaans.update', $ptPolos->id), [
            'nama_perusahaan' => $ptPolos->nama_perusahaan,
            'kategori'        => 'Pemegang IUP',
            'is_active'       => 1,
            'hapus_logo'      => 1,
        ])->assertRedirect(route('admin.perusahaans.index'));

        $ptPolos->refresh();
        $this->assertNull($ptPolos->logo_path);
        Storage::disk('attachments')->assertMissing($oldPath);

        $resAfterDelete = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.cetak', $sesiPolos->id));
        $resAfterDelete->assertStatus(200);
        $resAfterDelete->assertDontSee('attachments/logo_perusahaan/');
    }

    public function test_header_3_kolom_toka_tindung_khusus_msm_dan_ttn(): void
    {
        Storage::fake('attachments');
        $this->seed(MasterTemplateLaporanSeeder::class);

        $admin = $this->makeUser('admin');
        $msmLogo = UploadedFile::fake()->image('logo_msm.jpg', 200, 80)->store('logo_perusahaan', 'attachments');
        $ttnLogo = UploadedFile::fake()->image('logo_ttn.jpg', 200, 80)->store('logo_perusahaan', 'attachments');

        $ptMsm = Perusahaan::create([
            'nama_perusahaan' => 'PT Meares Soputan Mining',
            'kode_perusahaan' => 'PT MSM',
            'logo_path'       => $msmLogo,
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
        ]);
        $ptTtn = Perusahaan::create([
            'nama_perusahaan' => 'PT Tambang Tondano Nusa Jaya',
            'kode_perusahaan' => 'PT TTN',
            'logo_path'       => $ttnLogo,
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
        ]);

        foreach ([$ptMsm, $ptTtn] as $pt) {
            $sesi = AuditSesi::create([
                'perusahaan_id'   => $pt->id,
                'user_id'         => $admin->id,
                'tahun_periode'   => 2025,
                'tanggal_mulai'   => '2025-12-22',
                'tanggal_selesai' => '2025-12-26',
                'area_audit'      => $pt->nama_perusahaan,
                'status'          => 'draft',
                'skor_akhir'      => 0,
            ]);

            $res = $this->actingAs($admin)->get(route('admin.audit-sesi.laporan.cetak', $sesi->id));
            $res->assertStatus(200);
            $res->assertSee('TOKA TINDUNG PROJECT');
            $res->assertSee('attachments/logo_perusahaan/' . $pt->id);
            $res->assertSee('attachments/logo_archi/1');
        }

        // Endpoint logo_archi mengembalikan 200 OK
        $this->actingAs($admin)->get(route('attachments.show', ['type' => 'logo_archi', 'id' => 1]))
            ->assertStatus(200);
    }
}
