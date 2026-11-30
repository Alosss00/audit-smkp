<?php

namespace Tests\Feature;

use App\Models\AuditLaporan;
use App\Models\AuditSesi;
use App\Models\AuditTahapAwal;
use App\Models\Perusahaan;
use App\Models\User;
use Database\Seeders\MasterTemplateLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaseM4Bab1Sampai4Test extends TestCase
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

    public function test_simpan_konten_bab_manual_bertingkat_dan_render_bab_1_sampai_4(): void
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

        // Tim Tahap II dengan Auditor dulu lalu Ketua Tim -> resolver harus urutkan Lead Auditor pertama
        AuditTahapAwal::create([
            'audit_sesi_id'     => $sesi->id,
            'tim_audit_tahap_2' => [
                ['nama' => 'Anggota Satu', 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
                ['nama' => 'Ketua Tim Contoh', 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'R1', 'user_id' => $auditorSmkp->id],
            ],
        ]);

        // Role auditor (PIC area) ditolak 403 saat mencoba menyimpan konten bab
        $this->actingAs($auditorPic)->put(route('admin.audit-sesi.laporan.konten-bab', $sesi->id), [
            'lingkup_items' => ['Area Terlarang'],
        ])->assertStatus(403);

        // Simpan isian manual Bab II (bertingkat) & Bab III (daftar poin)
        $this->flushSession();
        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.laporan.konten-bab', $sesi->id), [
            'gambaran_umum_items' => [
                [
                    'judul'    => 'Profil Operasi <script>alert(1)</script>',
                    'isi'      => 'Perusahaan menjalankan operasi penambangan terbuka.',
                    'sub_poin' => ['Lokasi Pit Utara', 'Fasilitas Pengolahan Utama', ''],
                ],
                [
                    'judul'    => 'Tenaga Kerja',
                    'isi'      => 'Jumlah pekerja lapangan dan kantor sesuai RKAB.',
                    'sub_poin' => [],
                ],
                ['judul' => '', 'isi' => '', 'sub_poin' => ['']], // baris kosong dibersihkan
            ],
            'lingkup_items' => [
                'Kegiatan Penambangan',
                'Kegiatan Pengolahan dan Pemurnian',
                '',
            ],
        ])->assertRedirect(route('admin.audit-sesi.laporan.show', $sesi->id))
            ->assertSessionHas('success');

        $laporan = AuditLaporan::where('audit_sesi_id', $sesi->id)->firstOrFail();
        $this->assertCount(2, $laporan->gambaran_umum_items);
        $this->assertCount(2, $laporan->gambaran_umum_items[0]['sub_poin']);
        $this->assertCount(2, $laporan->lingkup_items);

        // Cetak draft -> verifikasi Bab I–IV memakai template M2 + manual Bab II/III + tim otomatis Tahap II
        $cetak = $this->actingAs($auditorSmkp)->get(route('admin.audit-sesi.laporan.cetak', $sesi->id));
        $cetak->assertStatus(200);

        // Bab I (latar_belakang_1 & latar_belakang_2)
        $cetak->assertSee('185.K/30/DJB/2019');
        $cetak->assertSee('PT Contoh Tambang sejak 1 Januari 2025 sampai dengan 31 Desember 2025.');

        // Bab II (gambaran_umum_pengantar + manual bertingkat + HTML escaped)
        $cetak->assertSee('Adapun gambaran umum PT Contoh Tambang adalah sebagai berikut:');
        $cetak->assertSee('2.1');
        $cetak->assertSee('Profil Operasi &lt;script&gt;alert(1)&lt;/script&gt;', false);
        $cetak->assertDontSee('<script>alert(1)</script>', false);
        $cetak->assertSee('2.1.1');
        $cetak->assertSee('Lokasi Pit Utara');
        $cetak->assertSee('2.1.2');
        $cetak->assertSee('Fasilitas Pengolahan Utama');
        $cetak->assertSee('2.2');

        // Bab III (lingkup_1, lingkup_2 + daftar poin manual)
        $cetak->assertSee('merupakan audit internal yang merupakan audit berkala');
        $cetak->assertSee('judgement auditor');
        $cetak->assertSee('3.1');
        $cetak->assertSee('Kegiatan Penambangan');
        $cetak->assertSee('3.2');
        $cetak->assertSee('Kegiatan Pengolahan dan Pemurnian');

        // Bab IV (pelaksanaan_pengantar + tim otomatis Tahap II dengan Lead Auditor pertama)
        $cetak->assertSee('22 Desember 2025 sampai dengan 26 Desember 2025');
        $html = $cetak->getContent();
        $posLead = strpos($html, 'Ketua Tim Contoh');
        $posAnggota = strpos($html, 'Anggota Satu');
        $this->assertNotFalse($posLead);
        $this->assertNotFalse($posAnggota);
        $this->assertLessThan($posAnggota, $posLead, 'Lead Auditor harus dicetak sebelum Auditor');

        // Setelah status bukan draft (ditinjau), update konten bab ditolak
        $laporan->update(['status' => 'ditinjau']);
        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.laporan.konten-bab', $sesi->id), [
            'lingkup_items' => ['Diubah Saat Ditinjau'],
        ])->assertRedirect(route('admin.audit-sesi.laporan.show', $sesi->id))
            ->assertSessionHas('error');

        $this->assertCount(2, $laporan->fresh()->lingkup_items);
    }

    public function test_tanpa_batas_karakter_dan_format_word_tab_bullet_penomoran_aman_xss(): void
    {
        $this->seed(MasterTemplateLaporanSeeder::class);
        $auditorSmkp = $this->makeUser('auditor_smkp');
        $pt = Perusahaan::create([
            'nama_perusahaan' => 'PT Contoh Panjang',
            'kategori'        => 'Pemegang IUP',
            'is_active'       => true,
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

        $longIsi = "\tParagraf pembuka **tebal** dan *miring* " . str_repeat('uraian panjang ', 500);
        $longSubPoin = "\tParagraf sub-poin masuk:\n• Poin satu\n1. Nomor satu\na. Huruf satu <script>alert(1)</script> " . str_repeat('detail ', 450);

        $this->actingAs($auditorSmkp)->put(route('admin.audit-sesi.laporan.konten-bab', $sesi->id), [
            'gambaran_umum_items' => [
                [
                    'judul'    => 'Uraian Sangat Panjang',
                    'isi'      => $longIsi,
                    'sub_poin' => [$longSubPoin],
                ],
            ],
            'lingkup_items' => [str_repeat('Lingkup panjang ', 60)],
        ])->assertRedirect(route('admin.audit-sesi.laporan.show', $sesi->id))
            ->assertSessionHas('success');

        $cetak = $this->actingAs($auditorSmkp)->get(route('admin.audit-sesi.laporan.cetak', $sesi->id));
        $cetak->assertStatus(200);
        $cetak->assertSee('<span class="rt-tab"></span>', false);
        $cetak->assertSee('<strong>tebal</strong>', false);
        $cetak->assertSee('<em>miring</em>', false);
        $cetak->assertSee('<span class="rt-marker">•</span>', false);
        $cetak->assertSee('<span class="rt-marker">1.</span>', false);
        $cetak->assertSee('<span class="rt-marker">a.</span>', false);
        $cetak->assertDontSee('<script>alert(1)</script>', false);
        $cetak->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
