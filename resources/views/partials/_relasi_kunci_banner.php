<?php if($kriteria->relasiKunci->isNotEmpty()): ?>
<div class="relasi-kunci-banner-row mt-2"
     data-for-kriteria="<?php echo e($kriteria->id); ?>"
     style="display: none;">
    <div class="relasi-kunci-banner px-3 py-2 rounded-3 border-start border-4 border-warning"
         style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
                box-shadow: 0 2px 8px rgba(245, 158, 11, 0.15);">

        <?php /* Header Banner */ ?>
        <div class="d-flex align-items-center justify-content-between mb-1">
            <div class="d-flex align-items-center gap-2">
                <span style="font-size: 1rem;">&#128161;</span>
                <span class="fw-bold text-warning-emphasis" style="font-size: 0.78rem; letter-spacing: 0.02em;">
                    SARAN PENELUSURAN — Periksa Konsistensi Elemen Terkait
                </span>
            </div>
            <button type="button"
                    class="btn-close btn-close-sm btn-dismiss-relasi-banner"
                    aria-label="Tutup saran"
                    data-kriteria-id="<?php echo e($kriteria->id); ?>"
                    title="Tutup saran ini (bisa muncul kembali saat nilai diubah)"
                    style="width: 0.7rem; height: 0.7rem; opacity: 0.5;"></button>
        </div>

        <?php /* Daftar Relasi Kunci */ ?>
        <div class="d-flex flex-column gap-1">
            <?php foreach($kriteria->relasiKunci as $relasi): ?>
                <div class="d-flex align-items-start gap-2 py-1 px-2 rounded-2"
                     style="background: rgba(255,255,255,0.65); font-size: 0.76rem;">
                    <span class="badge bg-warning text-dark font-monospace flex-shrink-0 mt-0"
                          style="font-size: 0.7rem; padding: 2px 6px;">
                        <?php echo e($relasi->kriteria_tujuan_kode); ?>
                    </span>
                    <span class="text-amber-900" style="color: #78350f; line-height: 1.45;">
                        <?php if($relasi->deskripsi_keterkaitan): ?>
                            <?php echo e($relasi->deskripsi_keterkaitan); ?>
                        <?php else: ?>
                            Periksa konsistensi temuan pada kriteria ini.
                        <?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>
