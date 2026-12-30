<?php
/**
 * Cetak PICA Format Ringkas (3 Kolom: No | Deskripsi | Kategori)
 * Jika sub-elemen memiliki sub-sub elemen, seluruh temuan di bawahnya berbagi 1 Nomor & 1 Kategori (rowspan).
 */
$namaPerusahaan = $sesi->perusahaan->nama_perusahaan ?? ($sesi->area_audit ?? 'Perusahaan');
$tanggalAudit = \App\Exports\PicaExport::formatTanggalAuditIndo($sesi->tanggal_mulai, $sesi->tanggal_selesai, $sesi->tahun_periode);
$isAdminRoute = str_starts_with((string) (request()->route()?->getName() ?? ''), 'admin.');
$wordUrl  = route($isAdminRoute ? 'admin.audit-sesi.cetak-pica-ringkas.word' : 'auditor.audit-sesi.cetak-pica-ringkas.word', $sesi->id);
$excelUrl = route($isAdminRoute ? 'admin.audit-sesi.cetak-pica-ringkas.excel' : 'auditor.audit-sesi.cetak-pica-ringkas.excel', $sesi->id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak PICA Ringkas — <?php echo e($namaPerusahaan); ?></title>
    <link href="<?php echo asset('vendor/bootstrap/bootstrap.min.css'); ?>" rel="stylesheet">
    <link href="<?php echo asset('vendor/bootstrap-icons/bootstrap-icons.min.css'); ?>" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 12mm 14mm 12mm;
        }

        body {
            background-color: #f1f5f9;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        .action-bar-top {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            padding: 12px 20px;
            border-radius: 10px;
            margin: 16px auto;
            max-width: 210mm;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .page-container {
            background: #ffffff;
            max-width: 210mm;
            margin: 0 auto 30px auto;
            padding: 14mm 12mm;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
        }

        .doc-heading {
            text-align: center;
            margin-bottom: 14px;
        }

        .doc-heading h4 {
            font-size: 12pt;
            font-weight: 700;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }

        .doc-heading p {
            font-size: 9.5pt;
            margin: 0;
            color: #334155;
        }

        table.ringkas-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            line-height: 1.38;
        }

        table.ringkas-table th,
        table.ringkas-table td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: middle;
        }

        table.ringkas-table thead {
            display: table-header-group;
        }

        table.ringkas-table thead th {
            background-color: #d9d9d9;
            color: #000000;
            font-weight: 700;
            text-align: center;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        table.ringkas-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .col-no {
            width: 38px;
            text-align: center;
            white-space: nowrap;
        }

        .col-kat {
            width: 90px;
            text-align: center;
            white-space: nowrap;
        }

        .report-footer {
            margin-top: 12px;
            font-size: 8.5pt;
            color: #334155;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #94a3b8;
            padding-top: 4px;
        }

        @media print {
            body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .page-container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body>
    <div class="action-bar-top no-print">
        <div>
            <strong class="d-block" style="font-size: 13.5px;">
                <i class="bi bi-table me-1 text-info"></i> Cetak PICA Ringkas (No | Deskripsi | Kategori)
            </strong>
            <small class="text-light opacity-75">Sub-sub elemen dikelompokkan dalam 1 nomor &amp; 1 kategori sub-elemen induk</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?php echo e($wordUrl); ?>" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word (.doc)
            </a>
            <a href="<?php echo e($excelUrl); ?>" class="btn btn-sm btn-success fw-bold px-3">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Unduh Excel (.xlsx)
            </a>
            <button type="button" id="btnPrintRingkas" class="btn btn-sm btn-info text-dark fw-bold px-3">
                <i class="bi bi-printer-fill me-1"></i> Cetak / Simpan PDF
            </button>
            <button type="button" id="btnCloseRingkas" class="btn btn-sm btn-outline-light px-3">
                <i class="bi bi-x-lg me-1"></i> Tutup
            </button>
        </div>
    </div>

    <div class="page-container">
        <div class="doc-heading">
            <h4>Daftar Temuan Ketidaksesuaian Audit Internal SMKP</h4>
            <p><strong><?php echo e($namaPerusahaan); ?></strong> &bull; Tanggal Audit: <?php echo e($tanggalAudit); ?></p>
        </div>

        <table class="ringkas-table">
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th>Deskripsi</th>
                    <th class="col-kat">Kategori</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($groups)): ?>
                    <tr>
                        <td colspan="3" class="text-center fst-italic text-muted py-4">
                            Tidak ada temuan ketidaksesuaian yang tercatat untuk sesi audit ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($groups as $grp): ?>
                        <?php $rowCount = count($grp['items']); ?>
                        <?php foreach ($grp['items'] as $idx => $desc): ?>
                            <tr>
                                <?php if ($idx === 0): ?>
                                    <td class="col-no" rowspan="<?php echo e($rowCount); ?>"><?php echo e($grp['no']); ?>.</td>
                                <?php endif; ?>
                                <td><?php echo nl2br(e($desc)); ?></td>
                                <?php if ($idx === 0): ?>
                                    <td class="col-kat" rowspan="<?php echo e($rowCount); ?>"><?php echo e($grp['kategori']); ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="report-footer">
            <div>Laporan Audit Internal SMKP - <?php echo e($namaPerusahaan); ?></div>
            <div>Total Temuan Sub-Elemen: <strong><?php echo e(count($groups)); ?></strong></div>
        </div>
    </div>

    <script nonce="<?php echo e($cspNonce ?? ''); ?>">
        document.addEventListener('DOMContentLoaded', function () {
            const btnPrint = document.getElementById('btnPrintRingkas');
            if (btnPrint) {
                btnPrint.addEventListener('click', function () { window.print(); });
            }
            const btnClose = document.getElementById('btnCloseRingkas');
            if (btnClose) {
                btnClose.addEventListener('click', function () {
                    if (window.history.length > 1) window.history.back();
                    else window.close();
                });
            }
        });
    </script>
</body>
</html>
