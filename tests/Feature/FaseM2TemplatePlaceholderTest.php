<?php

namespace Tests\Feature;

use App\Models\AuditDetail;
use App\Models\AuditLaporan;
use App\Models\AuditLog;
use App\Models\AuditSesi;
use App\Models\Elemen;
use App\Models\Kriteria;
use App\Models\MasterTemplateLaporan;
use App\Models\Perusahaan;
use App\Models\SubElemen;
use App\Models\User;
use App\Services\LaporanAuditWorkflowService;
use App\Services\LaporanTemplateRenderer;
use Database\Seeders\MasterTemplateLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaseM2TemplatePlaceholderTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $username = null): User
    {
        $uname = $username ?? ($role . '_' . uniqid());

        return User::create([
            'name'          => strtoupper($role) . ' Uji',
            'username'      => $uname,
            'email'         => $uname . '@contoh.test',
            'password'      => Hash::make('Password123!'),
            'role'          => $role,
            'is_active'     => true,
            'area_tanggung' => 'PT Contoh Tambang',
        ]);
    }

    public function test_all_ten_templates_render_placeholders_escape_html_and_reject_unknown(): void
    {
        $this->seed(MasterTemplateLaporanSeeder::class);

        $admin = $this->makeUser('admin');
        $pt = Perusahaan::create([
            'nama_perusahaan' => 'PT Contoh Tambang',
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
        ]);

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

        // Nilai 3 dari 4 pada bobot elemen 100 -> skor 75.00%
        $elemen = Elemen::create(['kode_elemen' => 'I', 'nama_elemen' => 'Kebijakan', 'bobot' => 100]);
        $sub = SubElemen::create(['elemen_id' => $elemen->id, 'kode_sub' => 'I.1', 'nama_sub' => 'Penyusunan', 'bobot' => 100, 'is_na' => false]);
        $krit = Kriteria::create(['sub_elemen_id' => $sub->id, 'kode_kriteria' => 'I.1.1', 'deskripsi' => 'Kriteria uji', 'nilai_maksimal' => 4]);
        AuditDetail::create([
            'audit_sesi_id' => $sesi->id,
            'kriteria_id'   => $krit->id,
            'nilai'         => 3,
            'is_na'         => false,
        ]);

        $laporan = AuditLaporan::getOrCreateForSesi($sesi);

        $workflow = app(LaporanAuditWorkflowService::class);
        $renderer = app(LaporanTemplateRenderer::class);
        $context = $workflow->buildTemplateContext($laporan);

        // Pastikan seluruh 10 kode baru ada dan is_verified = false
        $templates = MasterTemplateLaporan::whereIn('bagian', MasterTemplateLaporan::LOCKED_TEMPLATE_CODES)
            ->get()
            ->keyBy('bagian');
        $this->assertCount(10, $templates);
        foreach ($templates as $tpl) {
            $this->assertFalse($tpl->is_verified);
        }

        // Render masing-masing template
        $this->assertSame(
            'LAPORAN INTERNAL AUDIT PENERAPAN SISTEM MANAJEMEN KESELAMATAN PERTAMBANGAN MINERAL DAN BATUBARA',
            $renderer->renderPlain($templates['sampul_judul']->isi_template, $context)
        );

        $lb1 = $renderer->renderPlain($templates['latar_belakang_1']->isi_template, $context);
        $this->assertStringContainsString('185.K/30/DJB/2019', $lb1);

        $lb2 = $renderer->renderPlain($templates['latar_belakang_2']->isi_template, $context);
        $this->assertStringContainsString('PT Contoh Tambang sejak 1 Januari 2025 sampai dengan 31 Desember 2025.', $lb2);

        $gu = $renderer->renderPlain($templates['gambaran_umum_pengantar']->isi_template, $context);
        $this->assertSame('Adapun gambaran umum PT Contoh Tambang adalah sebagai berikut:', $gu);

        $lingkup1 = $renderer->renderPlain($templates['lingkup_1']->isi_template, $context);
        $this->assertStringContainsString('merupakan audit internal yang merupakan audit berkala', $lingkup1);
        $this->assertStringContainsString('PT Contoh Tambang.', $lingkup1);

        $lingkup2 = $renderer->renderPlain($templates['lingkup_2']->isi_template, $context);
        $this->assertStringContainsString('judgement auditor', $lingkup2);

        $pelaksanaan = $renderer->renderPlain($templates['pelaksanaan_pengantar']->isi_template, $context);
        $this->assertStringContainsString('tim internal auditor PT Contoh Tambang', $pelaksanaan);
        $this->assertStringContainsString('22 Desember 2025 sampai dengan 26 Desember 2025', $pelaksanaan);

        $hasil = $renderer->renderPlain($templates['hasil_audit_pengantar']->isi_template, $context);
        $this->assertStringContainsString('audit internal sejak 22 Desember 2025 sampai dengan 26 Desember 2025', $hasil);

        $tingkat = $renderer->renderPlain($templates['tingkat_pencapaian']->isi_template, $context);
        $this->assertStringContainsString('75,00 (tujuh puluh lima) persen.', $tingkat);

        $penutup = $renderer->renderPlain($templates['penutup_pengantar']->isi_template, $context);
        $this->assertSame('TIM internal AUDITOR PT CONTOH TAMBANG:', $penutup);

        // Nilai berisi HTML harus ter-escape & placeholder tidak dikenal tetap ditolak
        $xssRendered = $renderer->renderEscaped(
            'Halo {{nama_perusahaan}} dan {{placeholder_liar}}',
            ['nama_perusahaan' => '<script>alert(1)</script>']
        );
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $xssRendered);
        $this->assertStringNotContainsString('<script>', $xssRendered);
        $this->assertStringContainsString('{{placeholder_liar}}', $xssRendered);

        // Kunci gaya cetak pada config/laporan.php
        $this->assertStringContainsString('Arial', (string) config('laporan.font'));
        $this->assertSame(18, config('laporan.ukuran_judul'));
        $this->assertSame(14, config('laporan.ukuran_sampul'));
        $this->assertSame(12, config('laporan.ukuran_isi'));
        $this->assertSame('justify', config('laporan.rata_isi'));
    }

    public function test_seeder_does_not_overwrite_admin_edits_and_reset_is_admin_only(): void
    {
        $this->seed(MasterTemplateLaporanSeeder::class);

        $admin = $this->makeUser('admin');
        $auditorSmkp = $this->makeUser('auditor_smkp');
        $auditor = $this->makeUser('auditor');

        $tpl = MasterTemplateLaporan::where('bagian', 'latar_belakang_1')->firstOrFail();
        $tpl->update([
            'isi_template' => 'Teks kustom hasil suntingan administrator.',
            'is_verified'  => true,
            'verified_by'  => $admin->id,
            'verified_at'  => now(),
        ]);

        // Jalankan seeder ulang -> tidak boleh menimpa baris yang sudah diubah admin
        $this->seed(MasterTemplateLaporanSeeder::class);
        $tpl->refresh();
        $this->assertSame('Teks kustom hasil suntingan administrator.', $tpl->isi_template);
        $this->assertTrue($tpl->is_verified);

        // Halaman master menampilkan peringatan nomor Kepdirjen & tombol Reset ke bawaan
        $this->actingAs($admin)->get(route('admin.master-template-laporan.index'))
            ->assertStatus(200)
            ->assertSee('185.K/30/DJB/2019')
            ->assertSee('185.K/37.04/DJB/2019')
            ->assertSee('Reset ke bawaan');

        // Non-admin ditolak (403) saat mencoba reset
        $this->flushSession();
        $this->actingAs($auditorSmkp)->post(route('admin.master-template-laporan.reset', $tpl->id))
            ->assertStatus(403);
        $this->flushSession();
        $this->actingAs($auditor)->post(route('admin.master-template-laporan.reset', $tpl->id))
            ->assertStatus(403);

        // Admin berhasil reset ke bawaan, is_verified kembali false, dan tercatat di AuditLog
        $this->flushSession();
        $this->actingAs($admin)->post(route('admin.master-template-laporan.reset', $tpl->id))
            ->assertRedirect(route('admin.master-template-laporan.index'))
            ->assertSessionHas('success');

        $tpl->refresh();
        $this->assertStringContainsString('185.K/30/DJB/2019', $tpl->isi_template);
        $this->assertFalse($tpl->is_verified);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'modul'   => 'Master Template Laporan',
        ]);
    }
}
