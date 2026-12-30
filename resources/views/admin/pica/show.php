<?php
$namaPerusahaan = $sesi->perusahaan?->nama_perusahaan ?? ($sesi->area_audit ?: '-');
$tahunPeriode = $sesi->tahun_periode ?? ($sesi->tanggal_mulai ? $sesi->tanggal_mulai->format('Y') : '-');
$title = 'Detail & Edit PICA — ' . $namaPerusahaan . ' (Tahun ' . $tahunPeriode . ')';
ob_start();
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?php echo e(route('admin.pica.index')); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Monitoring PICA
        </a>
        <a href="<?php echo e(route('admin.langkah.index', 'pica')); ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-list-ul me-1"></i> Daftar Sesi per Perusahaan
        </a>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?php echo e(route('admin.audit-sesi.cetak-pica-ringkas', $sesi->id)); ?>" target="_blank"
           class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" title="Cetak PICA Format Ringkas (No | Deskripsi | Kategori)">
            <i class="bi bi-table me-1"></i> Cetak PICA Ringkas
        </a>
        <a href="<?php echo e(route('admin.audit-sesi.cetak-ketidaksesuaian', $sesi->id)); ?>" target="_blank"
           class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold">
            <i class="bi bi-printer-fill me-1"></i> Cetak PICA
        </a>
        <?php if($sesiStats['total_pica'] > 0): ?>
            <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold btn-simpan-semua-pica shadow-sm"
                    data-sesi-id="<?php echo e($sesi->id); ?>" id="btnSimpanSemuaTop_<?php echo e($sesi->id); ?>">
                <i class="bi bi-save2-fill me-1"></i> Simpan Semua PICA
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Header Dark Slate Banner -->
<div class="card card-custom border-0 overflow-hidden mb-4">
    <div class="p-4 text-white" style="background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h4 class="fw-bold mb-1 d-flex align-items-center flex-wrap gap-2">
                    <span><i class="bi bi-tools text-danger me-2"></i>Pengawasan PICA — <?php echo e($namaPerusahaan); ?></span>
                    <span class="badge bg-danger border border-light border-opacity-50 fw-bold rounded-pill px-3 py-1" style="font-size: 0.78rem;">
                        <i class="bi bi-calendar-check me-1"></i>Periode Tahun <?php echo e($tahunPeriode); ?>
                    </span>
                </h4>
                <div class="small" style="color: #cbd5e1;">
                    <i class="bi bi-person me-1"></i> Ketua Auditor: <strong class="text-white"><?php echo e($ketuaAuditor); ?></strong>
                    <span class="mx-2 opacity-50">|</span>
                    <i class="bi bi-calendar-event me-1"></i> Pelaksanaan:
                    <?php echo e($sesi->tanggal_mulai ? $sesi->tanggal_mulai->format('d M Y') : '-'); ?> &ndash; <?php echo e($sesi->tanggal_selesai ? $sesi->tanggal_selesai->format('d M Y') : '-'); ?>
                    <span class="mx-2 opacity-50">|</span>
                    <strong class="text-white"><?php echo e($sesiStats['sub_total']); ?> Temuan Sub-Elemen</strong> &bull; <?php echo e($sesiStats['total_pica']); ?> Tindakan Kriteria
                </div>
            </div>
            <?php if($sesiStats['overdue'] > 0): ?>
                <span class="badge bg-danger rounded-pill px-3 py-2 fw-bold" id="headerOverdueBadge">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?php echo e($sesiStats['overdue']); ?> Overdue
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Live Summary Strip -->
    <div class="bg-white px-4 py-3 border-top">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-2">
                <span class="small text-muted d-block">Sub-Elemen Temuan</span>
                <strong class="fs-5 text-slate-800" id="statSubTotal"><?php echo e($sesiStats['sub_total']); ?></strong>
            </div>
            <div class="col-6 col-md-2">
                <span class="small text-muted d-block">Open</span>
                <strong class="fs-5 text-danger" id="statSubOpen"><?php echo e($sesiStats['open']); ?></strong>
            </div>
            <div class="col-6 col-md-2">
                <span class="small text-muted d-block">In Progress</span>
                <strong class="fs-5 text-warning" id="statSubProgress"><?php echo e($sesiStats['in_progress']); ?></strong>
            </div>
            <div class="col-6 col-md-2">
                <span class="small text-muted d-block">Closed</span>
                <strong class="fs-5 text-success" id="statSubClosed"><?php echo e($sesiStats['closed']); ?></strong>
            </div>
            <div class="col-12 col-md-4">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted fw-semibold">Progres Penyelesaian Sub-Elemen</span>
                    <strong class="text-slate-800" id="statPctLabel"><?php echo e($sesiStats['pct_closed']); ?>%</strong>
                </div>
                <div class="progress" style="height: 10px;">
                    <div class="progress-bar bg-success" id="statPctBar" role="progressbar" style="width: <?php echo e($sesiStats['pct_closed']); ?>%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php echo view('partials.perangkat_audit_nav', ['sesi' => $sesi, 'activeStep' => 'pica'])->render(); ?>

<div id="picaPageAlert_<?php echo e($sesi->id); ?>" style="display: none;"></div>

