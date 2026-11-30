<?php
$title = 'Laporan Audit Internal SMKP — Pengesahan & Distribusi';
ob_start();

$isAuditorRole = auth()->check() && auth()->user()->role === 'auditor';
$isAdmin = auth()->check() && auth()->user()->isAdmin();
$backRoute = $isAuditorRole
    ? route('auditor.audit-sesi.index')
    : route('admin.audit-sesi.index');
$profilRoute = $isAuditorRole
    ? route('auditor.audit-sesi.laporan.profil', $sesi->id)
    : route('admin.audit-sesi.laporan.profil', $sesi->id);
$cetakLaporanRoute = $isAuditorRole
    ? route('auditor.audit-sesi.laporan.cetak', $sesi->id)
    : route('admin.audit-sesi.laporan.cetak', $sesi->id);
$lampiranRoute = $isAuditorRole
    ? route('auditor.audit-sesi.laporan.lampiran', $sesi->id)
    : route('admin.audit-sesi.laporan.lampiran', $sesi->id);

$statusBadgeMap = [
    'draft'           => 'bg-secondary',
    'ditinjau'        => 'bg-warning text-dark',
    'disahkan'        => 'bg-primary',
    'didistribusikan' => 'bg-info text-dark',
    'dilaporkan'      => 'bg-success',
];
$badgeClass = $statusBadgeMap[$laporan->status] ?? 'bg-secondary';
$isOverdue = $laporan->isOverdue();
$hariTersisa = $laporan->getHariTersisa();
?>

<div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
    <div>
        <a href="<?php echo e($backRoute); ?>" class="text-decoration-none text-muted small">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Sesi Audit
        </a>
        <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
            <h2 class="fw-bold text-slate-800 mb-0">
                <i class="bi bi-file-earmark-check-fill text-primary me-2"></i>Laporan Audit Internal SMKP
            </h2>
            <span class="badge <?php echo e($badgeClass); ?> rounded-pill px-3 py-2"><?php echo e($laporan->status_label); ?></span>
            <?php if ($laporan->revisi_ke > 0): ?>
                <span class="badge bg-dark rounded-pill px-3 py-2">Revisi ke-<?php echo e($laporan->revisi_ke); ?></span>
            <?php endif; ?>
            <?php if ($isOverdue): ?>
                <span class="badge bg-danger rounded-pill px-3 py-2"><i class="bi bi-exclamation-octagon me-1"></i>Melewati Tenggat</span>
            <?php endif; ?>
        </div>
        <p class="text-muted small mb-0 mt-1">
            Auditi: <strong><?php echo e($sesi->perusahaan->nama_perusahaan ?? $sesi->area_audit); ?></strong> &bull;
            Periode: <strong><?php echo e($sesi->tahun_periode); ?></strong> &bull;
            Batas Waktu Pelaporan: <strong><?php echo e($laporan->batas_waktu_pelaporan ? $laporan->batas_waktu_pelaporan->format('d/m/Y') : '-'); ?></strong>
            <?php if ($hariTersisa !== null && $laporan->status !== 'dilaporkan'): ?>
                (<?php echo $hariTersisa >= 0 ? 'Sisa ' . e($hariTersisa) . ' hari' : 'Terlambat ' . e(abs($hariTersisa)) . ' hari'; ?>)
            <?php endif; ?>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo e($cetakLaporanRoute); ?>" target="_blank" class="btn btn-dark rounded-3 px-3 fw-semibold shadow-sm">
            <i class="bi bi-printer-fill me-1"></i> Cetak Laporan Audit
        </a>
        <a href="<?php echo e($profilRoute); ?>" class="btn btn-outline-primary rounded-3 px-3 fw-semibold">
            <i class="bi bi-building-gear me-1"></i> Profil &amp; Gambaran Umum
        </a>
        <a href="<?php echo e($lampiranRoute); ?>" class="btn btn-outline-secondary rounded-3 px-3 fw-semibold">
            <i class="bi bi-paperclip me-1"></i> Lampiran (Daftar Hadir, Respon, IUJP)
        </a>
    </div>
</div>

<!-- Checklist Definisi Audit Selesai -->
<?php echo view('partials.perangkat_audit_nav', ['sesi' => $sesi, 'activeStep' => 'laporan'])->render(); ?>

<?php if (! empty($resolverPeringatan)): ?>
<div class="alert alert-warning rounded-4 shadow-sm mb-4 small">
    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Peringatan Kelengkapan Data Laporan (hanya tampil di editor):</div>
    <ul class="mb-0 ps-3">
        <?php foreach ($resolverPeringatan as $pw): ?>
            <li><?php echo e($pw); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card card-custom p-4 mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <h5 class="fw-bold text-slate-800 mb-0">
            <i class="bi bi-clipboard2-check text-primary me-2"></i>Status Kelengkapan Pelaksanaan Audit
        </h5>
        <?php if ($statusSelesai['selesai']): ?>
            <span class="badge bg-success rounded-pill px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i>Audit Dinyatakan Selesai</span>
        <?php else: ?>
            <span class="badge bg-warning text-dark rounded-pill px-3 py-2"><i class="bi bi-hourglass-split me-1"></i>Belum Selesai Sepenuhnya</span>
        <?php endif; ?>
    </div>
    <?php if (! $statusSelesai['selesai']): ?>
        <ul class="small text-muted mb-0 mt-2">
            <?php foreach ($statusSelesai['alasan'] as $al): ?>
                <li><?php echo e($al); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="small text-success mb-0">Seluruh jadwal kegiatan (termasuk Rapat Penutupan) telah terlaksana dan penilaian matriks telah selesai.</p>
    <?php endif; ?>
</div>

