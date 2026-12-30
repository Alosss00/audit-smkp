<?php

namespace App\Exports;

use App\Models\AuditSesi;
use App\Models\Pica;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PicaExport
{
    /**
     * Ambil daftar PICA terurut secara alami mengikuti hierarki elemen SMKP.
     */
    public static function getSortedPicas(AuditSesi $sesi, ?string $tahunFilter = null, ?string $filter = null): Collection
    {
        $query = Pica::with(['auditDetail.kriteria.subElemen.elemen', 'auditDetail.auditSesi.perusahaan']);

        if ($filter === 'company' || (! empty($tahunFilter) && $tahunFilter === 'semua')) {
            $query->whereHas('auditDetail.auditSesi', function ($q) use ($sesi) {
                if ($sesi->perusahaan_id) {
                    $q->where('perusahaan_id', $sesi->perusahaan_id);
                } else {
                    $q->where('area_audit', $sesi->area_audit);
                }
            });
        } elseif (! empty($tahunFilter) && $tahunFilter !== 'semua') {
            $query->whereHas('auditDetail.auditSesi', function ($q) use ($sesi, $tahunFilter) {
                if ($sesi->perusahaan_id) {
                    $q->where('perusahaan_id', $sesi->perusahaan_id);
                } else {
                    $q->where('area_audit', $sesi->area_audit);
                }
                $q->where('tahun_periode', $tahunFilter);
            });
        } else {
            $query->whereHas('auditDetail', function ($q) use ($sesi) {
                $q->where('audit_sesi_id', $sesi->id);
            });
        }

        return $query->get()->sortBy(function ($pica) {
            $kri = $pica->auditDetail->kriteria ?? null;
            $tahun = (int) ($pica->auditDetail->auditSesi->tahun_periode ?? 0);
            return sprintf('%04d-%s-%010d', $tahun, Pica::kodeSortKey($kri?->kode_kriteria), (int) $pica->id);
        })->values();
    }

    /**
     * Hitung rekapitulasi temuan per kategori & per elemen (1 kali per sub-elemen unik).
     */
    public static function getRekapData(AuditSesi $sesi): array
    {
        $rekapKategori = $sesi->getTemuanPerKategori();
        $rekapPerElemen = [];
        $countedSubIds = [];

        foreach (['kritikal', 'mayor', 'minor'] as $katKey) {
            foreach ($rekapKategori[$katKey] as $pItem) {
                $subEl = $pItem->auditDetail->kriteria->subElemen ?? null;
                $subElId = $subEl->id ?? ('p_' . $pItem->id);
                if (isset($countedSubIds[$subElId])) {
                    continue;
                }
                $countedSubIds[$subElId] = true;
                $el = $subEl->elemen ?? null;
                $elKey = $el ? ($el->kode_elemen . ' - ' . $el->nama_elemen) : 'Lainnya';
                if (! isset($rekapPerElemen[$elKey])) {
                    $rekapPerElemen[$elKey] = ['kritikal' => 0, 'mayor' => 0, 'minor' => 0];
                }
                $rekapPerElemen[$elKey][$katKey]++;
            }
        }

        uksort($rekapPerElemen, function ($a, $b) {
            $kodeA = trim(explode('-', (string) $a)[0] ?? '');
            $kodeB = trim(explode('-', (string) $b)[0] ?? '');
            return strcmp(Pica::kodeSortKey($kodeA), Pica::kodeSortKey($kodeB));
        });

        return [
            'rekapKategori'  => $rekapKategori,
            'rekapPerElemen' => $rekapPerElemen,
        ];
    }

    public static function formatTanggalAuditIndo($mulai, $selesai, $tahunFallback = null): string
    {
        if (! $mulai && ! $selesai) {
            return $tahunFallback ? 'Tahun Periode ' . $tahunFallback : '-';
        }
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        if ($mulai && ! $selesai) {
            return $mulai->format('d') . ' ' . ($bulanIndo[(int) $mulai->format('n')] ?? '') . ' ' . $mulai->format('Y');
        }
        if (! $mulai && $selesai) {
            return $selesai->format('d') . ' ' . ($bulanIndo[(int) $selesai->format('n')] ?? '') . ' ' . $selesai->format('Y');
        }
        $d1 = (int) $mulai->format('d');
        $m1 = (int) $mulai->format('n');
        $y1 = (int) $mulai->format('Y');
        $d2 = (int) $selesai->format('d');
        $m2 = (int) $selesai->format('n');
        $y2 = (int) $selesai->format('Y');

        if ($y1 === $y2 && $m1 === $m2) {
            return sprintf('%02d - %02d %s %d', $d1, $d2, $bulanIndo[$m1], $y1);
        }
        if ($y1 === $y2) {
            return sprintf('%02d %s - %02d %s %d', $d1, $bulanIndo[$m1], $d2, $bulanIndo[$m2], $y1);
        }
        return sprintf('%02d %s %d - %02d %s %d', $d1, $bulanIndo[$m1], $y1, $d2, $bulanIndo[$m2], $y2);
    }

    public static function formatBatasWaktu($tenggat): string
    {
        if (empty($tenggat)) {
            return '-';
        }
        if ($tenggat instanceof \DateTimeInterface) {
            return $tenggat->format('d/m/Y');
        }
        $str = trim((string) $tenggat);
        if (strtolower($str) === 'berkelanjutan') {
            return 'Berkelanjutan';
        }
        try {
            return Carbon::parse($str)->format('d/m/Y');
        } catch (\Throwable $e) {
            return $str;
        }
    }

    public static function resolveDeskripsi(Pica $pica): string
    {
        $detail = $pica->auditDetail ?? null;
        $kriteria = $detail->kriteria ?? null;

        if (! empty($pica->deskripsi_ketidaksesuaian)) {
            return (string) $pica->deskripsi_ketidaksesuaian;
        }
        if (! empty($pica->deskripsi_temuan)) {
            return (string) $pica->deskripsi_temuan;
        }
        return (string) ($detail->catatan ?? 'Ketidaksesuaian kriteria ' . ($kriteria->kode_kriteria ?? '-'));
    }

    /**
     * Ekspor Formulir Lampiran 2 PICA ke file Excel (.xlsx) A4 Landscape.
     */
    public static function downloadExcel(AuditSesi $sesi, ?string $tahunFilter = null, ?string $filter = null): StreamedResponse
    {
        $picas = self::getSortedPicas($sesi, $tahunFilter, $filter);
        $rekap = self::getRekapData($sesi);
        $rekapKategori = $rekap['rekapKategori'];
        $rekapPerElemen = $rekap['rekapPerElemen'];

        $namaPerusahaan = $sesi->perusahaan->nama_perusahaan ?? ($sesi->area_audit ?? 'Perusahaan');
        $tanggalAudit = self::formatTanggalAuditIndo($sesi->tanggal_mulai, $sesi->tanggal_selesai, $sesi->tahun_periode);
        $tahun = $sesi->tahun_periode ?? date('Y');
        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaPerusahaan);
        $fileName = "Lampiran_2_PICA_{$safeNama}_{$tahun}.xlsx";

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Lampiran 2 PICA');

        // A4 Landscape print setup
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.35)->setRight(0.35);

        // Column widths (6 columns: A-F)
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(46);
        $sheet->getColumnDimension('C')->setWidth(28);
        $sheet->getColumnDimension('D')->setWidth(30);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(16);

        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['ARGB' => 'FF000000'],
                ],
            ],
        ];
        $headerFill = [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['ARGB' => 'FF0F172A'],
            ],
            'font' => [
                'bold' => true,
                'color' => ['ARGB' => 'FFFFFFFF'],
                'size' => 10,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ];

        // Title & Metadata
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', 'FORMULIR RENCANA TINDAK LANJUT KETIDAKSESUAIAN AUDIT PENERAPAN SISTEM MANAJEMEN KESELAMATAN PERTAMBANGAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', 'Nama Perusahaan: ' . strtoupper($namaPerusahaan));
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10);

        $sheet->mergeCells('A3:F3');
        $sheet->setCellValue('A3', 'Tanggal Audit: ' . $tanggalAudit);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(10);

        $row = 5;

        // Rekapitulasi Temuan Ketidaksesuaian (1 per sub-elemen)
        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->setCellValue("A{$row}", 'Rekapitulasi Temuan Ketidaksesuaian');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(10);
        $row++;

        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", 'Kategori Kritikal');
        $sheet->setCellValue("C{$row}", 'Kategori Mayor');
        $sheet->setCellValue("D{$row}", 'Kategori Minor');
        $sheet->setCellValue("E{$row}", 'Total Sub-Elemen Temuan');
        $sheet->setCellValue("F{$row}", 'Total Item Temuan');
        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($headerFill)->applyFromArray($borderStyle);
        $row++;

        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", (int) $rekapKategori['kritikal_count']);
        $sheet->setCellValue("C{$row}", (int) $rekapKategori['mayor_count']);
        $sheet->setCellValue("D{$row}", (int) $rekapKategori['minor_count']);
        $sheet->setCellValue("E{$row}", (int) $rekapKategori['total_temuan']);
        $sheet->setCellValue("F{$row}", (int) $rekapKategori['total_items']);
        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($borderStyle);
        $sheet->getStyle("A{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
        $row += 2;

        if (! empty($rekapPerElemen)) {
            $sheet->mergeCells("A{$row}:B{$row}");
            $sheet->setCellValue("A{$row}", 'Elemen SMKP');
            $sheet->setCellValue("C{$row}", 'Kritikal');
            $sheet->setCellValue("D{$row}", 'Mayor');
            $sheet->setCellValue("E{$row}", 'Minor');
            $sheet->setCellValue("F{$row}", 'Total');
            $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($headerFill)->applyFromArray($borderStyle);
            $row++;

            foreach ($rekapPerElemen as $elLabel => $cnt) {
                $sheet->mergeCells("A{$row}:B{$row}");
                $sheet->setCellValue("A{$row}", $elLabel);
                $sheet->setCellValue("C{$row}", (int) $cnt['kritikal']);
                $sheet->setCellValue("D{$row}", (int) $cnt['mayor']);
                $sheet->setCellValue("E{$row}", (int) $cnt['minor']);
                $sheet->setCellValue("F{$row}", (int) ($cnt['kritikal'] + $cnt['mayor'] + $cnt['minor']));
                $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($borderStyle);
                $sheet->getStyle("C{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$row}")->getFont()->setBold(true);
                $row++;
            }
            $row++;
        }

        // Main 6-column PICA Table Header (tanpa kolom Kategori)
        $sheet->setCellValue("A{$row}", 'No.');
        $sheet->setCellValue("B{$row}", 'Deskripsi Ketidaksesuaian');
        $sheet->setCellValue("C{$row}", 'Akar Permasalahan');
        $sheet->setCellValue("D{$row}", 'Tindakan Koreksi');
        $sheet->setCellValue("E{$row}", 'Penanggung Jawab');
        $sheet->setCellValue("F{$row}", 'Batas Waktu Perbaikan');
        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($headerFill)->applyFromArray($borderStyle);
        $sheet->getRowDimension($row)->setRowHeight(26);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($row, $row);
        $row++;

        if ($picas->isEmpty()) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada temuan ketidaksesuaian yang tercatat untuk sesi audit ini.');
            $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($borderStyle);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        } else {
            $itemNo = 1;
            foreach ($picas as $pica) {
                $deskripsi = self::resolveDeskripsi($pica);
                $akar = trim((string) ($pica->akar_masalah ?? '')) !== '' ? trim((string) $pica->akar_masalah) : '-';
                $koreksi = trim((string) ($pica->tindakan_koreksi ?? '')) !== '' ? trim((string) $pica->tindakan_koreksi) : '-';
                $pic = ! empty($pica->pic_perbaikan) ? (string) $pica->pic_perbaikan : (! empty($pica->pj_nama) ? (string) $pica->pj_nama : '-');
                $batas = self::formatBatasWaktu($pica->tenggat_waktu);

                $sheet->setCellValueExplicit("A{$row}", $itemNo . '.', DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("B{$row}", $deskripsi, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$row}", $akar, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D{$row}", $koreksi, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$row}", $pic, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("F{$row}", $batas, DataType::TYPE_STRING);

                $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($borderStyle);
                $sheet->getStyle("A{$row}:F{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $itemNo++;
                $row++;
            }
        }

        // Signature Block
        $row += 1;
        $leadNama = $sesi->namaKetuaAuditor();
        $kttNama = $sesi->perusahaan?->nama_ktt_default ?: '..................................................';

        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->mergeCells("D{$row}:F{$row}");
        $sheet->setCellValue("A{$row}", "Disetujui Oleh,\nKetua Tim Auditor (Lead Auditor)\n\n\n\n{$leadNama}\nTanggal: ............................");
        $sheet->setCellValue("D{$row}", "Disepakati Oleh,\nPerwakilan Auditi (KTT / PJO / Penanggung Jawab)\n\n\n\n{$kttNama}\nTanggal: ............................");
        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($borderStyle);
        $sheet->getStyle("A{$row}:F{$row}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_TOP)
            ->setWrapText(true);
        $sheet->getRowDimension($row)->setRowHeight(105);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Ekspor Formulir Lampiran 2 PICA ke file Word (.doc) A4 Landscape.
     */
    public static function downloadWord(AuditSesi $sesi, ?string $tahunFilter = null, ?string $filter = null): Response
    {
        $picas = self::getSortedPicas($sesi, $tahunFilter, $filter);
        $rekap = self::getRekapData($sesi);

        $namaPerusahaan = $sesi->perusahaan->nama_perusahaan ?? ($sesi->area_audit ?? 'Perusahaan');
        $tahun = $sesi->tahun_periode ?? date('Y');
        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaPerusahaan);
        $fileName = "Lampiran_2_PICA_{$safeNama}_{$tahun}.doc";

        $html = view('laporan.export_pica_word', [
            'sesi'           => $sesi,
            'picas'          => $picas,
            'rekapKategori'  => $rekap['rekapKategori'],
            'rekapPerElemen' => $rekap['rekapPerElemen'],
            'namaPerusahaan' => $namaPerusahaan,
            'tanggalAudit'   => self::formatTanggalAuditIndo($sesi->tanggal_mulai, $sesi->tanggal_selesai, $sesi->tahun_periode),
        ])->render();

        return response($html, 200, [
            'Content-Type'        => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Kelompokkan PICA per Sub-Elemen induk (1 nomor & 1 kategori untuk seluruh sub-sub elemen di bawahnya).
     *
     * @return array<int, array{no: int, sub_elemen_id: int, kode_sub: string, kategori: string, items: array<int, string>}>
     */
    public static function getGroupedBySubElemen(AuditSesi $sesi): array
    {
        $picas = self::getSortedPicas($sesi);
        $rekapSubElemen = $sesi->getRekapPerSubElemen();

        $rawGroups = [];
        foreach ($picas as $pica) {
            $subEl = $pica->auditDetail->kriteria->subElemen ?? null;
            $subId = (int) ($subEl->id ?? 0);
            $kodeSub = (string) ($subEl->kode_sub ?? ($pica->auditDetail->kriteria->kode_kriteria ?? '-'));
            $groupKey = $subId > 0 ? 'sub_' . $subId : 'pica_' . $pica->id;

            if (! isset($rawGroups[$groupKey])) {
                $rawGroups[$groupKey] = [
                    'sub_elemen_id' => $subId,
                    'kode_sub'      => $kodeSub,
                    'picas'         => [],
                ];
            }
            $rawGroups[$groupKey]['picas'][] = $pica;
        }

        // Urutkan kelompok berdasarkan kode sub-elemen secara alami
        uasort($rawGroups, fn ($a, $b) => strcmp(Pica::kodeSortKey($a['kode_sub']), Pica::kodeSortKey($b['kode_sub'])));

        $result = [];
        $no = 1;
        foreach ($rawGroups as $grp) {
            $subId = $grp['sub_elemen_id'];
            $subPicas = collect($grp['picas']);

            $hasKritikal = $subPicas->contains('kategori_temuan', 'kritikal');
            $subData = $subId > 0 ? ($rekapSubElemen[$subId] ?? null) : null;
            $isBelow50 = $subData && $subData['total_nilai_maks_efektif'] > 0
                && ($subData['total_nilai_aktual'] / $subData['total_nilai_maks_efektif']) < 0.5;
            $hasMayor = $subPicas->contains('kategori_temuan', 'mayor') || $isBelow50;

            $kategori = $hasKritikal ? 'Kritikal' : ($hasMayor ? 'Mayor' : 'Minor');

            $items = [];
            foreach ($subPicas as $p) {
                $items[] = self::resolveDeskripsi($p);
            }

            $result[] = [
                'no'            => $no++,
                'sub_elemen_id' => $subId,
                'kode_sub'      => $grp['kode_sub'],
                'kategori'      => $kategori,
                'items'         => $items,
            ];
        }

        return $result;
    }

    /**
     * Ekspor Cetak PICA Ringkas (No | Deskripsi | Kategori, merged per sub-elemen) ke Excel (.xlsx).
     */
    public static function downloadRingkasExcel(AuditSesi $sesi): StreamedResponse
    {
        $groups = self::getGroupedBySubElemen($sesi);
        $namaPerusahaan = $sesi->perusahaan->nama_perusahaan ?? ($sesi->area_audit ?? 'Perusahaan');
        $tanggalAudit = self::formatTanggalAuditIndo($sesi->tanggal_mulai, $sesi->tanggal_selesai, $sesi->tahun_periode);
        $tahun = $sesi->tahun_periode ?? date('Y');
        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaPerusahaan);
        $fileName = "PICA_Ringkas_{$safeNama}_{$tahun}.xlsx";

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Temuan PICA');

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.45)->setBottom(0.45)->setLeft(0.4)->setRight(0.4);

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(78);
        $sheet->getColumnDimension('C')->setWidth(14);

        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['ARGB' => 'FF000000'],
                ],
            ],
        ];

        $sheet->mergeCells('A1:C1');
        $sheet->setCellValue('A1', 'DAFTAR TEMUAN KETIDAKSESUAIAN AUDIT INTERNAL SMKP');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:C2');
        $sheet->setCellValue('A2', 'Perusahaan: ' . $namaPerusahaan . ' | Tanggal Audit: ' . $tanggalAudit);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $row = 4;
        $sheet->setCellValue("A{$row}", 'No');
        $sheet->setCellValue("B{$row}", 'Deskripsi');
        $sheet->setCellValue("C{$row}", 'Kategori');
        $sheet->getStyle("A{$row}:C{$row}")->applyFromArray($borderStyle);
        $sheet->getStyle("A{$row}:C{$row}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD9D9D9');
        $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle("A{$row}:C{$row}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($row, $row);
        $row++;

        if (empty($groups)) {
            $sheet->mergeCells("A{$row}:C{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada temuan ketidaksesuaian yang tercatat untuk sesi audit ini.');
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray($borderStyle);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            foreach ($groups as $grp) {
                $startRow = $row;
                foreach ($grp['items'] as $desc) {
                    $sheet->setCellValueExplicit("B{$row}", $desc, DataType::TYPE_STRING);
                    $sheet->getStyle("B{$row}")->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);
                    $sheet->getStyle("A{$row}:C{$row}")->applyFromArray($borderStyle);
                    $row++;
                }
                $endRow = $row - 1;

                if ($endRow > $startRow) {
                    $sheet->mergeCells("A{$startRow}:A{$endRow}");
                    $sheet->mergeCells("C{$startRow}:C{$endRow}");
                }

                $sheet->setCellValueExplicit("A{$startRow}", $grp['no'] . '.', DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$startRow}", $grp['kategori'], DataType::TYPE_STRING);
                $sheet->getStyle("A{$startRow}:A{$endRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle("C{$startRow}:C{$endRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle("A{$startRow}:C{$endRow}")->applyFromArray($borderStyle);
            }
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Ekspor Cetak PICA Ringkas (No | Deskripsi | Kategori, merged per sub-elemen) ke Word (.doc).
     */
    public static function downloadRingkasWord(AuditSesi $sesi): Response
    {
        $groups = self::getGroupedBySubElemen($sesi);
        $namaPerusahaan = $sesi->perusahaan->nama_perusahaan ?? ($sesi->area_audit ?? 'Perusahaan');
        $tanggalAudit = self::formatTanggalAuditIndo($sesi->tanggal_mulai, $sesi->tanggal_selesai, $sesi->tahun_periode);
        $tahun = $sesi->tahun_periode ?? date('Y');
        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaPerusahaan);
        $fileName = "PICA_Ringkas_{$safeNama}_{$tahun}.doc";

        $html = view('laporan.export_pica_ringkas_word', [
            'sesi'           => $sesi,
            'groups'         => $groups,
            'namaPerusahaan' => $namaPerusahaan,
            'tanggalAudit'   => $tanggalAudit,
        ])->render();

        return response($html, 200, [
            'Content-Type'        => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