<?php if($groupedBySubElemen->isEmpty()): ?>
    <div class="card card-custom p-5 text-center text-muted">
        <i class="bi bi-check-circle fs-1 d-block mb-2 text-success opacity-75"></i>
        <h5 class="fw-bold text-slate-800 mb-1">Tidak Ada Temuan Ketidaksesuaian (PICA)</h5>
        <p class="small mb-3">Seluruh kriteria pada sesi audit ini belum memiliki temuan ketidaksesuaian atau telah memperoleh nilai penuh.</p>
        <div>
            <a href="<?php echo e(route('admin.audit-sesi.matrix', $sesi->id)); ?>" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                <i class="bi bi-grid-3x3-gap me-1"></i> Buka Matriks Penilaian
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="alert alert-primary bg-primary bg-opacity-10 border-0 rounded-3 py-2 px-3 mb-0 d-flex align-items-center gap-2 small flex-grow-1">
            <i class="bi bi-info-circle-fill text-primary fs-5"></i>
            <div>
                Daftar temuan ditampilkan per <strong>Sub-Elemen</strong>. Jika salah satu temuan sub-sub kriteria berstatus <em>In Progress</em>, maka sub-elemen tersebut tercatat <strong>In Progress</strong>. Status menjadi <strong>Closed</strong> hanya jika seluruh tindakannya telah diverifikasi selesai.
            </div>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="btnExpandAllPica">
                <i class="bi bi-arrows-expand me-1"></i> Buka Semua
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="btnCollapseAllPica">
                <i class="bi bi-arrows-collapse me-1"></i> Tutup Semua
            </button>
        </div>
    </div>

    <div id="picaSessionRoot_<?php echo e($sesi->id); ?>" class="pb-5 mb-4">
        <div class="accordion" id="adminAccordionSubSesi<?php echo e($sesi->id); ?>">
            <?php $subIndex = 0; ?>
            <?php foreach($groupedBySubElemen as $subElemenId => $subDetails): ?>
                <?php
                    $subIndex++;
                    $firstDetail = $subDetails->first();
                    $subElemen = $firstDetail->kriteria->subElemen ?? null;
                    $subKode = $subElemen->kode_sub ?? '-';
                    $subNama = $subElemen->nama_sub ?? '-';

                    $hasSubSub = $subDetails->count() > 1
                        || ($subElemen && ($subElemen->relationLoaded('kriterias') ? $subElemen->kriterias->count() : $subElemen->kriterias()->count()) > 1)
                        || ($firstDetail->kriteria && $firstDetail->kriteria->kode_kriteria !== $subKode);

                    $subRekap = ($rekapSubElemen ?? [])[$subElemenId] ?? null;
                    $subAktual = (int) ($subRekap['total_nilai_aktual'] ?? 0);
                    $subMaks = (int) ($subRekap['total_nilai_maks_efektif'] ?? 0);
                    $subPersen = (float) ($subRekap['persentase'] ?? 0);
                    $isSubBelow50 = $subMaks > 0 && ($subAktual / $subMaks) < 0.5;

                    $hasKritikal = $subDetails->contains(fn ($d) => $d->pica && $d->pica->kategori_temuan === 'kritikal');
                    $hasMayor = $subDetails->contains(fn ($d) => $d->pica && $d->pica->kategori_temuan === 'mayor') || $isSubBelow50;
                    $subKategori = $hasKritikal ? 'kritikal' : ($hasMayor ? 'mayor' : 'minor');
                    $subJustifikasi = $subDetails->first(fn ($d) => $d->pica && !empty($d->pica->justifikasi_kategori))?->pica?->justifikasi_kategori ?? '';
                    $hasManualSubKat = $subDetails->contains(fn ($d) => $d->pica && $d->pica->kategori_ditetapkan_manual);

                    $hasOpen = $subDetails->contains(fn ($d) => $d->pica && $d->pica->status === 'open');
                    $hasProgress = $subDetails->contains(fn ($d) => $d->pica && $d->pica->status === 'in_progress');
                    $subStatus = $hasProgress ? 'in_progress' : ($hasOpen ? 'open' : 'closed');

                    $kriClosedCount = $subDetails->filter(fn ($d) => $d->pica && $d->pica->status === 'closed')->count();
                    $kriTotalCount = $subDetails->count();

                    $isSubOverdue = $subDetails->contains(fn ($d) => $d->pica && $d->pica->status !== 'closed' && $d->pica->tenggat_waktu && $d->pica->tenggat_waktu->isPast());
                ?>

                <div class="accordion-item card card-custom border-0 mb-3 overflow-hidden sub-elemen-accordion-item"
                     data-sesi-id="<?php echo e($sesi->id); ?>"
                     data-sub-elemen-id="<?php echo e($subElemenId); ?>"
                     id="subElemenItem_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>">
                    <h2 class="accordion-header" id="adminHeadingSub<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>">
                        <button class="accordion-button <?php echo e($subIndex > 1 ? 'collapsed' : ''); ?> bg-white py-3" type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#adminCollapseSub<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>"
                                aria-expanded="<?php echo e($subIndex == 1 ? 'true' : 'false'); ?>">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100 me-3">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-secondary font-monospace fs-6 px-2.5 py-1"><?php echo e($subKode); ?></span>
                                    <strong class="text-slate-800"><?php echo e($subNama); ?></strong>
                                    <?php if($hasSubSub): ?>
                                        <span class="badge bg-light text-primary border rounded-pill px-2.5 py-1 small fw-bold sub-kriteria-counter"
                                              id="subCounter_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>" data-total="<?php echo e($kriTotalCount); ?>">
                                            <i class="bi bi-diagram-3 me-1"></i><?php echo e($kriTotalCount); ?> Sub-Sub Kriteria
                                            <span class="sub-counter-closed <?php echo e($kriClosedCount > 0 && $kriClosedCount < $kriTotalCount ? 'text-success ms-1' : 'd-none'); ?>">(<span class="closed-num"><?php echo e($kriClosedCount); ?></span>/<?php echo e($kriTotalCount); ?> Closed)</span>
                                        </span>
                                        <?php if($subMaks > 0): ?>
                                            <span class="badge bg-light text-slate-700 border rounded-pill px-2.5 py-1 small font-monospace">
                                                Total Sub-Elemen: <?php echo e($subAktual); ?>/<?php echo e($subMaks); ?> (<?php echo e(number_format($subPersen, 1)); ?>%)
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border rounded-pill px-2 py-1 small">Penilaian Langsung</span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if($subKategori === 'kritikal'): ?>
                                        <span class="badge bg-danger rounded-pill px-3 py-1 badge-sub-kat-<?php echo e($sesi->id); ?>-<?php echo e($subElemenId); ?> <?php echo e(!$hasSubSub && $firstDetail->pica ? 'badge-kategori-pica-'.$firstDetail->pica->id : ''); ?>" id="badgeSubKategori_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>"><i class="bi bi-shield-exclamation me-1"></i> Kritikal</span>
                                    <?php elseif($subKategori === 'mayor'): ?>
                                        <span class="badge bg-warning text-dark rounded-pill px-3 py-1 badge-sub-kat-<?php echo e($sesi->id); ?>-<?php echo e($subElemenId); ?> <?php echo e(!$hasSubSub && $firstDetail->pica ? 'badge-kategori-pica-'.$firstDetail->pica->id : ''); ?>" id="badgeSubKategori_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>"><i class="bi bi-exclamation-triangle-fill me-1"></i> Mayor</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-white rounded-pill px-3 py-1 badge-sub-kat-<?php echo e($sesi->id); ?>-<?php echo e($subElemenId); ?> <?php echo e(!$hasSubSub && $firstDetail->pica ? 'badge-kategori-pica-'.$firstDetail->pica->id : ''); ?>" id="badgeSubKategori_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>"><i class="bi bi-info-circle-fill me-1"></i> Minor</span>
                                    <?php endif; ?>

                                    <?php if($isSubOverdue): ?>
                                        <span class="badge bg-danger badge-sub-overdue-<?php echo e($sesi->id); ?>-<?php echo e($subElemenId); ?> <?php echo e(!$hasSubSub && $firstDetail->pica ? 'badge-overdue-pica-'.$firstDetail->pica->id : ''); ?>" id="badgeSubOverdue_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>">Overdue</span>
                                    <?php endif; ?>

                                    <?php if($subStatus === 'open'): ?>
                                        <span class="badge bg-danger rounded-pill px-3 py-1 badge-sub-status-<?php echo e($sesi->id); ?>-<?php echo e($subElemenId); ?> <?php echo e(!$hasSubSub && $firstDetail->pica ? 'badge-status-pica-'.$firstDetail->pica->id : ''); ?>" id="badgeSubStatus_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>">Open</span>
                                    <?php elseif($subStatus === 'in_progress'): ?>
                                        <span class="badge bg-warning text-dark rounded-pill px-3 py-1 badge-sub-status-<?php echo e($sesi->id); ?>-<?php echo e($subElemenId); ?> <?php echo e(!$hasSubSub && $firstDetail->pica ? 'badge-status-pica-'.$firstDetail->pica->id : ''); ?>" id="badgeSubStatus_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>">In Progress</span>
                                    <?php else: ?>
                                        <span class="badge bg-success rounded-pill px-3 py-1 badge-sub-status-<?php echo e($sesi->id); ?>-<?php echo e($subElemenId); ?> <?php echo e(!$hasSubSub && $firstDetail->pica ? 'badge-status-pica-'.$firstDetail->pica->id : ''); ?>" id="badgeSubStatus_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>">Closed</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </button>
                    </h2>

                    <div id="adminCollapseSub<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>"
                         class="accordion-collapse collapse <?php echo e($subIndex == 1 ? 'show' : ''); ?>">
                        <div class="accordion-body bg-light p-3 border-top">
                            <?php if($hasSubSub): ?>
                                <div class="card border shadow-none rounded-3 mb-3 bg-white">
                                    <div class="card-body p-3">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-5">
                                                <label class="form-label fw-bold small text-slate-800 mb-1">
                                                    <i class="bi bi-tag-fill text-primary me-1"></i>Kategori Sub-Elemen <?php echo e($subKode); ?> (Dihitung 1 dari Total Sub-Elemen)
                                                </label>
                                                <select class="form-select form-select-sm bg-light fw-bold sub-elemen-kategori-select"
                                                        data-sesi-id="<?php echo e($sesi->id); ?>"
                                                        data-sub-elemen-id="<?php echo e($subElemenId); ?>">
                                                    <option value="kritikal" <?php echo e($subKategori === 'kritikal' ? 'selected' : ''); ?>>🔴 Kritikal (Potensi Fatality)</option>
                                                    <option value="mayor" <?php echo e($subKategori === 'mayor' ? 'selected' : ''); ?>>🟠 Mayor (Total Sub-Elemen &lt; 50%)</option>
                                                    <option value="minor" <?php echo e($subKategori === 'minor' ? 'selected' : ''); ?>>🔵 Minor (Ketidaksesuaian Standar)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-7">
                                                <label class="form-label fw-semibold small text-secondary mb-1">
                                                    Justifikasi Penetapan Kategori Sub-Elemen <span class="text-muted fw-normal">(Wajib jika Kritikal)</span>
                                                </label>
                                                <input type="text" class="form-control form-control-sm bg-light sub-elemen-justifikasi-input"
                                                       data-sesi-id="<?php echo e($sesi->id); ?>"
                                                       data-sub-elemen-id="<?php echo e($subElemenId); ?>"
                                                       placeholder="Alasan penetapan kategori untuk seluruh sub-sub elemen <?php echo e($subKode); ?>..."
                                                       value="<?php echo e($subJustifikasi); ?>">
                                            </div>
                                        </div>
                                        <?php if($subMaks > 0): ?>
                                            <div class="small text-muted mt-2">
                                                <i class="bi bi-calculator me-1"></i>Nilai total sub-elemen <strong><?php echo e($subKode); ?></strong>:
                                                <strong class="font-monospace"><?php echo e($subAktual); ?> / <?php echo e($subMaks); ?> (<?php echo e(number_format($subPersen, 2)); ?>%)</strong>
                                                &mdash; <?php echo $isSubBelow50 ? '<span class="text-warning-emphasis fw-semibold">&lt; 50% (Otomatis Mayor)</span>' : '<span class="text-primary fw-semibold">&ge; 50% (Otomatis Minor)</span>'; ?>.
                                                Perubahan kategori berlaku seragam untuk seluruh sub-sub kriteria di bawahnya.
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="mb-2 px-1 text-muted small fw-semibold d-flex align-items-center gap-1">
                                    <i class="bi bi-chevron-down text-primary"></i> Rincian Sub-Sub Elemen / Kriteria Temuan:
                                </div>
                                <div class="accordion" id="adminNestedAccordion_<?php echo e($sesi->id); ?>_<?php echo e($subElemenId); ?>">
                                    <?php foreach($subDetails as $kriIndex => $detail): ?>
                                        <?php
                                            $pica = $detail->pica;
                                            $kriteria = $detail->kriteria;
                                            $isOverdue = $pica->status !== 'closed' && $pica->tenggat_waktu && $pica->tenggat_waktu->isPast();
                                        ?>
                                        <div class="accordion-item border rounded-3 mb-2 bg-white shadow-xs overflow-hidden">
                                            <h3 class="accordion-header" id="adminNestedHeading<?php echo e($pica->id); ?>">
                                                <button class="accordion-button <?php echo e($kriIndex > 0 ? 'collapsed' : ''); ?> bg-white py-2.5 px-3" type="button"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#adminNestedCollapse<?php echo e($pica->id); ?>"
                                                        aria-expanded="<?php echo e($kriIndex == 0 ? 'true' : 'false'); ?>">
                                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100 me-3">
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <span class="badge bg-dark font-monospace"><?php echo e($kriteria ? $kriteria->kode_kriteria : '-'); ?></span>
                                                            <span class="text-slate-800 fw-semibold small">
                                                                Ketidaksesuaian <?php echo e($kriteria ? $kriteria->kode_kriteria : '-'); ?> (Skor <?php echo e($detail->nilai); ?> / <?php echo e($kriteria->nilai_maksimal ?? 4); ?>)
                                                            </span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <?php if($isOverdue): ?>
                                                                <span class="badge bg-danger small badge-overdue-pica-<?php echo e($pica->id); ?>">Overdue</span>
                                                            <?php endif; ?>
                                                            <span class="badge <?php echo e($pica->status === 'open' ? 'bg-danger' : ($pica->status === 'in_progress' ? 'bg-warning text-dark' : 'bg-success')); ?> rounded-pill px-2.5 py-1 small badge-status-pica-<?php echo e($pica->id); ?>" id="badgeStatus_<?php echo e($pica->id); ?>">
                                                                <?php echo e($pica->status === 'in_progress' ? 'In Progress' : ucfirst($pica->status)); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </button>
                                            </h3>
                                            <div id="adminNestedCollapse<?php echo e($pica->id); ?>"
                                                 class="accordion-collapse collapse <?php echo e($kriIndex == 0 ? 'show' : ''); ?>">
                                                <div class="accordion-body bg-white p-4 border-top">
                                                    <?php echo view('admin.pica._form_item', compact('sesi', 'detail', 'pica', 'kriteria', 'subKode', 'subNama', 'hasSubSub', 'subKategori', 'subJustifikasi'))->render(); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <?php
                                    $detail = $subDetails->first();
                                    $pica = $detail->pica;
                                    $kriteria = $detail->kriteria;
                                ?>
                                <div class="card border-0 shadow-sm rounded-3">
                                    <div class="card-body p-4 bg-white">
                                        <?php echo view('admin.pica._form_item', compact('sesi', 'detail', 'pica', 'kriteria', 'subKode', 'subNama', 'hasSubSub', 'subKategori', 'subJustifikasi'))->render(); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Sticky Bottom Action Bar -->
    <div class="sticky-bottom bg-white border-top shadow-lg py-3 px-4 rounded-top-4 mt-4" style="z-index: 1020;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-primary fs-6"></i>
                <span>Perubahan form dapat disimpan per kriteria atau <strong>sekaligus seluruhnya</strong>.</span>
            </div>
            <div class="d-flex align-items-center gap-2 ms-auto">
                <a href="<?php echo e(route('admin.pica.index')); ?>" class="btn btn-outline-secondary px-4 rounded-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
                <button type="button" class="btn btn-danger px-4 rounded-3 fw-semibold btn-simpan-semua-pica shadow-sm"
                        data-sesi-id="<?php echo e($sesi->id); ?>" id="btnSimpanSemua_<?php echo e($sesi->id); ?>">
                    <i class="bi bi-save2-fill me-1"></i> Simpan Semua PICA
                </button>
            </div>
        </div>
    </div>