<div class="row g-4 mb-4">
    <!-- Metadata Laporan -->
    <div class="col-lg-7">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold text-slate-800 mb-3 border-bottom pb-2">
                <i class="bi bi-info-circle text-primary me-2"></i>Metadata Laporan
            </h5>
            <?php if (! $isReadOnly && $laporan->status === 'draft'): ?>
                <form action="<?php echo e(route('admin.audit-sesi.laporan.metadata', $sesi->id)); ?>" method="POST">
                    <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                    <input type="hidden" name="_method" value="PUT">
            <?php endif; ?>
            <fieldset <?php echo ($isReadOnly || $laporan->status !== 'draft') ? 'disabled' : ''; ?>>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Nomor Laporan</label>
                        <input type="text" name="nomor_laporan" class="form-control font-monospace" value="<?php echo e($laporan->nomor_laporan ?? ''); ?>" placeholder="Contoh: LAP-SMKP/2026/001">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tanggal Laporan</label>
                        <input type="date" name="tanggal_laporan" class="form-control" value="<?php echo e($laporan->tanggal_laporan ? $laporan->tanggal_laporan->format('Y-m-d') : ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Periode Diaudit — Mulai</label>
                        <input type="date" name="periode_diaudit_mulai" class="form-control" value="<?php echo e($laporan->periode_diaudit_mulai ? $laporan->periode_diaudit_mulai->format('Y-m-d') : ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Periode Diaudit — Selesai</label>
                        <input type="date" name="periode_diaudit_selesai" class="form-control" value="<?php echo e($laporan->periode_diaudit_selesai ? $laporan->periode_diaudit_selesai->format('Y-m-d') : ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tempat Penerbitan</label>
                        <input type="text" name="tempat_penerbitan" class="form-control" value="<?php echo e($laporan->tempat_penerbitan ?? ''); ?>" placeholder="Contoh: Jakarta / Site Tambang">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Penanggung Jawab / Ketua Tim</label>
                        <input type="text" name="penanggung_jawab_nama" class="form-control" value="<?php echo e($laporan->penanggung_jawab_nama ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Batas Waktu Pelaporan</label>
                        <input type="date" name="batas_waktu_pelaporan" class="form-control" value="<?php echo e($laporan->batas_waktu_pelaporan ? $laporan->batas_waktu_pelaporan->format('Y-m-d') : ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tanggal Dilaporkan (KaIT / ESDM)</label>
                        <input type="text" class="form-control bg-light" value="<?php echo e($laporan->tanggal_dilaporkan ? $laporan->tanggal_dilaporkan->format('d/m/Y') : 'Belum dilaporkan'); ?>" readonly>
                    </div>
                </div>
            </fieldset>
            <?php if (! $isReadOnly && $laporan->status === 'draft'): ?>
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-primary rounded-pill px-4 btn-sm fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Metadata
                    </button>
                </div>
                </form>
            <?php endif; ?>

            <?php if (! empty($resolverTim)): ?>
                <div class="mt-3 pt-3 border-top small">
                    <div class="fw-bold text-slate-800 mb-2">Tim Auditor (dari Tahap Awal):</div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($resolverTim as $rt): ?>
                            <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                                <strong><?php echo e($rt['label_jabatan']); ?>:</strong> <?php echo e($rt['nama']); ?>
                                <?php if (empty($rt['user_id'])): ?>
                                    <span class="text-warning-emphasis ms-1">(Belum tertaut akun)</span>
                                <?php endif; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Panel Alur Pengesahan & Integritas Snapshot -->
    <div class="col-lg-5">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold text-slate-800 mb-3 border-bottom pb-2">
                <i class="bi bi-diagram-3 text-primary me-2"></i>Alur Pengesahan &amp; Snapshot
            </h5>
            <div class="small mb-3">
                <div>Diajukan: <strong><?php echo e($laporan->pengaju?->name ?? '-'); ?></strong> <?php echo $laporan->tanggal_diajukan ? '(' . e($laporan->tanggal_diajukan->format('d/m/Y H:i')) . ')' : ''; ?></div>
                <div>Disahkan: <strong><?php echo e($laporan->pengesah?->name ?? '-'); ?></strong> <?php echo $laporan->tanggal_pengesahan ? '(' . e($laporan->tanggal_pengesahan->format('d/m/Y H:i')) . ')' : ''; ?></div>
                <?php if ($laporan->catatan_revisi): ?>
                    <div class="mt-2 p-2 bg-light rounded border">
                        <span class="text-muted">Catatan Revisi Terakhir:</span> <?php echo e($laporan->catatan_revisi); ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($integrity['has_snapshot']): ?>
                <div class="p-3 rounded-3 border mb-3 <?php echo $integrity['valid'] ? 'bg-success bg-opacity-10 border-success' : 'bg-danger bg-opacity-10 border-danger'; ?>">
                    <div class="fw-bold small <?php echo $integrity['valid'] ? 'text-success' : 'text-danger'; ?>">
                        <i class="bi <?php echo $integrity['valid'] ? 'bi-shield-check' : 'bi-shield-x'; ?> me-1"></i>
                        Snapshot Revisi #<?php echo e($integrity['revisi_ke']); ?>: <?php echo $integrity['valid'] ? 'Integritas SHA-256 Valid' : 'Integritas Tidak Cocok!'; ?>
                    </div>
                    <div class="font-monospace text-muted small text-break mt-1"><?php echo e($integrity['hash_stored']); ?></div>
                    <?php if (! $isReadOnly): ?>
                        <form action="<?php echo e(route('admin.audit-sesi.laporan.verify-hash', $sesi->id)); ?>" method="POST" class="mt-2">
                            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                            <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                <i class="bi bi-fingerprint me-1"></i> Verifikasi Integritas Hash
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (! $isReadOnly): ?>
                <div class="d-flex flex-column gap-2">
                    <?php if ($laporan->status === 'draft'): ?>
                        <form action="<?php echo e(route('admin.audit-sesi.laporan.submit-review', $sesi->id)); ?>" method="POST" data-confirm="Ajukan laporan audit untuk ditinjau?">
                            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                            <button type="submit" class="btn btn-warning text-dark w-100 rounded-3 fw-semibold">
                                <i class="bi bi-send me-1"></i> Ajukan Tinjauan (Draft → Ditinjau)
                            </button>
                        </form>
                    <?php elseif ($laporan->status === 'ditinjau'): ?>
                        <form action="<?php echo e(route('admin.audit-sesi.laporan.approve', $sesi->id)); ?>" method="POST" data-confirm="Sahkan laporan ini? Snapshot JSON dan hash SHA-256 akan dikunci secara permanen.">
                            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                            <button type="submit" class="btn btn-primary w-100 rounded-3 fw-semibold">
                                <i class="bi bi-patch-check-fill me-1"></i> Sahkan &amp; Kunci Snapshot SHA-256
                            </button>
                        </form>
                    <?php elseif (in_array($laporan->status, ['disahkan', 'didistribusikan'], true)): ?>
                        <form action="<?php echo e(route('admin.audit-sesi.laporan.mark-reported', $sesi->id)); ?>" method="POST" class="d-flex gap-2">
                            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                            <input type="date" name="tanggal_dilaporkan" class="form-control form-control-sm" value="<?php echo e(date('Y-m-d')); ?>" required>
                            <button type="submit" class="btn btn-success btn-sm rounded-3 fw-semibold text-nowrap px-3">
                                <i class="bi bi-check2-all me-1"></i> Tandai Dilaporkan
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($isAdmin && $laporan->status !== 'draft'): ?>
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalRevisiLaporan">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Buka Revisi Baru (Khusus Admin)
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Pratinjau Sampul Laporan (dari LaporanDataResolver::sampul) -->
<?php if (! empty($sampul) && is_array($sampul)): ?>
<div class="card card-custom p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
        <div>
            <h5 class="fw-bold text-slate-800 mb-0">
                <i class="bi bi-file-earmark-text text-primary me-2"></i>Pratinjau Sampul
            </h5>
            <small class="text-muted">Otomatis dari data Master Perusahaan, Master Template (<code>sampul_judul</code>), dan tanggal pelaksanaan sesi audit.</small>
        </div>
        <span class="badge bg-light text-dark border rounded-pill px-3 py-2">A4 Portrait &bull; Arial 18pt / 14pt</span>
    </div>
    <div class="border rounded-3 bg-white p-4 p-md-5 text-center mx-auto" style="max-width: 680px; font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; color: #000000;">
        <div class="fw-bold text-uppercase mb-4" style="font-size: 1.15rem; line-height: 1.55;">
            <?php echo nl2br(e((string) ($sampul['judul'] ?? ''))); ?>
        </div>
        <div class="my-4">
            <div class="fw-bold text-uppercase" style="font-size: 0.98rem; line-height: 1.5;">
                <?php echo e((string) ($sampul['nama_perusahaan'] ?? '')); ?>
            </div>
            <?php if (! empty($sampul['jobsite'])): ?>
                <div class="fw-bold text-uppercase mt-1" style="font-size: 0.98rem;">
                    JOBSITE <?php echo e((string) $sampul['jobsite']); ?>
                </div>
            <?php endif; ?>
            <?php foreach (($sampul['alamat_lines'] ?? []) as $alLine): ?>
                <div class="fw-bold text-uppercase mt-3" style="font-size: 0.92rem; line-height: 1.45;">
                    <?php echo e((string) ($alLine['label'] ?? '')); ?>: <?php echo e((string) ($alLine['nilai'] ?? '')); ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="fw-bold text-uppercase mt-4 pt-2" style="font-size: 0.98rem;">
            <?php echo e((string) ($sampul['tanggal_pelaksanaan'] ?? '')); ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Isian Manual Bab II (Gambaran Umum Bertingkat) & Bab III (Daftar Poin Lingkup Audit) -->
