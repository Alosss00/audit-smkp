<?php
$title = 'Matriks Penilaian Audit SMKP';
ob_start();
?>
<form id="formMatrixPenilaian" action="<?php echo e(route('admin.audit-sesi.matrix.update', $sesi->id)); ?>" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">

    <!-- Header Section -->
    <div class="card card-custom p-4 mb-4 border-start border-5 border-primary">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <a href="<?php echo e(route('admin.audit-sesi.index')); ?>" class="text-decoration-none text-muted small">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Sesi
                </a>
                <h3 class="fw-bold text-slate-800 mb-1 mt-1">Matriks Penilaian Audit Internal SMKP</h3>
                <p class="text-muted small mb-0">Area: <strong><?php echo e($sesi->area_audit); ?></strong> | Tanggal Pelaksanaan: <strong><?php echo e($sesi->tanggal_mulai->format('d M Y')); ?> - <?php echo e($sesi->tanggal_selesai->format('d M Y')); ?></strong> | Status: <span class="badge bg-warning text-dark text-uppercase"><?php echo e($sesi->status); ?></span></p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?php echo e(route('admin.audit-sesi.tahap-awal', $sesi->id)); ?>" class="btn btn-outline-primary rounded-3 px-3 fw-semibold">
                    <i class="bi bi-journal-bookmark-fill me-1"></i> Dokumen Tahap Awal
                </a>

                <?php if($sesi->status !== 'selesai' && !empty($prevMatrixData)): ?>
                    <button type="button" id="btnCopyAllPrevMatrix" class="btn btn-outline-info rounded-3 px-3 fw-semibold" data-prev-tahun="<?php echo e($prevMatrixTahun ?? 'Sebelumnya'); ?>">
                        <i class="bi bi-clock-history me-1"></i> Tarik Data Tahun <?php echo e($prevMatrixTahun ?? 'Sebelumnya'); ?>
                    </button>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary rounded-3 px-3">
                    <i class="bi bi-save me-1"></i> Simpan Matriks
                </button>

                <button type="submit" name="save_and_rekap" value="1" class="btn btn-info text-dark rounded-3 px-3 fw-semibold">
                    <i class="bi bi-bar-chart-line me-1"></i> Simpan & Lihat Rekap
                </button>

                <a href="<?php echo e(route('admin.audit-sesi.rekap', $sesi->id)); ?>" class="btn btn-outline-secondary rounded-3">
                    Rekap
                </a>
            </div>
        </div>
    </div>

    <?php if($sesi->status === 'selesai'): ?>
        <div class="alert alert-warning rounded-3 mb-4">
            <i class="bi bi-lock-fill me-2"></i> Sesi audit ini telah <strong>difinalisasi (selesai)</strong> dan berada dalam mode hanya-baca (*read-only*).
        </div>
    <?php endif; ?>

    <?php echo view('partials.perangkat_audit_nav', ['sesi' => $sesi, 'activeStep' => 'matrix'])->render(); ?>

    <div id="prevMatrixAlert" class="alert alert-info d-none rounded-3 mb-4 py-2 px-3 small" role="alert"></div>

    <?php $matrixConflicts = session('matrix_conflicts', []); ?>
    <?php if (!empty($matrixConflicts) && is_array($matrixConflicts)): ?>
        <div class="alert alert-danger border-start border-4 border-danger rounded-3 mb-4" role="alert">
            <div class="fw-bold mb-1">
                <i class="bi bi-exclamation-octagon-fill me-1"></i>
                Konflik Penilaian Bersamaan Terdeteksi (<?php echo e(count($matrixConflicts)); ?> Kriteria Tidak Ditimpa)
            </div>
            <div class="small mb-2">
                Kriteria berikut baru saja diperbarui oleh auditor lain saat Anda sedang mengisi. Nilai terbaru dari database sudah dimuat pada formulir di bawah; silakan tinjau kembali sebelum menyimpan ulang:
            </div>
            <ul class="small mb-0 ps-3">
                <?php foreach ($matrixConflicts as $cf): ?>
                    <li>
                        <strong><?php echo e($cf['kode_kriteria'] ?? '-'); ?></strong> —
                        terakhir diubah oleh <strong><?php echo e($cf['updated_by_name'] ?? 'Auditor lain'); ?></strong>
                        pada <code><?php echo e($cf['updated_at'] ?? '-'); ?></code>
                        (nilai saat ini di database: <strong><?php echo e($cf['nilai_db'] ?? '-'); ?></strong>).
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Live Penilaian Aktual Summary Panel -->
    <?php
        $rekapByElemen = collect($rekap ?? [])->keyBy('elemen_id');
        $initSkorAkhir = round(array_sum(array_column($rekap ?? [], 'skor_elemen')), 2);
        $initTotalAktual = (int) array_sum(array_column($rekap ?? [], 'total_nilai_aktual'));
        $initTotalMaks = (int) array_sum(array_column($rekap ?? [], 'total_nilai_maks_efektif'));
        $initBadgeClass = $initSkorAkhir >= 85 ? 'bg-success' : ($initSkorAkhir >= 70 ? 'bg-warning text-dark' : 'bg-danger');
        $initStatusLabel = $initSkorAkhir >= 85 ? 'Pencapaian Baik' : ($initSkorAkhir >= 70 ? 'Pencapaian Cukup' : 'Perlu Perbaikan');
    ?>
    <div class="card card-custom p-3 p-md-4 mb-4 border-start border-4 border-info" id="liveScorePanel">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center">
                    <i class="bi bi-speedometer2 fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-semibold text-uppercase" style="letter-spacing: 0.04em;">Penilaian Aktual Real-Time (Kepdirjen 185)</div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                        <span class="h4 fw-bold text-slate-800 mb-0 font-monospace" id="liveSkorAkhir"><?php echo e(number_format($initSkorAkhir, 2)); ?>%</span>
                        <span class="badge rounded-pill px-3 py-1 <?php echo e($initBadgeClass); ?>" id="liveSkorStatus"><?php echo e($initStatusLabel); ?></span>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3 text-end">
                <div class="px-3 py-2 rounded-3 bg-light border">
                    <div class="small text-muted">Nilai Aktual / Maks</div>
                    <div class="fw-bold font-monospace text-slate-800" id="liveTotalNilai"><?php echo e($initTotalAktual); ?> / <?php echo e($initTotalMaks); ?></div>
                </div>
                <div class="px-3 py-2 rounded-3 bg-light border">
                    <div class="small text-muted">Kriteria Dinilai / N/A</div>
                    <div class="fw-bold font-monospace text-slate-800" id="liveKriteriaCount">-</div>
                </div>
            </div>
        </div>

        <div class="progress mb-3" style="height: 10px; border-radius: 999px;">
            <div id="liveSkorProgress"
                 class="progress-bar <?php echo e($initSkorAkhir >= 85 ? 'bg-success' : ($initSkorAkhir >= 70 ? 'bg-warning' : 'bg-danger')); ?>"
                 role="progressbar"
                 style="width: <?php echo e(min(100, max(0, $initSkorAkhir))); ?>%;"
                 aria-valuenow="<?php echo e($initSkorAkhir); ?>" aria-valuemin="0" aria-valuemax="100"></div>
        </div>

        <div class="d-flex flex-wrap gap-2" id="liveElemenStrip">
            <?php foreach($elemens as $elItem): ?>
                <?php $rEl = $rekapByElemen->get($elItem->id); ?>
                <div class="px-2.5 py-1.5 rounded-3 bg-light border small d-flex align-items-center gap-2 live-elemen-chip"
                     data-elemen-id="<?php echo e($elItem->id); ?>">
                    <span class="badge bg-primary font-monospace"><?php echo e($elItem->kode_elemen); ?></span>
                    <span class="font-monospace fw-bold text-slate-800 live-chip-skor">
                        <?php echo e(number_format((float) ($rEl['skor_elemen'] ?? 0), 2)); ?>%
                    </span>
                    <span class="text-muted font-monospace" style="font-size: 0.72rem;">/ <?php echo e(number_format((float) $elItem->bobot, 0)); ?>%</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Accordion Matrix per Elemen -->
    <div class="accordion accordion-custom mb-5" id="matrixAccordion">
        <?php foreach($elemens as $eIndex => $elemen): ?>
            <?php $rElemenHeader = $rekapByElemen->get($elemen->id); ?>
            <div class="accordion-item card card-custom mb-3 border-0 overflow-hidden live-elemen-block"
                 data-elemen-id="<?php echo e($elemen->id); ?>"
                 data-bobot="<?php echo e((float) $elemen->bobot); ?>">
                <h2 class="accordion-header" id="headingElemen<?php echo e($elemen->id); ?>">
                    <button class="accordion-button <?php echo e($eIndex === 0 ? '' : 'collapsed'); ?> fw-bold text-slate-800 bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapseElemen<?php echo e($elemen->id); ?>">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100 me-3">
                            <div>
                                <span class="badge bg-primary me-2">ELEMEN <?php echo e($elemen->kode_elemen); ?></span>
                                <span class="fs-6"><?php echo e($elemen->nama_elemen); ?></span>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-info text-dark font-monospace fs-6 px-3">
                                    Bobot: <?php echo e(number_format($elemen->bobot, 2)); ?>%
                                </span>
                            </div>
                        </div>
                    </button>
                </h2>
                <div id="collapseElemen<?php echo e($elemen->id); ?>" class="accordion-collapse collapse <?php echo e($eIndex === 0 ? 'show' : ''); ?>" data-bs-parent="#matrixAccordion">
                    <div class="accordion-body p-0">
                        <?php if($sesi->status !== 'selesai' && !empty($prevMatrixData)): ?>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 bg-light border-bottom">
                                <span class="small text-muted">
                                    <i class="bi bi-clock-history text-info me-1"></i>Tersedia data penilaian tahun <strong><?php echo e($prevMatrixTahun ?? 'Sebelumnya'); ?></strong> untuk Elemen <?php echo e($elemen->kode_elemen); ?>.
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 py-0 fw-semibold btn-copy-prev-elemen"
                                        data-elemen-id="<?php echo e($elemen->id); ?>"
                                        data-elemen-kode="<?php echo e($elemen->kode_elemen); ?>">
                                    <i class="bi bi-download me-1"></i> Tarik Elemen <?php echo e($elemen->kode_elemen); ?> (<?php echo e($prevMatrixTahun ?? 'Sebelumnya'); ?>)
                                </button>
                            </div>
                        <?php endif; ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light border-bottom">
                                    <tr>
                                        <th style="width: 100px;">Kode</th>
                                        <th>Pertanyaan / Kriteria & Pedoman Kepdirjen 185</th>
                                        <th style="width: 100px;" class="text-center">Nilai Maks</th>
                                        <th style="width: 380px; min-width: 340px;" class="text-center">Nilai Audit</th>
                                        <th style="width: 130px; min-width: 120px;" class="text-center">N/A</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($elemen->subElemens as $sub): ?>
                                        <?php
                                            $isPenilaianLangsung = ($sub->kriterias->count() === 1 && $sub->kriterias->first()->kode_kriteria === $sub->kode_sub);
                                        ?>

                                        <?php if(!$isPenilaianLangsung): ?>
                                            <tr class="table-light">
                                                <td colspan="5" class="py-2.5 px-3 fw-bold text-slate-800 bg-slate-100 border-top border-bottom shadow-none">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <div>
                                                            <span class="badge bg-secondary me-2">Sub <?php echo e($sub->kode_sub); ?></span>
                                                            <span><?php echo e($sub->nama_sub); ?></span>
                                                        </div>
                                                        <span class="badge bg-white text-dark border font-monospace"><?php echo e($sub->kriterias->count()); ?> Kriteria</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>

                                        <?php foreach($sub->kriterias as $kriteria): ?>
                                            <?php
                                                $detail = $kriteria->auditDetails->first();
                                                $detailId = $detail ? $detail->id : 0;
                                                $nilaiVal = $detail ? $detail->nilai : 0;
                                                $isNa = $detail ? $detail->is_na : false;
                                                $catatanVal = $detail ? $detail->catatan : '';
                                                $lampiranUrl = $detail ? $detail->lampiran_url : null;
                                            ?>
                                            <tr class="kriteria-row<?php echo $isNa ? ' border-bottom' : ''; ?>"
                                                data-kriteria-id="<?php echo e($kriteria->id); ?>"
                                                data-detail-id="<?php echo e($detailId); ?>"
                                                data-kode-kriteria="<?php echo e($kriteria->kode_kriteria); ?>"
                                                data-kode-sub="<?php echo e($sub->kode_sub); ?>"
                                                data-nilai-maksimal="<?php echo e((int) $kriteria->nilai_maksimal); ?>">
                                                <td class="fw-bold align-top pt-3">
                                                    <span class="badge bg-dark font-monospace fs-6 py-1 px-2"><?php echo e($kriteria->kode_kriteria); ?></span>
                                                    <input type="hidden" name="details[<?php echo e($detailId); ?>][version]" value="<?php echo e((int) ($detail->version ?? 1)); ?>">
                                                </td>
                                                <td class="align-top pt-3">
                                                    <div class="fw-semibold text-slate-800 mb-2"><?php echo e($kriteria->deskripsi); ?></div>

                                                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-2 py-0" data-bs-toggle="modal" data-bs-target="#rubricModal<?php echo e($kriteria->id); ?>">
                                                        <i class="bi bi-info-circle me-1"></i> Pedoman Penilaian & Bukti Dokumen
                                                    </button>

                                                    <?php $kWarning = ($relasiWarningsByKriteria ?? [])[$kriteria->id] ?? null; ?>
                                                    <div class="relasi-konsistensi-warning mt-2 <?php echo empty($kWarning) ? 'd-none' : ''; ?>"
                                                         data-kriteria-id="<?php echo e($kriteria->id); ?>"
                                                         data-kode-kriteria="<?php echo e($kriteria->kode_kriteria); ?>"
                                                         data-kode-sub="<?php echo e($sub->kode_sub); ?>">
                                                        <div class="text-danger fw-semibold small" style="line-height: 1.45;">
                                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                            <strong>WARNING:</strong>
                                                            <span class="relasi-warning-text"><?php echo e($kWarning['ringkasan'] ?? ''); ?></span>
                                                        </div>
                                                    </div>

                                                    <?php echo view('partials._relasi_kunci_banner', ['kriteria' => $kriteria])->render(); ?>
                                                </td>
                                                <td class="text-center fw-bold align-top pt-3">
                                                    <span class="badge bg-light text-dark border font-monospace fs-6 px-2 py-1">
                                                        <?php echo e((int) $kriteria->nilai_maksimal); ?>

                                                    </span>
                                                </td>
                                                <td class="text-center align-top pt-2 border-bottom-0" style="width: 380px; min-width: 340px;">
                                                    <?php
                                                        $pedomanJson = json_encode($kriteria->pedoman_array);
                                                        $maxScore = (int) $kriteria->nilai_maksimal;
                                                    ?>

                                                    <div class="btn-group btn-group-sm mb-1 w-100 score-btn-group" role="group">
                                                        <?php for($s = 0; $s <= $maxScore; $s++): ?>
                                                            <button type="button" 
                                                                class="btn btn-outline-secondary btn-score-quick py-0 px-1 <?php echo e((int)$nilaiVal === $s && !$isNa ? 'active btn-primary text-white fw-bold' : ''); ?>" 
                                                                data-score="<?php echo e($s); ?>"
                                                                <?php echo e($isNa || $sesi->status === 'selesai' ? 'disabled' : ''); ?>>
                                                                <?php echo e($s); ?>

                                                            </button>
                                                        <?php endfor; ?>
                                                    </div>

                                                    <input type="number" step="1" min="0" max="<?php echo e($maxScore); ?>" 
                                                        name="details[<?php echo e($detailId); ?>][nilai]" 
                                                        class="form-control text-center fw-bold font-monospace input-score nilai-input" 
                                                        value="<?php echo e((int) $nilaiVal); ?>" 
                                                        data-kriteria-id="<?php echo e($kriteria->id); ?>"
                                                        data-pedoman="<?php echo e($pedomanJson); ?>"
                                                        data-dokumen="<?php echo e($kriteria->persyaratan_dokumen ?? ''); ?>"
                                                        <?php echo e($isNa || $sesi->status === 'selesai' ? 'disabled' : ''); ?>>

                                                    <div class="pedoman-hint mt-2 p-2 rounded-3 border text-start shadow-sm d-none" style="font-size: 0.78rem;"></div>
                                                </td>
                                                <td class="text-center align-top pt-3 border-bottom-0">
                                                    <div class="d-flex flex-column align-items-center gap-1 p-2 rounded-3 border bg-light na-toggle-box">
                                                        <div class="form-check form-switch m-0 p-0 d-flex justify-content-center">
                                                            <input class="form-check-input check-na na-checkbox m-0" type="checkbox"
                                                                id="naSwitch<?php echo e($detailId); ?>"
                                                                name="details[<?php echo e($detailId); ?>][is_na]"
                                                                value="1"
                                                                data-kriteria-id="<?php echo e($kriteria->id); ?>"
                                                                data-kode-kriteria="<?php echo e($kriteria->kode_kriteria); ?>"
                                                                title="Aktifkan untuk menjadikan <?php echo e($kriteria->kode_kriteria); ?> sebagai N/A"
                                                                <?php echo e($isNa ? 'checked' : ''); ?>
                                                                <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>>
                                                        </div>
                                                        <label for="naSwitch<?php echo e($detailId); ?>" class="na-code-label mb-0 fw-semibold <?php echo $isNa ? 'badge bg-secondary text-white' : 'text-muted'; ?>" style="font-size: 0.72rem; cursor: pointer; line-height: 1.25;">
                                                            <?php echo $isNa ? e($kriteria->kode_kriteria) . ' = N/A' : 'Set ' . e($kriteria->kode_kriteria) . ' N/A'; ?>
                                                        </label>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr class="kriteria-catatan-row<?php echo $isNa ? ' d-none' : ''; ?>" data-for-kriteria="<?php echo e($kriteria->id); ?>" data-detail-id="<?php echo e($detailId); ?>">
                                                <td colspan="5" class="pt-1 pb-3 px-3 border-bottom" style="background-color: #f8fafc;">
                                                    <?php
                                                        $catatanList = $detail ? $detail->catatan_array : [];
                                                        if (empty($catatanList)) {
                                                            $catatanList = [''];
                                                        }
                                                    ?>
                                                    <div class="bg-white border rounded-3 p-3 shadow-sm">
                                                        <div class="row g-3 align-items-start">
                                                            <div class="col-lg-8">
                                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                                    <span class="small fw-bold text-slate-800">
                                                                        <i class="bi bi-journal-text text-primary me-1"></i>Catatan Temuan &amp; Uraian Ketidaksesuaian (<?php echo e($kriteria->kode_kriteria); ?>)
                                                                    </span>
                                                                    <?php if($sesi->status !== 'selesai'): ?>
                                                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                                                            <?php if(isset(($prevMatrixData ?? [])[(string) $kriteria->id])): ?>
                                                                                <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 py-0 btn-copy-prev-kriteria"
                                                                                        data-kriteria-id="<?php echo e($kriteria->id); ?>"
                                                                                        data-kode-kriteria="<?php echo e($kriteria->kode_kriteria); ?>">
                                                                                    <i class="bi bi-clock-history me-1"></i> Salin <?php echo e($prevMatrixTahun ?? 'Sebelumnya'); ?>
                                                                                </button>
                                                                            <?php endif; ?>
                                                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0 btn-add-catatan" data-detail-id="<?php echo e($detailId); ?>">
                                                                                <i class="bi bi-plus-circle me-1"></i> Tambah Catatan Temuan
                                                                            </button>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>

                                                                <?php
                                                                    $isFullScore = !$isNa && ((float) $nilaiVal >= (float) $kriteria->nilai_maksimal);
                                                                    $kodeKriTrim = trim((string) $kriteria->kode_kriteria);
                                                                    $isSubSub = $sub->kriterias->count() > 1
                                                                        || substr_count($kodeKriTrim, '.') >= 2
                                                                        || ($kodeKriTrim !== trim((string) $sub->kode_sub));
                                                                    $defaultRef = ($isSubSub ? 'Sub-sub Elemen ' : 'Sub Elemen ') . $kriteria->kode_kriteria;
                                                                    $defaultLoc = $sesi->perusahaan?->nama_perusahaan ?: ($sesi->area_audit ?? '');
                                                                ?>
                                                                <div class="catatan-wrapper" id="catatanWrapper<?php echo e($detailId); ?>" data-kode-kriteria="<?php echo e($kriteria->kode_kriteria); ?>" data-default-ref="<?php echo e($defaultRef); ?>" data-default-loc="<?php echo e($defaultLoc); ?>">
                                                                    <?php foreach($catatanList as $cIdx => $cItem): ?>
                                                                        <?php
                                                                            $pVal = '';
                                                                            $lVal = $defaultLoc;
                                                                            $oVal = '';
                                                                            $rVal = $defaultRef;
                                                                            if (is_string($cItem) && preg_match('/^Ditemukan\s+(.+?)\s+di\s+(.+?)\s+berdasarkan\s+(.+?)(?:\.\s*Hal ini|,\s*sehingga)\s+tidak sesuai dengan\s+(.+?)\.?$/is', trim($cItem), $pm)) {
                                                                                $pVal = trim($pm[1]) === '[Problem]' ? '' : trim($pm[1]);
                                                                                $lVal = trim($pm[2]) === '[Location]' ? $defaultLoc : trim($pm[2]);
                                                                                $oRaw = preg_replace('/\s*\(Dokumen(?:\s+Pendukung)?:\s*[^)]+\)\s*$/i', '', trim($pm[3]));
                                                                                $oRaw = preg_replace('/^Dokumen(?:\s+Pendukung)?:\s*.+$/i', '', trim((string) $oRaw));
                                                                                $oVal = trim((string) $oRaw) === '[Objective Evidence]' ? '' : trim((string) $oRaw);
                                                                                $rRaw = trim($pm[4]);
                                                                                $rVal = ($rRaw === '[Reference]' || $rRaw === 'Elemen ' . $kodeKriTrim || $rRaw === 'Kriteria ' . $kodeKriTrim . ' Kepdirjen 185')
                                                                                    ? $defaultRef
                                                                                    : $rRaw;
                                                                            }
                                                                        ?>
                                                                        <div class="catatan-item mb-2 p-2.5 bg-light rounded-3 border position-relative">
                                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                                <span class="small fw-bold text-slate-700 font-monospace catatan-label">
                                                                                    <i class="bi bi-journal-text me-1 text-primary"></i>Temuan #<?php echo e($cIdx + 1); ?>

                                                                                </span>
                                                                                <?php if($sesi->status !== 'selesai'): ?>
                                                                                    <button type="button" class="btn btn-xs text-danger p-0 border-0 btn-remove-catatan" title="Hapus catatan ini" style="<?php echo e(count($catatanList) <= 1 ? 'display: none;' : ''); ?>">
                                                                                        <i class="bi bi-trash"></i>
                                                                                    </button>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                            <div class="plor-template-box mb-2 p-3 bg-white rounded-3 border border-warning border-opacity-50<?php echo $isFullScore ? ' d-none' : ''; ?>">
                                                                                <div class="small text-warning-emphasis fw-semibold mb-3" style="font-size: 0.78rem;">
                                                                                    <i class="bi bi-magic me-1"></i>Template Ketidaksesuaian: <em>Ditemukan <strong>[Problem]</strong> di <strong>[Location]</strong> berdasarkan <strong>[Objective Evidence]</strong>. Hal ini tidak sesuai dengan <strong>[Reference]</strong>.</em>
                                                                                </div>
                                                                                <div class="row g-3">
                                                                                    <div class="col-12">
                                                                                        <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Problem</label>
                                                                                        <textarea class="form-control plor-input plor-problem" rows="3" style="min-height: 82px; resize: vertical; line-height: 1.55;" placeholder="Masalah ketidaksesuaian yang ditemukan..." <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>><?php echo e($pVal); ?></textarea>
                                                                                    </div>
                                                                                    <div class="col-12">
                                                                                        <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Objective Evidence</label>
                                                                                        <textarea class="form-control plor-input plor-evidence" rows="3" style="min-height: 82px; resize: vertical; line-height: 1.55;" placeholder="Bukti objektif (dokumen, observasi, wawancara...)" <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>><?php echo e($oVal); ?></textarea>
                                                                                    </div>
                                                                                    <div class="col-md-6">
                                                                                        <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Location</label>
                                                                                        <input type="text" class="form-control plor-input plor-location" placeholder="Lokasi temuan (Pit, Workshop, Kantor...)" value="<?php echo e($lVal); ?>" <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>>
                                                                                    </div>
                                                                                    <div class="col-md-6">
                                                                                        <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Reference</label>
                                                                                        <input type="text" class="form-control plor-input plor-reference" placeholder="Kriteria / regulasi acuan..." value="<?php echo e($rVal); ?>" <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <div class="plor-preview-label small text-muted mb-1<?php echo $isFullScore ? ' d-none' : ''; ?>" style="font-size: 0.76rem;">
                                                                                <i class="bi bi-text-paragraph me-1"></i>Hasil Kalimat Temuan (terisi otomatis dari template di atas, tetap dapat diedit):
                                                                            </div>
                                                                            <textarea name="details[<?php echo e($detailId); ?>][catatans][]" 
                                                                                class="form-control bg-white catatan-textarea" 
                                                                                rows="<?php echo $isFullScore ? '4' : '3'; ?>" 
                                                                                style="min-height: <?php echo $isFullScore ? '110px' : '96px'; ?>; resize: vertical; line-height: 1.55;"
                                                                                placeholder="<?php echo $isFullScore ? 'Tulis uraian bukti pemenuhan kriteria / praktik terbaik secara lengkap...' : 'Ditemukan [Problem] di [Location] berdasarkan [Objective Evidence]. Hal ini tidak sesuai dengan [Reference].'; ?>"
                                                                                <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>><?php echo e($cItem); ?></textarea>
                                                                        </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </div>

                                                            <div class="col-lg-4">
                                                                <div class="p-3 border rounded-3 bg-light h-100">
                                                                    <label class="form-label small fw-bold text-slate-800 mb-2 d-block">
                                                                        <i class="bi bi-paperclip text-info me-1"></i>Bukti Lampiran (Foto/PDF)
                                                                    </label>

                                                                    <?php if($detail && !empty($detail->lampiran_urls)): ?>
                                                                        <div class="d-flex flex-column gap-1 mb-2">
                                                                            <?php foreach($detail->lampiran_urls as $lFile): ?>
                                                                                <div class="d-flex align-items-center justify-content-between bg-white px-2 py-1 rounded border small">
                                                                                    <a href="<?php echo e($lFile['url']); ?>" target="_blank" class="text-info text-decoration-none fw-semibold text-truncate me-2" title="<?php echo e($lFile['name']); ?>">
                                                                                        <i class="bi bi-file-earmark-arrow-down me-1"></i><?php echo e($lFile['name']); ?>

                                                                                    </a>
                                                                                    <?php if($sesi->status !== 'selesai'): ?>
                                                                                        <label class="text-danger small m-0 flex-shrink-0" title="Centang untuk menghapus file ini saat simpan" style="font-size: 0.72rem; cursor: pointer;">
                                                                                            <input type="checkbox" name="details[<?php echo e($detailId); ?>][hapus_lampiran][]" value="<?php echo e($lFile['path']); ?>" class="form-check-input me-1"> Hapus
                                                                                        </label>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            <?php endforeach; ?>
                                                                        </div>
                                                                    <?php endif; ?>

                                                                    <?php if($sesi->status !== 'selesai'): ?>
                                                                        <input type="file" name="details[<?php echo e($detailId); ?>][lampirans][]" class="form-control form-control-sm" accept="image/*,.pdf" multiple>
                                                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Bisa pilih lebih dari 1 file lampiran (JPG/PNG/PDF, maks. 5MB/file).</div>
                                                                    <?php endif; ?>

                                                                    <?php
                                                                        $dokList = $detail ? $detail->dokumen_pendukung_array : [];
                                                                        if (empty($dokList)) {
                                                                            $dokList = [''];
                                                                        }
                                                                    ?>
                                                                    <div class="mt-3 pt-2 border-top">
                                                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                                            <label class="form-label small fw-semibold text-slate-700 mb-0">
                                                                                <i class="bi bi-file-earmark-text text-secondary me-1"></i>Kode / Nama Dokumen Pendukung
                                                                            </label>
                                                                            <?php if($sesi->status !== 'selesai'): ?>
                                                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 btn-add-dokumen" data-detail-id="<?php echo e($detailId); ?>" style="font-size: 0.72rem;">
                                                                                    <i class="bi bi-plus-circle me-1"></i>Tambah
                                                                                </button>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <div class="dokumen-pendukung-wrapper d-flex flex-column gap-1" id="dokumenWrapper<?php echo e($detailId); ?>">
                                                                            <?php foreach($dokList as $dIdx => $dItem): ?>
                                                                                <div class="dokumen-pendukung-item input-group input-group-sm">
                                                                                    <input type="text"
                                                                                        name="details[<?php echo e($detailId); ?>][dokumen_pendukungs][]"
                                                                                        class="form-control bg-white dokumen-pendukung-input"
                                                                                        maxlength="500"
                                                                                        placeholder="Contoh: SOP-K3-001 / Manual SMKP Rev.02..."
                                                                                        value="<?php echo e($dItem); ?>"
                                                                                        <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>>
                                                                                    <?php if($sesi->status !== 'selesai'): ?>
                                                                                        <button type="button" class="btn btn-outline-danger btn-remove-dokumen" title="Hapus dokumen pendukung ini" style="<?php echo e(count($dokList) <= 1 ? 'display: none;' : ''); ?>">
                                                                                            <i class="bi bi-trash"></i>
                                                                                        </button>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            <?php endforeach; ?>
                                                                        </div>
                                                                    </div>
                                                                    <?php
                                                                        $naraList = $detail ? $detail->narasumber_wawancara_array : [];
                                                                        if (empty($naraList)) {
                                                                            $naraList = [''];
                                                                        }
                                                                    ?>
                                                                    <div class="mt-3 pt-2 border-top">
                                                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                                            <label class="form-label small fw-semibold text-slate-700 mb-0">
                                                                                <i class="bi bi-person-lines-fill text-secondary me-1"></i>Nama Orang yang Diwawancara
                                                                            </label>
                                                                            <?php if($sesi->status !== 'selesai'): ?>
                                                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 btn-add-narasumber" data-detail-id="<?php echo e($detailId); ?>" style="font-size: 0.72rem;">
                                                                                    <i class="bi bi-plus-circle me-1"></i>Tambah
                                                                                </button>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <div class="narasumber-wrapper d-flex flex-column gap-1" id="narasumberWrapper<?php echo e($detailId); ?>">
                                                                            <?php foreach($naraList as $nIdx => $nItem): ?>
                                                                                <div class="narasumber-item input-group input-group-sm">
                                                                                    <input type="text"
                                                                                        name="details[<?php echo e($detailId); ?>][narasumber_wawancaras][]"
                                                                                        class="form-control bg-white narasumber-input"
                                                                                        maxlength="500"
                                                                                        placeholder="Contoh: Budi Santoso (HSE Supervisor)..."
                                                                                        value="<?php echo e($nItem); ?>"
                                                                                        <?php echo e($sesi->status === 'selesai' ? 'disabled' : ''); ?>>
                                                                                    <?php if($sesi->status !== 'selesai'): ?>
                                                                                        <button type="button" class="btn btn-outline-danger btn-remove-narasumber" title="Hapus nama ini" style="<?php echo e(count($naraList) <= 1 ? 'display: none;' : ''); ?>">
                                                                                            <i class="bi bi-trash"></i>
                                                                                        </button>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            <?php endforeach; ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Permanent Fixed Bottom Action Footer -->
    <?php if($sesi->status !== 'selesai'): ?>
        <div class="fixed-bottom py-3 shadow-lg border-top" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); z-index: 1040;">
            <div class="container d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center bg-info bg-opacity-20 text-info rounded-circle" style="width: 42px; height: 42px;">
                        <i class="bi bi-shield-check fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-white fs-6">Sesi Audit Berjalan: <span class="text-info fw-extrabold"><?php echo e($sesi->area_audit); ?></span></div>
                        <div class="small text-slate-300" style="color: #cbd5e1 !important;">Pastikan seluruh kriteria telah diisi sesuai bukti dokumen fisik sebelum difinalisasi.</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="px-3 py-1.5 rounded-pill border border-info border-opacity-50 bg-info bg-opacity-10 text-white small font-monospace">
                        Skor Aktual: <strong class="text-info fs-6" id="footerLiveSkor"><?php echo e(number_format($initSkorAkhir, 2)); ?>%</strong>
                    </div>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold shadow-sm">
                        <i class="bi bi-save me-1"></i> Simpan Matriks
                    </button>
                    <button type="submit" name="save_and_rekap" value="1" class="btn btn-info text-dark rounded-3 px-4 fw-bold shadow-sm">
                        <i class="bi bi-bar-chart-line me-1"></i> Simpan & Lihat Rekap
                    </button>
                </div>
            </div>
        </div>
        <div style="height: 90px;"></div>
    <?php endif; ?>
