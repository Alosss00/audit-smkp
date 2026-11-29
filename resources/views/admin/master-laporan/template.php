<?php
$title = 'Master Template Narasi Laporan — SMKP Minerba';
ob_start();
?>

<div class="mb-4">
    <h4 class="fw-bold text-slate-800 mb-1">
        <i class="bi bi-file-earmark-richtext me-2 text-primary"></i>Master Template Narasi Laporan Audit
    </h4>
    <p class="text-muted mb-0 small">Kelola template teks bawaan untuk seluruh bagian Laporan Audit Internal SMKP. Teks template tidak dapat diubah per laporan; hanya placeholder pada daftar putih di bawah ini yang diproses.</p>
</div>

<div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
    <div class="d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
        <div class="small">
            <div class="fw-bold mb-1">Peringatan Verifikasi Rujukan Regulasi (<code>latar_belakang_1</code>)</div>
            Nomor Kepdirjen pada teks bawaan <code>latar_belakang_1</code> tertulis <strong>185.K/30/DJB/2019</strong>, yang berbeda dari nomor yang dikutip di dokumen materi/regulasi lain (<strong>185.K/37.04/DJB/2019</strong>). Administrator wajib memverifikasi kebenaran nomor regulasi tersebut sebelum menyetujui/memakai template.
        </div>
    </div>
</div>

<div class="card card-custom p-3 mb-4 bg-light border">
    <div class="fw-bold small text-slate-800 mb-2"><i class="bi bi-code-square text-primary me-1"></i>Daftar Putih Placeholder yang Diizinkan:</div>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($allowedPlaceholders as $pKey => $pDesc): ?>
            <span class="badge bg-white text-dark border rounded-pill px-3 py-1" title="<?php echo e($pDesc); ?>">
                <code>{{<?php echo e($pKey); ?>}}</code>
            </span>
        <?php endforeach; ?>
    </div>
</div>

<div class="d-flex flex-column gap-4">
    <?php foreach ($items as $item): ?>
        <div class="card card-custom p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
                <div>
                    <span class="badge bg-light text-dark border font-monospace me-2"><?php echo e($item->bagian); ?></span>
                    <strong class="text-slate-800"><?php echo e($item->judul); ?></strong>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($item->is_verified): ?>
                        <span class="badge bg-primary rounded-pill px-3 py-1"><i class="bi bi-patch-check-fill me-1"></i>Terverifikasi</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark rounded-pill px-3 py-1"><i class="bi bi-clock me-1"></i>Belum Diverifikasi</span>
                    <?php endif; ?>
                    <form action="<?php echo e(route('admin.master-template-laporan.toggle-verify', $item->id)); ?>" method="POST" class="d-inline">
                        <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                        <input type="hidden" name="_method" value="PATCH">
                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                            <?php echo $item->is_verified ? 'Batalkan Verifikasi' : 'Verifikasi Template'; ?>
                        </button>
                    </form>
                    <?php if (in_array($item->bagian, $defaultBagianKeys ?? [], true)): ?>
                        <form action="<?php echo e(route('admin.master-template-laporan.reset', $item->id)); ?>" method="POST" class="d-inline js-confirm-reset" data-confirm="Kembalikan template '<?php echo e($item->bagian); ?>' ke teks bawaan materi? Status verifikasi akan disetel ulang.">
                            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset ke bawaan
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <form action="<?php echo e(route('admin.master-template-laporan.update', $item->id)); ?>" method="POST">
                <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="_method" value="PUT">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Judul Bagian</label>
                        <input type="text" name="judul" class="form-control" value="<?php echo e($item->judul); ?>" required>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="tplActive<?php echo e($item->id); ?>" value="1" <?php echo $item->is_active ? 'checked' : ''; ?>>
                            <label class="form-check-label small fw-bold" for="tplActive<?php echo e($item->id); ?>">Aktif</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Isi Template Narasi</label>
                        <textarea name="isi_template" class="form-control font-monospace small" rows="5" required><?php echo e($item->isi_template); ?></textarea>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary rounded-pill px-4 btn-sm fw-semibold">
                            <i class="bi bi-save me-1"></i> Simpan Template
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<script nonce="<?php echo e($cspNonce ?? ''); ?>">
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form.js-confirm-reset').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Reset template ke teks bawaan?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
</script>

<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