<style nonce="<?php echo e($cspNonce ?? ''); ?>">
    .laporan-word-editor {
        width: 100%;
        font-size: 0.95rem;
        line-height: 1.65;
        padding: 0.75rem 0.95rem;
        tab-size: 4;
        -moz-tab-size: 4;
        resize: vertical;
        background-color: #ffffff;
    }
    .laporan-word-editor--subbab {
        min-height: 210px;
    }
    .laporan-word-editor--subpoin {
        min-height: 165px;
    }
    .js-word-wrap.is-expanded {
        position: fixed;
        inset: 1.5rem;
        z-index: 1060;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        padding: 1.25rem;
        box-shadow: 0 25px 60px rgba(15, 23, 42, 0.35);
        display: flex;
        flex-direction: column;
    }
    .js-word-wrap.is-expanded .laporan-word-editor {
        flex: 1 1 auto;
        min-height: 65vh !important;
        height: 100% !important;
        font-size: 1rem;
    }
</style>
<?php
$guItems = is_array($laporan->gambaran_umum_items) ? $laporan->gambaran_umum_items : [];
$lkItems = is_array($laporan->lingkup_items) ? $laporan->lingkup_items : [];
$canEditBab = (! $isReadOnly && $laporan->status === 'draft');
?>
<div class="card card-custom p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
        <div>
            <h5 class="fw-bold text-slate-800 mb-0">
                <i class="bi bi-list-nested text-primary me-2"></i>Isian Manual Bab II (Gambaran Umum) &amp; Bab III (Lingkup Audit)
            </h5>
            <small class="text-muted">Teks pengantar Bab I–IV otomatis dari Master Template. Lengkapi daftar poin manual Bab II bertingkat dan poin Lingkup Audit Bab III di sini (khusus status Draft).</small>
        </div>
    </div>

    <?php if ($canEditBab): ?>
        <form action="<?php echo e(route('admin.audit-sesi.laporan.konten-bab', $sesi->id)); ?>" method="POST" id="formKontenBab">
            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <fieldset <?php echo $canEditBab ? '' : 'disabled'; ?>>
        <!-- Bab II: Gambaran Umum Bertingkat -->
        <div class="mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <label class="form-label fw-bold text-slate-800 mb-0">
                    <i class="bi bi-building text-primary me-1"></i>Bab II — Poin Gambaran Umum Perusahaan (2.1, 2.2, dst.)
                </label>
                <?php if ($canEditBab): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btnAddGuItem">
                        <i class="bi bi-plus-circle me-1"></i>Tambah Poin Bab II
                    </button>
                <?php endif; ?>
            </div>
            <div id="guContainer" class="d-flex flex-column gap-3">
                <?php if (empty($guItems)): ?>
                    <div class="text-muted small fst-italic js-gu-empty">Belum ada poin Gambaran Umum. Klik "Tambah Poin Bab II" untuk menambahkan.</div>
                <?php else: ?>
                    <?php foreach ($guItems as $gi => $gu): ?>
                        <div class="border rounded-3 p-3 bg-light js-gu-row" data-gu-index="<?php echo e($gi); ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary rounded-pill js-gu-badge">2.<?php echo e($gi + 1); ?></span>
                                <?php if ($canEditBab): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 js-remove-gu">Hapus Poin</button>
                                <?php endif; ?>
                            </div>
                            <div class="mb-2">
                                <input type="text" name="gambaran_umum_items[<?php echo e($gi); ?>][judul]" class="form-control fw-semibold" value="<?php echo e((string) ($gu['judul'] ?? '')); ?>" placeholder="Judul sub-bab (opsional, mis. Domisili &amp; Legalitas Perusahaan)">
                            </div>
                            <div class="mb-3 js-word-wrap">
                                <?php if ($canEditBab): ?>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-2">
                                        <div class="btn-toolbar gap-1 js-word-toolbar" role="toolbar" aria-label="Format teks">
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="indent" title="Tab / Baris pertama masuk (atau tekan tombol Tab)"><i class="bi bi-text-indent-left"></i> Tab</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="outdent" title="Kurangi indentasi (Shift+Tab)"><i class="bi bi-text-indent-right"></i></button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="bullet" title="Daftar Poin (•)"><i class="bi bi-list-ul"></i> Poin</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="number" title="Penomoran Angka (1. 2. 3.)"><i class="bi bi-list-ol"></i> 1.</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="alpha" title="Penomoran Huruf (a. b. c.)">a.</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 fw-bold js-rt-btn" data-rt="bold" title="Tebal (**teks**)">B</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 fst-italic js-rt-btn" data-rt="italic" title="Miring (*teks*)">I</button>
                                        </div>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 js-toggle-expand" title="Perluas / Kecilkan area ketik">
                                            <i class="bi bi-arrows-fullscreen me-1"></i><span>Perluas</span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                                <textarea name="gambaran_umum_items[<?php echo e($gi); ?>][isi]" class="form-control js-word-editor laporan-word-editor laporan-word-editor--subbab" rows="8" placeholder="Uraian sub-bab gambaran umum (tanpa batas karakter; tekan Tab untuk indentasi, Enter melanjutkan poin/nomor)..."><?php echo e((string) ($gu['isi'] ?? '')); ?></textarea>
                            </div>
                            <div class="ps-2 border-start border-3 border-primary-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="fw-semibold text-muted">Sub-Sub Bab (2.<?php echo e($gi + 1); ?>.1, dst. — opsional, tanpa batas karakter)</small>
                                    <?php if ($canEditBab): ?>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold js-add-subpoin">+ Tambah Sub-Sub Bab</button>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex flex-column gap-3 js-subpoin-list">
                                    <?php foreach ((array) ($gu['sub_poin'] ?? []) as $si => $sp): ?>
                                        <div class="border rounded-3 p-3 bg-white js-subpoin-row js-word-wrap">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                <div class="d-flex flex-wrap align-items-center gap-1">
                                                    <span class="badge bg-secondary-subtle text-dark border js-sp-badge">2.<?php echo e($gi + 1); ?>.<?php echo e($si + 1); ?></span>
                                                    <?php if ($canEditBab): ?>
                                                        <div class="btn-toolbar gap-1 js-word-toolbar" role="toolbar">
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="indent" title="Tab / Baris pertama masuk"><i class="bi bi-text-indent-left"></i> Tab</button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="outdent" title="Kurangi indentasi (Shift+Tab)"><i class="bi bi-text-indent-right"></i></button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="bullet" title="Daftar Poin (•)"><i class="bi bi-list-ul"></i> Poin</button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="number" title="Penomoran Angka (1. 2. 3.)"><i class="bi bi-list-ol"></i> 1.</button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 js-rt-btn" data-rt="alpha" title="Penomoran Huruf (a. b. c.)">a.</button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 fw-bold js-rt-btn" data-rt="bold" title="Tebal">B</button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 fst-italic js-rt-btn" data-rt="italic" title="Miring">I</button>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="d-flex align-items-center gap-1">
                                                    <?php if ($canEditBab): ?>
                                                        <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 js-toggle-expand" title="Perluas / Kecilkan area ketik">
                                                            <i class="bi bi-arrows-fullscreen me-1"></i><span>Perluas</span>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2 js-remove-subpoin" title="Hapus sub-sub bab">&times;</button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <textarea name="gambaran_umum_items[<?php echo e($gi); ?>][sub_poin][]" class="form-control js-word-editor laporan-word-editor laporan-word-editor--subpoin" rows="6" placeholder="Isi sub-sub bab (tanpa batas karakter; dukung Tab, poin •, dan penomoran)..."><?php echo e((string) $sp); ?></textarea>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bab III: Daftar Poin Lingkup Audit -->
        <div class="mb-3 pt-3 border-top">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <label class="form-label fw-bold text-slate-800 mb-0">
                    <i class="bi bi-bullseye text-primary me-1"></i>Bab III — Daftar Poin Lingkup Audit (3.1, 3.2, dst.)
                </label>
                <?php if ($canEditBab): ?>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btnAddLingkup">
                            <i class="bi bi-plus-circle me-1"></i>Tambah Poin Bab III
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <div id="lingkupContainer" class="d-flex flex-column gap-2">
                <?php if (empty($lkItems)): ?>
                    <div class="text-muted small fst-italic js-lk-empty">Belum ada poin Lingkup Audit manual. Klik "Tambah Poin Bab III" untuk menambahkan.</div>
                <?php else: ?>
                    <?php foreach ($lkItems as $li => $lk): ?>
                        <div class="input-group js-lk-row">
                            <span class="input-group-text fw-semibold js-lk-badge">3.<?php echo e($li + 1); ?></span>
                            <textarea name="lingkup_items[]" class="form-control" rows="2" style="resize: vertical;" placeholder="Contoh: Kegiatan penambangan / pengolahan / pemeliharaan..."><?php echo e((string) $lk); ?></textarea>
                            <?php if ($canEditBab): ?>
                                <button type="button" class="btn btn-outline-danger js-remove-lk" title="Hapus poin">&times;</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </fieldset>

    <?php if ($canEditBab): ?>
        <div class="text-end mt-3">
            <button type="submit" class="btn btn-primary rounded-pill px-4 btn-sm fw-semibold">
                <i class="bi bi-save me-1"></i>Simpan Isian Bab II &amp; III
            </button>
        </div>
        </form>
    <?php endif; ?>