</form>

<!-- Modal Rubrik Pedoman Penilaian per Kriteria -->
<?php foreach($elemens as $elemen): ?>
    <?php foreach($elemen->subElemens as $sub): ?>
        <?php foreach($sub->kriterias as $kriteria): ?>
            <div class="modal fade" id="rubricModal<?php echo e($kriteria->id); ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content card-custom border-0">
                        <div class="modal-header border-bottom bg-light">
                            <h5 class="modal-title fw-bold text-slate-800">
                                <i class="bi bi-book-half text-primary me-2"></i>Pedoman Penilaian Kriteria <?php echo e($kriteria->kode_kriteria); ?>

                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body py-4">
                            <div class="p-3 bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded-3 mb-4">
                                <span class="badge bg-primary me-2">Kriteria <?php echo e($kriteria->kode_kriteria); ?></span>
                                <span class="badge bg-dark">Maksimal: <?php echo e((int) $kriteria->nilai_maksimal); ?></span>
                                <h6 class="fw-bold text-slate-800 mt-2 mb-0"><?php echo e($kriteria->deskripsi); ?></h6>
                            </div>

                            <?php if($kriteria->persyaratan_dokumen): ?>
                                <div class="mb-4">
                                    <h6 class="fw-bold text-slate-800 mb-2"><i class="bi bi-file-earmark-check-fill text-info me-1"></i>Persyaratan Bukti Dokumen & Fisik (Kepdirjen 185):</h6>
                                    <div class="p-3 bg-light rounded-3 border text-slate-800 small">
                                        <?php echo e($kriteria->persyaratan_dokumen); ?>

                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php
                                $pedomanArr = $kriteria->pedoman_array ?? [];
                                $maxVal = !empty($pedomanArr) ? max(array_map('intval', array_keys($pedomanArr))) : (int) ceil($kriteria->nilai_maksimal ?? 4);
                                if ($maxVal <= 0) $maxVal = 4;
                            ?>

                            <h6 class="fw-bold text-slate-800 mb-3"><i class="bi bi-bookmark-star-fill text-warning me-1"></i>Acuan Pemberian Nilai Audit (0 s/d <?php echo e($maxVal); ?>):</h6>
                            
                            <div class="d-flex flex-column gap-3">
                                <?php foreach($pedomanArr as $skor => $deskripsiRubrik): ?>
                                    <?php
                                        $numSkor = (int)$skor;
                                        $pct = $maxVal > 0 ? round(($numSkor / $maxVal) * 100) : 0;
                                        $borderClass = 'border-danger';
                                        $badgeClass = 'bg-danger';
                                        $statusText = 'Tidak Ada / Tidak Memenuhi';

                                        if ($numSkor == $maxVal || $pct >= 100) {
                                            $borderClass = 'border-success';
                                            $badgeClass = 'bg-success';
                                            $statusText = 'Pemenuhan 100% / Sesuai Standar';
                                        } elseif ($pct >= 75) {
                                            $borderClass = 'border-primary';
                                            $badgeClass = 'bg-primary';
                                            $statusText = 'Penerapan Baik / Hampir Lengkap';
                                        } elseif ($pct >= 50) {
                                            $borderClass = 'border-info';
                                            $badgeClass = 'bg-info text-dark';
                                            $statusText = 'Terdokumentasi / Pelaksanaan Terbatas';
                                        } elseif ($pct > 0) {
                                            $borderClass = 'border-warning';
                                            $badgeClass = 'bg-warning text-dark';
                                            $statusText = 'Pemenuhan Parsial / Draft';
                                        }
                                    ?>
                                    <div class="p-3 border-start border-4 <?php echo e($borderClass); ?> bg-light rounded-3 shadow-none">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge <?php echo e($badgeClass); ?> px-2 py-1">Nilai <?php echo e($skor); ?> (<?php echo e($pct); ?>% — <?php echo e($statusText); ?>)</span>
                                        </div>
                                        <div class="text-slate-800 small" style="white-space: pre-line; line-height: 1.6;"><?php echo e($deskripsiRubrik); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="modal-footer border-top">
                            <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
