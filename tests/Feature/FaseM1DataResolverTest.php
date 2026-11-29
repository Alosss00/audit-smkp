<?php

namespace Tests\Feature;

use App\Models\AuditLaporan;
use App\Models\AuditSesi;
use App\Models\AuditTahapAwal;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\LaporanDataResolver;
use App\Support\TanggalIndonesia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaseM1DataResolverTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(string $role, bool $active = true, ?string $name = null): User
    {
        return User::create([
            'name'      => $name ?? ('User ' . $role . ' ' . uniqid()),
            'username'  => $role . '_' . uniqid(),
            'email'     => $role . '_' . uniqid() . '@contoh.test',
            'password'  => bcrypt('password'),
            'role'      => $role,
            'area'      => 'PT Contoh Tambang',
            'is_active' => $active,
        ]);
    }

    public function test_tanggal_indonesia_and_resolver_sampul_diacritics_jobsite_dates_and_empty_address(): void
    {
        $this->assertSame('22 Desember 2019', TanggalIndonesia::panjang('2019-12-22'));
        $this->assertSame('22 DESEMBER 2019', TanggalIndonesia::kapital('2019-12-22'));
        $this->assertSame('22 DESEMBER 2019', TanggalIndonesia::rentang('2019-12-22', '2019-12-22', true));
        $this->assertSame('22 DESEMBER 2019 - 26 DESEMBER 2019', TanggalIndonesia::rentang('2019-12-22', '2019-12-26', true));

        $admin = $this->makeUser('admin');
        $resolver = app(LaporanDataResolver::class);

        // Kontraktor dengan nama berdiakritik + jobsite + hanya alamat pusat (site kosong -> dihilangkan)
        $ptKontraktor = Perusahaan::create([
            'nama_perusahaan'     => 'PT Énergi Pertambangan',
            'kode_perusahaan'     => 'EP-01',
            'nama_jobsite'        => 'Jobsite Toka Contoh',
            'kategori'            => 'Kontraktor',
            'alamat_kantor_pusat' => 'Jl. Pusat No. 1',
            'alamat_kantor_site'  => '',
            'is_active'           => true,
        ]);
        $sesi1 = AuditSesi::create([
            'user_id'         => $admin->id,
            'perusahaan_id'   => $ptKontraktor->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-01-08',
            'tanggal_selesai' => '2026-01-12',
            'area_audit'      => $ptKontraktor->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);
        $lap1 = AuditLaporan::getOrCreateForSesi($sesi1);

        $sampul1 = $resolver->sampul($lap1);
        $this->assertSame('PT ÉNERGI PERTAMBANGAN', $sampul1['nama_perusahaan']);
        $this->assertSame('JOBSITE TOKA CONTOH', $sampul1['jobsite']);
        $this->assertCount(1, $sampul1['alamat_lines']);
        $this->assertSame('KANTOR PUSAT', $sampul1['alamat_lines'][0]['label']);
        $this->assertSame('8 JANUARI 2026 - 12 JANUARI 2026', $sampul1['tanggal_pelaksanaan']);
        $this->assertSame('2026-01-01', $lap1->periode_diaudit_mulai->format('Y-m-d'));
        $this->assertSame('2026-12-31', $lap1->periode_diaudit_selesai->format('Y-m-d'));

        // Pemegang IUP -> jobsite TIDAK muncul meski kolom nama_jobsite terisi; tanggal 1 hari
        $ptIup = Perusahaan::create([
            'nama_perusahaan' => 'PT Contoh IUP',
            'nama_jobsite'    => 'Harus Diabaikan',
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
        ]);
        $sesi2 = AuditSesi::create([
            'user_id'         => $admin->id,
            'perusahaan_id'   => $ptIup->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-03-10',
            'tanggal_selesai' => '2026-03-10',
            'area_audit'      => $ptIup->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);
        $lap2 = AuditLaporan::getOrCreateForSesi($sesi2);
        $sampul2 = $resolver->sampul($lap2);
        $this->assertNull($sampul2['jobsite']);
        $this->assertSame('10 MARET 2026', $sampul2['tanggal_pelaksanaan']);
    }

    public function test_resolver_tim_auditor_ordering_labeling_and_penandatangan(): void
    {
        $admin = $this->makeUser('admin', true, 'Ketua Aktif');
        $auditorSmkp = $this->makeUser('auditor_smkp', true, 'Auditor Aktif');
        $inactive = $this->makeUser('auditor_smkp', false, 'Auditor Nonaktif');
        $picArea = $this->makeUser('auditor', true, 'PIC Area');

        $pt = Perusahaan::create([
            'nama_perusahaan' => 'PT Contoh Tim',
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
        ]);
        $sesi = AuditSesi::create([
            'user_id'         => $admin->id,
            'perusahaan_id'   => $pt->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-05-01',
            'tanggal_selesai' => '2026-05-05',
            'area_audit'      => $pt->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        // Baris tanpa user_id (lama), auditor di atas ketua, user nonaktif, role salah
        AuditTahapAwal::create([
            'audit_sesi_id'     => $sesi->id,
            'tim_audit_tahap_2' => [
                ['nama' => 'Auditor Manual Lama', 'jabatan' => 'Auditor', 'no_registrasi' => 'REG-01'],
                ['nama' => 'Auditor Aktif', 'jabatan' => 'Auditor', 'no_registrasi' => 'REG-02', 'user_id' => $auditorSmkp->id],
                ['nama' => 'Ketua Aktif', 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'REG-00', 'user_id' => $admin->id],
                ['nama' => 'Auditor Nonaktif', 'jabatan' => 'Auditor', 'no_registrasi' => 'REG-03', 'user_id' => $inactive->id],
                ['nama' => 'PIC Area', 'jabatan' => 'Auditor', 'no_registrasi' => 'REG-04', 'user_id' => $picArea->id],
                ['nama' => '', 'jabatan' => 'Auditor', 'no_registrasi' => ''],
            ],
        ]);

        $resolver = app(LaporanDataResolver::class);
        $tim = $resolver->timAuditor($sesi);
        $this->assertCount(5, $tim);
        // Ketua Tim Audit diurutkan pertama & diberi label Lead Auditor
        $this->assertSame('Lead Auditor', $tim[0]['label_jabatan']);
        $this->assertSame('Ketua Aktif', $tim[0]['nama']);
        $this->assertSame('Auditor', $tim[1]['label_jabatan']);
        $this->assertNull($tim[1]['user_id']);

        // Penandatangan hanya akun aktif & role admin/auditor_smkp
        $penandatangan = $resolver->penandatangan($sesi);
        $this->assertCount(2, $penandatangan);
        $this->assertSame([$admin->id, $auditorSmkp->id], array_column($penandatangan, 'user_id'));
    }

    public function test_tahap_awal_user_id_validation_and_non_admin_jobsite_forbidden(): void
    {
        $admin = $this->makeUser('admin', true, 'Admin Uji');
        $auditorSmkp = $this->makeUser('auditor_smkp', true, 'Auditor SMKP Uji');
        $inactive = $this->makeUser('auditor_smkp', false, 'Nonaktif Uji');
        $picArea = $this->makeUser('auditor', true, 'PIC Area Uji');

        $pt = Perusahaan::create([
            'nama_perusahaan' => 'PT Contoh Validasi',
            'kategori'        => 'Kontraktor',
            'is_active'       => true,
        ]);
        $sesi = AuditSesi::create([
            'user_id'         => $admin->id,
            'perusahaan_id'   => $pt->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-06-01',
            'tanggal_selesai' => '2026-06-05',
            'area_audit'      => $pt->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        // 1. User tidak aktif ditolak
        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.tahap-awal.update', $sesi->id), [
            'tim_audit_tahap_2' => [
                ['user_id' => $inactive->id, 'nama' => 'Nonaktif Uji', 'jabatan' => 'Auditor', 'no_registrasi' => 'R1'],
            ],
        ])->assertSessionHasErrors('tim_audit_tahap_2.0.user_id');

        // 2. Role salah (auditor) ditolak
        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.tahap-awal.update', $sesi->id), [
            'tim_audit_tahap_2' => [
                ['user_id' => $picArea->id, 'nama' => 'PIC Area Uji', 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
            ],
        ])->assertSessionHasErrors('tim_audit_tahap_2.0.user_id');

        // 3. Akun dobel dalam satu daftar tim ditolak
        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.tahap-awal.update', $sesi->id), [
            'tim_audit_tahap_2' => [
                ['user_id' => $admin->id, 'nama' => 'Admin Uji', 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'R1'],
                ['user_id' => $admin->id, 'nama' => 'Admin Uji', 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
            ],
        ])->assertSessionHasErrors('tim_audit_tahap_2.1.user_id');

        // 4. Baris valid dengan & tanpa user_id berhasil disimpan
        $this->actingAs($auditorSmkp)
            ->from(route('admin.audit-sesi.tahap-awal', $sesi->id))
            ->put(route('admin.audit-sesi.tahap-awal.update', $sesi->id), [
                'tim_audit_tahap_2' => [
                    ['user_id' => $admin->id, 'nama' => '', 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'R1'],
                    ['user_id' => '', 'nama' => 'Auditor Manual', 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
                ],
            ])
            ->assertRedirect(route('admin.audit-sesi.tahap-awal', $sesi->id))
            ->assertSessionHas('success');

        $ta = AuditTahapAwal::where('audit_sesi_id', $sesi->id)->firstOrFail();
        $this->assertCount(2, $ta->tim_audit_tahap_2);
        $this->assertSame($admin->id, $ta->tim_audit_tahap_2[0]['user_id']);
        $this->assertSame('Admin Uji', $ta->tim_audit_tahap_2[0]['nama']);
        $this->assertArrayNotHasKey('user_id', $ta->tim_audit_tahap_2[1]);

        // 5. Non-admin tidak bisa mengubah nama_jobsite (403)
        $this->actingAs($auditorSmkp)->put(route('admin.perusahaans.update', $pt->id), [
            'nama_perusahaan' => $pt->nama_perusahaan,
            'kategori'        => 'Kontraktor',
            'nama_jobsite'    => 'Jobsite Ilegal',
        ])->assertStatus(403);

        // 6. Admin bisa mengubah nama_jobsite
        $this->flushSession();
        $this->actingAs($admin)->put(route('admin.perusahaans.update', $pt->id), [
            'nama_perusahaan' => $pt->nama_perusahaan,
            'kategori'        => 'Kontraktor',
            'nama_jobsite'    => 'Jobsite Resmi',
        ])->assertRedirect(route('admin.perusahaans.index'));
        $this->assertSame('Jobsite Resmi', $pt->fresh()->nama_jobsite);
    }
}