</div>

<?php if ($canEditBab): ?>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
document.addEventListener('DOMContentLoaded', function () {
    var guContainer = document.getElementById('guContainer');
    var lkContainer = document.getElementById('lingkupContainer');
    var btnAddGu = document.getElementById('btnAddGuItem');
    var btnAddLk = document.getElementById('btnAddLingkup');
    var btnCopyRencana = document.getElementById('btnCopyRencanaLingkup');

    function buildWordToolbarHtml() {
        return '<div class="btn-toolbar gap-1 js-word-toolbar" role="toolbar" aria-label="Format teks">' +
            '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-rt-btn" data-rt="indent" title="Tab / Baris pertama masuk (atau tekan tombol Tab)"><i class="bi bi-text-indent-left"></i> Tab</button>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-rt-btn" data-rt="outdent" title="Kurangi indentasi (Shift+Tab)"><i class="bi bi-text-indent-right"></i></button>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-rt-btn" data-rt="bullet" title="Daftar Poin (•)"><i class="bi bi-list-ul"></i> Poin</button>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-rt-btn" data-rt="number" title="Penomoran Angka (1. 2. 3.)"><i class="bi bi-list-ol"></i> 1.</button>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-rt-btn" data-rt="alpha" title="Penomoran Huruf (a. b. c.)">a.</button>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 fw-bold js-rt-btn" data-rt="bold" title="Tebal (**teks**)">B</button>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 fst-italic js-rt-btn" data-rt="italic" title="Miring (*teks*)">I</button>' +
        '</div>';
    }

    function applyLineTransform(ta, transformer) {
        var val = ta.value;
        var start = ta.selectionStart;
        var end = ta.selectionEnd;
        var lineStart = val.lastIndexOf('\n', start - 1) + 1;
        var lineEnd = val.indexOf('\n', end);
        if (lineEnd === -1) lineEnd = val.length;
        var block = val.slice(lineStart, lineEnd);
        var lines = block.split('\n');
        var nextLines = lines.map(function (ln, i) { return transformer(ln, i); });
        var replaced = nextLines.join('\n');
        ta.value = val.slice(0, lineStart) + replaced + val.slice(lineEnd);
        ta.focus();
        ta.setSelectionRange(lineStart, lineStart + replaced.length);
    }

    function applyWordAction(ta, action) {
        if (!ta) return;
        var val = ta.value;
        var start = ta.selectionStart;
        var end = ta.selectionEnd;

        if (action === 'indent') {
            if (start === end) {
                ta.value = val.slice(0, start) + '\t' + val.slice(end);
                ta.focus();
                ta.setSelectionRange(start + 1, start + 1);
            } else {
                applyLineTransform(ta, function (ln) { return '\t' + ln; });
            }
        } else if (action === 'outdent') {
            applyLineTransform(ta, function (ln) {
                if (ln.indexOf('\t') === 0) return ln.slice(1);
                if (ln.indexOf('    ') === 0) return ln.slice(4);
                return ln;
            });
        } else if (action === 'bullet') {
            applyLineTransform(ta, function (ln) {
                var clean = ln.replace(/^(\t*)(?:•\s+|-\s+|[0-9]{1,3}[\.\)]\s+|[a-zA-Z][\.\)]\s+)?/, '$1');
                return clean.replace(/^(\t*)/, '$1• ');
            });
        } else if (action === 'number') {
            applyLineTransform(ta, function (ln, i) {
                var clean = ln.replace(/^(\t*)(?:•\s+|-\s+|[0-9]{1,3}[\.\)]\s+|[a-zA-Z][\.\)]\s+)?/, '$1');
                return clean.replace(/^(\t*)/, '$1' + (i + 1) + '. ');
            });
        } else if (action === 'alpha') {
            applyLineTransform(ta, function (ln, i) {
                var clean = ln.replace(/^(\t*)(?:•\s+|-\s+|[0-9]{1,3}[\.\)]\s+|[a-zA-Z][\.\)]\s+)?/, '$1');
                var letter = String.fromCharCode(97 + (i % 26));
                return clean.replace(/^(\t*)/, '$1' + letter + '. ');
            });
        } else if (action === 'bold' || action === 'italic') {
            var mark = action === 'bold' ? '**' : '*';
            var sel = val.slice(start, end) || 'teks';
            ta.value = val.slice(0, start) + mark + sel + mark + val.slice(end);
            ta.focus();
            ta.setSelectionRange(start + mark.length, start + mark.length + sel.length);
        }
    }

    function reindexGu() {
        var rows = guContainer.querySelectorAll('.js-gu-row');
        rows.forEach(function (row, idx) {
            row.setAttribute('data-gu-index', String(idx));
            var badge = row.querySelector('.js-gu-badge');
            if (badge) badge.textContent = '2.' + (idx + 1);
            var judulInp = row.querySelector('input[name*="[judul]"]');
            if (judulInp) judulInp.name = 'gambaran_umum_items[' + idx + '][judul]';
            var isiTa = row.querySelector('textarea[name*="[isi]"]');
            if (isiTa) isiTa.name = 'gambaran_umum_items[' + idx + '][isi]';
            row.querySelectorAll('.js-subpoin-row').forEach(function (spRow, sIdx) {
                var spBadge = spRow.querySelector('.js-sp-badge');
                if (spBadge) spBadge.textContent = '2.' + (idx + 1) + '.' + (sIdx + 1);
                var spTa = spRow.querySelector('textarea[name*="[sub_poin]"]');
                if (spTa) spTa.name = 'gambaran_umum_items[' + idx + '][sub_poin][]';
            });
        });
    }

    function reindexLk() {
        var rows = lkContainer.querySelectorAll('.js-lk-row');
        rows.forEach(function (row, idx) {
            var badge = row.querySelector('.js-lk-badge');
            if (badge) badge.textContent = '3.' + (idx + 1);
        });
    }

    function appendSubPoin(row, val) {
        var idx = parseInt(row.getAttribute('data-gu-index') || '0', 10);
        var list = row.querySelector('.js-subpoin-list');
        if (!list) return;
        var sIdx = list.querySelectorAll('.js-subpoin-row').length;
        var wrap = document.createElement('div');
        wrap.className = 'border rounded-3 p-3 bg-white js-subpoin-row js-word-wrap';
        wrap.innerHTML =
            '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">' +
                '<div class="d-flex flex-wrap align-items-center gap-1">' +
                    '<span class="badge bg-secondary-subtle text-dark border js-sp-badge">2.' + (idx + 1) + '.' + (sIdx + 1) + '</span>' +
                    buildWordToolbarHtml() +
                '</div>' +
                '<div class="d-flex align-items-center gap-1">' +
                    '<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 js-toggle-expand" title="Perluas / Kecilkan area ketik"><i class="bi bi-arrows-fullscreen me-1"></i><span>Perluas</span></button>' +
                    '<button type="button" class="btn btn-outline-danger btn-sm py-1 px-2 js-remove-subpoin" title="Hapus sub-sub bab">&times;</button>' +
                '</div>' +
            '</div>' +
            '<textarea name="gambaran_umum_items[' + idx + '][sub_poin][]" class="form-control js-word-editor laporan-word-editor laporan-word-editor--subpoin" rows="6" placeholder="Isi sub-sub bab (tanpa batas karakter; dukung Tab, poin •, dan penomoran)..."></textarea>';
        var ta = wrap.querySelector('textarea');
        if (ta) ta.value = val || '';
        list.appendChild(wrap);
    }

    function appendGuRow() {
        var empty = guContainer.querySelector('.js-gu-empty');
        if (empty) empty.remove();
        var idx = guContainer.querySelectorAll('.js-gu-row').length;
        var div = document.createElement('div');
        div.className = 'border rounded-3 p-3 bg-light js-gu-row';
        div.setAttribute('data-gu-index', String(idx));
        div.innerHTML =
            '<div class="d-flex justify-content-between align-items-center mb-2">' +
                '<span class="badge bg-primary rounded-pill js-gu-badge">2.' + (idx + 1) + '</span>' +
                '<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 js-remove-gu">Hapus Poin</button>' +
            '</div>' +
            '<div class="mb-2">' +
                '<input type="text" name="gambaran_umum_items[' + idx + '][judul]" class="form-control fw-semibold" placeholder="Judul sub-bab (opsional, mis. Domisili & Legalitas Perusahaan)">' +
            '</div>' +
            '<div class="mb-3 js-word-wrap">' +
                '<div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-2">' +
                    buildWordToolbarHtml() +
                    '<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 js-toggle-expand" title="Perluas / Kecilkan area ketik"><i class="bi bi-arrows-fullscreen me-1"></i><span>Perluas</span></button>' +
                '</div>' +
                '<textarea name="gambaran_umum_items[' + idx + '][isi]" class="form-control js-word-editor laporan-word-editor laporan-word-editor--subbab" rows="8" placeholder="Uraian sub-bab gambaran umum (tanpa batas karakter; tekan Tab untuk indentasi, Enter melanjutkan poin/nomor)..."></textarea>' +
            '</div>' +
            '<div class="ps-2 border-start border-3 border-primary-subtle">' +
                '<div class="d-flex justify-content-between align-items-center mb-2">' +
                    '<small class="fw-semibold text-muted">Sub-Sub Bab (opsional, tanpa batas karakter)</small>' +
                    '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold js-add-subpoin">+ Tambah Sub-Sub Bab</button>' +
                '</div>' +
                '<div class="d-flex flex-column gap-3 js-subpoin-list"></div>' +
            '</div>';
        guContainer.appendChild(div);
    }

    function appendLkRow(val) {
        var empty = lkContainer.querySelector('.js-lk-empty');
        if (empty) empty.remove();
        var idx = lkContainer.querySelectorAll('.js-lk-row').length;
        var wrap = document.createElement('div');
        wrap.className = 'input-group js-lk-row';
        var span = document.createElement('span');
        span.className = 'input-group-text fw-semibold js-lk-badge';
        span.textContent = '3.' + (idx + 1);
        var inp = document.createElement('textarea');
        inp.name = 'lingkup_items[]';
        inp.className = 'form-control';
        inp.rows = 2;
        inp.style.resize = 'vertical';
        inp.placeholder = 'Contoh: Kegiatan penambangan / pengolahan / pemeliharaan...';
        inp.value = val || '';
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-outline-danger js-remove-lk';
        btn.textContent = '\u00d7';
        wrap.appendChild(span);
        wrap.appendChild(inp);
        wrap.appendChild(btn);
        lkContainer.appendChild(wrap);
    }

    // Toggle Perluas / Mode Fokus untuk area ketik Sub-Bab & Sub-Sub Bab
    guContainer.addEventListener('click', function (e) {
        var expBtn = e.target.closest('.js-toggle-expand');
        if (!expBtn) return;
        var wrap = expBtn.closest('.js-word-wrap');
        if (!wrap) return;
        var expanded = wrap.classList.toggle('is-expanded');
        var icon = expBtn.querySelector('i');
        var label = expBtn.querySelector('span');
        if (icon) icon.className = expanded ? 'bi bi-fullscreen-exit me-1' : 'bi bi-arrows-fullscreen me-1';
        if (label) label.textContent = expanded ? 'Kecilkan' : 'Perluas';
        if (expanded) {
            var ta = wrap.querySelector('textarea.js-word-editor');
            if (ta) ta.focus();
        }
    });

    // Tekan Escape untuk keluar dari Mode Fokus (Perluas)
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var expandedWrap = guContainer.querySelector('.js-word-wrap.is-expanded');
        if (!expandedWrap) return;
        expandedWrap.classList.remove('is-expanded');
        var expBtn = expandedWrap.querySelector('.js-toggle-expand');
        if (expBtn) {
            var icon = expBtn.querySelector('i');
            var label = expBtn.querySelector('span');
            if (icon) icon.className = 'bi bi-arrows-fullscreen me-1';
            if (label) label.textContent = 'Perluas';
        }
    });

    if (btnAddGu) btnAddGu.addEventListener('click', appendGuRow);
    if (btnAddLk) btnAddLk.addEventListener('click', function () { appendLkRow(''); });

    guContainer.addEventListener('click', function (e) {
        var rtBtn = e.target.closest('.js-rt-btn');
        if (rtBtn) {
            var wrap = rtBtn.closest('.js-word-wrap');
            var ta = wrap ? wrap.querySelector('textarea.js-word-editor') : null;
            applyWordAction(ta, rtBtn.getAttribute('data-rt'));
            return;
        }
        if (e.target.classList.contains('js-remove-gu')) {
            var row = e.target.closest('.js-gu-row');
            if (row) { row.remove(); reindexGu(); }
        } else if (e.target.classList.contains('js-add-subpoin')) {
            var row = e.target.closest('.js-gu-row');
            if (row) appendSubPoin(row, '');
        } else if (e.target.classList.contains('js-remove-subpoin')) {
            var spRow = e.target.closest('.js-subpoin-row');
            if (spRow) { spRow.remove(); reindexGu(); }
        }
    });

    // Dukungan tombol Tab, Shift+Tab, dan auto-lanjut daftar saat Enter di textarea editor
    guContainer.addEventListener('keydown', function (e) {
        var ta = e.target;
        if (!ta || !ta.classList || !ta.classList.contains('js-word-editor')) return;

        if (e.key === 'Tab') {
            e.preventDefault();
            applyWordAction(ta, e.shiftKey ? 'outdent' : 'indent');
        } else if (e.key === 'Enter' && !e.shiftKey) {
            var val = ta.value;
            var pos = ta.selectionStart;
            if (pos !== ta.selectionEnd) return;
            var lineStart = val.lastIndexOf('\n', pos - 1) + 1;
            var curLine = val.slice(lineStart, pos);

            var mBullet = curLine.match(/^(\t*)(•|-)\s+(.*)$/);
            var mNum = curLine.match(/^(\t*)(\d{1,3})([\.\)])\s+(.*)$/);
            var mAlpha = curLine.match(/^(\t*)([a-zA-Z])([\.\)])\s+(.*)$/);

            if (mBullet) {
                e.preventDefault();
                if (mBullet[3].trim() === '') {
                    ta.value = val.slice(0, lineStart) + val.slice(pos);
                    ta.setSelectionRange(lineStart, lineStart);
                } else {
                    var ins = '\n' + mBullet[1] + mBullet[2] + ' ';
                    ta.value = val.slice(0, pos) + ins + val.slice(pos);
                    ta.setSelectionRange(pos + ins.length, pos + ins.length);
                }
            } else if (mNum) {
                e.preventDefault();
                if (mNum[4].trim() === '') {
                    ta.value = val.slice(0, lineStart) + val.slice(pos);
                    ta.setSelectionRange(lineStart, lineStart);
                } else {
                    var nextNum = parseInt(mNum[2], 10) + 1;
                    var insNum = '\n' + mNum[1] + nextNum + mNum[3] + ' ';
                    ta.value = val.slice(0, pos) + insNum + val.slice(pos);
                    ta.setSelectionRange(pos + insNum.length, pos + insNum.length);
                }
            } else if (mAlpha) {
                e.preventDefault();
                if (mAlpha[4].trim() === '') {
                    ta.value = val.slice(0, lineStart) + val.slice(pos);
                    ta.setSelectionRange(lineStart, lineStart);
                } else {
                    var code = mAlpha[2].charCodeAt(0);
                    var nextChar = String.fromCharCode(code + 1);
                    var insAlp = '\n' + mAlpha[1] + nextChar + mAlpha[3] + ' ';
                    ta.value = val.slice(0, pos) + insAlp + val.slice(pos);
                    ta.setSelectionRange(pos + insAlp.length, pos + insAlp.length);
                }
            }
        }
    });

    lkContainer.addEventListener('click', function (e) {
        if (e.target.classList.contains('js-remove-lk')) {
            var row = e.target.closest('.js-lk-row');
            if (row) { row.remove(); reindexLk(); }
        }
    });
});
</script>
<?php endif; ?>