<?php endforeach; ?>

<script nonce="<?php echo e($cspNonce ?? ''); ?>">
    function cekKonsistensi() {
        const scoreInputs = document.querySelectorAll('.input-score');
        scoreInputs.forEach(function(input) {
            const row = input.closest('tr');
            if (!row) return;
            
            const maxScore = parseFloat(input.getAttribute('max') || '4') || 4;
            const currentScore = parseFloat(input.value) || 0;
            const isNa = input.disabled && row.querySelector('.na-checkbox')?.checked;
            const kriteriaId = row.dataset.kriteriaId;
            const catatanRow = kriteriaId
                ? document.querySelector('.kriteria-catatan-row[data-for-kriteria="' + kriteriaId + '"]')
                : null;
            const catatanWrapper = (catatanRow || row).querySelector('.catatan-wrapper');
            const isFullScore = !isNa && currentScore >= maxScore;

            if (catatanRow) {
                catatanRow.querySelectorAll('.plor-template-box, .plor-preview-label').forEach(function (el) {
                    el.classList.toggle('d-none', isFullScore);
                });
                catatanRow.querySelectorAll('.catatan-textarea').forEach(function (ta) {
                    ta.rows = isFullScore ? 4 : 3;
                    ta.style.minHeight = isFullScore ? '110px' : '96px';
                    ta.placeholder = isFullScore
                        ? 'Tulis uraian bukti pemenuhan kriteria / praktik terbaik secara lengkap...'
                        : 'Ditemukan [Problem] di [Location] berdasarkan [Objective Evidence]. Hal ini tidak sesuai dengan [Reference].';
                });
            }
            
            if (!isNa && currentScore < maxScore && catatanWrapper) {
                const textareas = catatanWrapper.querySelectorAll('textarea');
                let hasText = false;
                textareas.forEach(function(t) { if (t.value.trim() !== '') hasText = true; });
                
                if (!hasText) {
                    catatanWrapper.classList.add('border', 'border-warning', 'p-1', 'rounded-2');
                } else {
                    catatanWrapper.classList.remove('border', 'border-warning', 'p-1', 'rounded-2');
                }
            } else if (catatanWrapper) {
                catatanWrapper.classList.remove('border', 'border-warning', 'p-1', 'rounded-2');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const checkNas = document.querySelectorAll('.check-na');

        checkNas.forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                const row = this.closest('tr');
                const scoreInput = row.querySelector('.input-score');
                const kriteriaId = this.dataset.kriteriaId || row.dataset.kriteriaId;
                const catatanRow = kriteriaId
                    ? document.querySelector('.kriteria-catatan-row[data-for-kriteria="' + kriteriaId + '"]')
                    : null;

                const naLabel = row.querySelector('.na-code-label');
                const kodeKri = this.dataset.kodeKriteria || row.dataset.kodeKriteria || '';

                if (this.checked) {
                    scoreInput.value = 0;
                    scoreInput.disabled = true;
                    if (catatanRow) catatanRow.classList.add('d-none');
                    row.classList.add('border-bottom');
                    if (naLabel) {
                        naLabel.className = 'na-code-label mb-0 fw-semibold badge bg-secondary text-white';
                        naLabel.textContent = kodeKri ? `${kodeKri} = N/A` : 'N/A';
                    }
                } else {
                    scoreInput.disabled = false;
                    if (catatanRow) catatanRow.classList.remove('d-none');
                    row.classList.remove('border-bottom');
                    if (naLabel) {
                        naLabel.className = 'na-code-label mb-0 fw-semibold text-muted';
                        naLabel.textContent = kodeKri ? `Set ${kodeKri} N/A` : 'Set N/A';
                    }
                }

                scoreInput.dispatchEvent(new Event('input'));
                cekKonsistensi();
            });
        });

        const scoreInputs = document.querySelectorAll('.input-score');
        scoreInputs.forEach(function(input) {
            const row = input.closest('tr');
            const btnGroup = row.querySelector('.score-btn-group');

            function updateHint() {
                const hintDiv = input.parentElement.querySelector('.pedoman-hint');
                if (!hintDiv) return;

                const isNa = input.disabled && row.querySelector('.na-checkbox')?.checked;

                if (isNa) {
                    hintDiv.innerHTML = `<span class="badge bg-secondary mb-1">N/A (Tidak Berlaku)</span><div class="small text-muted">Kriteria ini tidak dinilai pada sesi ini.</div>`;
                    hintDiv.className = 'pedoman-hint mt-2 p-2 rounded-3 border bg-light text-start shadow-sm';
                    hintDiv.classList.remove('d-none');

                    if (btnGroup) {
                        btnGroup.querySelectorAll('.btn-score-quick').forEach(b => {
                            b.classList.remove('active', 'btn-primary', 'text-white');
                            b.classList.add('btn-outline-secondary');
                        });
                    }
                    return;
                }

                const rawVal = input.value !== '' ? String(Math.floor(Number(input.value))) : '';

                if (rawVal === '') {
                    hintDiv.classList.add('d-none');
                    if (btnGroup) {
                        btnGroup.querySelectorAll('.btn-score-quick').forEach(b => {
                            b.classList.remove('active', 'btn-primary', 'text-white');
                            b.classList.add('btn-outline-secondary');
                        });
                    }
                    return;
                }

                if (btnGroup) {
                    btnGroup.querySelectorAll('.btn-score-quick').forEach(b => {
                        if (b.dataset.score === rawVal) {
                            b.classList.add('active', 'btn-primary', 'text-white', 'fw-bold');
                            b.classList.remove('btn-outline-secondary');
                        } else {
                            b.classList.remove('active', 'btn-primary', 'text-white', 'fw-bold');
                            b.classList.add('btn-outline-secondary');
                        }
                    });
                }

                let pedoman = {};
                try {
                    const rawPedoman = input.getAttribute('data-pedoman') || '{}';
                    if (rawPedoman.startsWith('{') || rawPedoman.startsWith('[')) {
                        pedoman = JSON.parse(rawPedoman);
                    } else {
                        const tempEl = document.createElement('textarea');
                        tempEl.innerHTML = rawPedoman;
                        pedoman = JSON.parse(tempEl.value);
                    }
                } catch(e) {
                    console.error('Pedoman parse error:', e);
                }

                const dokumen = input.getAttribute('data-dokumen') || '';
                const maxScore = parseFloat(input.getAttribute('max') || '4') || 4;
                const numScore = parseFloat(rawVal) || 0;
                const pct = maxScore > 0 ? Math.round((numScore / maxScore) * 100) : 0;

                let badgeClass = 'bg-danger text-white';
                let statusLabel = 'Tidak Ada / Tidak Memenuhi';

                if (numScore >= maxScore || pct >= 100) {
                    badgeClass = 'bg-success text-white';
                    statusLabel = 'Pemenuhan 100% / Sesuai Standar';
                } else if (pct >= 75) {
                    badgeClass = 'bg-primary text-white';
                    statusLabel = 'Penerapan Baik / Hampir Lengkap';
                } else if (pct >= 50) {
                    badgeClass = 'bg-info text-dark';
                    statusLabel = 'Terdokumentasi / Pelaksanaan Terbatas';
                } else if (pct > 0) {
                    badgeClass = 'bg-warning text-dark';
                    statusLabel = 'Pemenuhan Parsial / Draft';
                }

                const textDesc = pedoman[rawVal] 
                    ?? (Array.isArray(pedoman) ? pedoman[parseInt(rawVal, 10)] : null) 
                    ?? (pedoman[String(rawVal)] ?? ('Acuan Nilai ' + rawVal));

                let html = `<div class="d-flex align-items-center justify-content-between mb-1">`;
                html += `<span class="badge ${badgeClass} px-2 py-1">Nilai ${rawVal} (${pct}% — ${statusLabel})</span>`;
                html += `</div>`;
                html += `<div class="text-slate-800" style="line-height: 1.45; font-size: 0.78rem; white-space: pre-line;">${textDesc}</div>`;

                if (dokumen.trim() !== '') {
                    html += `<div class="border-top pt-1 mt-1 text-slate-600" style="font-size: 0.72rem;">`;
                    html += `<i class="bi bi-file-earmark-check-fill text-primary me-1"></i><strong>Bukti Dokumen Wajib:</strong> ${dokumen}`;
                    html += `</div>`;
                }

                hintDiv.innerHTML = html;
                hintDiv.className = 'pedoman-hint mt-2 p-2 rounded-3 border bg-white text-start shadow-sm border-primary border-opacity-25';
                hintDiv.classList.remove('d-none');
            }

            if (btnGroup) {
                btnGroup.querySelectorAll('.btn-score-quick').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        if (input.disabled) return;
                        input.value = this.dataset.score;
                        updateHint();
                        cekKonsistensi();
                    });
                });
            }

            input.addEventListener('focus', function() { updateHint(); });
            input.addEventListener('input', function() { updateHint(); cekKonsistensi(); });
            input.addEventListener('change', function() { updateHint(); cekKonsistensi(); });

            updateHint();
        });

        function buildCatatanItemHtml(detailId, idxNum, defaultRef, defaultLoc, isFullScore, showRemove, valueText) {
            const pMatch = typeof valueText === 'string'
                ? valueText.trim().match(/^Ditemukan\s+(.+?)\s+di\s+(.+?)\s+berdasarkan\s+(.+?)(?:\.\s*Hal ini|,\s*sehingga)\s+tidak sesuai dengan\s+(.+?)\.?$/is)
                : null;
            const pVal = pMatch && pMatch[1].trim() !== '[Problem]' ? pMatch[1].trim() : '';
            const lVal = pMatch && pMatch[2].trim() !== '[Location]' ? pMatch[2].trim() : (defaultLoc || '');
            const oRaw = pMatch
                ? pMatch[3].trim().replace(/\s*\(Dokumen(?:\s+Pendukung)?:\s*[^)]+\)\s*$/i, '').replace(/^Dokumen(?:\s+Pendukung)?:\s*.+$/i, '').trim()
                : '';
            const oVal = oRaw !== '[Objective Evidence]' ? oRaw : '';
            const rVal = pMatch && pMatch[4].trim() !== '[Reference]' ? pMatch[4].trim() : (defaultRef || '');
            const esc = (s) => String(s || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const hiddenCls = isFullScore ? ' d-none' : '';
            const taRows = isFullScore ? 4 : 3;
            const taMinH = isFullScore ? '110px' : '96px';
            const taPh = isFullScore
                ? 'Tulis uraian bukti pemenuhan kriteria / praktik terbaik secara lengkap...'
                : 'Ditemukan [Problem] di [Location] berdasarkan [Objective Evidence]. Hal ini tidak sesuai dengan [Reference].';

            return `
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small fw-bold text-slate-700 font-monospace catatan-label">
                        <i class="bi bi-journal-text me-1 text-primary"></i>Temuan #${idxNum}
                    </span>
                    <button type="button" class="btn btn-xs text-danger p-0 border-0 btn-remove-catatan" title="Hapus catatan ini" style="${showRemove ? '' : 'display: none;'}">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <div class="plor-template-box mb-2 p-3 bg-white rounded-3 border border-warning border-opacity-50${hiddenCls}">
                    <div class="small text-warning-emphasis fw-semibold mb-3" style="font-size: 0.78rem;">
                        <i class="bi bi-magic me-1"></i>Template Ketidaksesuaian: <em>Ditemukan <strong>[Problem]</strong> di <strong>[Location]</strong> berdasarkan <strong>[Objective Evidence]</strong>. Hal ini tidak sesuai dengan <strong>[Reference]</strong>.</em>
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Problem</label>
                            <textarea class="form-control plor-input plor-problem" rows="3" style="min-height: 82px; resize: vertical; line-height: 1.55;" placeholder="Masalah ketidaksesuaian yang ditemukan...">${esc(pVal)}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Objective Evidence</label>
                            <textarea class="form-control plor-input plor-evidence" rows="3" style="min-height: 82px; resize: vertical; line-height: 1.55;" placeholder="Bukti objektif (dokumen, observasi, wawancara...)">${esc(oVal)}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Location</label>
                            <input type="text" class="form-control plor-input plor-location" placeholder="Lokasi temuan (Pit, Workshop, Kantor...)" value="${esc(lVal)}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1 text-slate-700 fw-semibold" style="font-size: 0.78rem;">Reference</label>
                            <input type="text" class="form-control plor-input plor-reference" placeholder="Kriteria / regulasi acuan..." value="${esc(rVal)}">
                        </div>
                    </div>
                </div>
                <div class="plor-preview-label small text-muted mb-1${hiddenCls}" style="font-size: 0.76rem;">
                    <i class="bi bi-text-paragraph me-1"></i>Hasil Kalimat Temuan (terisi otomatis dari template di atas, tetap dapat diedit):
                </div>
                <textarea name="details[${detailId}][catatans][]" 
                    class="form-control bg-white catatan-textarea" 
                    rows="${taRows}" 
                    style="min-height: ${taMinH}; resize: vertical; line-height: 1.55;"
                    placeholder="${esc(taPh)}">${esc(valueText || '')}</textarea>
            `;
        }

        document.addEventListener('click', function(e) {
            const addBtn = e.target.closest('.btn-add-catatan');
            if (addBtn) {
                const detailId = addBtn.dataset.detailId;
                const wrapper = document.getElementById('catatanWrapper' + detailId);
                if (wrapper) {
                    const currentItems = wrapper.querySelectorAll('.catatan-item');
                    const nextNum = currentItems.length + 1;
                    const catatanRow = wrapper.closest('tr.kriteria-catatan-row');
                    const kriteriaId = catatanRow ? catatanRow.dataset.forKriteria : null;
                    const kRow = kriteriaId ? document.querySelector(`tr.kriteria-row[data-kriteria-id="${kriteriaId}"]`) : null;
                    const kInput = kRow ? kRow.querySelector('.input-score') : null;
                    const kNa = kRow ? kRow.querySelector('.na-checkbox')?.checked : false;
                    const kMax = parseFloat(kInput?.getAttribute('max') || '4') || 4;
                    const kScore = parseFloat(kInput?.value || '0') || 0;
                    const isFull = !kNa && kScore >= kMax;
                    const defaultRef = wrapper.dataset.defaultRef || '';
                    const defaultLoc = wrapper.dataset.defaultLoc || '';

                    const newItem = document.createElement('div');
                    newItem.className = 'catatan-item mb-2 p-2.5 bg-light rounded-3 border position-relative';
                    newItem.innerHTML = buildCatatanItemHtml(detailId, nextNum, defaultRef, defaultLoc, isFull, true, '');
                    wrapper.appendChild(newItem);

                    wrapper.querySelectorAll('.btn-remove-catatan').forEach(btn => btn.style.display = 'inline-block');
                    
                    const focusEl = isFull ? newItem.querySelector('.catatan-textarea') : newItem.querySelector('.plor-problem');
                    if (focusEl) focusEl.focus();
                }
            }

            const removeBtn = e.target.closest('.btn-remove-catatan');
            if (removeBtn) {
                const item = removeBtn.closest('.catatan-item');
                const wrapper = item.closest('.catatan-wrapper');
                if (item && wrapper) {
                    item.remove();
                    const remainingItems = wrapper.querySelectorAll('.catatan-item');
                    remainingItems.forEach((it, idx) => {
                        const label = it.querySelector('.catatan-label');
                        if (label) {
                            label.innerHTML = `<i class="bi bi-journal-text me-1 text-primary"></i>Temuan #${idx + 1}`;
                        }
                    });
                    if (remainingItems.length <= 1) {
                        remainingItems.forEach(it => {
                            const btn = it.querySelector('.btn-remove-catatan');
                            if (btn) btn.style.display = 'none';
                        });
                    }
                }
            }

            const addDokBtn = e.target.closest('.btn-add-dokumen');
            if (addDokBtn) {
                const detailId = addDokBtn.dataset.detailId;
                const dokWrapper = document.getElementById('dokumenWrapper' + detailId);
                if (dokWrapper) {
                    const newRow = document.createElement('div');
                    newRow.className = 'dokumen-pendukung-item input-group input-group-sm';
                    newRow.innerHTML = `
                        <input type="text"
                            name="details[${detailId}][dokumen_pendukungs][]"
                            class="form-control bg-white dokumen-pendukung-input"
                            maxlength="500"
                            placeholder="Contoh: SOP-K3-001 / Manual SMKP Rev.02...">
                        <button type="button" class="btn btn-outline-danger btn-remove-dokumen" title="Hapus dokumen pendukung ini">
                            <i class="bi bi-trash"></i>
                        </button>
                    `;
                    dokWrapper.appendChild(newRow);
                    dokWrapper.querySelectorAll('.btn-remove-dokumen').forEach(btn => btn.style.display = 'inline-block');
                    const inp = newRow.querySelector('input');
                    if (inp) inp.focus();
                }
            }

            const removeDokBtn = e.target.closest('.btn-remove-dokumen');
            if (removeDokBtn) {
                const item = removeDokBtn.closest('.dokumen-pendukung-item');
                const dokWrapper = item ? item.closest('.dokumen-pendukung-wrapper') : null;
                const catatanRow = item ? item.closest('tr.kriteria-catatan-row') : null;
                if (item && dokWrapper) {
                    item.remove();
                    const remaining = dokWrapper.querySelectorAll('.dokumen-pendukung-item');
                    if (remaining.length <= 1) {
                        remaining.forEach(it => {
                            const btn = it.querySelector('.btn-remove-dokumen');
                            if (btn) btn.style.display = 'none';
                        });
                    }
                    if (catatanRow) {
                        syncAllPlorInRow(catatanRow);
                    }
                }
            }

            const addNaraBtn = e.target.closest('.btn-add-narasumber');
            if (addNaraBtn) {
                const detailId = addNaraBtn.dataset.detailId;
                const naraWrapper = document.getElementById('narasumberWrapper' + detailId);
                if (naraWrapper) {
                    const newRow = document.createElement('div');
                    newRow.className = 'narasumber-item input-group input-group-sm';
                    newRow.innerHTML = `
                        <input type="text"
                            name="details[${detailId}][narasumber_wawancaras][]"
                            class="form-control bg-white narasumber-input"
                            maxlength="500"
                            placeholder="Contoh: Budi Santoso (HSE Supervisor)...">
                        <button type="button" class="btn btn-outline-danger btn-remove-narasumber" title="Hapus nama ini">
                            <i class="bi bi-trash"></i>
                        </button>
                    `;
                    naraWrapper.appendChild(newRow);
                    naraWrapper.querySelectorAll('.btn-remove-narasumber').forEach(btn => btn.style.display = 'inline-block');
                    const inp = newRow.querySelector('input');
                    if (inp) inp.focus();
                }
            }

            const removeNaraBtn = e.target.closest('.btn-remove-narasumber');
            if (removeNaraBtn) {
                const item = removeNaraBtn.closest('.narasumber-item');
                const naraWrapper = item ? item.closest('.narasumber-wrapper') : null;
                if (item && naraWrapper) {
                    item.remove();
                    const remaining = naraWrapper.querySelectorAll('.narasumber-item');
                    if (remaining.length <= 1) {
                        remaining.forEach(it => {
                            const btn = it.querySelector('.btn-remove-narasumber');
                            if (btn) btn.style.display = 'none';
                        });
                    }
                }
            }
        });

        function getDokumenPendukungList(catatanRow) {
            if (!catatanRow) return [];
            const vals = [];
            catatanRow.querySelectorAll('.dokumen-pendukung-input').forEach(function (inp) {
                const v = (inp.value || '').trim();
                if (v !== '') vals.push(v);
            });
            return vals;
        }

        function composePlorSentence(item) {
            if (!item) return;
            const ta = item.querySelector('.catatan-textarea');
            if (!ta) return;

            const catatanRow = item.closest('tr.kriteria-catatan-row');
            const dokList = getDokumenPendukungList(catatanRow);
            const dokStr = dokList.join(', ');

            const wrapper = item.closest('.catatan-wrapper');
            const defaultLoc = (wrapper?.dataset.defaultLoc || '').trim();
            const p = (item.querySelector('.plor-problem')?.value || '').trim();
            const l = (item.querySelector('.plor-location')?.value || '').trim();
            const o = (item.querySelector('.plor-evidence')?.value || '').trim();
            const r = (item.querySelector('.plor-reference')?.value || '').trim();

            if (p !== '' || o !== '' || (l !== '' && l !== defaultLoc)) {
                const rClean = r.replace(/\.+$/, '');
                let evidencePart = o || '[Objective Evidence]';
                if (dokStr !== '') {
                    evidencePart = o !== ''
                        ? `${o} (Dokumen: ${dokStr})`
                        : `Dokumen: ${dokStr}`;
                }
                ta.value = `Ditemukan ${p || '[Problem]'} di ${l || '[Location]'} berdasarkan ${evidencePart}. Hal ini tidak sesuai dengan ${rClean || '[Reference]'}.`;
            } else {
                ta.value = '';
            }
        }

        function syncAllPlorInRow(catatanRow) {
            if (!catatanRow) return;
            const plorVisible = catatanRow.querySelector('.plor-template-box:not(.d-none)');
            if (!plorVisible) return;
            const wrapper = catatanRow.querySelector('.catatan-wrapper');
            const defaultLoc = (wrapper?.dataset.defaultLoc || '').trim();
            catatanRow.querySelectorAll('.catatan-item').forEach(function (item) {
                const p = (item.querySelector('.plor-problem')?.value || '').trim();
                const l = (item.querySelector('.plor-location')?.value || '').trim();
                const o = (item.querySelector('.plor-evidence')?.value || '').trim();
                if (p !== '' || o !== '' || (l !== '' && l !== defaultLoc)) {
                    composePlorSentence(item);
                }
            });
            cekKonsistensi();
        }

        document.addEventListener('input', function(e) {
            if (e.target && e.target.classList.contains('plor-input')) {
                const item = e.target.closest('.catatan-item');
                if (item) {
                    composePlorSentence(item);
                    cekKonsistensi();
                }
                return;
            }
            if (e.target && e.target.classList.contains('dokumen-pendukung-input')) {
                const catatanRow = e.target.closest('tr.kriteria-catatan-row');
                syncAllPlorInRow(catatanRow);
                return;
            }
            if (e.target && e.target.tagName === 'TEXTAREA' && e.target.closest('.catatan-wrapper')) {
                cekKonsistensi();
            }
        });

        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(el) { return new bootstrap.Tooltip(el); });

        const matrixAccordion = document.getElementById('matrixAccordion');
        if (matrixAccordion) {
            matrixAccordion.addEventListener('shown.bs.collapse', function (e) {
                const accordionItem = e.target.closest('.accordion-item');
                if (accordionItem) {
                    const headerOffset = 70;
                    const elementPosition = accordionItem.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
                    
                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });
                }
            });
        }

        // Tarik data penilaian dari audit tahun sebelumnya (semua, per elemen, atau per kriteria)
        const prevDataEl = document.getElementById('prevMatrixDataJson');
        let prevMatrixMap = {};
        if (prevDataEl) {
            try {
                prevMatrixMap = JSON.parse(prevDataEl.textContent || '{}') || {};
            } catch (e) {
                prevMatrixMap = {};
            }
        }

        function showPrevMatrixNotice(msg) {
            const alertEl = document.getElementById('prevMatrixAlert');
            if (!alertEl) return;
            alertEl.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i>${msg} <strong>Klik "Simpan Matriks" untuk menyimpan perubahan ke sesi ini.</strong>`;
            alertEl.classList.remove('d-none');
        }

        function applyPrevDataToKriteria(kriteriaId) {
            const prev = prevMatrixMap[String(kriteriaId)];
            if (!prev) return false;

            const row = document.querySelector(`tr.kriteria-row[data-kriteria-id="${kriteriaId}"]`);
            if (!row) return false;

            const scoreInput = row.querySelector('.nilai-input');
            const naCheckbox = row.querySelector('.na-checkbox');
            const maxScore = parseInt(row.dataset.nilaiMaksimal || scoreInput?.getAttribute('max') || '4', 10) || 4;

            if (naCheckbox) {
                naCheckbox.checked = Boolean(prev.is_na);
            }

            if (scoreInput) {
                const clampedVal = prev.is_na ? 0 : Math.min(maxScore, Math.max(0, parseInt(prev.nilai || 0, 10)));
                scoreInput.disabled = Boolean(prev.is_na);
                scoreInput.value = clampedVal;
                scoreInput.dispatchEvent(new Event('input', { bubbles: true }));
                scoreInput.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (naCheckbox) {
                naCheckbox.dispatchEvent(new Event('change', { bubbles: true }));
            }

            // Re-populate Catatan Temuan & Dokumen Pendukung
            const catatanRow = document.querySelector(`tr.kriteria-catatan-row[data-for-kriteria="${kriteriaId}"]`);
            const dokWrapper = catatanRow ? catatanRow.querySelector('.dokumen-pendukung-wrapper') : null;
            if (dokWrapper) {
                const addDokBtn = catatanRow.querySelector('.btn-add-dokumen');
                const dokDetailId = addDokBtn ? addDokBtn.dataset.detailId : (dokWrapper.id || '').replace('dokumenWrapper', '');
                const dokList = Array.isArray(prev.dokumen_pendukungs) && prev.dokumen_pendukungs.length > 0
                    ? prev.dokumen_pendukungs
                    : (typeof prev.dokumen_pendukung === 'string' && prev.dokumen_pendukung.trim() !== '' ? [prev.dokumen_pendukung] : ['']);
                dokWrapper.innerHTML = '';
                dokList.forEach(function (txt) {
                    const item = document.createElement('div');
                    item.className = 'dokumen-pendukung-item input-group input-group-sm';
                    const inp = document.createElement('input');
                    inp.type = 'text';
                    inp.name = `details[${dokDetailId}][dokumen_pendukungs][]`;
                    inp.className = 'form-control bg-white dokumen-pendukung-input';
                    inp.maxLength = 500;
                    inp.placeholder = 'Contoh: SOP-K3-001 / Manual SMKP Rev.02...';
                    inp.value = txt || '';
                    item.appendChild(inp);
                    if (addDokBtn) {
                        const rmBtn = document.createElement('button');
                        rmBtn.type = 'button';
                        rmBtn.className = 'btn btn-outline-danger btn-remove-dokumen';
                        rmBtn.title = 'Hapus dokumen pendukung ini';
                        rmBtn.style.display = dokList.length <= 1 ? 'none' : 'inline-block';
                        rmBtn.innerHTML = '<i class="bi bi-trash"></i>';
                        item.appendChild(rmBtn);
                    }
                    dokWrapper.appendChild(item);
                });
            }
            const naraWrapper = catatanRow ? catatanRow.querySelector('.narasumber-wrapper') : null;
            if (naraWrapper) {
                const addNaraBtn = catatanRow.querySelector('.btn-add-narasumber');
                const naraDetailId = addNaraBtn ? addNaraBtn.dataset.detailId : (naraWrapper.id || '').replace('narasumberWrapper', '');
                const naraList = Array.isArray(prev.narasumber_wawancaras) && prev.narasumber_wawancaras.length > 0
                    ? prev.narasumber_wawancaras
                    : (typeof prev.narasumber_wawancara === 'string' && prev.narasumber_wawancara.trim() !== '' ? [prev.narasumber_wawancara] : ['']);
                naraWrapper.innerHTML = '';
                naraList.forEach(function (txt) {
                    const item = document.createElement('div');
                    item.className = 'narasumber-item input-group input-group-sm';
                    const inp = document.createElement('input');
                    inp.type = 'text';
                    inp.name = `details[${naraDetailId}][narasumber_wawancaras][]`;
                    inp.className = 'form-control bg-white narasumber-input';
                    inp.maxLength = 500;
                    inp.placeholder = 'Contoh: Budi Santoso (HSE Supervisor)...';
                    inp.value = txt || '';
                    item.appendChild(inp);
                    if (addNaraBtn) {
                        const rmBtn = document.createElement('button');
                        rmBtn.type = 'button';
                        rmBtn.className = 'btn btn-outline-danger btn-remove-narasumber';
                        rmBtn.title = 'Hapus nama ini';
                        rmBtn.style.display = naraList.length <= 1 ? 'none' : 'inline-block';
                        rmBtn.innerHTML = '<i class="bi bi-trash"></i>';
                        item.appendChild(rmBtn);
                    }
                    naraWrapper.appendChild(item);
                });
            }
            const wrapper = catatanRow ? catatanRow.querySelector('.catatan-wrapper') : null;
            if (wrapper) {
                const addBtn = catatanRow.querySelector('.btn-add-catatan');
                const detailId = addBtn ? addBtn.dataset.detailId : (wrapper.id || '').replace('catatanWrapper', '');
                const list = Array.isArray(prev.catatans) && prev.catatans.length > 0 ? prev.catatans : [''];

                wrapper.innerHTML = '';
                const isFullPrev = !Boolean(prev.is_na) && ((parseInt(prev.nilai || 0, 10) || 0) >= maxScore);
                const defaultRef = wrapper.dataset.defaultRef || '';
                const defaultLoc = wrapper.dataset.defaultLoc || '';
                list.forEach(function (txt, idx) {
                    const item = document.createElement('div');
                    item.className = 'catatan-item mb-2 p-2.5 bg-light rounded-3 border position-relative';
                    item.innerHTML = buildCatatanItemHtml(detailId, idx + 1, defaultRef, defaultLoc, isFullPrev, list.length > 1, String(txt ?? ''));
                    wrapper.appendChild(item);
                });
            }

            return true;
        }

        const btnCopyAllPrev = document.getElementById('btnCopyAllPrevMatrix');
        if (btnCopyAllPrev) {
            btnCopyAllPrev.addEventListener('click', function () {
                const tahun = this.dataset.prevTahun || 'sebelumnya';
                if (!window.confirm(`Tarik seluruh nilai, status N/A, dan catatan temuan dari audit tahun ${tahun} ke formulir saat ini?`)) {
                    return;
                }
                let copied = 0;
                document.querySelectorAll('tr.kriteria-row[data-kriteria-id]').forEach(function (r) {
                    if (applyPrevDataToKriteria(r.dataset.kriteriaId)) copied++;
                });
                cekKonsistensi();
                showPrevMatrixNotice(`Berhasil menarik ${copied} kriteria dari audit tahun ${tahun}.`);
            });
        }

        document.querySelectorAll('.btn-copy-prev-elemen').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const elemenId = this.dataset.elemenId;
                const elemenKode = this.dataset.elemenKode || '';
                const collapseEl = document.getElementById('collapseElemen' + elemenId);
                if (!collapseEl) return;

                let copied = 0;
                collapseEl.querySelectorAll('tr.kriteria-row[data-kriteria-id]').forEach(function (r) {
                    if (applyPrevDataToKriteria(r.dataset.kriteriaId)) copied++;
                });
                cekKonsistensi();
                showPrevMatrixNotice(`Berhasil menarik ${copied} kriteria pada Elemen ${elemenKode} dari audit tahun sebelumnya.`);
            });
        });

        document.addEventListener('click', function (e) {
            const btnKri = e.target.closest('.btn-copy-prev-kriteria');
            if (!btnKri) return;
            const kId = btnKri.dataset.kriteriaId;
            const kKode = btnKri.dataset.kodeKriteria || '';
            if (applyPrevDataToKriteria(kId)) {
                cekKonsistensi();
                showPrevMatrixNotice(`Berhasil menyalin nilai & catatan kriteria ${kKode} dari audit tahun sebelumnya.`);
            }
        });

        // Anti-Bentrok Matriks: Dirty-Only Submit (hanya kirim kriteria yang benar-benar diubah user ini)
        const dirtyDetailIds = new Set();
        function markDetailDirtyByElement(el) {
            if (!el) return;
            const tr = el.closest('tr[data-detail-id]');
            const dId = tr ? tr.dataset.detailId : null;
            if (dId) dirtyDetailIds.add(String(dId));
        }

        const matrixForm = document.getElementById('formMatrixPenilaian');
        if (matrixForm) {
            matrixForm.addEventListener('input', function (e) {
                markDetailDirtyByElement(e.target);
            });
            matrixForm.addEventListener('change', function (e) {
                markDetailDirtyByElement(e.target);
            });
            matrixForm.addEventListener('click', function (e) {
                if (e.target.closest('.btn-score-quick, .btn-add-catatan, .btn-remove-catatan, .btn-add-dokumen, .btn-remove-dokumen, .btn-add-narasumber, .btn-remove-narasumber, .btn-copy-prev-kriteria')) {
                    markDetailDirtyByElement(e.target);
                } else if (e.target.closest('.btn-copy-prev-elemen')) {
                    const btn = e.target.closest('.btn-copy-prev-elemen');
                    const collapseEl = document.getElementById('collapseElemen' + btn.dataset.elemenId);
                    if (collapseEl) {
                        collapseEl.querySelectorAll('tr.kriteria-row[data-detail-id]').forEach(r => dirtyDetailIds.add(String(r.dataset.detailId)));
                    }
                } else if (e.target.closest('#btnCopyAllPrevMatrix')) {
                    matrixForm.querySelectorAll('tr.kriteria-row[data-detail-id]').forEach(r => dirtyDetailIds.add(String(r.dataset.detailId)));
                }
            });

            matrixForm.addEventListener('submit', function () {
                const detailInputs = matrixForm.querySelectorAll('[name^="details["]');
                detailInputs.forEach(function (field) {
                    const m = (field.name || '').match(/^details\[(\d+)\]/);
                    if (!m) return;
                    const dId = m[1];
                    if (!dirtyDetailIds.has(dId)) {
                        field.disabled = true;
                    }
                });
            });
        }

        // Live Penilaian Aktual (real-time sesuai rumus AuditSesi::getRekapPerElemen & hitungSkorAkhir)
        function updateLivePenilaianAktual() {
            const elemenBlocks = document.querySelectorAll('.live-elemen-block[data-elemen-id]');
            let totalSkorAkhir = 0;
            let grandAktual = 0;
            let grandMaks = 0;
            let totalAktif = 0;
            let totalNa = 0;

            elemenBlocks.forEach(function (block) {
                const elemenId = block.dataset.elemenId;
                const bobot = parseFloat(block.dataset.bobot || '0') || 0;
                let elAktual = 0;
                let elMaks = 0;

                block.querySelectorAll('tr.kriteria-row').forEach(function (row) {
                    const input = row.querySelector('.nilai-input');
                    const naCb = row.querySelector('.na-checkbox');
                    const isNa = Boolean(naCb && naCb.checked);
                    const maks = parseFloat(row.dataset.nilaiMaksimal || input?.getAttribute('max') || '0') || 0;

                    if (isNa) {
                        totalNa++;
                    } else {
                        totalAktif++;
                        const val = Math.min(maks, Math.max(0, parseFloat(input?.value || '0') || 0));
                        elAktual += val;
                        elMaks += maks;
                    }
                });

                const elPct = elMaks > 0 ? (elAktual / elMaks) * 100 : 0;
                const elSkor = elMaks > 0 ? Math.round(((elAktual / elMaks) * bobot) * 100) / 100 : 0;

                totalSkorAkhir += elSkor;
                grandAktual += Math.round(elAktual);
                grandMaks += Math.round(elMaks);

                const headerBadge = block.querySelector(`.live-elemen-aktual-badge[data-elemen-id="${elemenId}"]`);
                if (headerBadge) {
                    headerBadge.innerHTML = `Aktual: ${Math.round(elAktual)}/${Math.round(elMaks)} (${elPct.toFixed(2)}%) &bull; Skor: ${elSkor.toFixed(2)}%`;
                }

                const chip = document.querySelector(`.live-elemen-chip[data-elemen-id="${elemenId}"] .live-chip-skor`);
                if (chip) {
                    chip.textContent = `${elSkor.toFixed(2)}%`;
                }
            });

            const finalScore = Math.round(totalSkorAkhir * 100) / 100;
            const skorEl = document.getElementById('liveSkorAkhir');
            const statusEl = document.getElementById('liveSkorStatus');
            const progEl = document.getElementById('liveSkorProgress');
            const totalNilaiEl = document.getElementById('liveTotalNilai');
            const countEl = document.getElementById('liveKriteriaCount');
            const footerEl = document.getElementById('footerLiveSkor');

            if (skorEl) skorEl.textContent = `${finalScore.toFixed(2)}%`;
            if (footerEl) footerEl.textContent = `${finalScore.toFixed(2)}%`;
            if (totalNilaiEl) totalNilaiEl.textContent = `${grandAktual} / ${grandMaks}`;
            if (countEl) countEl.textContent = `${totalAktif} Aktif / ${totalNa} N/A`;

            const badgeCls = finalScore >= 85 ? 'bg-success' : (finalScore >= 70 ? 'bg-warning text-dark' : 'bg-danger');
            const statusTxt = finalScore >= 85 ? 'Pencapaian Baik' : (finalScore >= 70 ? 'Pencapaian Cukup' : 'Perlu Perbaikan');
            const progCls = finalScore >= 85 ? 'bg-success' : (finalScore >= 70 ? 'bg-warning' : 'bg-danger');

            if (statusEl) {
                statusEl.className = `badge rounded-pill px-3 py-1 ${badgeCls}`;
                statusEl.textContent = statusTxt;
            }
            if (progEl) {
                progEl.className = `progress-bar ${progCls}`;
                progEl.style.width = `${Math.min(100, Math.max(0, finalScore))}%`;
                progEl.setAttribute('aria-valuenow', String(finalScore));
            }
        }

        if (matrixForm) {
            matrixForm.addEventListener('input', function (e) {
                if (e.target && e.target.classList.contains('nilai-input')) {
                    updateLivePenilaianAktual();
                }
            });
            matrixForm.addEventListener('change', function (e) {
                if (e.target && (e.target.classList.contains('nilai-input') || e.target.classList.contains('na-checkbox'))) {
                    updateLivePenilaianAktual();
                }
            });
            matrixForm.addEventListener('click', function (e) {
                if (e.target.closest('.btn-score-quick, .btn-copy-prev-kriteria, .btn-copy-prev-elemen, #btnCopyAllPrevMatrix')) {
                    setTimeout(updateLivePenilaianAktual, 40);
                }
            });
        }
        updateLivePenilaianAktual();
    });
</script>

<script type="application/json" id="prevMatrixDataJson"><?php echo json_encode($prevMatrixData ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
<script type="application/json" id="relasiKonsistensiGraph"><?php echo json_encode($relasiGraphPayload ?? ['relations' => []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
<?php echo view('partials._relasi_js_engine')->render(); ?>
<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
