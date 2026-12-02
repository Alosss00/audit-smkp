<?php

namespace Tests\Feature;

use App\Models\AuditDetail;
use App\Models\AuditSesi;
use App\Models\Elemen;
use App\Models\Kriteria;
use App\Models\Perusahaan;
use App\Models\SubElemen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatrixAntiBentrokTest extends TestCase
{
    use RefreshDatabase;

    private function createFixtures(): array
    {
        $userA = User::factory()->create([
            'name'      => 'Auditor Pertama',
            'role'      => 'admin',
            'area'      => 'Toka Tindung',
            'is_active' => true,
        ]);

        $userB = User::factory()->create([
            'name'      => 'Auditor Kedua',
            'role'      => 'auditor_smkp',
            'area'      => 'Toka Tindung',
            'is_active' => true,
        ]);

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT. Meares Soputan Mining',
            'kode_perusahaan' => 'MSM',
            'is_active'       => true,
        ]);

        $el = Elemen::create(['kode_elemen' => 'I', 'nama_elemen' => 'Kebijakan', 'bobot' => 10]);
        $sub1 = SubElemen::create(['elemen_id' => $el->id, 'kode_sub' => 'I.1', 'nama_sub' => 'Penyusunan Kebijakan', 'nilai_maksimal' => 4]);
        $sub2 = SubElemen::create(['elemen_id' => $el->id, 'kode_sub' => 'I.2', 'nama_sub' => 'Isi Kebijakan', 'nilai_maksimal' => 4]);

        $k1 = Kriteria::create(['sub_elemen_id' => $sub1->id, 'kode_kriteria' => 'I.1', 'deskripsi' => 'Penyusunan Kebijakan', 'nilai_maksimal' => 4]);
        $k2 = Kriteria::create(['sub_elemen_id' => $sub2->id, 'kode_kriteria' => 'I.2', 'deskripsi' => 'Isi Kebijakan', 'nilai_maksimal' => 4]);

        $sesi = AuditSesi::create([
            'user_id'         => $userA->id,
            'perusahaan_id'   => $perusahaan->id,
            'tahun_periode'   => 2026,
            'tanggal_mulai'   => '2026-01-10',
            'tanggal_selesai' => '2026-01-15',
            'area_audit'      => $perusahaan->nama_perusahaan,
            'status'          => 'berjalan',
            'skor_akhir'      => 0,
        ]);

        $d1 = AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $k1->id, 'nilai' => 0, 'is_na' => false, 'version' => 1]);
        $d2 = AuditDetail::create(['audit_sesi_id' => $sesi->id, 'kriteria_id' => $k2->id, 'nilai' => 0, 'is_na' => false, 'version' => 1]);

        return compact('userA', 'userB', 'sesi', 'd1', 'd2');
    }

    public function test_two_users_editing_different_criteria_do_not_overwrite_each_other(): void
    {
        $f = $this->createFixtures();

        // User A submits ONLY dirty row d1 (I.1)
        $resA = $this->actingAs($f['userA'])->post(route('admin.audit-sesi.matrix.update', $f['sesi']->id), [
            'details' => [
                $f['d1']->id => ['version' => 1, 'nilai' => 3, 'catatans' => ['Catatan User A']],
            ],
        ]);
        $resA->assertRedirect();
        $resA->assertSessionHas('success');
        $resA->assertSessionMissing('matrix_conflicts');

        // User B (loaded concurrently) submits ONLY dirty row d2 (I.2)
        $this->flushSession();
        $resB = $this->actingAs($f['userB'])->post(route('admin.audit-sesi.matrix.update', $f['sesi']->id), [
            'details' => [
                $f['d2']->id => ['version' => 1, 'nilai' => 4, 'catatans' => ['Catatan User B']],
            ],
        ]);
        $resB->assertRedirect();
        $resB->assertSessionHas('success');
        $resB->assertSessionMissing('matrix_conflicts');

        // Both criteria retain their respective user's changes
        $d1Fresh = $f['d1']->fresh();
        $d2Fresh = $f['d2']->fresh();
        $this->assertEquals(3, $d1Fresh->nilai);
        $this->assertEquals(2, $d1Fresh->version);
        $this->assertEquals($f['userA']->id, $d1Fresh->updated_by);

        $this->assertEquals(4, $d2Fresh->nilai);
        $this->assertEquals(2, $d2Fresh->version);
        $this->assertEquals($f['userB']->id, $d2Fresh->updated_by);
    }

    public function test_two_users_editing_same_criteria_detects_conflict_without_overwriting(): void
    {
        $f = $this->createFixtures();

        // User A saves I.1 = 4 first (version 1 -> 2)
        $this->actingAs($f['userA'])->post(route('admin.audit-sesi.matrix.update', $f['sesi']->id), [
            'details' => [
                $f['d1']->id => ['version' => 1, 'nilai' => 4, 'catatans' => ['Sudah lengkap']],
            ],
        ])->assertRedirect();

        // User B still has stale version=1 for I.1, and fresh version=1 for I.2
        $this->flushSession();
        $resB = $this->actingAs($f['userB'])->post(route('admin.audit-sesi.matrix.update', $f['sesi']->id), [
            'details' => [
                $f['d1']->id => ['version' => 1, 'nilai' => 1, 'catatans' => ['Nilai usang User B']],
                $f['d2']->id => ['version' => 1, 'nilai' => 3, 'catatans' => ['Nilai aman User B']],
            ],
        ]);

        $resB->assertRedirect();
        $resB->assertSessionHas('matrix_conflicts');

        $conflicts = session('matrix_conflicts');
        $this->assertCount(1, $conflicts);
        $this->assertEquals('I.1', $conflicts[0]['kode_kriteria']);
        $this->assertEquals('Auditor Pertama', $conflicts[0]['updated_by_name']);
        $this->assertEquals('4', $conflicts[0]['nilai_db']);

        // I.1 MUST NOT be overwritten; I.2 MUST be saved
        $this->assertEquals(4, $f['d1']->fresh()->nilai);
        $this->assertEquals(3, $f['d2']->fresh()->nilai);
    }

    public function test_empty_dirty_submit_returns_info_gracefully(): void
    {
        $f = $this->createFixtures();

        $res = $this->actingAs($f['userA'])->post(route('admin.audit-sesi.matrix.update', $f['sesi']->id), []);
        $res->assertRedirect();
        $res->assertSessionHas('info');
    }

    public function test_matrix_update_with_uploaded_photo_attachment_succeeds_safely(): void
    {
        \Illuminate\Support\Facades\Storage::fake('attachments');
        $f = $this->createFixtures();

        $photo = \Illuminate\Http\UploadedFile::fake()->create('bukti_foto.jpg', 120, 'image/jpeg');

        $res = $this->actingAs($f['userA'])->post(route('admin.audit-sesi.matrix.update', $f['sesi']->id), [
            'details' => [
                $f['d1']->id => [
                    'version'   => 1,
                    'nilai'     => 3,
                    'catatans'  => ['Bukti foto lapangan terlampir'],
                    'lampirans' => [$photo],
                ],
            ],
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $fresh = $f['d1']->fresh();
        $this->assertEquals(3, $fresh->nilai);
        $this->assertNotEmpty($fresh->lampiran_array);
        \Illuminate\Support\Facades\Storage::disk('attachments')->assertExists($fresh->lampiran_array[0]);
    }
}