<!-- Bab VI (Checklist 5 Butir Lampiran) & Bab VII (Halaman Penutup) -->
<?php
$checkedLampiran = is_array($laporan->lampiran_checklist) ? $laporan->lampiran_checklist : [];
?>
<div class="card card-custom p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
        <div>
            <h5 class="fw-bold text-slate-800 mb-0">
                <i class="bi bi-check2-square text-primary me-2"></i>Bab VI (Checklist Lampiran) &amp; Bab VII (Halaman Penutup)
            </h5>
            <small class="text-muted">Pilih 5 butir lampiran yang disertakan pada laporan serta lengkapi tempat dan tanggal penandatanganan penutup (khusus status Draft).</small>
        </div>
    </div>

    <?php if ($canEditBab): ?>
        <form action="<?php echo e(route('admin.audit-sesi.laporan.penutup-lampiran', $sesi->id)); ?>" method="POST">
            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <fieldset <?php echo $canEditBab ? '' : 'disabled'; ?>>
        <div class="row g-4">
            <div class="col-lg-7">
                <label class="form-label fw-bold text-slate-800 mb-2">
                    <i class="bi bi-paperclip text-primary me-1"></i>Bab VI — Checklist 5 Butir Lampiran
                </label>
                <div class="d-flex flex-column gap-2">
                    <?php foreach (\App\Models\AuditLaporan::LAMPIRAN_CHECKLIST_ITEMS as $lKey => $lLabel): ?>
                        <?php $isChecked = in_array($lKey, $checkedLampiran, true); ?>
                        <div class="form-check border rounded-3 px-4 py-2 bg-light">
                            <input class="form-check-input" type="checkbox" name="lampiran_checklist[]" value="<?php echo e($lKey); ?>" id="chkLampiran_<?php echo e($lKey); ?>" <?php echo $isChecked ? 'checked' : ''; ?>>
                            <label class="form-check-label small fw-semibold text-slate-800" for="chkLampiran_<?php echo e($lKey); ?>">
                                <?php echo e($lLabel); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <label class="form-label fw-bold text-slate-800 mb-2">
                    <i class="bi bi-pen text-primary me-1"></i>Bab VII — Tempat &amp; Tanggal Penutup
                </label>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tempat Penandatanganan</label>
                    <input type="text" name="tempat_penutup" class="form-control" maxlength="100" value="<?php echo e($laporan->tempat_penutup ?? ''); ?>" placeholder="Contoh: Site Tambang / Jakarta">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tanggal Penutup</label>
                    <input type="date" name="tanggal_penutup" class="form-control" value="<?php echo e($laporan->tanggal_penutup ? $laporan->tanggal_penutup->format('Y-m-d') : ''); ?>">
                </div>
                <small class="text-muted">Daftar tim penandatangan pada Halaman Penutup diambil otomatis dari Tim Auditor Tahap Awal.</small>
            </div>
        </div>
    </fieldset>

    <?php if ($canEditBab): ?>
        <div class="text-end mt-3">
            <button type="submit" class="btn btn-primary rounded-pill px-4 btn-sm fw-semibold">
                <i class="bi bi-save me-1"></i>Simpan Lampiran &amp; Penutup
            </button>
        </div>
        </form>
    <?php endif; ?>
