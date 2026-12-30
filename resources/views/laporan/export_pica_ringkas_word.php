<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="utf-8">
    <title>PICA Ringkas — <?php echo e($namaPerusahaan); ?></title>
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
            size: 21.0cm 29.7cm;
            margin: 1.5cm 1.2cm 1.5cm 1.2cm;
        }
        div.WordSection1 { page: WordSection1; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            color: #000000;
        }
        h3 {
            font-size: 11.5pt;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            margin: 0 0 3pt 0;
        }
        p.sub {
            font-size: 9pt;
            text-align: center;
            margin: 0 0 10pt 0;
        }
        table.ringkas-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            line-height: 1.32;
        }
        table.ringkas-table th,
        table.ringkas-table td {
            border: 0.75pt solid #000000;
            padding: 4pt 6pt;
            vertical-align: middle;
        }
        table.ringkas-table th {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
    </style>
</head>
<body>
<div class="WordSection1">
    <h3>Daftar Temuan Ketidaksesuaian Audit Internal SMKP</h3>
    <p class="sub"><strong><?php echo e($namaPerusahaan); ?></strong> &bull; Tanggal Audit: <?php echo e($tanggalAudit); ?></p>

    <table class="ringkas-table">
        <thead>
            <tr>
                <th style="width: 28pt;">No</th>
                <th>Deskripsi</th>
                <th style="width: 68pt;">Kategori</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($groups)): ?>
                <tr>
                    <td colspan="3" class="text-center" style="font-style: italic; padding: 10pt;">
                        Tidak ada temuan ketidaksesuaian yang tercatat untuk sesi audit ini.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($groups as $grp): ?>
                    <?php $rowCount = count($grp['items']); ?>
                    <?php foreach ($grp['items'] as $idx => $desc): ?>
                        <tr>
                            <?php if ($idx === 0): ?>
                                <td class="text-center" rowspan="<?php echo e($rowCount); ?>"><?php echo e($grp['no']); ?>.</td>
                            <?php endif; ?>
                            <td><?php echo nl2br(e($desc)); ?></td>
                            <?php if ($idx === 0): ?>
                                <td class="text-center" rowspan="<?php echo e($rowCount); ?>"><?php echo e($grp['kategori']); ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <p style="font-size: 8.5pt; margin-top: 8pt; text-align: right;">
        Total Temuan Sub-Elemen: <strong><?php echo e(count($groups)); ?></strong>
    </p>
</div>
</body>
</html>
