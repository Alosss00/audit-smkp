<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterTemplateLaporan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'master_template_laporan';

    public const BAGIAN_OPTIONS = [
        'sampul_judul'            => 'Halaman Sampul — Judul Laporan',
        'latar_belakang_1'        => 'Bab I — Latar Belakang (Paragraf 1)',
        'latar_belakang_2'        => 'Bab I — Latar Belakang (Paragraf 2)',
        'gambaran_umum_pengantar' => 'Bab II — Pengantar Gambaran Umum Perusahaan',
        'lingkup_1'               => 'Bab III — Lingkup Audit (Paragraf 1)',
        'lingkup_2'               => 'Bab III — Lingkup Audit (Paragraf 2)',
        'pelaksanaan_pengantar'   => 'Bab IV — Pengantar Pelaksanaan Audit dan Tim Auditor',
        'hasil_audit_pengantar'   => 'Bab V — Pengantar Ringkasan Laporan dan Penilaian Audit',
        'tingkat_pencapaian'      => 'Bab V (5.2) — Narasi Tingkat Pencapaian Penerapan SMKP',
        'penutup_pengantar'       => 'Halaman Penutup — Pengantar Tim Auditor',
        // Bagian warisan Fase L2 (dipertahankan untuk kompatibilitas data lama)
        'latar_belakang'          => 'Bab 1 — Latar Belakang (Lama)',
        'tujuan_audit'            => 'Tujuan Pelaksanaan Audit Internal (Lama)',
        'penutup'                 => 'Bab Penutup (Lama)',
        'respon_manajemen'        => 'Template Respon Manajemen',
    ];

    /**
     * Daftar 10 kode template materi baru (Revisi M2) yang tidak boleh di-override per laporan.
     *
     * @var array<int, string>
     */
    public const LOCKED_TEMPLATE_CODES = [
        'sampul_judul',
        'latar_belakang_1',
        'latar_belakang_2',
        'gambaran_umum_pengantar',
        'lingkup_1',
        'lingkup_2',
        'pelaksanaan_pengantar',
        'hasil_audit_pengantar',
        'tingkat_pencapaian',
        'penutup_pengantar',
    ];

    /**
     * Sumber tunggal teks bawaan untuk seeder idempoten dan tombol 'Reset ke bawaan'.
     *
     * @return array<string, array{bagian: string, judul: string, isi_template: string}>
     */
    public static function defaultTemplates(): array
    {
        return [
            'sampul_judul' => [
                'bagian'       => 'sampul_judul',
                'judul'        => self::BAGIAN_OPTIONS['sampul_judul'],
                'isi_template' => 'LAPORAN INTERNAL AUDIT PENERAPAN SISTEM MANAJEMEN KESELAMATAN PERTAMBANGAN MINERAL DAN BATUBARA',
            ],
            'latar_belakang_1' => [
                'bagian'       => 'latar_belakang_1',
                'judul'        => self::BAGIAN_OPTIONS['latar_belakang_1'],
                'isi_template' => 'Audit SMKP Minerba atau SMKP khusus pada Pengolahan dan/atau Pemurnian ini merupakan bagian dari penerapan Elemen SMKP Minerba sesuai dengan ketentuan dalam Peraturan Menteri Energi dan Sumber Daya Mineral Nomor 26 Tahun 2018 dan Keputusan Menteri Energi dan Sumber Daya Mineral Nomor 1827.K/30/MEM/2018 Lampiran IV serta Keputusan Dirjen Mineral dan Batubara Nomor 185.K/30/DJB/2019 tentang Petunjuk Teknis Pelaksanaan Keselamatan Pertambangan dan Pelaksanaan, Penilaian, dan Pelaporan SMKP Minerba.',
            ],
            'latar_belakang_2' => [
                'bagian'       => 'latar_belakang_2',
                'judul'        => self::BAGIAN_OPTIONS['latar_belakang_2'],
                'isi_template' => 'Audit SMKP Minerba atau SMKP khusus pada Pengolahan dan/atau Pemurnian ini bertujuan untuk mendapatkan gambaran tingkat penerapan SMKP Minerba di pemegang IUP, IUPK, IUP Operasi Produksi khusus untuk Pengolahan dan/atau Pemurnian, atau IPR {{nama_perusahaan}} sejak {{periode_diaudit_mulai}} sampai dengan {{periode_diaudit_selesai}}.',
            ],
            'gambaran_umum_pengantar' => [
                'bagian'       => 'gambaran_umum_pengantar',
                'judul'        => self::BAGIAN_OPTIONS['gambaran_umum_pengantar'],
                'isi_template' => 'Adapun gambaran umum {{nama_perusahaan}} adalah sebagai berikut:',
            ],
            'lingkup_1' => [
                'bagian'       => 'lingkup_1',
                'judul'        => self::BAGIAN_OPTIONS['lingkup_1'],
                'isi_template' => 'Audit SMKP Minerba atau SMKP khusus pada Pengolahan dan/atau Pemurnian ini merupakan audit {{jenis_audit}} yang merupakan audit berkala dari periode sebelumnya untuk mendapatkan gambaran tingkat penerapan SMKP Minerba pada Pemegang IUP, IUPK, IUP Operasi Produksi khusus untuk Pengolahan dan/atau Pemurnian, atau IPR {{nama_perusahaan}}.',
            ],
            'lingkup_2' => [
                'bagian'       => 'lingkup_2',
                'judul'        => self::BAGIAN_OPTIONS['lingkup_2'],
                'isi_template' => 'Audit SMKP Minerba atau SMKP khusus pada Pengolahan dan/atau Pemurnian ini dilaksanakan dengan mengambil sampel berdasarkan judgement auditor dari setiap area kegiatan yang terdiri atas:',
            ],
            'pelaksanaan_pengantar' => [
                'bagian'       => 'pelaksanaan_pengantar',
                'judul'        => self::BAGIAN_OPTIONS['pelaksanaan_pengantar'],
                'isi_template' => 'Audit SMKP Minerba atau SMKP khusus pada Pengolahan dan/atau Pemurnian dilakukan oleh tim {{jenis_audit}} auditor {{nama_perusahaan}} yang dilaksanakan sejak {{tanggal_pelaksanaan_mulai}} sampai dengan {{tanggal_pelaksanaan_selesai}}, dengan tim auditor yang terdiri atas:',
            ],
            'hasil_audit_pengantar' => [
                'bagian'       => 'hasil_audit_pengantar',
                'judul'        => self::BAGIAN_OPTIONS['hasil_audit_pengantar'],
                'isi_template' => 'Hasil Audit SMKP Minerba atau SMKP khusus pada Pengolahan dan/atau Pemurnian yang dilaksanakan terhadap pemegang IUP, IUPK, IUP Operasi Produksi khusus untuk Pengolahan dan/atau Pemurnian, atau IPR {{nama_perusahaan}} adalah audit {{jenis_audit}} sejak {{tanggal_pelaksanaan_mulai}} sampai dengan {{tanggal_pelaksanaan_selesai}}, dengan memperoleh informasi sebagai berikut:',
            ],
            'tingkat_pencapaian' => [
                'bagian'       => 'tingkat_pencapaian',
                'judul'        => self::BAGIAN_OPTIONS['tingkat_pencapaian'],
                'isi_template' => 'Selanjutnya, berdasarkan Pedoman Teknis SMKP Minerba atau SMKP khusus pada Pengolahan dan/atau Pemurnian sebagaimana dimaksud, maka tingkat Pencapaian Penerapan SMKP di pemegang IUP, IUPK, IUP Operasi Produksi khusus untuk Pengolahan dan/atau Pemurnian, atau IPR {{nama_perusahaan}} adalah {{persen_pencapaian}} ({{persen_pencapaian_terbilang}}) persen.',
            ],
            'penutup_pengantar' => [
                'bagian'       => 'penutup_pengantar',
                'judul'        => self::BAGIAN_OPTIONS['penutup_pengantar'],
                'isi_template' => 'TIM {{jenis_audit}} AUDITOR {{nama_perusahaan_kapital}}:',
            ],
            // Template warisan Fase L2
            'latar_belakang' => [
                'bagian'       => 'latar_belakang',
                'judul'        => 'Bab 1 — Latar Belakang',
                'isi_template' => "Audit SMKP Minerba ini merupakan bagian dari penerapan Elemen SMKP Minerba sesuai dengan ketentuan dalam Peraturan Menteri Energi dan Sumber Daya Mineral Nomor 26 Tahun 2018 dan Keputusan Menteri Energi dan Sumber Daya Mineral Nomor 1827.K/30/MEM/2018 Lampiran IV serta Keputusan Dirjen Mineral dan Batubara Nomor 185.K/37.04/DJB/2019 tentang Petunjuk Teknis Pelaksanaan, Penilaian, dan Pelaporan SMKP Minerba.\n\nAudit SMKP Minerba ini bertujuan untuk mendapatkan gambaran tingkat penerapan SMKP Minerba di {{nama_perusahaan}} sejak periode 1 Januari {{tahun_periode}} sampai dengan periode 31 Desember {{tahun_periode}}.",
            ],
            'tujuan_audit' => [
                'bagian'       => 'tujuan_audit',
                'judul'        => 'Tujuan Pelaksanaan Audit Internal',
                'isi_template' => 'Audit Internal SMKP pada {{nama_perusahaan}} periode tahun {{tahun_periode}} dilaksanakan dengan tujuan untuk memperoleh gambaran objektif mengenai tingkat penerapan SMKP Minerba, mengidentifikasi praktik terbaik dan ketidaksesuaian, serta menetapkan rencana tindak lanjut perbaikan berkelanjutan.',
            ],
            'penutup' => [
                'bagian'       => 'penutup',
                'judul'        => 'Bab Penutup',
                'isi_template' => 'Demikian Laporan Audit Internal SMKP Minerba {{nama_perusahaan}} periode tahun {{tahun_periode}} dengan tingkat pencapaian sebesar {{skor_akhir}}% (tercatat {{total_temuan}} temuan ketidaksesuaian: {{jumlah_temuan_kritikal}} Kritikal, {{jumlah_temuan_mayor}} Mayor, dan {{jumlah_temuan_minor}} Minor) ini disusun sebagai bahan evaluasi manajemen dan pemenuhan kewajiban pelaporan. Diterbitkan di {{tempat_penerbitan}} pada tanggal {{tanggal_laporan}} oleh Tim Audit yang dipimpin oleh {{nama_lead_auditor}}.',
            ],
            'respon_manajemen' => [
                'bagian'       => 'respon_manajemen',
                'judul'        => 'Template Respon Manajemen terhadap Hasil Audit',
                'isi_template' => 'Manajemen {{nama_perusahaan}} telah menerima Laporan Audit Internal SMKP Nomor {{nomor_laporan}} periode tahun {{tahun_periode}} dengan tingkat pencapaian {{skor_akhir}}% serta berkomitmen menindaklanjuti seluruh temuan ketidaksesuaian sesuai rencana tindak lanjut yang telah disepakati bersama Tim Audit.',
            ],
        ];
    }

    protected $fillable = [
        'bagian',
        'judul',
        'isi_template',
        'is_active',
        'is_verified',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    protected function casts(): array
    {
        return $this->casts;
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getBagianLabelAttribute(): string
    {
        return self::BAGIAN_OPTIONS[$this->bagian] ?? (string) $this->bagian;
    }
}
