<?php
/**
 * Reusable PICA form item partial for Admin Detail & Edit PICA page.
 * Expects: $sesi, $detail, $pica, $kriteria, $subKode, $subNama, $hasSubSub
 */
?>
<form action="<?php echo e(route('admin.pica.update', $pica->id)); ?>" method="POST" class="pica-form-item"
      data-sesi-id="<?php echo e($sesi->id); ?>" data-pica-id="<?php echo e($pica->id); ?>" id="formPica_<?php echo e($pica->id); ?>">
    <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
    <input type="hidden" name="_method" value="PUT">

    <div class="p-3 bg-light rounded-3 border mb-4">
        <div class="row g-2">
            <div class="col-md-3">
                <small class="text-muted d-block"><?php echo $hasSubSub ? 'Kode Kriteria / Sub-Sub:' : 'Kode Sub-Elemen:'; ?></small>
                <strong class="text-slate-800"><?php echo e($hasSubSub ? ($kriteria ? $kriteria->kode_kriteria : '-') : $subKode); ?></strong>
            </div>
            <div class="col-md-9">
                <small class="text-muted d-block"><?php echo $hasSubSub ? 'Persyaratan Dokumen / Deskripsi Kriteria:' : 'Deskripsi Persyaratan Standar:'; ?></small>
                <div class="small text-slate-700 fw-semibold"><?php echo e($hasSubSub ? ($kriteria ? $kriteria->deskripsi : '-') : $subNama); ?></div>
            </div>
            <div class="col-12 mt-2">
                <small class="text-muted d-block">Deskripsi Temuan Audit:</small>
                <div class="fw-bold text-danger p-2 bg-white rounded border border-danger border-opacity-25">
                    <?php echo e($pica->deskripsi_temuan); ?>
                </div>
            </div>
            <?php if(!empty($detail->dokumen_pendukung)): ?>
                <div class="col-12 mt-2">
                    <small class="text-muted d-block">Kode / Nama Dokumen Pendukung:</small>
                    <div class="small fw-semibold text-slate-800 p-2 bg-white rounded border" style="white-space: pre-line;">
                        <i class="bi bi-file-earmark-text text-primary me-1"></i><?php echo e($detail->dokumen_pendukung); ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if(!empty($detail->narasumber_wawancara)): ?>
                <div class="col-12 mt-2">
                    <small class="text-muted d-block">Nama Orang yang Diwawancara:</small>
                    <div class="small fw-semibold text-slate-800 p-2 bg-white rounded border" style="white-space: pre-line;">
                        <i class="bi bi-person-lines-fill text-primary me-1"></i><?php echo e($detail->narasumber_wawancara); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <?php if(!$hasSubSub): ?>
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Kategori Temuan Audit <span class="text-danger">*</span></label>
                <select name="kategori_temuan" class="form-select bg-light fw-bold kategori-select-toggle" data-pica-id="<?php echo e($pica->id); ?>" id="kategoriSelect<?php echo e($pica->id); ?>">
                    <option value="kritikal" <?php echo e(old('kategori_temuan', $pica->kategori_temuan) == 'kritikal' ? 'selected' : ''); ?>>🔴 Kritikal (Potensi Fatality)</option>
                    <option value="mayor" <?php echo e(old('kategori_temuan', $pica->kategori_temuan) == 'mayor' ? 'selected' : ''); ?>>🟠 Mayor (Sub Elemen &lt; 50%)</option>
                    <option value="minor" <?php echo e(old('kategori_temuan', $pica->kategori_temuan) == 'minor' ? 'selected' : ''); ?>>🔵 Minor (Ketidaksesuaian Standar)</option>
                </select>
            </div>

            <div class="col-md-6" id="justifikasiContainer<?php echo e($pica->id); ?>" style="<?php echo e(old('kategori_temuan', $pica->kategori_temuan) == 'kritikal' || $pica->kategori_ditetapkan_manual ? '' : 'display: none;'); ?>">
                <label class="form-label fw-semibold small text-secondary">Justifikasi Penetapan Kategori <span class="text-danger" id="justifikasiReqLabel<?php echo e($pica->id); ?>">*</span></label>
                <textarea name="justifikasi_kategori" rows="2" class="form-control bg-light"
                    placeholder="Alasan penetapan kategori manual (wajib diisi untuk Kritikal)..."><?php echo e(old('justifikasi_kategori', $pica->justifikasi_kategori)); ?></textarea>
            </div>
        <?php else: ?>
            <input type="hidden" name="kategori_temuan" class="hidden-sub-kategori" value="<?php echo e($subKategori ?? $pica->kategori_temuan); ?>">
            <input type="hidden" name="justifikasi_kategori" class="hidden-sub-justifikasi" value="<?php echo e($subJustifikasi ?? $pica->justifikasi_kategori); ?>">
        <?php endif; ?>

        <div class="col-12">
            <label class="form-label fw-semibold small text-secondary mb-1">
                Deskripsi Ketidaksesuaian <span class="text-danger">*</span>
                <?php if ($pica->nomor_urut): ?>
                    <span class="badge bg-primary bg-opacity-10 text-primary ms-1">Temuan #<?php echo e($pica->nomor_urut); ?></span>
                <?php endif; ?>
            </label>
            <textarea name="deskripsi_ketidaksesuaian" id="descOld_<?php echo e($pica->id); ?>" rows="2" class="form-control bg-light"
                placeholder="Isi deskripsi ketidaksesuaian..."><?php echo e(old('deskripsi_ketidaksesuaian', filled($pica->deskripsi_ketidaksesuaian) ? $pica->deskripsi_ketidaksesuaian : $pica->deskripsi_temuan)); ?></textarea>
        </div>

        <div class="col-12">
            <label class="form-label fw-semibold small text-secondary">Akar Masalah (Root Cause) <span class="text-danger">*</span></label>
            <textarea name="akar_masalah" rows="2" class="form-control bg-light"
                placeholder="Jelaskan analisis penyebab utama..."><?php echo e(old('akar_masalah', $pica->akar_masalah)); ?></textarea>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">Tindakan Koreksi (Corrective Action)</label>
            <textarea name="tindakan_koreksi" rows="2" class="form-control bg-light"
                placeholder="Tindakan langsung perbaikan..."><?php echo e(old('tindakan_koreksi', $pica->tindakan_koreksi)); ?></textarea>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">Tindakan Pencegahan (Preventive Action)</label>
            <textarea name="tindakan_pencegahan" rows="2" class="form-control bg-light"
                placeholder="Tindakan agar temuan tidak terulang..."><?php echo e(old('tindakan_pencegahan', $pica->tindakan_pencegahan)); ?></textarea>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">PIC Penanggung Jawab Perbaikan</label>
            <input type="text" name="pic_perbaikan" class="form-control bg-light"
                placeholder="Nama PIC perbaikan..." value="<?php echo e(old('pic_perbaikan', $pica->pic_perbaikan)); ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">Tenggat Waktu Selesai (Target Date)</label>
            <input type="date" name="tenggat_waktu" class="form-control bg-light"
                value="<?php echo e(old('tenggat_waktu', $pica->tenggat_waktu ? $pica->tenggat_waktu->format('Y-m-d') : '')); ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">Status PICA <span class="text-danger">*</span></label>
            <select name="status" class="form-select bg-light fw-bold status-select-toggle" data-pica-id="<?php echo e($pica->id); ?>" id="statusSelect_<?php echo e($pica->id); ?>">
                <option value="open" <?php echo e(old('status', $pica->status) == 'open' ? 'selected' : ''); ?>>🔴 Open (Belum Ditindaklanjuti)</option>
                <option value="in_progress" <?php echo e(old('status', $pica->status) == 'in_progress' ? 'selected' : ''); ?>>🟡 In Progress (Dalam Perbaikan)</option>
                <option value="closed" <?php echo e(old('status', $pica->status) == 'closed' ? 'selected' : ''); ?>>🟢 Closed (Selesai Verifikasi)</option>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold small text-secondary">
                Catatan Verifikasi / Pengawasan (Admin)
                <span class="text-danger fw-bold verification-required-star" id="starVerif_<?php echo e($pica->id); ?>" style="<?php echo e(old('status', $pica->status) == 'closed' ? '' : 'display: none;'); ?>">* (Wajib diisi saat Closed)</span>
            </label>
            <textarea name="catatan_verifikasi_auditor" id="catatanVerif_<?php echo e($pica->id); ?>" rows="2" class="form-control bg-light"
                placeholder="Wajib diisi saat status diubah ke Closed..."><?php echo e(old('catatan_verifikasi_auditor', $pica->catatan_verifikasi_auditor)); ?></textarea>
            <div class="text-danger small mt-1 d-none" id="errorMsgVerif_<?php echo e($pica->id); ?>">
                <i class="bi bi-exclamation-circle-fill me-1"></i>Catatan verifikasi auditor wajib diisi untuk mengubah status ke Closed.
            </div>
        </div>
    </div>

    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-danger px-4 rounded-3 fw-semibold btn-simpan-pica-single shadow-sm"
                data-pica-id="<?php echo e($pica->id); ?>" id="btnSimpanPica_<?php echo e($pica->id); ?>">
            <i class="bi bi-save me-1"></i> Simpan PICA <?php echo e($hasSubSub ? ($kriteria ? $kriteria->kode_kriteria : '') : 'Sub-Elemen ' . $subKode); ?>
        </button>
    </div>
</form>
