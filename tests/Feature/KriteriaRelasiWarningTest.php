<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\KriteriaRelasiController;
use App\Models\AuditDetail;
use App\Models\AuditSesi;
use App\Models\Elemen;
use App\Models\Kriteria;
use App\Models\KriteriaRelasi;
use App\Models\Perusahaan;
use App\Models\SubElemen;
use App\Models\User;
use App\Services\KriteriaRelasiKonsistensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class KriteriaRelasiWarningTest extends TestCase
{
    use RefreshDatabase;

    private function seedMinimalSmkpFixtures(): array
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

        $el1 = Elemen::create(['kode_elemen' => 'I', 'nama_elemen' => 'Kebijakan', 'bobot' => 10]);
        $subI1 = SubElemen::create(['elemen_id' => $el1->id, 'kode_sub' => 'I.1', 'nama_sub' => 'Penyusunan Kebijakan', 'nilai_maksimal' => 4]);
        $subI2 = SubElemen::create(['elemen_id' => $el1->id, 'kode_sub' => 'I.2', 'nama_sub' => 'Isi Kebijakan', 'nilai_maksimal' => 4]);

        $kI1 = Kriteria::create(['sub_elemen_id' => $subI1->id, 'kode_kriteria' => 'I.1', 'deskripsi' => 'Penyusunan Kebijakan', 'nilai_maksimal' => 4]);
        $kI2 = Kriteria::create(['sub_elemen_id' => $subI2->id, 'kode_kriteria' => 'I.2', 'deskripsi' => 'Isi Kebijakan', 'nilai_maksimal' => 4]);

        $el2 = Elemen::create(['kode_elemen' => 'II', 'nama_elemen' => 'Perencanaan', 'bobot' => 15]);
        $subII2 = SubElemen::create(['elemen_id' => $el2->id, 'kode_sub' => 'II.2', 'nama_sub' => 'Manajemen Risiko', 'nilai_maksimal' => 4]);
        $kII24 = Kriteria::create(['sub_elemen_id' => $subII2->id, 'kode_kriteria' => 'II.2.4', 'deskripsi' => 'Penilaian dan Pengendalian Risiko', 'nilai_maksimal' => 4]);

        $el3 = Elemen::create(['kode_elemen' => 'III', 'nama_elemen' => 'Organisasi dan Personel', 'bobot' => 17]);
        $subIII2 = SubElemen::create(['elemen_id' => $el3->id, 'kode_sub' => 'III.2', 'nama_sub' => 'Penunjukan KTT', 'nilai_maksimal' => 4]);
        $kIII21 = Kriteria::create(['sub_elemen_id' => $subIII2->id, 'kode_kriteria' => 'III.2.1', 'deskripsi' => 'Penunjukan KTT', 'nilai_maksimal' => 4]);

        $el4 = Elemen::create(['kode_elemen' => 'IV', 'nama_elemen' => 'Implementasi', 'bobot' => 35]);
        $subIV1 = SubElemen::create(['elemen_id' => $el4->id, 'kode_sub' => 'IV.1', 'nama_sub' => 'Pengelolaan Operasional', 'nilai_maksimal' => 8]);
        $kIV11 = Kriteria::create(['sub_elemen_id' => $subIV1->id, 'kode_kriteria' => 'IV.1.1', 'deskripsi' => 'Prosedur Operasi/Kerja', 'nilai_maksimal' => 4]);
        $kIV12 = Kriteria::create(['sub_elemen_id' => $subIV1->id, 'kode_kriteria' => 'IV.1.2', 'deskripsi' => 'Izin Kerja Khusus', 'nilai_maksimal' => 4]);

        // Seed Sheet 2 (kunci) & Sheet 1 (referensi) relations
        KriteriaRelasi::create([
            'kriteria_asal_kode'    => 'I.1',
            'kriteria_tujuan_kode'  => 'I.2',
            'jenis_relasi'          => 'kunci',
            'deskripsi_keterkaitan' => 'Kebijakan yang disusun harus diterjemahkan ke isi kebijakan.',
        ]);
        KriteriaRelasi::create([
            'kriteria_asal_kode'    => 'II.2.4',
            'kriteria_tujuan_kode'  => 'IV.1',
            'jenis_relasi'          => 'kunci',
            'deskripsi_keterkaitan' => 'Penilaian/pengendalian risiko diterapkan melalui prosedur operasi dan kerja.',
        ]);
        KriteriaRelasi::create([
            'kriteria_asal_kode'    => 'III.2',
            'kriteria_tujuan_kode'  => 'I.1',
            'jenis_relasi'          => 'referensi',
            'deskripsi_keterkaitan' => 'KTT berperan dalam penyusunan dan penerapan kebijakan.',
        ]);

        $sesi = AuditSesi::create([
            'user_id'         => $admin->id,
            'perusahaan_id'   => $perusahaan->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-01-10',
            'tanggal_selesai' => '2026-01-15',
            'area_audit'      => $perusahaan->nama_perusahaan,
            'status'          => 'berjalan',
            'skor_akhir'      => 0,
        ]);

        return compact('admin', 'sesi', 'kI1', 'kI2', 'kII24', 'kIII21', 'kIV11', 'kIV12');
    }

    public function test_inconsistent_i1_and_i2_shows_warning_still_saves_and_appears_in_pdf_and_excel(): void
    {
        $f = $this->seedMinimalSmkpFixtures();
        $admin = $f['admin'];
        $sesi = $f['sesi'];

        $dI1 = AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kI1']->id, 'nilai' => 0, 'is_na' => false]);
        $dI2 = AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kI2']->id, 'nilai' => 0, 'is_na' => false]);

        // 1. Save inconsistent scores (I.1 = 1, I.2 = 4) -> MUST NOT BLOCK
        $respSave = $this->actingAs($admin)->post(route('admin.audit-sesi.matrix.update', $sesi->id), [
            'details' => [
                $dI1->id => ['nilai' => 1, 'catatans' => ['Draft kebijakan belum lengkap']],
                $dI2->id => ['nilai' => 4, 'catatans' => ['Isi kebijakan lengkap']],
            ],
        ]);

        $respSave->assertRedirect();
        $respSave->assertSessionHas('success');
        $this->assertEquals(1, (int) $dI1->fresh()->nilai);
        $this->assertEquals(4, (int) $dI2->fresh()->nilai);

        // 2. Service detects warning on BOTH I.1 and I.2
        $warnings = app(KriteriaRelasiKonsistensiService::class)->evaluateByKode($sesi->fresh('auditDetails.kriteria.subElemen'));
        $this->assertArrayHasKey('I.1', $warnings);
        $this->assertArrayHasKey('I.2', $warnings);
        $this->assertStringContainsString('I.2', $warnings['I.1']['ringkasan']);
        $this->assertStringContainsString('I.1', $warnings['I.2']['ringkasan']);

        // 3. Matrix UI displays red WARNING below "Pedoman Penilaian & Bukti Dokumen"
        //    and MUST NOT render the removed "Elemen Referensi" button
        $respMatrix = $this->actingAs($admin)->get(route('admin.audit-sesi.matrix', $sesi->id));
        $respMatrix->assertOk();
        $respMatrix->assertSee('relasi-konsistensi-warning', false);
        $respMatrix->assertSee('WARNING:', false);
        $respMatrix->assertSee('Ketidaksesuaian penilaian dengan I.2', false);
        $respMatrix->assertDontSee('btn-relasi-referensi', false);
        $respMatrix->assertDontSee('Elemen Referensi', false);

        // 4. Print / PDF views (cetak & cetak-lengkap) include WARNING
        $respCetak = $this->actingAs($admin)->get(route('admin.audit-sesi.cetak', $sesi->id));
        $respCetak->assertOk();
        $respCetak->assertSee('WARNING KONSISTENSI ANTAR-ELEMEN', false);
        $respCetak->assertSee('WARNING: Ketidaksesuaian penilaian dengan I.2', false);

        $respLengkap = $this->actingAs($admin)->get(route('admin.audit-sesi.cetak-lengkap', $sesi->id));
        $respLengkap->assertOk();
        $respLengkap->assertSee('WARNING: Ketidaksesuaian penilaian dengan I.2', false);

        // 5. Excel export includes red WARNING text in KETERANGAN column (O) for I.1 & I.2
        $respExcel = $this->actingAs($admin)->get(route('admin.audit-sesi.export-excel', $sesi->id));
        $respExcel->assertOk();

        $tmpXlsx = storage_path('app/test_relasi_warning_export.xlsx');
        file_put_contents($tmpXlsx, $respExcel->streamedContent());

        try {
            $spreadsheet = IOFactory::load($tmpXlsx);
            $sheet = $spreadsheet->getSheetByName('CHECKLIST') ?? $spreadsheet->getActiveSheet();

            $foundI1Warning = false;
            $foundI2Warning = false;
            for ($row = 7; $row <= 30; $row++) {
                $colC = trim((string) $sheet->getCell("C{$row}")->getValue());
                $colO = (string) $sheet->getCell("O{$row}")->getValue();
                $color = strtoupper((string) $sheet->getStyle("O{$row}")->getFont()->getColor()->getARGB());

                if ($colC === 'I.1' && str_contains($colO, 'WARNING:') && str_contains($colO, 'I.2') && $color === 'FFDC2626') {
                    $foundI1Warning = true;
                }
                if ($colC === 'I.2' && str_contains($colO, 'WARNING:') && str_contains($colO, 'I.1') && $color === 'FFDC2626') {
                    $foundI2Warning = true;
                }
            }

            $this->assertTrue($foundI1Warning, 'Excel row I.1 should contain red WARNING referencing I.2');
            $this->assertTrue($foundI2Warning, 'Excel row I.2 should contain red WARNING referencing I.1');
        } finally {
            @unlink($tmpXlsx);
        }
    }

    public function test_consistent_scores_produce_no_warning(): void
    {
        $f = $this->seedMinimalSmkpFixtures();
        $sesi = $f['sesi'];

        AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kI1']->id, 'nilai' => 4, 'is_na' => false]);
        AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kI2']->id, 'nilai' => 4, 'is_na' => false]);

        $warnings = app(KriteriaRelasiKonsistensiService::class)->evaluateByKode($sesi->fresh('auditDetails.kriteria.subElemen'));
        $this->assertArrayNotHasKey('I.1', $warnings);
        $this->assertArrayNotHasKey('I.2', $warnings);
    }

    public function test_sheet1_referensi_is_ignored_and_sheet2_kunci_sub_elemen_propagates(): void
    {
        $f = $this->seedMinimalSmkpFixtures();
        $sesi = $f['sesi'];

        // Sheet 1 (referensi) relation III.2 -> I.1 MUST be ignored by API and consistency service
        $controller = new KriteriaRelasiController();
        $jsonResp = $controller->show('III.2.1');
        $payload = $jsonResp->getData(true);
        $this->assertEquals(0, $payload['total']);
        $this->assertEmpty($payload['referensi']);

        AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kIII21']->id, 'nilai' => 1, 'is_na' => false]);
        AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kI1']->id, 'nilai' => 4, 'is_na' => false]);

        $warningsRefOnly = app(KriteriaRelasiKonsistensiService::class)->evaluateByKode($sesi->fresh('auditDetails.kriteria.subElemen'));
        $this->assertArrayNotHasKey('III.2.1', $warningsRefOnly);
        $this->assertArrayNotHasKey('I.1', $warningsRefOnly);

        // Sheet 2 (kunci) relation II.2.4 -> IV.1 (IV.1 is a Sub-Elemen with child criteria IV.1.1 & IV.1.2)
        AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kII24']->id, 'nilai' => 1, 'is_na' => false]);
        AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kIV11']->id, 'nilai' => 4, 'is_na' => false]);
        AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kIV12']->id, 'nilai' => 4, 'is_na' => false]);

        $warnings = app(KriteriaRelasiKonsistensiService::class)->evaluateByKode($sesi->fresh('auditDetails.kriteria.subElemen'));
        $this->assertArrayHasKey('II.2.4', $warnings);
        $this->assertStringContainsString('IV.1', $warnings['II.2.4']['ringkasan']);
        $this->assertArrayHasKey('IV.1.1', $warnings);
        $this->assertStringContainsString('II.2.4', $warnings['IV.1.1']['ringkasan']);
        $this->assertArrayHasKey('IV.1.2', $warnings);
    }

    public function test_matrix_loads_previous_year_data_for_same_company_and_renders_pull_buttons(): void
    {
        $f = $this->seedMinimalSmkpFixtures();
        $admin = $f['admin'];
        $sesi2026 = $f['sesi'];

        // Without previous year session -> pull button is not rendered
        $respNoPrev = $this->actingAs($admin)->get(route('admin.audit-sesi.matrix', $sesi2026->id));
        $respNoPrev->assertOk();
        $respNoPrev->assertDontSee('id="btnCopyAllPrevMatrix"', false);

        // Create 2025 session for same perusahaan with scores & notes
        $sesi2025 = AuditSesi::create([
            'user_id'         => $admin->id,
            'perusahaan_id'   => $sesi2026->perusahaan_id,
            'tahun_periode'   => 2025,
            'tanggal_mulai'   => '2025-01-10',
            'tanggal_selesai' => '2025-01-15',
            'area_audit'      => $sesi2026->area_audit,
            'status'          => 'selesai',
            'skor_akhir'      => 88,
        ]);

        AuditDetail::create([
            'audit_sesi_id' => $sesi2025->id,
            'kriteria_id'   => $f['kI1']->id,
            'nilai'         => 3,
            'is_na'         => false,
            'catatan'       => 'Temuan tahun 2025 pada I.1',
        ]);

        $respWithPrev = $this->actingAs($admin)->get(route('admin.audit-sesi.matrix', $sesi2026->id));
        $respWithPrev->assertOk();
        $respWithPrev->assertSee('btnCopyAllPrevMatrix', false);
        $respWithPrev->assertSee('Tarik Data Tahun 2025', false);
        $respWithPrev->assertSee('Tarik Elemen I (2025)', false);
        $respWithPrev->assertSee('Salin 2025', false);
        $respWithPrev->assertSee('Temuan tahun 2025 pada I.1', false);
    }

    public function test_score_change_does_not_create_restore_point_or_duplicate_pica_and_logs_actor(): void
    {
        $f = $this->seedMinimalSmkpFixtures();
        $admin = $f['admin'];
        $sesi = $f['sesi'];

        $dI1 = AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $f['kI1']->id, 'nilai' => 0, 'is_na' => false]);

        // 1. Score < max -> creates open PICA
        $r1 = $this->actingAs($admin)->post(route('admin.audit-sesi.matrix.update', $sesi->id), [
            'details' => [$dI1->id => ['nilai' => 2]],
        ]);
        $r1->assertRedirect();
        $r1->assertSessionMissing('warning');
        $this->assertEquals(1, \App\Models\Pica::where('audit_detail_id', $dI1->id)->count());

        // 2. Score == max -> removes auto-generated PICA permanently (NOT soft-deleted in Restore Point)
        $r2 = $this->actingAs($admin)->post(route('admin.audit-sesi.matrix.update', $sesi->id), [
            'details' => [$dI1->id => ['nilai' => 4]],
        ]);
        $r2->assertRedirect();
        $r2->assertSessionMissing('warning');
        $this->assertEquals(0, \App\Models\Pica::withTrashed()->where('audit_detail_id', $dI1->id)->count());

        // 3. Score drops < max again -> succeeds cleanly without Duplicate entry error
        $r3 = $this->actingAs($admin)->post(route('admin.audit-sesi.matrix.update', $sesi->id), [
            'details' => [$dI1->id => ['nilai' => 1]],
        ]);
        $r3->assertRedirect();
        $r3->assertSessionHas('success');
        $r3->assertSessionMissing('warning');
        $this->assertEquals(1, \App\Models\Pica::where('audit_detail_id', $dI1->id)->count());

        // 4. AuditLog records actor & timestamp
        $log = \App\Models\AuditLog::where('user_id', $admin->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Perubahan nilai matriks penilaian', $log->tindakan);
        $this->assertStringContainsString($admin->name, $log->tindakan);
        $this->assertNotNull($log->waktu_perubahan);
    }
}
