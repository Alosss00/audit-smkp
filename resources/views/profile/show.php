<?php
$title = 'Profil Akun — SMKP Minerba';
ob_start();
?>

<div class="mb-4">
    <h4 class="fw-bold text-slate-800 mb-1">
        <i class="bi bi-person-badge me-2 text-primary"></i>Profil Akun
    </h4>
    <p class="text-muted mb-0 small">Informasi identitas akun Anda pada Sistem Audit Internal SMKP Minerba.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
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
</div>

<?php
$content = ob_get_clean();
echo view('layouts.app', array_merge(get_defined_vars(), ['content' => $content, 'title' => $title]))->render();
