<?php
$title = 'Monitoring PICA — SMKP Minerba Administrator';
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold text-slate-800 mb-1">
            <i class="bi bi-tools text-danger me-2"></i> Monitoring PICA per Area Audit
        </h3>
        <p class="text-muted small mb-0">Pemantauan dan pengawasan terpusat seluruh temuan PICA yang dikelompokkan berdasarkan Area Audit</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if (! empty($activeSesi)): ?>
            <a href="<?php echo e(route('admin.audit-sesi.cetak-ketidaksesuaian', $activeSesi->id)); ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold shadow-sm">
                <i class="bi bi-printer-fill me-1"></i> Cetak Ketidaksesuaian / PICA
            </a>
        <?php endif; ?>
        <?php if($stats['overdue'] > 0): ?>
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill fw-bold">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?php echo e($stats['overdue']); ?> Temuan Melewati Tenggat (Overdue)
            </span>
        <?php endif; ?>
    </div>
</div>

<?php if (! empty($activeSesi)): ?>
    <?php echo view('partials.perangkat_audit_nav', ['sesi' => $activeSesi, 'activeStep' => 'pica'])->render(); ?>
<?php endif; ?>

<!-- Stat Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-custom p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold d-block">Total Temuan (Sub-Elemen)</span>
                    <h3 class="fw-bold text-slate-800 mb-0 mt-1"><?php echo e(number_format($stats['total'])); ?></h3>
                    <small class="text-muted" style="font-size: 0.72rem;"><?php echo e(number_format($stats['total_kriteria'])); ?> Tindakan Kriteria</small>
                </div>
                <div class="stat-icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-card-checklist"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-custom p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold d-block">Status Open</span>
                    <h3 class="fw-bold text-danger mb-0 mt-1"><?php echo e(number_format($stats['open'])); ?></h3>
                    <small class="text-muted" style="font-size: 0.72rem;"><?php echo e(number_format($stats['open_kriteria'])); ?> Kriteria Open</small>
                </div>
                <div class="stat-icon-box bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-exclamation-octagon"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-custom p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold d-block">In Progress</span>
                    <h3 class="fw-bold text-warning mb-0 mt-1"><?php echo e(number_format($stats['in_progress'])); ?></h3>
                    <small class="text-muted" style="font-size: 0.72rem;"><?php echo e(number_format($stats['in_progress_kriteria'])); ?> Kriteria In Progress</small>
                </div>
                <div class="stat-icon-box bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-custom p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold d-block">Closed / Verifikasi</span>
                    <h3 class="fw-bold text-success mb-0 mt-1"><?php echo e(number_format($stats['closed'])); ?></h3>
                    <small class="text-muted" style="font-size: 0.72rem;"><?php echo e(number_format($stats['closed_kriteria'])); ?> Kriteria Selesai</small>
                </div>
                <div class="stat-icon-box bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Company Selector Navigation (Semua Perusahaan, MSM, TTN, dsb) -->
<div class="d-flex align-items-center gap-2 mb-3 overflow-auto pb-1">
    <span class="text-muted small fw-semibold me-1"><i class="bi bi-building me-1 text-danger"></i>Perusahaan:</span>
    <a href="<?php echo e(route('admin.pica.index', array_merge(request()->except(['perusahaan_id', 'page']), []))); ?>" 
       class="btn btn-sm rounded-pill px-3 fw-semibold <?php echo e(!request('perusahaan_id') ? 'btn-danger shadow-sm text-white' : 'btn-outline-secondary bg-white text-slate-700'); ?>">
        Semua Perusahaan
    </a>
    <?php foreach($perusahaans as $comp): ?>
        <?php
            $isSelected = request('perusahaan_id') == $comp->id;
        ?>
        <a href="<?php echo e(route('admin.pica.index', array_merge(request()->except(['page']), ['perusahaan_id' => $comp->id]))); ?>" 
           class="btn btn-sm rounded-pill px-3 fw-semibold <?php echo e($isSelected ? 'btn-danger shadow-sm text-white' : 'btn-outline-secondary bg-white text-slate-700'); ?>">
            🏢 <?php echo e($comp->nama_perusahaan); ?>

        </a>
    <?php endforeach; ?>
</div>