</div>

<!-- Status & Verifikasi Tanda Tangan Tim Penandatangan (Fase M6) -->
<?php
$penandatanganList = isset($penandatanganList) && is_array($penandatanganList) ? $penandatanganList : [];
$tandaTanganAktif = isset($tandaTanganAktif) ? $tandaTanganAktif : collect();
$currentUser = auth()->user();
$isCurrentUserSigner = false;
foreach ($penandatanganList as $pItem) {
    if ((int) ($pItem['user_id'] ?? 0) === (int) ($currentUser?->id ?? 0)) {
        $isCurrentUserSigner = true;
        break;
    }
}
?>
<?php if (! $isReadOnly): ?>
<div class="card card-custom p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
        <div>
            <h5 class="fw-bold text-slate-800 mb-0">
                <i class="bi bi-patch-check text-primary me-2"></i>Verifikasi Tanda Tangan Tim Penandatangan
            </h5>
            <small class="text-muted">Seluruh penandatangan tertaut akun wajib memverifikasi tanda tangan (dengan password akun) sebelum laporan diajukan ke status Ditinjau. Perubahan isi draft membatalkan tanda tangan otomatis.</small>
        </div>
        <a href="<?php echo e(route('profile.show')); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-person-badge me-1"></i>Kelola Foto TTD Saya
        </a>
    </div>

    <?php if (empty($penandatanganList)): ?>
        <div class="alert alert-light border small mb-0">
            <i class="bi bi-info-circle text-primary me-1"></i>
            Belum ada anggota tim auditor yang tertaut ke akun penandatangan (<code>admin</code> / <code>auditor_smkp</code>) pada Dokumen Tahap Awal.
        </div>
    <?php else: ?>
        <div class="table-responsive mb-3">
            <table class="table table-sm table-bordered align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Nama Penandatangan</th>
                        <th style="width: 150px;">Jabatan</th>
                        <th style="width: 210px;">Status Tanda Tangan</th>
                        <th style="width: 170px;">Waktu Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($penandatanganList as $pItem): ?>
                        <?php
                        $uid = (int) ($pItem['user_id'] ?? 0);
                        $ttdRec = $tandaTanganAktif->get($uid);
                        $hashValid = $ttdRec && ($draftContentHash === null || $ttdRec->content_hash_sha256 === $draftContentHash);
                        ?>
                        <tr>
                            <td class="fw-semibold"><?php echo e((string) ($pItem['nama'] ?? '-')); ?></td>
                            <td><?php echo e((string) ($pItem['label_jabatan'] ?? 'Auditor')); ?></td>
                            <td>
                                <?php if ($hashValid): ?>
                                    <span class="badge bg-success rounded-pill px-3 py-1"><i class="bi bi-check-circle-fill me-1"></i>Sudah Ditandatangani</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1"><i class="bi bi-clock me-1"></i>Belum Ditandatangani</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted">
                                <?php echo $hashValid && $ttdRec->signed_at ? e($ttdRec->signed_at->format('d/m/Y H:i')) : '-'; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($laporan->status === 'draft' && $isCurrentUserSigner): ?>
            <form action="<?php echo e(route('admin.audit-sesi.laporan.sign', $sesi->id)); ?>" method="POST" class="border rounded-3 p-3 bg-light">
                <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                <div class="row g-2 align-items-end">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold mb-1">Verifikasi Ulang Password Akun Anda untuk Menandatangani</label>
                        <input type="password" name="password" class="form-control form-control-sm" placeholder="Masukkan password akun Anda..." autocomplete="current-password" required>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">
                            <i class="bi bi-pen-fill me-1"></i>Tanda Tangani Laporan
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Informasi Template Narasi (teks_override dinonaktifkan sejak Revisi M2) -->
<?php if (! $isReadOnly): ?>
<div class="alert alert-light border small d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <i class="bi bi-lock-fill text-primary me-1"></i>
        <strong>Teks Template Narasi Terkunci Per Laporan:</strong>
        Seluruh teks template bab (Sampul, Latar Belakang, Pengantar Gambaran Umum, Lingkup, Pelaksanaan, Hasil Audit, Tingkat Pencapaian, dan Penutup) diisi otomatis dari <em>Master Template Laporan</em> dan hanya dapat diubah oleh Administrator.
    </div>
    <?php if (auth()->user()?->role === 'admin'): ?>
        <a href="<?php echo e(route('admin.master-template-laporan.index')); ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-sliders me-1"></i>Kelola Master Template
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Distribusi & Penyampaian Laporan -->
<div class="card card-custom p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
        <h5 class="fw-bold text-slate-800 mb-0">
            <i class="bi bi-envelope-paper text-primary me-2"></i>Catatan Distribusi &amp; Penyampaian Laporan
        </h5>
        <?php if (! $isReadOnly && $laporan->isDisahkanAtauLebih()): ?>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAddDistribusi">
                <i class="bi bi-plus-lg me-1"></i> Catat Distribusi
            </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Penerima</th>
                    <th>Kategori</th>
                    <th>Metode &amp; No. Tanda Terima</th>
                    <th>Bukti</th>
                    <?php if (! $isReadOnly): ?><th class="text-end">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($laporan->distribusis->isNotEmpty()): ?>
                    <?php foreach ($laporan->distribusis as $d): ?>
                        <tr>
                            <td><?php echo e($d->tanggal_distribusi ? $d->tanggal_distribusi->format('d/m/Y') : '-'); ?></td>
                            <td>
                                <div class="fw-bold"><?php echo e($d->penerima_nama); ?></div>
                                <div class="text-muted"><?php echo e(implode(' — ', array_filter([$d->penerima_jabatan, $d->penerima_instansi]))); ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border rounded-pill px-2 py-1"><?php echo e($d->jenis_penerima_label); ?></span></td>
                            <td>
                                <div><?php echo e($d->metode_label); ?></div>
                                <?php if ($d->nomor_tanda_terima): ?>
                                    <div class="text-muted font-monospace"><?php echo e($d->nomor_tanda_terima); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($d->bukti_url): ?>
                                    <a href="<?php echo e($d->bukti_url); ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0">
                                        <i class="bi bi-file-earmark-arrow-down me-1"></i>Lihat
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <?php if (! $isReadOnly): ?>
                                <td class="text-end">
                                    <form action="<?php echo e(route('admin.audit-sesi.laporan.distribusi.destroy', [$sesi->id, $d->id])); ?>" method="POST" class="d-inline" data-confirm="Hapus catatan distribusi ini?">
                                        <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="btn btn-sm btn-light rounded-circle"><i class="bi bi-trash-fill text-danger"></i></button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo $isReadOnly ? 5 : 6; ?>" class="text-center py-4 text-muted">
                            <?php echo $laporan->isDisahkanAtauLebih() ? 'Belum ada catatan distribusi laporan.' : 'Distribusi dapat dicatat setelah laporan berstatus Disahkan.'; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Status Pelaksanaan Jadwal Audit -->
