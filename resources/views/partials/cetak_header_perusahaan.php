<?php
/**
 * Header Cetak 3 Kolom untuk PT Meares Soputan Mining & PT Tambang Tondano Nusa Jaya
 * (Kiri: Logo Perusahaan dari profil perusahaan, Tengah: TOKA TINDUNG PROJECT, Kanan: Logo Archi Indonesia)
 * serta header dinamis untuk perusahaan lain yang mengunggah logo.
 *
 * Variabel yang dapat diteruskan:
 * - $headerPerusahaanObj (?App\Models\Perusahaan)
 * - $headerPerusahaanArr (?array)
 * - $headerNamaPerusahaan (?string)
 */
$hObj  = $headerPerusahaanObj ?? null;
$hArr  = is_array($headerPerusahaanArr ?? null) ? $headerPerusahaanArr : [];
$hId   = $hObj?->id ?? ($hArr['id'] ?? null);
$hNama = (string) ($hObj?->nama_perusahaan ?? ($hArr['nama_perusahaan'] ?? ($headerNamaPerusahaan ?? '')));
$hKode = (string) ($hObj?->kode_perusahaan ?? ($hArr['kode_perusahaan'] ?? ''));
$hPath = $hObj?->logo_path ?? ($hArr['logo_path'] ?? null);

$isTtpGroup = \App\Models\Perusahaan::matchesTokaTindungGroup($hNama, $hKode);
$hLogoUrl = (! empty($hPath) && ! empty($hId))
    ? route('attachments.show', ['type' => 'logo_perusahaan', 'id' => $hId])
    : null;

if ($isTtpGroup && ! $hLogoUrl) {
    $hSearch = strtolower($hNama . ' ' . $hKode);
    $hFallbackFile = (str_contains($hSearch, 'tondano') || preg_match('/\bttn\b/', $hSearch) === 1)
        ? 'logo_ttn.jpg'
        : 'logo_msm.jpg';
    $hLogoUrl = asset('images/' . $hFallbackFile);
}
?>
<?php if ($isTtpGroup): ?>
    <table class="header-box" style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
        <tr>
            <td class="header-logo-left" style="width: 22%; border: 1px solid #475569; padding: 6px 10px; text-align: center; vertical-align: middle;">
                <img src="<?php echo e($hLogoUrl); ?>" alt="Logo <?php echo e($hNama); ?>" style="max-height: 48px; max-width: 100%; object-fit: contain;">
            </td>
            <td class="header-title-center" style="width: 56%; border: 1px solid #475569; padding: 6px 10px; text-align: center; vertical-align: middle; font-weight: 700; font-size: 12pt; letter-spacing: 0.4px; color: #000000;">
                TOKA TINDUNG PROJECT
            </td>
            <td class="header-logo-right" style="width: 22%; border: 1px solid #475569; padding: 6px 10px; text-align: center; vertical-align: middle;">
                <img src="<?php echo e(route('attachments.show', ['type' => 'logo_archi', 'id' => 1])); ?>" alt="Archi Indonesia" style="max-height: 48px; max-width: 100%; object-fit: contain;">
            </td>
        </tr>
    </table>
<?php elseif ($hLogoUrl): ?>
    <table class="header-box" style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
        <tr>
            <td class="header-logo-left" style="width: 22%; border: 1px solid #475569; padding: 6px 10px; text-align: center; vertical-align: middle;">
                <img src="<?php echo e($hLogoUrl); ?>" alt="Logo <?php echo e($hNama); ?>" style="max-height: 48px; max-width: 100%; object-fit: contain;">
            </td>
            <td class="header-title-center" colspan="2" style="width: 78%; border: 1px solid #475569; padding: 6px 10px; text-align: center; vertical-align: middle; font-weight: 700; font-size: 12pt; letter-spacing: 0.4px; color: #000000;">
                <?php echo e(mb_strtoupper($hNama, 'UTF-8')); ?>
            </td>
        </tr>
    </table>
<?php endif; ?>
