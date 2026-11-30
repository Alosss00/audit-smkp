<?php
/*
    =====================================================================
    PARTIAL: _relasi_js_engine.php
    =====================================================================
    JavaScript Engine untuk kedua komponen relasi UI.

    CARA PENGGUNAAN di matrix.php:
    Tempatkan include ini tepat sebelum tag penutup </body> atau
    di dalam scripts pada layout, SETELAH semua script lain.

        echo view('partials._relasi_js_engine')->render();

    FUNGSI YANG DICAKUP:
    1. initRelasiKunciBanner()     — Trigger banner peringatan saat nilai berubah
    2. initRelasiReferensiPopover() — Inisialisasi Bootstrap Popover untuk referensi
    3. Event delegasi untuk dismissal banner
    =====================================================================
*/
?>
<style nonce="<?php echo e($cspNonce ?? ''); ?>">
/* -- Popover Relasi Referensi — Override Bootstrap -- */
.relasi-referensi-popover {
    --bs-popover-max-width: 340px;
    --bs-popover-border-color: rgba(6, 182, 212, 0.3);
    --bs-popover-box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}
.relasi-referensi-popover .popover-header {
    background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%);
    border-bottom: 1px solid rgba(6, 182, 212, 0.2);
    font-size: 0.8rem;
    padding: 8px 12px;
}
.relasi-referensi-popover .popover-body {
    padding: 10px 12px;
}