<?php if (isset($kelengkapanDokumen)): ?>
<div class="card card-custom p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
        <div>
            <h5 class="fw-bold text-slate-800 mb-0">
                <i class="bi bi-folder-check text-primary me-2"></i>Checklist Kelengkapan Dokumen Wajib Audit (Slide 17)
            </h5>
            <small class="text-muted">RKAB, SOP Audit, Manual SMKP, dan Formulir Audit.</small>
        </div>
        <?php if (! $isReadOnly): ?>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAddDokumenAcuan">
                <i class="bi bi-upload me-1"></i> Unggah Dokumen Acuan
            </button>
        <?php endif; ?>
    </div>
    <div class="row g-2 mb-3 small">
        <?php foreach ($kelengkapanDokumen as $kd): ?>
            <div class="col-md-6 col-lg-4">
                <div class="p-2 rounded-3 border d-flex align-items-center gap-2 <?php echo $kd['tersedia'] ? 'bg-success bg-opacity-10 border-success' : 'bg-light'; ?>">
                    <i class="bi <?php echo $kd['tersedia'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted'; ?> fs-5"></i>
                    <div>
                        <div class="fw-bold text-slate-800"><?php echo e($kd['label']); ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;"><?php echo e($kd['keterangan']); ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($sesi->dokumenAcuans->isNotEmpty()): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Jenis</th>
                        <th>Judul &amp; Nomor</th>
                        <th>Tanggal</th>
                        <th>Berkas</th>
                        <?php if (! $isReadOnly): ?><th class="text-end">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sesi->dokumenAcuans as $doc): ?>
                        <tr>
                            <td><span class="badge bg-light text-dark border rounded-pill px-2 py-1"><?php echo e($doc->jenis_label); ?></span></td>
                            <td>
                                <div class="fw-bold"><?php echo e($doc->judul); ?></div>
                                <?php if ($doc->nomor_dokumen): ?><div class="text-muted font-monospace"><?php echo e($doc->nomor_dokumen); ?></div><?php endif; ?>
                            </td>
                            <td><?php echo e($doc->tanggal_dokumen ? $doc->tanggal_dokumen->format('d/m/Y') : '-'); ?></td>
                            <td>
                                <?php if ($doc->file_url): ?>
                                    <a href="<?php echo e($doc->file_url); ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0">Lihat</a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <?php if (! $isReadOnly): ?>
                                <td class="text-end">
                                    <form action="<?php echo e(route('admin.audit-sesi.laporan.dokumen-acuan.destroy', [$sesi->id, $doc->id])); ?>" method="POST" class="d-inline" data-confirm="Hapus dokumen acuan ini?">
                                        <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="btn btn-sm btn-light rounded-circle"><i class="bi bi-trash-fill text-danger"></i></button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (! $isReadOnly): ?>