<?php endif; ?>

<script nonce="<?php echo e($cspNonce ?? ''); ?>">
    function toggleJustifikasi(picaId) {
        const select = document.getElementById('kategoriSelect' + picaId);
        const container = document.getElementById('justifikasiContainer' + picaId);
        if (select && container) {
            container.style.display = 'block';
        }
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList.contains('sub-elemen-kategori-select')) {
            const sid = e.target.dataset.sesiId;
            const subId = e.target.dataset.subElemenId;
            const kat = e.target.value;
            const container = document.getElementById(`subElemenItem_${sid}_${subId}`);
            if (container) {
                container.querySelectorAll('input.hidden-sub-kategori').forEach(inp => {
                    inp.value = kat;
                });
            }
            const subBadge = document.getElementById(`badgeSubKategori_${sid}_${subId}`);
            if (subBadge) {
                const icon = kat === 'kritikal' ? 'bi-shield-exclamation' : (kat === 'mayor' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill');
                const cls = kat === 'kritikal' ? 'bg-danger' : (kat === 'mayor' ? 'bg-warning text-dark' : 'bg-info text-white');
                subBadge.className = `badge ${cls} rounded-pill px-3 py-1 badge-sub-kat-${sid}-${subId}`;
                subBadge.innerHTML = `<i class="bi ${icon} me-1"></i> ${kat.charAt(0).toUpperCase() + kat.slice(1)}`;
            }
        }

        if (e.target && e.target.classList.contains('kategori-select-toggle')) {
            const picaId = e.target.dataset.picaId;
            if (picaId) toggleJustifikasi(picaId);
        }

        if (e.target && e.target.classList.contains('status-select-toggle')) {
            const picaId = e.target.dataset.picaId;
            const star = document.getElementById('starVerif_' + picaId);
            const textarea = document.getElementById('catatanVerif_' + picaId);
            const errorMsg = document.getElementById('errorMsgVerif_' + picaId);

            if (e.target.value === 'closed') {
                if (star) star.style.display = 'inline';
                if (textarea) {
                    textarea.placeholder = 'Catatan verifikasi auditor wajib diisi sebelum menyimpan dengan status Closed...';
                    if (!textarea.value.trim()) {
                        textarea.classList.add('border-danger');
                    }
                }
            } else {
                if (star) star.style.display = 'none';
                if (textarea) {
                    textarea.classList.remove('border-danger', 'is-invalid');
                    textarea.placeholder = 'Wajib diisi saat status diubah ke Closed...';
                }
                if (errorMsg) errorMsg.classList.add('d-none');
            }
        }
    });

    document.addEventListener('input', function(e) {
        if (e.target && e.target.classList.contains('sub-elemen-justifikasi-input')) {
            const sid = e.target.dataset.sesiId;
            const subId = e.target.dataset.subElemenId;
            const container = document.getElementById(`subElemenItem_${sid}_${subId}`);
            if (container) {
                container.querySelectorAll('input.hidden-sub-justifikasi').forEach(inp => {
                    inp.value = e.target.value;
                });
            }
        }

        if (e.target && e.target.name === 'catatan_verifikasi_auditor') {
            const picaId = e.target.id ? e.target.id.replace('catatanVerif_', '') : null;
            if (e.target.value.trim().length > 0) {
                e.target.classList.remove('border-danger', 'is-invalid');
                if (picaId) {
                    const errorMsg = document.getElementById('errorMsgVerif_' + picaId);
                    if (errorMsg) errorMsg.classList.add('d-none');
                }
            }
        }
    });

    function recalcSessionStats() {
        const subItems = Array.from(document.querySelectorAll('.sub-elemen-accordion-item'));
        let openSub = 0, progSub = 0, closedSub = 0;

        subItems.forEach(item => {
            const childForms = Array.from(item.querySelectorAll('form.pica-form-item'));
            if (childForms.length === 0) return;

            let cClosed = 0, cProg = 0;
            childForms.forEach(cf => {
                const st = cf.querySelector('select[name="status"]')?.value;
                if (st === 'closed') cClosed++;
                else if (st === 'in_progress') cProg++;
            });

            if (cClosed === childForms.length) closedSub++;
            else if (cProg > 0) progSub++;
            else openSub++;
        });

        const total = subItems.length;
        const pct = total > 0 ? Math.round((closedSub / total) * 100) : 0;

        const elOpen = document.getElementById('statSubOpen');
        const elProg = document.getElementById('statSubProgress');
        const elClosed = document.getElementById('statSubClosed');
        const elPct = document.getElementById('statPctLabel');
        const elBar = document.getElementById('statPctBar');

        if (elOpen) elOpen.textContent = String(openSub);
        if (elProg) elProg.textContent = String(progSub);
        if (elClosed) elClosed.textContent = String(closedSub);
        if (elPct) elPct.textContent = pct + '%';
        if (elBar) elBar.style.width = pct + '%';
    }

    function updatePicaBadges(picaId, status, kategori) {
        if (status) {
            const statusBadges = document.querySelectorAll('#badgeStatus_' + picaId + ', .badge-status-pica-' + picaId);
            statusBadges.forEach(b => {
                b.className = 'badge rounded-pill px-2.5 py-1 small ' +
                    (status === 'open' ? 'bg-danger' : (status === 'in_progress' ? 'bg-warning text-dark' : 'bg-success'));
                b.textContent = status === 'in_progress' ? 'In Progress' : (status.charAt(0).toUpperCase() + status.slice(1));
            });

            if (status === 'closed') {
                document.querySelectorAll('.badge-overdue-pica-' + picaId).forEach(ob => {
                    ob.style.display = 'none';
                });
            }
        }
        if (kategori) {
            const katBadges = document.querySelectorAll('#badgeKategori_' + picaId + ', .badge-kategori-pica-' + picaId);
            katBadges.forEach(b => {
                b.className = 'badge rounded-pill px-2.5 py-1 small ' +
                    (kategori === 'kritikal' ? 'bg-danger' : (kategori === 'mayor' ? 'bg-warning text-dark' : 'bg-info text-white'));
                b.textContent = kategori.charAt(0).toUpperCase() + kategori.slice(1);
            });
        }

        const form = document.getElementById('formPica_' + picaId);
        if (form) {
            const subElemenItem = form.closest('.sub-elemen-accordion-item');
            if (subElemenItem) {
                const sid = subElemenItem.dataset.sesiId;
                const subId = subElemenItem.dataset.subElemenId;
                const childForms = Array.from(subElemenItem.querySelectorAll('form.pica-form-item'));

                if (childForms.length > 0) {
                    let countClosed = 0;
                    let countProgress = 0;

                    childForms.forEach(cf => {
                        const stVal = cf.querySelector('select[name="status"]')?.value;
                        if (stVal === 'closed') countClosed++;
                        else if (stVal === 'in_progress') countProgress++;
                    });

                    const subBadge = document.getElementById(`badgeSubStatus_${sid}_${subId}`);
                    if (subBadge) {
                        if (countClosed === childForms.length) {
                            subBadge.className = `badge bg-success rounded-pill px-3 py-1 badge-sub-status-${sid}-${subId}`;
                            subBadge.textContent = 'Closed';
                            const subOverdue = document.getElementById(`badgeSubOverdue_${sid}_${subId}`);
                            if (subOverdue) subOverdue.style.display = 'none';
                        } else if (countProgress > 0) {
                            subBadge.className = `badge bg-warning text-dark rounded-pill px-3 py-1 badge-sub-status-${sid}-${subId}`;
                            subBadge.textContent = 'In Progress';
                        } else {
                            subBadge.className = `badge bg-danger rounded-pill px-3 py-1 badge-sub-status-${sid}-${subId}`;
                            subBadge.textContent = 'Open';
                        }
                    }

                    const counterBox = document.getElementById(`subCounter_${sid}_${subId}`);
                    if (counterBox) {
                        const closedWrap = counterBox.querySelector('.sub-counter-closed');
                        const closedNum = counterBox.querySelector('.closed-num');
                        if (closedWrap && closedNum) {
                            closedNum.textContent = countClosed;
                            if (countClosed > 0 && countClosed < childForms.length) {
                                closedWrap.className = 'sub-counter-closed text-success ms-1';
                            } else {
                                closedWrap.className = 'sub-counter-closed d-none';
                            }
                        }
                    }
                }
            }
        }

        recalcSessionStats();
    }

    function showPageAlert(sesiId, type, message) {
        const container = document.getElementById('picaPageAlert_' + sesiId);
        if (!container) return;

        const icon = type === 'success' ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger';
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';

        container.className = `alert ${alertClass} alert-dismissible fade show d-flex align-items-center gap-2 rounded-3 shadow-sm py-2.5 px-3 mb-3`;
        container.innerHTML = `
            <i class="bi ${icon} fs-5 flex-shrink-0"></i>
            <div class="flex-grow-1 small">${message}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        container.style.display = 'flex';
        container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        if (type === 'success') {
            setTimeout(() => {
                if (container && container.style.display !== 'none') {
                    container.style.display = 'none';
                }
            }, 6000);
        }
    }

    function closeCollapse(el) {
        if (!el) return;
        if (window.bootstrap && bootstrap.Collapse) {
            const instance = bootstrap.Collapse.getInstance(el) || new bootstrap.Collapse(el, { toggle: false });
            instance.hide();
        } else {
            el.classList.remove('show');
        }
    }

    function openCollapse(el) {
        if (!el) return;
        if (window.bootstrap && bootstrap.Collapse) {
            const instance = bootstrap.Collapse.getInstance(el) || new bootstrap.Collapse(el, { toggle: false });
            instance.show();
        } else {
            el.classList.add('show');
        }
    }

    function autoAdvanceToNextPica(form, sesiId) {
        const root = document.getElementById('picaSessionRoot_' + sesiId);
        if (!root) return;

        const allForms = Array.from(root.querySelectorAll('form.pica-form-item'));
        const currentIndex = allForms.indexOf(form);

        const currentCollapseEl = form.closest('.accordion-collapse');
        if (currentCollapseEl) {
            closeCollapse(currentCollapseEl);
        }

        if (currentIndex !== -1 && currentIndex + 1 < allForms.length) {
            const nextForm = allForms[currentIndex + 1];
            const collapsesToOpen = [];
            let parentEl = nextForm.parentElement;
            while (parentEl && parentEl !== root) {
                if (parentEl.classList.contains('accordion-collapse')) {
                    collapsesToOpen.push(parentEl);
                }
                parentEl = parentEl.parentElement;
            }
            collapsesToOpen.reverse().forEach(collEl => openCollapse(collEl));

            const nextCollapseEl = nextForm.closest('.accordion-collapse');
            const targetToScroll = (nextCollapseEl && nextCollapseEl.previousElementSibling) ? nextCollapseEl.previousElementSibling : nextForm;
            setTimeout(() => {
                targetToScroll.scrollIntoView({ behavior: 'smooth', block: 'start' });
                const firstInput = nextForm.querySelector('select:not([disabled]), textarea:not([disabled]), input:not([type="hidden"]):not([disabled])');
                if (firstInput) {
                    firstInput.focus({ preventScroll: true });
                }
            }, 300);
        } else {
            showPageAlert(sesiId, 'success', '<strong>Selesai!</strong> Data PICA berhasil disimpan. Seluruh temuan pada sesi audit ini telah tercapai.');
        }
    }

    // Expand / Collapse All buttons
    const btnExpandAll = document.getElementById('btnExpandAllPica');
    const btnCollapseAll = document.getElementById('btnCollapseAllPica');
    if (btnExpandAll) {
        btnExpandAll.addEventListener('click', function () {
            document.querySelectorAll('#picaSessionRoot_<?php echo e($sesi->id); ?> .accordion-collapse').forEach(el => openCollapse(el));
        });
    }
    if (btnCollapseAll) {
        btnCollapseAll.addEventListener('click', function () {
            document.querySelectorAll('#picaSessionRoot_<?php echo e($sesi->id); ?> .accordion-collapse').forEach(el => closeCollapse(el));
        });
    }

    // 1. Single PICA Form AJAX Submission
    document.addEventListener('submit', function(e) {
        const form = e.target.closest('form.pica-form-item');
        if (!form) return;

        e.preventDefault();

        const picaId = form.dataset.picaId;
        const sesiId = form.dataset.sesiId;
        const statusSelect = form.querySelector('select[name="status"]');
        const catatanTextarea = form.querySelector('textarea[name="catatan_verifikasi_auditor"]');
        const errorMsg = document.getElementById('errorMsgVerif_' + picaId);

        if (statusSelect && statusSelect.value === 'closed' && (!catatanTextarea || !catatanTextarea.value.trim())) {
            if (catatanTextarea) {
                catatanTextarea.classList.add('is-invalid');
                catatanTextarea.focus();
            }
            if (errorMsg) errorMsg.classList.remove('d-none');
            showPageAlert(sesiId, 'danger', '<strong>Validasi Gagal:</strong> Status diubah ke <strong>Closed</strong>, namun <strong>Catatan Verifikasi Auditor</strong> masih kosong. Silakan isi catatan verifikasi terlebih dahulu agar status dapat ditutup.');
            return;
        }

        if (catatanTextarea) {
            catatanTextarea.classList.remove('is-invalid', 'border-danger');
        }
        if (errorMsg) errorMsg.classList.add('d-none');

        const submitBtn = form.querySelector('button[type="submit"]');
        const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
        const origBtnClass = submitBtn ? submitBtn.className : '';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan...';
        }

        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                let errMsg = data.message || 'Gagal menyimpan data PICA.';
                if (data.errors) {
                    const firstErr = Object.values(data.errors)[0];
                    if (firstErr) errMsg = typeof firstErr === 'string' ? firstErr : firstErr[0];
                }
                throw new Error(errMsg);
            }
            return data;
        })
        .then(data => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.className = 'btn btn-success px-4 rounded-3 fw-semibold shadow-sm';
                submitBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Tersimpan!';
                setTimeout(() => {
                    submitBtn.className = origBtnClass;
                    submitBtn.innerHTML = origBtnHtml;
                }, 2500);
            }

            if (data.pica) {
                updatePicaBadges(data.pica.id, data.pica.status, data.pica.kategori_temuan);
            }

            showPageAlert(sesiId, 'success', `<strong>Berhasil!</strong> ${data.message || 'Data PICA berhasil disimpan.'}`);

            setTimeout(() => {
                autoAdvanceToNextPica(form, sesiId);
            }, 450);
        })
        .catch(err => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.className = origBtnClass;
                submitBtn.innerHTML = origBtnHtml;
            }
            if (err.message && err.message.toLowerCase().includes('catatan verifikasi')) {
                if (catatanTextarea) {
                    catatanTextarea.classList.add('is-invalid');
                    catatanTextarea.focus();
                }
                if (errorMsg) errorMsg.classList.remove('d-none');
            }
            showPageAlert(sesiId, 'danger', `<strong>Peringatan Validasi:</strong> ${err.message}`);
        });
    });

    // 2. Batch Save All PICA for Session
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-simpan-semua-pica');
        if (!btn) return;

        const sesiId = btn.dataset.sesiId;
        const root = document.getElementById('picaSessionRoot_' + sesiId);
        if (!root) return;

        const forms = root.querySelectorAll('form.pica-form-item');
        if (forms.length === 0) return;

        let invalidClosedForm = null;
        forms.forEach(f => {
            const st = f.querySelector('select[name="status"]')?.value;
            const note = f.querySelector('textarea[name="catatan_verifikasi_auditor"]')?.value.trim();
            if (st === 'closed' && !note && !invalidClosedForm) {
                invalidClosedForm = f;
            }
        });

        if (invalidClosedForm) {
            const invalidPicaId = invalidClosedForm.dataset.picaId;
            const invalidTextarea = invalidClosedForm.querySelector('textarea[name="catatan_verifikasi_auditor"]');
            const invalidErrorMsg = document.getElementById('errorMsgVerif_' + invalidPicaId);

            let parentEl = invalidClosedForm.parentElement;
            const toOpen = [];
            while (parentEl && parentEl !== root) {
                if (parentEl.classList.contains('accordion-collapse')) {
                    toOpen.push(parentEl);
                }
                parentEl = parentEl.parentElement;
            }
            toOpen.reverse().forEach(collEl => openCollapse(collEl));

            if (invalidTextarea) {
                invalidTextarea.classList.add('is-invalid');
                setTimeout(() => invalidTextarea.focus(), 300);
            }
            if (invalidErrorMsg) invalidErrorMsg.classList.remove('d-none');

            showPageAlert(sesiId, 'danger', '<strong>Validasi Simpan Semua:</strong> Terdapat temuan dengan status <strong>Closed</strong> yang belum memiliki <strong>Catatan Verifikasi Auditor</strong>. Mohon lengkapi catatan verifikasi terlebih dahulu.');
            return;
        }

        const allBatchBtns = Array.from(document.querySelectorAll('.btn-simpan-semua-pica[data-sesi-id="' + sesiId + '"]'));
        const origStates = allBatchBtns.map(b => ({ el: b, html: b.innerHTML, cls: b.className }));

        allBatchBtns.forEach(b => {
            b.disabled = true;
            b.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan Semua (${forms.length})...`;
        });

        const picas = [];
        forms.forEach(f => {
            const fd = new FormData(f);
            const picaObj = { id: f.dataset.picaId };
            for (let [k, v] of fd.entries()) {
                if (k !== '_token' && k !== '_method') {
                    picaObj[k] = v;
                }
            }
            picas.push(picaObj);
        });

        fetch('<?php echo route('admin.pica.batch-update'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '<?php echo csrf_token(); ?>',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                sesi_id: sesiId,
                picas: picas
            })
        })
        .then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                let errMsg = data.message || 'Gagal menyimpan seluruh data PICA.';
                if (data.errors) {
                    const firstErr = Object.values(data.errors)[0];
                    if (firstErr) errMsg = typeof firstErr === 'string' ? firstErr : firstErr[0];
                }
                throw new Error(errMsg);
            }
            return data;
        })
        .then(data => {
            origStates.forEach(({ el, html, cls }) => {
                el.disabled = false;
                el.className = 'btn btn-success px-4 rounded-3 fw-semibold shadow-sm';
                el.innerHTML = '<i class="bi bi-check2-all me-1"></i> Semua PICA Tersimpan!';
                setTimeout(() => {
                    el.className = cls;
                    el.innerHTML = html;
                }, 3000);
            });

            if (data.picas) {
                Object.values(data.picas).forEach(p => {
                    updatePicaBadges(p.id, p.status, p.kategori_temuan);
                });
            }

            showPageAlert(sesiId, 'success', `<strong>Berhasil Disimpan!</strong> ${data.message || 'Seluruh data pengisian PICA pada sesi ini telah berhasil diperbarui.'}`);
        })
        .catch(err => {
            origStates.forEach(({ el, html, cls }) => {
                el.disabled = false;
                el.className = cls;
                el.innerHTML = html;
            });
            showPageAlert(sesiId, 'danger', `<strong>Peringatan Validasi:</strong> ${err.message}`);
        });
    });
</script>
<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