/* -- Banner Animasi Slide-Down -- */
.relasi-kunci-banner-row {
    animation: slideDownBanner 0.25s ease-out;
}
@keyframes slideDownBanner {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* -- Ikon Referensi hover effect -- */
.btn-relasi-referensi:hover .badge {
    background-color: rgba(6, 182, 212, 0.25) !important;
}
</style>

<script nonce="<?php echo e($cspNonce ?? ''); ?>">
(function () {
    'use strict';

    /**
     * Ambang pemicu peringatan KUNCI.
     * Banner muncul saat: nilai > 0 DAN nilai < nilai_maksimal
     * (artinya ada temuan / tidak sepenuhnya comply).
     */
    const BANNER_TRIGGER_CONDITION = (nilaiSaat, nilaiMaks) =>
        nilaiSaat > 0 && nilaiSaat < nilaiMaks;

    // -- 1. Inisialisasi Banner Kunci ------------------------------------------

    function initRelasiKunciBanner() {
        const nilaInputs = document.querySelectorAll('.nilai-input');

        nilaInputs.forEach(function (input) {
            const kriteriaId = input.dataset.kriteriaId;
            if (!kriteriaId) return;

            const bannerRow = document.querySelector(
                '.relasi-kunci-banner-row[data-for-kriteria="' + kriteriaId + '"]'
            );
            if (!bannerRow) return; // Tidak ada relasi kunci untuk kriteria ini

            const nilaiMaks = parseFloat(
                input.closest('tr')?.dataset?.nilaiMaksimal ?? input.getAttribute('max') ?? 4
            ) || 4;

            function evaluateBanner() {
                const nilaiSaat = parseFloat(input.value) || 0;
                const isNaChecked = document.querySelector(
                    '.na-checkbox[data-kriteria-id="' + kriteriaId + '"]'
                )?.checked ?? false;

                // Sembunyikan banner jika N/A atau nilai tidak memenuhi kondisi trigger
                if (isNaChecked || !BANNER_TRIGGER_CONDITION(nilaiSaat, nilaiMaks)) {
                    bannerRow.style.display = 'none';
                    return;
                }

                // Tampilkan banner
                bannerRow.style.display = '';
            }

            // Event listeners
            input.addEventListener('input',  evaluateBanner);
            input.addEventListener('change', evaluateBanner);

            // Quick score buttons
            const scoreButtons = document.querySelectorAll(
                '.score-btn-group .btn-score-quick[data-kriteria-id="' + kriteriaId + '"],' +
                'tr[data-kriteria-id="' + kriteriaId + '"] .btn-score-quick'
            );
            // Fallback: cari di dalam row yang sama
            const kriteriaRow = input.closest('tr.kriteria-row');
            if (kriteriaRow) {
                kriteriaRow.querySelectorAll('.btn-score-quick').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        // Nilai sudah diupdate oleh handler lain, tunggu microtask
                        setTimeout(evaluateBanner, 50);
                    });
                });
            }

            // N/A checkbox
            const naCheckbox = document.querySelector(
                '.na-checkbox[data-kriteria-id="' + kriteriaId + '"]'
            );
            if (naCheckbox) {
                naCheckbox.addEventListener('change', evaluateBanner);
            }

            // Evaluasi initial saat halaman dimuat
            evaluateBanner();
        });
    }

    // -- 2. Dismissal Banner (tombol X) ---------------------------------------

    document.addEventListener('click', function (e) {
        const dismissBtn = e.target.closest('.btn-dismiss-relasi-banner');
        if (!dismissBtn) return;

        const kriteriaId = dismissBtn.dataset.kriteriaId;
        const bannerRow = document.querySelector(
            '.relasi-kunci-banner-row[data-for-kriteria="' + kriteriaId + '"]'
        );
        if (bannerRow) {
            bannerRow.style.display = 'none';
        }
    });

    // -- 3. Inisialisasi Bootstrap Popover Referensi ---------------------------

    function initRelasiReferensiPopover() {
        const popoverTriggers = document.querySelectorAll('[data-bs-toggle="popover"].btn-relasi-referensi');

        popoverTriggers.forEach(function (el) {
            // Inisialisasi Bootstrap Popover
            const popover = new bootstrap.Popover(el, {
                sanitize: false, // Izinkan HTML di content (sudah di-escape)
            });

            // Auto-tutup popover lain saat satu dibuka (satu sekaligus)
            el.addEventListener('shown.bs.popover', function () {
                document.querySelectorAll('[data-bs-toggle="popover"].btn-relasi-referensi').forEach(
                    function (other) {
                        if (other !== el) {
                            bootstrap.Popover.getInstance(other)?.hide();
                        }
                    }
                );
            });
        });

        // Tutup semua popover saat klik di luar
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.btn-relasi-referensi') && !e.target.closest('.popover')) {
                document.querySelectorAll('[data-bs-toggle="popover"].btn-relasi-referensi').forEach(
                    function (el) { bootstrap.Popover.getInstance(el)?.hide(); }
                );
            }
        });
    }

    // -- 4. Evaluasi Konsistensi Nilai Antar-Elemen (Real-time Red WARNING) ----

    function initRelasiKonsistensiWarning() {
        const graphEl = document.getElementById('relasiKonsistensiGraph');
        if (!graphEl) return;

        let graphData = { relations: [] };
        try {
            graphData = JSON.parse(graphEl.textContent || '{}');
        } catch (e) {
            return;
        }

        const relations = Array.isArray(graphData.relations) ? graphData.relations : [];
        if (relations.length === 0) return;

        function fmtNum(n) {
            return Number.isInteger(n) ? String(n) : n.toFixed(1);
        }

        function isInconsistentPair(asal, tujuan, jenis) {
            if (jenis === 'k') {
                return tujuan.rasio >= 0.50 && (tujuan.rasio - asal.rasio) >= 0.50;
            }
            if (asal.nilai <= 0 || tujuan.nilai <= 0) {
                return false;
            }
            return (asal.rasio <= 0.25 && tujuan.rasio >= 0.75)
                || (tujuan.rasio <= 0.25 && asal.rasio >= 0.75);
        }

        function mergePartner(warningsMap, targetKode, partnerKode, entry) {
            if (!warningsMap[targetKode]) warningsMap[targetKode] = {};
            if (!warningsMap[targetKode][partnerKode]) {
                warningsMap[targetKode][partnerKode] = entry;
                return;
            }
            if (warningsMap[targetKode][partnerKode].j !== 'k' && entry.j === 'k') {
                warningsMap[targetKode][partnerKode] = entry;
            }
        }

        function evaluateAllKonsistensi() {
            const rows = document.querySelectorAll('tr.kriteria-row[data-kode-kriteria]');
            const nodeScores = {};
            const subChildren = {};

            rows.forEach(function (row) {
                const kode = (row.dataset.kodeKriteria || '').trim();
                const kodeSub = (row.dataset.kodeSub || '').trim();
                if (!kode) return;

                const input = row.querySelector('.nilai-input');
                const naCheckbox = row.querySelector('.na-checkbox');
                const maks = parseFloat(row.dataset.nilaiMaksimal || input?.getAttribute('max') || '4') || 4;
                const isNa = Boolean(naCheckbox && naCheckbox.checked);
                const nilai = isNa ? 0 : (parseFloat(input?.value || '0') || 0);
                const rasio = (!isNa && maks > 0) ? (nilai / maks) : 0;

                nodeScores[kode] = { kode, nilai, maks, isNa, rasio };

                if (kodeSub && kodeSub !== kode) {
                    if (!subChildren[kodeSub]) subChildren[kodeSub] = [];
                    subChildren[kodeSub].push(kode);
                }
            });

            // Aggregate Sub-Elemen scores (e.g. III.2, IV.1..IV.5, II.2, V.1)
            Object.keys(subChildren).forEach(function (kodeSub) {
                if (nodeScores[kodeSub]) return;
                let sumNilai = 0;
                let sumMaks = 0;
                let active = 0;
                subChildren[kodeSub].forEach(function (ck) {
                    const c = nodeScores[ck];
                    if (c && !c.isNa) {
                        sumNilai += c.nilai;
                        sumMaks += c.maks;
                        active++;
                    }
                });
                nodeScores[kodeSub] = {
                    kode: kodeSub,
                    nilai: sumNilai,
                    maks: sumMaks,
                    isNa: active === 0,
                    rasio: sumMaks > 0 ? (sumNilai / sumMaks) : 0
                };
            });

            const warningsMap = {};

            relations.forEach(function (rel) {
                const asal = rel.a;
                const tujuan = rel.t;
                const jenis = rel.j;
                const sA = nodeScores[asal];
                const sT = nodeScores[tujuan];
                if (!sA || !sT || sA.isNa || sT.isNa) return;
                if (!isInconsistentPair(sA, sT, jenis)) return;

                const entryA = { kodeTerkait: tujuan, j: jenis, ns: sA.nilai, ms: sA.maks, nt: sT.nilai, mt: sT.maks };
                mergePartner(warningsMap, asal, tujuan, entryA);
                if (subChildren[asal]) {
                    subChildren[asal].forEach(function (ck) {
                        mergePartner(warningsMap, ck, tujuan, entryA);
                    });
                }

                const entryT = { kodeTerkait: asal, j: jenis, ns: sT.nilai, ms: sT.maks, nt: sA.nilai, mt: sA.maks };
                mergePartner(warningsMap, tujuan, asal, entryT);
                if (subChildren[tujuan]) {
                    subChildren[tujuan].forEach(function (ck) {
                        mergePartner(warningsMap, ck, asal, entryT);
                    });
                }
            });

            // Render red WARNING under "Pedoman Penilaian & Bukti Dokumen" button
            document.querySelectorAll('.relasi-konsistensi-warning[data-kode-kriteria]').forEach(function (box) {
                const kode = (box.dataset.kodeKriteria || '').trim();
                const textEl = box.querySelector('.relasi-warning-text');
                const partners = warningsMap[kode] ? Object.values(warningsMap[kode]) : [];

                if (partners.length === 0) {
                    box.classList.add('d-none');
                    if (textEl) textEl.textContent = '';
                    return;
                }

                partners.sort(function (a, b) {
                    if (a.j !== b.j) return a.j === 'k' ? -1 : 1;
                    return a.kodeTerkait.localeCompare(b.kodeTerkait, undefined, { numeric: true });
                });

                const parts = partners.slice(0, 3).map(function (it) {
                    const tag = it.j === 'k' ? ' [Kunci]' : '';
                    return it.kodeTerkait + ' (nilai ' + fmtNum(it.nt) + '/' + fmtNum(it.mt) + ' vs ' + kode + ': ' + fmtNum(it.ns) + '/' + fmtNum(it.ms) + ')' + tag;
                });
                const extra = partners.length > 3 ? ' (+' + (partners.length - 3) + ' elemen terkait lainnya)' : '';
                const summary = 'Ketidaksesuaian penilaian dengan ' + parts.join('; ') + extra + '.';

                if (textEl) textEl.textContent = summary;
                box.classList.remove('d-none');
            });
        }

        // Bind live updates on score inputs, quick buttons, and N/A toggles
        document.querySelectorAll('.nilai-input').forEach(function (input) {
            input.addEventListener('input', evaluateAllKonsistensi);
            input.addEventListener('change', evaluateAllKonsistensi);
        });
        document.querySelectorAll('.na-checkbox').forEach(function (cb) {
            cb.addEventListener('change', evaluateAllKonsistensi);
        });
        document.querySelectorAll('.btn-score-quick').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setTimeout(evaluateAllKonsistensi, 60);
            });
        });

        evaluateAllKonsistensi();
    }

    // -- Bootstrap -------------------------------------------------------------

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initRelasiKunciBanner();
            initRelasiReferensiPopover();
            initRelasiKonsistensiWarning();
        });
    } else {
        initRelasiKunciBanner();
        initRelasiReferensiPopover();
        initRelasiKonsistensiWarning();
    }

})();
</script>
