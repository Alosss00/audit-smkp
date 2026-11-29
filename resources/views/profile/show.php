<?php
$title = 'Profil Akun & Tanda Tangan — SMKP Minerba';
ob_start();
?>

<div class="mb-4">
    <h4 class="fw-bold text-slate-800 mb-1">
        <i class="bi bi-person-badge me-2 text-primary"></i>Profil Akun &amp; Tanda Tangan
    </h4>
    <p class="text-muted mb-0 small">Informasi akun Anda serta pengelolaan foto tanda tangan pribadi untuk penandatanganan Laporan Audit Internal SMKP.</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold text-slate-800 mb-3 border-bottom pb-2">
                <i class="bi bi-person-circle text-primary me-2"></i>Identitas Pengguna
            </h5>
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted">Nama Lengkap</dt>
                <dd class="col-sm-8 fw-semibold text-slate-800"><?php echo e($user->name); ?></dd>

                <dt class="col-sm-4 text-muted">Username</dt>
                <dd class="col-sm-8 font-monospace"><?php echo e($user->username); ?></dd>

                <dt class="col-sm-4 text-muted">Email</dt>
                <dd class="col-sm-8"><?php echo e($user->email); ?></dd>

                <dt class="col-sm-4 text-muted">Peran (Role)</dt>
                <dd class="col-sm-8">
                    <span class="badge bg-primary rounded-pill px-3 py-1"><?php echo e($user->role_label); ?></span>
                </dd>

                <?php if (! empty($user->area)): ?>
                    <dt class="col-sm-4 text-muted">Area Kerja</dt>
                    <dd class="col-sm-8"><?php echo e($user->area); ?></dd>
                <?php endif; ?>
            </dl>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold text-slate-800 mb-3 border-bottom pb-2">
                <i class="bi bi-pen text-primary me-2"></i>Foto Tanda Tangan Pribadi (Privat)
            </h5>

            <?php if (! $canManageSignature): ?>
                <div class="alert alert-light border small mb-0">
                    <i class="bi bi-info-circle text-primary me-1"></i>
                    Foto tanda tangan laporan hanya berlaku untuk akun penandatangan Tim Audit (Administrator dan Auditor SMKP).
                </div>
            <?php else: ?>
                <div class="alert alert-warning border-0 small mb-3">
                    <i class="bi bi-shield-lock-fill me-1"></i>
                    <strong>Catatan Keamanan:</strong> Foto tanda tangan adalah data pribadi yang disimpan secara privat (tanpa URL publik) dan bukan tanda tangan elektronik tersertifikasi. Saat menandatangani laporan, sistem tetap mewajibkan verifikasi ulang password Anda.
                </div>

                <?php if ($hasSignature): ?>
                    <div class="border rounded-3 p-3 bg-light text-center mb-3">
                        <div class="small text-muted mb-2">Pratinjau Tanda Tangan Tersimpan:</div>
                        <img src="<?php echo e(route('attachments.show', ['type' => 'tanda_tangan', 'id' => $user->id])); ?>" alt="Tanda Tangan" style="max-height: 110px; max-width: 100%; object-fit: contain; background: #ffffff; border: 1px solid #e2e8f0; padding: 6px; border-radius: 8px;">
                        <?php if ($user->tanda_tangan_updated_at): ?>
                            <div class="small text-muted mt-2">Diperbarui: <?php echo e($user->tanda_tangan_updated_at->format('d/m/Y H:i')); ?></div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="border rounded-3 p-3 bg-light text-center text-muted small mb-3">
                        <i class="bi bi-image d-block fs-3 mb-1"></i>
                        Belum ada foto tanda tangan tersimpan.
                    </div>
                <?php endif; ?>

                <form action="<?php echo e(route('profile.signature.upload')); ?>" method="POST" enctype="multipart/form-data" class="mb-3">
                    <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Unggah / Ganti Foto Tanda Tangan (PNG / JPG / JPEG, maks. 2 MB)</label>
                        <input type="file" name="tanda_tangan" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,image/png,image/jpeg" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">
                        <i class="bi bi-upload me-1"></i>Simpan Foto Tanda Tangan
                    </button>
                </form>

                <?php if ($hasSignature): ?>
                    <form action="<?php echo e(route('profile.signature.delete')); ?>" method="POST" class="js-confirm-delete-ttd" data-confirm="Hapus foto tanda tangan tersimpan dari akun Anda?">
                        <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                            <i class="bi bi-trash me-1"></i>Hapus Foto Tanda Tangan
                        </button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script nonce="<?php echo e($cspNonce ?? ''); ?>">
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form.js-confirm-delete-ttd').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm') || 'Hapus foto tanda tangan?')) {
                e.preventDefault();
            }
        });
    });
});
</script>

<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
