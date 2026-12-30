<?php
use App\Exports\PicaExport;
$leadNama = $sesi->namaKetuaAuditor();
$kttNama = $sesi->perusahaan?->nama_ktt_default ?: '..................................................';
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="utf-8">
    <title>Formulir Lampiran 2 PICA — <?php echo e($namaPerusahaan); ?></title>
    <!--[if gte mso 9]>
    <xml>
        <w:WordDocument>
            <w:View>Print</w:View>
            <w:Zoom>100</w:Zoom>
            <w:DoNotOptimizeForBrowser/>
        </w:WordDocument>
    </xml>
    <![endif]-->
    <style>
        @page WordSection1 {
            size: 29.7cm 21.0cm;
            mso-page-orientation: landscape;
            margin: 1.2cm 1.2cm 1.2cm 1.2cm;
        }
        div.WordSection1 { page: WordSection1; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #000000;
        }
        h3.doc-title {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 6pt 0;
            line-height: 1.3;
        }
        .meta-table {
            border-collapse: collapse;
            margin-bottom: 10pt;
            font-size: 9.5pt;
            font-weight: bold;
        }
        .meta-table td {
            padding: 1.5pt 4pt 1.5pt 0;
            vertical-align: top;
        }
        table.pica-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 10pt;
        }
        table.pica-table th,
        table.pica-table td {
            border: 0.75pt solid #000000;
            padding: 4pt 5pt;
            vertical-align: top;
        }
        table.pica-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14pt;
        }
        .sign-table td {
            width: 50%;
            border: 0.75pt solid #000000;
            padding: 8pt;
            text-align: center;
            vertical-align: top;
            font-size: 9pt;
        }
    </style>
</head>
<body>
<div class="WordSection1">
    <h3 class="doc-title">FORMULIR RENCANA TINDAK LANJUT KETIDAKSESUAIAN AUDIT PENERAPAN SISTEM MANAJEMEN KESELAMATAN PERTAMBANGAN</h3>

    <table class="meta-table">
        <tr>
            <td style="width: 110pt;">Nama Perusahaan</td>
            <td style="width: 10pt;">:</td>
            <td><?php echo e(strtoupper($namaPerusahaan)); ?></td>
        </tr>
        <tr>
            <td>Tanggal Audit</td>
            <td>:</td>
            <td><?php echo e($tanggalAudit); ?></td>
        </tr>
    </table>

    <p style="font-weight: bold; font-size: 9.5pt; margin: 4pt 0 4pt 0;">Rekapitulasi Temuan Ketidaksesuaian</p>
    <table class="pica-table">
        <thead>
            <tr>
                <th>Kategori Kritikal</th>
                <th>Kategori Mayor</th>
                <th>Kategori Minor</th>
                <th>Total Sub-Elemen Temuan</th>
                <th>Total Item Temuan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold"><?php echo e($rekapKategori['kritikal_count']); ?></td>
                <td class="text-center fw-bold"><?php echo e($rekapKategori['mayor_count']); ?></td>
                <td class="text-center fw-bold"><?php echo e($rekapKategori['minor_count']); ?></td>
                <td class="text-center fw-bold"><?php echo e($rekapKategori['total_temuan']); ?></td>
                <td class="text-center fw-bold"><?php echo e($rekapKategori['total_items']); ?></td>
            </tr>
        </tbody>
    </table>

    <?php if (! empty($rekapPerElemen)): ?>
        <table class="pica-table">
            <thead>
                <tr>
                    <th style="text-align: left;">Elemen SMKP</th>
                    <th style="width: 65pt;">Kritikal</th>
                    <th style="width: 65pt;">Mayor</th>
                    <th style="width: 65pt;">Minor</th>
                    <th style="width: 65pt;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rekapPerElemen as $elLabel => $cnt): ?>
                    <tr>
                        <td><?php echo e($elLabel); ?></td>
                        <td class="text-center"><?php echo e($cnt['kritikal']); ?></td>
                        <td class="text-center"><?php echo e($cnt['mayor']); ?></td>
                        <td class="text-center"><?php echo e($cnt['minor']); ?></td>
                        <td class="text-center fw-bold"><?php echo e($cnt['kritikal'] + $cnt['mayor'] + $cnt['minor']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <table class="pica-table">
        <thead>
            <tr>
                <th style="width: 30pt;">No.</th>
                <th style="width: 35%;">Deskripsi Ketidaksesuaian</th>
                <th style="width: 19%;">Akar Permasalahan</th>
                <th style="width: 22%;">Tindakan Koreksi</th>
                <th style="width: 12%;">Penanggung Jawab</th>
                <th style="width: 10%;">Batas Waktu Perbaikan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($picas->isEmpty()): ?>
                <tr>
                    <td colspan="6" class="text-center" style="font-style: italic; padding: 12pt;">
                        Tidak ada temuan ketidaksesuaian yang tercatat untuk sesi audit ini.
                    </td>
                </tr>
            <?php else: ?>
                <?php $itemNo = 1; ?>
                <?php foreach ($picas as $pica): ?>
                    <?php
                        $deskripsi = PicaExport::resolveDeskripsi($pica);
                        $akar = trim((string) ($pica->akar_masalah ?? '')) !== '' ? trim((string) $pica->akar_masalah) : '-';
                        $koreksi = trim((string) ($pica->tindakan_koreksi ?? '')) !== '' ? trim((string) $pica->tindakan_koreksi) : '-';
                        $pic = ! empty($pica->pic_perbaikan) ? (string) $pica->pic_perbaikan : (! empty($pica->pj_nama) ? (string) $pica->pj_nama : '-');
                        $batas = PicaExport::formatBatasWaktu($pica->tenggat_waktu);
                    ?>
                    <tr>
                        <td class="text-center fw-bold"><?php echo e($itemNo++); ?>.</td>
                        <td><?php echo nl2br(e($deskripsi)); ?></td>
                        <td><?php echo nl2br(e($akar)); ?></td>
                        <td><?php echo nl2br(e($koreksi)); ?></td>
                        <td class="text-center"><?php echo nl2br(e($pic)); ?></td>
                        <td class="text-center"><?php echo e($batas); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div class="fw-bold">Disetujui Oleh,<br>Ketua Tim Auditor (Lead Auditor)</div>
                <br><br><br>
                <div class="fw-bold" style="text-decoration: underline;"><?php echo e($leadNama); ?></div>
                <div style="font-size: 8pt;">Tanggal: ............................</div>
            </td>
            <td>
                <div class="fw-bold">Disepakati Oleh,<br>Perwakilan Auditi (KTT / PJO / Penanggung Jawab)</div>
                <br><br><br>
                <div class="fw-bold" style="text-decoration: underline;"><?php echo e($kttNama); ?></div>
                <div style="font-size: 8pt;">Tanggal: ............................</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
