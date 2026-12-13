<?php
$title = ($meta['judul'] ?? 'Daftar Sesi Audit') . ' — SMKP Minerba';
ob_start();
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge <?php echo e($meta['badge_class'] ?? 'bg-primary'); ?> rounded-pill px-3 py-1">Langkah <?php echo e($meta['no'] ?? '-'); ?></span>
            <h3 class="fw-bold text-slate-800 mb-0">
                <i class="bi <?php echo e($meta['icon'] ?? 'bi-folder'); ?> text-primary me-1"></i><?php echo e($meta['judul'] ?? ''); ?>
            </h3>
        </div>
        <p class="text-muted small mb-0"><?php echo e($meta['deskripsi'] ?? ''); ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo e(route('admin.audit-sesi.create')); ?>" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Buat Sesi Baru
        </a>
        <a href="<?php echo e(route('admin.audit-sesi.index')); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-list-ul me-1"></i> Semua Sesi
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card card-custom p-3 mb-4">
    <form method="GET" action="<?php echo e(route('admin.langkah.index', $langkah)); ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-bold text-slate-700 mb-1">Perusahaan</label>
            <select name="perusahaan_id" class="form-select form-select-sm">
                <option value="">-- Semua Perusahaan --</option>
                <?php foreach ($perusahaans as $p): ?>
                    <option value="<?php echo e($p->id); ?>" <?php echo (string) request('perusahaan_id') === (string) $p->id ? 'selected' : ''; ?>>
                        <?php echo e($p->nama_perusahaan); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-slate-700 mb-1">Tahun Periode</label>
            <select name="tahun_periode" class="form-select form-select-sm">
                <option value="">-- Semua Tahun --</option>
                <?php foreach ($tahunPeriodes as $thn): ?>
                    <option value="<?php echo e($thn); ?>" <?php echo (string) request('tahun_periode') === (string) $thn ? 'selected' : ''; ?>>
                        Tahun <?php echo e($thn); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-slate-700 mb-1">Status Sesi</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">-- Semua --</option>
                <option value="draft" <?php echo request('status') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                <option value="berjalan" <?php echo request('status') === 'berjalan' ? 'selected' : ''; ?>>Berjalan</option>
                <option value="selesai" <?php echo request('status') === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1 fw-semibold">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?php echo e(route('admin.langkah.index', $langkah)); ?>" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<?php if ($groupedByPerusahaan->isEmpty()): ?>
    <div class="card card-custom p-5 text-center text-muted">
        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
        <div class="fw-semibold mb-1">Belum ada sesi audit yang sesuai filter.</div>
        <div class="small">Silakan ubah filter di atas atau buat sesi audit baru.</div>
    </div>
<?php else: ?>
    <div class="small text-muted mb-3">
        Menampilkan <strong><?php echo e($totalSesi); ?></strong> sesi audit pada <strong><?php echo e($groupedByPerusahaan->count()); ?></strong> perusahaan.
    </div>

    <div class="d-flex flex-column gap-3">
        <?php foreach ($groupedByPerusahaan as $namaPerusahaan => $sesiGroup): ?>
            <?php $firstPerusahaan = $sesiGroup->first()?->perusahaan; ?>
            <div class="card card-custom border-0 overflow-hidden">
                <div class="px-4 py-3 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon-box bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 10px;">
                            <i class="bi bi-building fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-slate-800 mb-0"><?php echo e($namaPerusahaan); ?></h5>
                            <?php if ($firstPerusahaan && ! empty($firstPerusahaan->kategori)): ?>
                                <span class="small text-muted"><?php echo e($firstPerusahaan->kategori); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-3 py-2 fw-semibold">
                        <?php echo e($sesiGroup->count()); ?> Sesi Audit
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-4" style="width: 140px;">Tahun Periode</th>
                                <th style="width: 220px;">Pelaksanaan Audit</th>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 130px;" class="text-center">Nilai Audit</th>
                                <th>Auditor</th>
                                <th class="pe-4 text-end" style="width: 230px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sesiGroup as $s): ?>
                                <?php
                                    $thn = $s->tahun_periode ?? ($s->tanggal_mulai ? $s->tanggal_mulai->format('Y') : '-');
                                    $statusBadge = match ($s->status) {
                                        'selesai'  => 'bg-success',
                                        'berjalan' => 'bg-warning text-dark',
                                        default    => 'bg-secondary',
                                    };
                                    $skorVal = (float) ($s->skor_akhir ?? 0);
                                    $skorBadge = $skorVal >= 85
                                        ? 'bg-success bg-opacity-10 text-success border-success'
                                        : ($skorVal >= 70
                                            ? 'bg-warning bg-opacity-10 text-warning-emphasis border-warning'
                                            : 'bg-danger bg-opacity-10 text-danger border-danger');
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2.5 py-1 fw-semibold">
                                            <i class="bi bi-calendar3 me-1"></i>Tahun <?php echo e($thn); ?>
                                        </span>
                                    </td>
                                    <td class="small text-slate-700">
                                        <i class="bi bi-calendar-event text-muted me-1"></i>
                                        <?php echo e($s->tanggal_mulai ? $s->tanggal_mulai->format('d M Y') : '-'); ?>
                                        &ndash;
                                        <?php echo e($s->tanggal_selesai ? $s->tanggal_selesai->format('d M Y') : '-'); ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo e($statusBadge); ?> rounded-pill px-3 py-1 text-capitalize">
                                            <?php echo e($s->status); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?php echo e($skorBadge); ?> border border-opacity-25 rounded-pill px-3 py-1 font-monospace fw-bold">
                                            <?php echo e(number_format($skorVal, 2)); ?>%
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        <?php echo e(in_array($langkah, ['rekap', 'pica'], true) ? $s->namaKetuaAuditor() : ($s->user?->name ?? '-')); ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <?php
                                            $actionUrl = $langkah === 'pica'
                                                ? route('admin.pica.index', [
                                                    'audit_sesi_id' => $s->id,
                                                    'perusahaan_id' => $s->perusahaan_id,
                                                    'tahun_periode' => $s->tahun_periode,
                                                ])
                                                : route($meta['target_route'], $s->id);
                                        ?>
                                        <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                            <?php if ($langkah === 'pica'): ?>
                                                <a href="<?php echo e(route('admin.audit-sesi.cetak-ketidaksesuaian', $s->id)); ?>" target="_blank"
                                                   class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" title="Cetak Formulir Ketidaksesuaian / PICA">
                                                    <i class="bi bi-printer me-1"></i> Cetak PICA
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?php echo e($actionUrl); ?>"
                                               class="btn btn-sm <?php echo e($meta['button_class']); ?> rounded-pill px-3 fw-semibold shadow-sm">
                                                <i class="bi <?php echo e($meta['button_icon']); ?> me-1"></i> <?php echo e($meta['button_label']); ?>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