<!-- Filter Card -->
<div class="card card-custom p-3 mb-4">
    <form action="<?php echo e(route('admin.pica.index')); ?>" method="GET" class="row g-2 align-items-center">
        <div class="col-lg-3 col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control bg-light border-start-0" 
                    placeholder="Cari area, temuan, PIC..." value="<?php echo e(request('search')); ?>">
            </div>
        </div>
        <div class="col-lg-2 col-md-6">
            <select name="perusahaan_id" class="form-select bg-light select-searchable" data-auto-submit="true">
                <option value="">🏢 Semua Perusahaan</option>
                <?php foreach($perusahaans as $comp): ?>
                    <option value="<?php echo e($comp->id); ?>" <?php echo e(request('perusahaan_id') == $comp->id ? 'selected' : ''); ?>>
                        🏢 <?php echo e($comp->nama_perusahaan); ?> <?php if($comp->kategori): ?> (<?php echo e($comp->kategori); ?>) <?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-4">
            <select name="tahun_periode" class="form-select bg-light" data-auto-submit="true">
                <option value="">🗓️ Semua Periode Tahun</option>
                <?php foreach($tahunPeriodes as $yr): ?>
                    <option value="<?php echo e($yr); ?>" <?php echo e(request('tahun_periode') == $yr ? 'selected' : ''); ?>>
                        Tahun <?php echo e($yr); ?>

                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-4">
            <select name="user_id" class="form-select bg-light" data-auto-submit="true">
                <option value="">👤 Semua Auditor</option>
                <?php foreach($auditors as $auditor): ?>
                    <option value="<?php echo e($auditor->id); ?>" <?php echo e(request('user_id') == $auditor->id ? 'selected' : ''); ?>>
                        <?php echo e($auditor->name); ?>

                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-4">
            <select name="status" class="form-select bg-light" data-auto-submit="true">
                <option value="">⚡ Semua Status PICA</option>
                <option value="open" <?php echo e(request('status') == 'open' ? 'selected' : ''); ?>>Ada Temuan Open</option>
                <option value="in_progress" <?php echo e(request('status') == 'in_progress' ? 'selected' : ''); ?>>Ada Temuan In Progress</option>
                <option value="closed" <?php echo e(request('status') == 'closed' ? 'selected' : ''); ?>>Seluruh Temuan Closed</option>
            </select>
        </div>
        <div class="col-lg-1 col-md-12 d-flex gap-1">
            <button type="submit" class="btn btn-danger w-100 fw-semibold px-2" title="Terapkan Filter">
                <i class="bi bi-filter"></i>
            </button>
            <?php if(request()->hasAny(['search', 'status', 'user_id', 'perusahaan_id', 'tahun_periode'])): ?>
                <a href="<?php echo e(route('admin.pica.index')); ?>" class="btn btn-outline-secondary px-2" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Table Card (Grouped by Area Audit) -->
