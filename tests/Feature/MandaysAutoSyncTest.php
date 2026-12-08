<?php

namespace Tests\Feature;

use App\Models\AuditSesi;
use App\Models\AuditTahapAwal;
use App\Models\MasterHariKerjaAudit;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MandaysAutoSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createFixtures(): array
    {
        $admin = User::factory()->create([
            'role'      => 'admin',
            'area'      => 'Toka Tindung',
            'is_active' => true,
        ]);

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT. Meares Soputan Mining',
            'kode_perusahaan' => 'MSM',
            'is_active'       => true,
        ]);

        $sesi = AuditSesi::create([
            'user_id'         => $admin->id,
            'perusahaan_id'   => $perusahaan->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-02-01',
            'tanggal_selesai' => '2026-02-05',
            'area_audit'      => $perusahaan->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        // Seed Master Hari Kerja row matching 86-125 workers (Tinggi = 11.0)
        MasterHariKerjaAudit::create([
            'jumlah_min'    => 86,
            'jumlah_max'    => 125,
            'hari_tinggi'   => 11.0,
            'hari_menengah' => 8.0,
            'hari_rendah'   => 5.5,
            'is_verified'   => true,
            'sumber'        => 'Kepdirjen 185',
        ]);

        // Seed Tahap Awal: Form II.A (tim_audit_tahap_1) has 2 qualified auditors (Ketua Tim Audit & Auditor)
        // + 1 row without auditor role (empty jabatan) and 1 row with non-auditor role (Observer) -> must count ONLY 2!
        $tahapAwal = AuditTahapAwal::getOrCreateForSesi($sesi);
        $tahapAwal->update([
            'tim_audit_tahap_1' => [
                ['nama' => 'Auditor 1', 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'R1'],
                ['nama' => 'Auditor 2', 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
                ['nama' => 'Pendamping Tanpa Jabatan', 'jabatan' => '', 'no_registrasi' => ''],
                ['nama' => 'Observer Lapangan', 'jabatan' => 'Observer', 'no_registrasi' => ''],
            ],
            'tim_audit_tahap_2' => [
                ['nama' => 'Auditor 1', 'jabatan' => 'Ketua Tim Audit', 'no_registrasi' => 'R1'],
                ['nama' => 'Auditor 2', 'jabatan' => 'Auditor', 'no_registrasi' => 'R2'],
                ['nama' => 'Auditor 3', 'jabatan' => 'Auditor', 'no_registrasi' => 'R3'],
                ['nama' => 'Auditor 4', 'jabatan' => 'Auditor', 'no_registrasi' => 'R4'],
            ],
        ]);

        return compact('admin', 'sesi', 'tahapAwal');
    }

    public function test_auto_10_percent_adjustment_when_at_least_one_kondisi_ya_and_zero_when_none(): void
    {
        $f = $this->createFixtures();

        // Case A: No kondisi Ya -> faktor = 0.0, total = 11.0, tahap1 = 1.1, tahap2 = 9.9
        // Divided by 2 qualified auditors from Form II.A (9.9 / 2 = 4.95 -> 5.0 Hari, 2 Auditor)
        $resNone = $this->actingAs($f['admin'])
            ->postJson(route('admin.audit-sesi.tahap-awal.hitung-hari', $f['sesi']->id), [
                'jumlah_pekerja'          => 87,
                'kelas_risiko'            => 'Tinggi',
                'kondisi_ya'              => [],
                'auto_faktor_penyesuaian' => true,
            ]);

        $resNone->assertOk()->assertJson([
            'success' => true,
            'data'    => [
                'mandays_awal'           => 11.0,
                'faktor_hari'            => 0.0,
                'total_mandays'          => 11.0,
                'alokasi_tahap_1'        => 1.1,
                'alokasi_tahap_2_hari'   => 9.9,
                'jumlah_auditor_tahap_1' => 2,
                'jumlah_auditor_tahap_2' => 2,
                'alokasi_tahap_2_text'   => '9,9 Hari (5.0 Hari, 2 Auditor)',
            ],
        ]);

        // Case B: Minimal 1 kondisi Ya -> faktor = 11.0 * 10% = 1.1, total = 12.1, tahap1 = 1.2, tahap2 = 10.9
        // Divided by 2 qualified auditors from Form II.A (10.9 / 2 = 5.45 -> 5.5 Hari, 2 Auditor)
        $resYa = $this->actingAs($f['admin'])
            ->postJson(route('admin.audit-sesi.tahap-awal.hitung-hari', $f['sesi']->id), [
                'jumlah_pekerja'          => 87,
                'kelas_risiko'            => 'Tinggi',
                'kondisi_ya'              => [1],
                'auto_faktor_penyesuaian' => true,
            ]);

        $resYa->assertOk()->assertJson([
            'success' => true,
            'data'    => [
                'mandays_awal'           => 11.0,
                'faktor_hari'            => 1.1,
                'total_mandays'          => 12.1,
                'alokasi_tahap_1'        => 1.2,
                'alokasi_tahap_2_hari'   => 10.9,
                'jumlah_auditor_tahap_1' => 2,
                'jumlah_auditor_tahap_2' => 2,
                'alokasi_tahap_2_text'   => '10,9 Hari (5.5 Hari, 2 Auditor)',
            ],
        ]);
    }

    public function test_tahap_awal_view_embeds_master_hari_kerja_and_auto_sync_script(): void
    {
        $f = $this->createFixtures();

        $resp = $this->actingAs($f['admin'])->get(route('admin.audit-sesi.tahap-awal', $f['sesi']->id));
        $resp->assertOk();
        $resp->assertSee('masterHariKerjaRows', false);
        $resp->assertSee('recalculateMandaysAndAlokasi', false);
        $resp->assertSee('hintAlokasiTahap1', false);
        $resp->assertSee('"jumlah_min":86', false);
    }

    public function test_kontraktor_alamat_perusahaan_is_manual_and_not_pulled_from_master(): void
    {
        $f = $this->createFixtures();
        $kontraktor = Perusahaan::create([
            'nama_perusahaan'    => 'PT. Kontraktor Uji',
            'kode_perusahaan'    => 'KTR',
            'kategori'           => 'Kontraktor',
            'alamat_kantor_site' => 'ALAMAT MASTER KONTRAKTOR TIDAK BOLEH DITARIK',
            'is_active'          => true,
        ]);

        $sesiKontraktor = AuditSesi::create([
            'user_id'         => $f['admin']->id,
            'perusahaan_id'   => $kontraktor->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-03-01',
            'tanggal_selesai' => '2026-03-05',
            'area_audit'      => $kontraktor->nama_perusahaan,
            'status'          => 'draft',
            'skor_akhir'      => 0,
        ]);

        $resp = $this->actingAs($f['admin'])->get(route('admin.audit-sesi.tahap-awal', $sesiKontraktor->id));
        $resp->assertOk();
        $resp->assertDontSee('ALAMAT MASTER KONTRAKTOR TIDAK BOLEH DITARIK', false);

        $tahapAwal = AuditTahapAwal::where('audit_sesi_id', $sesiKontraktor->id)->first();
        $this->assertEmpty($tahapAwal->alamat_kantor_site);
    }
}