<div class="modal fade" id="modalAddDokumenAcuan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-slate-800"><i class="bi bi-upload text-primary me-2"></i>Unggah Dokumen Acuan Audit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo e(route('admin.audit-sesi.laporan.dokumen-acuan.store', $sesi->id)); ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Jenis Dokumen <span class="text-danger">*</span></label>
                        <select name="jenis_dokumen" class="form-select" required>
                            <?php foreach (\App\Models\AuditDokumenAcuan::JENIS_OPTIONS as $jdKey => $jdLabel): ?>
                                <option value="<?php echo e($jdKey); ?>"><?php echo e($jdLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Judul Dokumen <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold">Nomor Dokumen</label>
                            <input type="text" name="nomor_dokumen" class="form-control">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Tanggal Dokumen</label>
                            <input type="date" name="tanggal_dokumen" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Berkas (PDF/JPG/PNG, maks 5 MB)</label>
                        <input type="file" name="berkas" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <div>
                        <label class="form-label small fw-bold">Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Dokumen</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Catat Distribusi -->
<?php if (! $isReadOnly && $laporan->isDisahkanAtauLebih()): ?>
<div class="modal fade" id="modalAddDistribusi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-slate-800"><i class="bi bi-envelope-paper-fill text-primary me-2"></i>Catat Distribusi Laporan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo e(route('admin.audit-sesi.laporan.distribusi.store', $sesi->id)); ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                <div class="modal-body py-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nama Penerima <span class="text-danger">*</span></label>
                            <input type="text" name="penerima_nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Jabatan Penerima</label>
                            <input type="text" name="penerima_jabatan" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Instansi / Unit</label>
                            <input type="text" name="penerima_instansi" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kategori Penerima <span class="text-danger">*</span></label>
                            <select name="jenis_penerima" class="form-select" required>
                                <?php foreach (\App\Models\AuditLaporanDistribusi::JENIS_PENERIMA_OPTIONS as $jpKey => $jpLabel): ?>
                                    <option value="<?php echo e($jpKey); ?>"><?php echo e($jpLabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Tanggal Distribusi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_distribusi" class="form-control" value="<?php echo e(date('Y-m-d')); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Metode <span class="text-danger">*</span></label>
                            <select name="metode" class="form-select" required>
                                <?php foreach (\App\Models\AuditLaporanDistribusi::METODE_OPTIONS as $mKey => $mLabel): ?>
                                    <option value="<?php echo e($mKey); ?>"><?php echo e($mLabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">No. Tanda Terima</label>
                            <input type="text" name="nomor_tanda_terima" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Unggah Bukti Distribusi (PDF/JPG/PNG, maks. 5 MB)</label>
                            <input type="file" name="bukti" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Catatan</label>
                            <textarea name="catatan" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Distribusi</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Revisi Laporan (Khusus Admin) -->
<?php if ($isAdmin && $laporan->status !== 'draft'): ?>
<div class="modal fade" id="modalRevisiLaporan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-arrow-counterclockwise me-2"></i>Buka Revisi Laporan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo e(route('admin.audit-sesi.laporan.reopen-revision', $sesi->id)); ?>" method="POST">
                <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                <div class="modal-body py-3">
                    <p class="small text-muted">Status laporan akan kembali ke <strong>Draft</strong> dengan nomor revisi bertambah (+1). Seluruh snapshot pengesahan sebelumnya tetap tersimpan utuh sebagai jejak audit.</p>
                    <label class="form-label small fw-bold">Alasan / Catatan Revisi <span class="text-danger">*</span></label>
                    <textarea name="catatan_revisi" class="form-control" rows="3" required placeholder="Jelaskan alasan pembukaan revisi..."></textarea>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Buka Revisi</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