<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">No</th>
                    <th>Auditor</th>
                    <th>Perusahaan, Area & Periode Tahun</th>
                    <th>Total Temuan</th>
                    <th>Breakdown Status</th>
                    <th>Progress Penyelesaian</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if($auditSesis->isEmpty()): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard-check display-4 d-block mb-3 text-secondary opacity-50"></i>
                            <h6 class="fw-bold">Belum Ada Sesi Audit dengan PICA</h6>
                            <p class="small mb-0">Seluruh temuan PICA akan dikelompokkan berdasarkan Area Audit di sini.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($auditSesis as $index => $sesi): ?>
                        <?php
                            $ketuaAuditor = $sesi->namaKetuaAuditor();
                            $detailsWithPica = $sesi->auditDetails->filter(fn($d) => $d->pica != null);
                            $groupedBySubElemen = $detailsWithPica->groupBy(fn($d) => $d->kriteria->sub_elemen_id ?? 0);
                            $subElemenCount = $groupedBySubElemen->count();
                            $totalPica = $detailsWithPica->count();
                            
                            $subOpenCount = 0;
                            $subProgressCount = 0;
                            $subClosedCount = 0;
                            
                            foreach ($groupedBySubElemen as $subDetails) {
                                $hasOpen = $subDetails->contains(fn($d) => $d->pica && $d->pica->status === 'open');
                                $hasProgress = $subDetails->contains(fn($d) => $d->pica && $d->pica->status === 'in_progress');
                                
                                if ($hasProgress) {
                                    $subProgressCount++;
                                } elseif ($hasOpen) {
                                    $subOpenCount++;
                                } else {
                                    $subClosedCount++;
                                }
                            }
                            
                            $overdueCount = $detailsWithPica->filter(fn($d) => $d->pica->status !== 'closed' && $d->pica->tenggat_waktu && $d->pica->tenggat_waktu->isPast())->count();
                            $pctClosed = $subElemenCount > 0 ? round(($subClosedCount / $subElemenCount) * 100) : 0;
                        ?>
                        <tr>
                            <td class="ps-4 fw-semibold text-muted"><?php echo e($auditSesis->firstItem() + $index); ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-info bg-opacity-10 text-dark rounded-circle p-2 d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.75rem;">
                                        <?php echo e($ketuaAuditor !== '-' ? strtoupper(substr($ketuaAuditor, 0, 2)) : '??'); ?>

                                    </div>
                                    <div>
                                        <strong class="d-block small text-slate-800"><?php echo e($ketuaAuditor); ?></strong>
                                        <small class="text-muted" style="font-size: 0.75rem;">Ketua Auditor</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="mb-1">
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-0.5 small fw-bold d-inline-flex align-items-center">
                                        <i class="bi bi-calendar-check me-1"></i>Periode Tahun <?php echo e($sesi->tahun_periode ?? $sesi->tanggal_mulai->format('Y')); ?>

                                    </span>
                                </div>
                                <strong class="d-block text-slate-800 fs-6"><?php echo e($sesi->area_audit); ?></strong>
                                <div class="text-muted small mt-0.5" style="font-size: 0.78rem;">
                                    <i class="bi bi-calendar-event me-1 text-secondary"></i>Waktu Pelaksanaan: <span class="fw-medium text-slate-700"><?php echo e($sesi->tanggal_mulai->format('d M Y')); ?> - <?php echo e($sesi->tanggal_selesai->format('d M Y')); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill fw-bold" title="<?php echo e($totalPica); ?> rincian tindakan kriteria">
                                    <?php echo e($subElemenCount); ?> Sub-Elemen <small class="text-muted font-normal">(<?php echo e($totalPica); ?> Kriteria)</small>
                                </span>
                                <?php if($overdueCount > 0): ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1 ms-1" style="font-size: 0.65rem;" title="<?php echo e($overdueCount); ?> temuan overdue">
                                        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo e($overdueCount); ?> Overdue
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-danger rounded-pill px-2 py-1" title="<?php echo e($subOpenCount); ?> Sub-Elemen Open"><?php echo e($subOpenCount); ?> Open</span>
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1" title="<?php echo e($subProgressCount); ?> Sub-Elemen In Progress"><?php echo e($subProgressCount); ?> In Progress</span>
                                    <span class="badge bg-success rounded-pill px-2 py-1" title="<?php echo e($subClosedCount); ?> Sub-Elemen Closed"><?php echo e($subClosedCount); ?> Closed</span>
                                </div>
                            </td>
                            <td style="min-width: 180px;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 8px;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo e($pctClosed); ?>%"></div>
                                    </div>
                                    <span class="small fw-bold text-slate-700"><?php echo e($pctClosed); ?>%</span>
                                </div>
                                <small class="text-muted d-block mt-0.5" style="font-size: 0.7rem;"><?php echo e($subClosedCount); ?>/<?php echo e($subElemenCount); ?> Sub-Elemen Selesai</small>
                            </td>
                            <td class="pe-4 text-end">
                                <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                    <a href="<?php echo e(route('admin.audit-sesi.cetak-pica-ringkas', $sesi->id)); ?>" target="_blank"
                                       class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" title="Cetak PICA Ringkas (No | Deskripsi | Kategori)">
                                        <i class="bi bi-table me-1"></i> PICA Ringkas
                                    </a>
                                    <a href="<?php echo e(route('admin.audit-sesi.cetak-ketidaksesuaian', $sesi->id)); ?>" target="_blank"
                                       class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" title="Cetak Formulir Temuan Ketidaksesuaian / PICA">
                                        <i class="bi bi-printer me-1"></i> Cetak PICA
                                    </a>
                                    <a href="<?php echo e(route('admin.pica.show', $sesi->id)); ?>"
                                       class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">
                                        <i class="bi bi-pencil-square me-1"></i> Detail &amp; Edit PICA (<?php echo e($subElemenCount); ?>)
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if($auditSesis->hasPages()): ?>
        <div class="card-footer bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted">
                Menampilkan <?php echo e($auditSesis->firstItem() ?? 0); ?> - <?php echo e($auditSesis->lastItem() ?? 0); ?> dari total <?php echo e($auditSesis->total()); ?> sesi PICA
            </div>
            <div>
                <?php echo $auditSesis->links('pagination::bootstrap-5'); ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
