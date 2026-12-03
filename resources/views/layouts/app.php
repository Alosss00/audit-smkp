<?php
$cspNonce = $cspNonce ?? request()->attributes->get('cspNonce') ?? view()->shared('cspNonce', '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
    <title><?php echo e($title ?? 'SMKP Minerba — Sistem Informasi Audit Internal'); ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%230284c7'><path d='M5.072.56C6.157.265 7.31 0 8 0s1.843.265 2.928.56c1.11.3 2.229.655 2.887.87a1.54 1.54 0 0 1 1.044 1.262c.596 4.477-.787 7.795-2.465 9.99-1.616 2.113-3.718 3.37-4.7 3.748a1.15 1.15 0 0 1-.694 0c-.981-.378-3.084-1.635-4.7-3.748C.786 10.518-.596 7.2.001 2.72A1.54 1.54 0 0 1 1.044 1.45C1.703 1.235 2.822.88 3.93.58z'/></svg>">
    <link rel="shortcut icon" href="<?php echo asset('favicon.ico'); ?>">

    <!-- Plus Jakarta Sans Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Icons (Hybrid Local & CDN Fallback) -->
    <link href="<?php echo asset('vendor/bootstrap/bootstrap.min.css'); ?>" rel="stylesheet">
    <link href="<?php echo asset('vendor/bootstrap-icons/bootstrap-icons.min.css'); ?>" rel="stylesheet">

    <!-- Helper script for dynamic fallback loading with CSP nonce -->
    <script nonce="<?php echo e($cspNonce ?? ''); ?>">
        function loadFallbackScript(src) {
            const s = document.createElement('script');
            s.src = src;
            const nonce = "<?php echo e($cspNonce ?? ''); ?>";
            if (nonce) {
                s.nonce = nonce;
                s.setAttribute('nonce', nonce);
            }
            document.head.appendChild(s);
        }
    </script>

    <!-- Chart.js 4.4 (Hybrid Local & CDN Fallback) -->
    <script src="<?php echo asset('vendor/chartjs/chart.umd.min.js'); ?>" nonce="<?php echo e($cspNonce ?? ''); ?>"></script>
    <script nonce="<?php echo e($cspNonce ?? ''); ?>">
        if (typeof Chart === 'undefined') {
            loadFallbackScript('https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js');
        }
    </script>

    <!-- Tom Select CSS (Searchable Dropdowns) -->
    <link href="<?php echo asset('vendor/tom-select/tom-select.bootstrap5.min.css'); ?>" rel="stylesheet">

    <style>
        :root {
            --smkp-sidebar-width: 260px;
            --smkp-bg: #f8fafc;
            --smkp-dark-gradient: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            --smkp-accent: #0284c7;
        }

        .bg-slate-900 {
            background: var(--smkp-dark-gradient) !important;
            color: #ffffff !important;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--smkp-bg);
            color: #1e293b;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Sidebar Styling */
        .sidebar-wrapper {
            width: var(--smkp-sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--smkp-dark-gradient);
            z-index: 1030;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .sidebar-brand {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sidebar-brand-title {
            font-weight: 800;
            font-size: 1.1rem;
            color: #ffffff;
            letter-spacing: 0.5px;
        }

        /* Pagination Styling & SVG Constraint Fix */
        .pagination svg,
        .page-link svg,
        svg.w-5,
        svg.h-5,
        nav svg {
            width: 1rem !important;
            height: 1rem !important;
            max-width: 16px !important;
            max-height: 16px !important;
            display: inline-block !important;
        }

        .pagination {
            margin-bottom: 0;
            gap: 4px;
        }

        .page-item .page-link {
            border-radius: 8px !important;
            color: #0284c7;
            font-weight: 600;
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            font-size: 0.875rem;
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, #0284c7, #0369a1) !important;
            border-color: #0284c7 !important;
            color: #ffffff !important;
        }

        .sidebar-nav {
            padding: 16px 12px;
            flex-grow: 1;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #334155 transparent;
        }

        .sidebar-nav::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar-nav::-webkit-scrollbar-thumb {
            background-color: #334155;
            border-radius: 99px;
        }

        .sidebar-nav::-webkit-scrollbar-thumb:hover {
            background-color: #475569;
        }

        .nav-section-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin: 16px 12px 8px 12px;
        }

        .sidebar-nav-link {
            display: flex;
            align-items: center;
            padding: 10px 14px;
            color: #94a3b8;
            font-weight: 600;
            font-size: 0.9rem;
            border-radius: 10px;
            text-decoration: none;
            margin-bottom: 4px;
            transition: all 0.2s ease;
        }

        .sidebar-nav-link i {
            font-size: 1.15rem;
            margin-right: 12px;
            transition: transform 0.2s ease;
        }

        .sidebar-nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
            transform: translateX(3px);
        }

        .sidebar-nav-link.active {
            color: #ffffff;
            background: linear-gradient(135deg, #0284c7, #0369a1);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.35);
        }

        .sidebar-nav-link.active i {
            color: #ffffff;
        }

        .sidebar-user-footer {
            padding: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(15, 23, 42, 0.4);
        }

        /* Main Content Wrapper */
        .main-content-wrapper {
            margin-left: var(--smkp-sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        <?php if (auth()->guest()): ?>
            .main-content-wrapper {
                margin-left: 0 !important;
            }
        <?php endif; ?>

        .top-header-bar {
            height: 68px;
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .card-custom {
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.04);
            background-color: #ffffff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.07);
        }

        .stat-icon-box {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .badge-role {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            padding: 6px 12px;
            border-radius: 50rem;
        }

        /* Responsive Mobile Sidebar Toggle */
        @media (max-width: 991.98px) {
            .sidebar-wrapper {
                margin-left: calc(-1 * var(--smkp-sidebar-width));
            }

            .sidebar-wrapper.show {
                margin-left: 0;
            }

            .main-content-wrapper {
                margin-left: 0;
            }
        }

        /* Tom Select Custom Styling & Bootstrap Input Group Compatibility */
        .ts-control {
            border-radius: 10px !important;
            padding: 8px 12px !important;
            font-family: inherit !important;
            font-size: 0.9rem !important;
            border-color: #cbd5e1 !important;
            background-color: #ffffff !important;
            box-shadow: none !important;
        }
        .ts-wrapper.single .ts-control {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23475569' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e") !important;
            background-repeat: no-repeat !important;
            background-position: right 0.75rem center !important;
            background-size: 16px 12px !important;
        }
        .ts-wrapper.focus .ts-control {
            border-color: #0284c7 !important;
            box-shadow: 0 0 0 0.2rem rgba(2, 132, 199, 0.25) !important;
        }
        .ts-dropdown {
            border-radius: 12px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important;
            border: 1px solid #e2e8f0 !important;
            font-size: 0.9rem !important;
            z-index: 9999 !important;
        }
        .ts-dropdown .optgroup-header {
            font-weight: 700 !important;
            color: #475569 !important;
            background: #f8fafc !important;
            padding: 6px 12px !important;
            font-size: 0.78rem !important;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .ts-dropdown .active {
            background-color: #0284c7 !important;
            color: #ffffff !important;
        }
        .input-group > .ts-wrapper {
            flex: 1 1 auto;
            width: 1%;
        }
        .input-group > .ts-wrapper .ts-control {
            border-top-left-radius: 0 !important;
            border-bottom-left-radius: 0 !important;
        }
        /* Fix Scrollable Modals */
        .modal-dialog-scrollable .modal-content {
            max-height: calc(100vh - 3.5rem);
            overflow: hidden !important;
        }
        .modal-dialog-scrollable .modal-body {
            overflow-y: auto !important;
        }
        .ts-wrapper {
            position: relative !important;
        }
        .ts-dropdown {
            z-index: 1065 !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important;
            border: 1px solid #e2e8f0 !important;
            font-size: 0.9rem !important;
        }
    </style>

    <?php echo $styles ?? ''; ?>
</head>
<body class="<?php echo auth()->check() ? 'has-sidebar' : ''; ?>">

    <?php if (auth()->check()): ?>
        <!-- Left Sidebar Navigation -->
        <aside class="sidebar-wrapper" id="sidebarWrapper">
            <!-- Brand Header -->
            <div class="sidebar-brand d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: linear-gradient(135deg, #0284c7, #0369a1) !important;">
                        <i class="bi bi-shield-fill-check text-white fs-5"></i>
                    </div>
                    <div>
                        <div class="sidebar-brand-title">SMKP MINERBA</div>
                        <small class="text-slate-400 d-block" style="font-size: 0.72rem; color: #94a3b8;">Audit Internal System</small>
                    </div>
                </div>
                <button class="btn btn-link text-white p-0 d-lg-none" id="sidebarCloseBtn">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>

            <!-- Navigation Links -->
            <div class="sidebar-nav">
                <!-- Section Utama -->
                <div class="nav-section-title">Utama</div>
                
                <?php if (auth()->user()->hasPenilaianAccess()): ?>
                    <a href="<?php echo route('admin.dashboard'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.dashboard') ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="<?php echo route('auditor.dashboard'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('auditor.dashboard') ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                <?php endif; ?>

                <!-- Section Audit System -->
                <div class="nav-section-title">Penilaian & Monitoring</div>

                <?php if (auth()->user()->hasPenilaianAccess()): ?>
                    <?php
                        $sidebarSesi = (isset($sesi) && $sesi instanceof \App\Models\AuditSesi)
                            ? $sesi
                            : ((isset($activeSesi) && $activeSesi instanceof \App\Models\AuditSesi) ? $activeSesi : null);
                        if ($sidebarSesi) {
                            session(['last_audit_sesi_id' => $sidebarSesi->id]);
                        } elseif (session('last_audit_sesi_id')) {
                            $sidebarSesi = \App\Models\AuditSesi::find((int) session('last_audit_sesi_id'));
                        }
                        if (! $sidebarSesi) {
                            $sidebarSesi = \App\Models\AuditSesi::latest('id')->first();
                        }
                        $fallbackSesiUrl = route('admin.audit-sesi.index');
                    ?>
                    <a href="<?php echo route('admin.audit-sesi.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-sesi.index') ? 'active' : ''; ?>">
                        <i class="bi bi-journal-check"></i>
                        <span>Kelola Sesi Audit</span>
                    </a>
                    <a href="<?php echo route('admin.audit-sesi.create'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-sesi.create') ? 'active' : ''; ?>">
                        <i class="bi bi-plus-circle"></i>
                        <span>Buat Sesi Baru</span>
                    </a>
                    <a href="<?php echo $sidebarSesi ? route('admin.audit-sesi.tahap-awal', $sidebarSesi->id) : $fallbackSesiUrl; ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-sesi.tahap-awal*') ? 'active' : ''; ?>">
                        <i class="bi bi-journal-bookmark"></i>
                        <span>1. Tahap Awal</span>
                    </a>
                    <a href="<?php echo $sidebarSesi ? route('admin.audit-sesi.matrix', $sidebarSesi->id) : $fallbackSesiUrl; ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-sesi.matrix*') ? 'active' : ''; ?>">
                        <i class="bi bi-grid-3x3-gap"></i>
                        <span>2. Matriks Penilaian</span>
                    </a>
                    <a href="<?php echo $sidebarSesi ? route('admin.audit-sesi.cetak-kesesuaian', $sidebarSesi->id) : $fallbackSesiUrl; ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-sesi.cetak-kesesuaian') ? 'active' : ''; ?>">
                        <i class="bi bi-patch-check"></i>
                        <span>3. Kesesuaian</span>
                    </a>
                    <a href="<?php echo $sidebarSesi ? route('admin.pica.index', ['audit_sesi_id' => $sidebarSesi->id, 'perusahaan_id' => $sidebarSesi->perusahaan_id, 'tahun_periode' => $sidebarSesi->tahun_periode]) : route('admin.pica.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.pica.*') ? 'active' : ''; ?>">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>4. Ketidaksesuaian &amp; PICA</span>
                    </a>
                    <a href="<?php echo $sidebarSesi ? route('admin.audit-sesi.rekap', $sidebarSesi->id) : route('admin.rekap-audit.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-sesi.rekap') || request()->routeIs('admin.rekap-audit.*') ? 'active' : ''; ?>">
                        <i class="bi bi-bar-chart-line"></i>
                        <span>5. Rekap</span>
                    </a>
                    <a href="<?php echo $sidebarSesi ? route('admin.audit-sesi.laporan.show', $sidebarSesi->id) : $fallbackSesiUrl; ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-sesi.laporan.*') ? 'active' : ''; ?>">
                        <i class="bi bi-file-earmark-check"></i>
                        <span>6. Laporan</span>
                    </a>
                <?php else: ?>
                    <a href="<?php echo route('auditor.audit-sesi.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('auditor.audit-sesi.index') || request()->routeIs('auditor.audit-sesi.rekap') ? 'active' : ''; ?>">
                        <i class="bi bi-journal-check"></i>
                        <span>Sesi Audit Area Saya</span>
                    </a>
                    <a href="<?php echo route('auditor.laporan.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('auditor.laporan.*') ? 'active' : ''; ?>">
                        <i class="bi bi-file-earmark-check"></i>
                        <span>Laporan Audit Disahkan</span>
                    </a>
                    <a href="<?php echo route('auditor.pica.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('auditor.pica.*') ? 'active' : ''; ?>">
                        <i class="bi bi-tools"></i>
                        <span>Tindak Lanjut PICA</span>
                    </a>
                <?php endif; ?>

                <!-- Section Master Data (Admin Only) -->
                <?php if (auth()->user()->hasMasterDataAccess()): ?>
                    <div class="nav-section-title">Pengelolaan Master Data</div>

                    <a href="<?php echo route('admin.perusahaans.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.perusahaans.*') ? 'active' : ''; ?>">
                        <i class="bi bi-building"></i>
                        <span>Master Perusahaan</span>
                    </a>

                    <a href="<?php echo route('admin.elemens.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.elemens.*') ? 'active' : ''; ?>">
                        <i class="bi bi-folder"></i>
                        <span>Master Elemen</span>
                    </a>

                    <a href="<?php echo route('admin.sub-elemens.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.sub-elemens.*') ? 'active' : ''; ?>">
                        <i class="bi bi-diagram-3"></i>
                        <span>Sub-Elemen</span>
                    </a>

                    <a href="<?php echo route('admin.kriterias.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.kriterias.*') ? 'active' : ''; ?>">
                        <i class="bi bi-list-check"></i>
                        <span>Master Kriteria</span>
                    </a>

                    <a href="<?php echo route('admin.master-hari-kerja.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.master-hari-kerja.*') ? 'active' : ''; ?>">
                        <i class="bi bi-calendar2-week"></i>
                        <span>Master Hari Kerja</span>
                    </a>

                    <a href="<?php echo route('admin.master-dasar-hukum.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.master-dasar-hukum.*') ? 'active' : ''; ?>">
                        <i class="bi bi-journal-text"></i>
                        <span>Master Dasar Hukum</span>
                    </a>

                    <a href="<?php echo route('admin.master-template-laporan.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.master-template-laporan.*') ? 'active' : ''; ?>">
                        <i class="bi bi-file-earmark-richtext"></i>
                        <span>Template Laporan</span>
                    </a>

                    <a href="<?php echo route('admin.master-aturan-pelaporan.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.master-aturan-pelaporan.*') ? 'active' : ''; ?>">
                        <i class="bi bi-calendar-event"></i>
                        <span>Aturan Pelaporan</span>
                    </a>

                    <a href="<?php echo route('admin.users.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.users.*') ? 'active' : ''; ?>">
                        <i class="bi bi-people"></i>
                        <span>Kelola User</span>
                    </a>

                    <a href="<?php echo route('admin.audit-logs.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.audit-logs.*') ? 'active' : ''; ?>">
                        <i class="bi bi-clock-history"></i>
                        <span>Log Aktivitas & File</span>
                    </a>

                    <a href="<?php echo route('admin.login-logs.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.login-logs.*') ? 'active' : ''; ?>">
                        <i class="bi bi-shield-lock"></i>
                        <span>Log Riwayat Login</span>
                    </a>

                    <a href="<?php echo route('admin.restore-points.index'); ?>" class="sidebar-nav-link <?php echo request()->routeIs('admin.restore-points.*') ? 'active' : ''; ?>">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Pusat Pemulihan Data</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- User Profile Footer -->
            <div class="sidebar-user-footer">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                        <div class="bg-slate-700 text-white rounded-circle p-2 d-flex align-items-center justify-content-center border border-secondary" style="width: 36px; height: 36px; background: #334155;">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div class="overflow-hidden">
                            <a href="<?php echo route('profile.show'); ?>" class="text-white text-decoration-none d-block text-truncate small fw-bold" style="max-width: 130px;" title="Profil Akun"><?php echo e(auth()->user()->name); ?></a>
                            <?php if (auth()->user()->isAdmin()): ?>
                                <span class="badge bg-danger badge-role" style="font-size: 0.65rem; padding: 2px 8px;"><i class="bi bi-shield-lock-fill me-1"></i>Administrator</span>
                            <?php elseif (auth()->user()->isAuditorSmkp()): ?>
                                <span class="badge bg-primary badge-role" style="font-size: 0.65rem; padding: 2px 8px;"><i class="bi bi-patch-check-fill me-1"></i>Auditor SMKP</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark badge-role" style="font-size: 0.65rem; padding: 2px 8px;"><i class="bi bi-clipboard-check-fill me-1"></i>Auditor Perusahaan</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-light border-0 text-danger p-2 rounded-2" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal" title="Keluar dari Sistem">
                        <i class="bi bi-box-arrow-right fs-5"></i>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Modal Konfirmasi Logout -->
        <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmModalLabel" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                    <div class="modal-header border-0 pb-0 pt-4 px-4 justify-content-end">
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center px-4 pt-1 pb-4">
                        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" 
                             style="width: 72px; height: 72px; background: rgba(239, 68, 68, 0.1); border: 2px solid rgba(239, 68, 68, 0.2);">
                            <i class="bi bi-box-arrow-right text-danger" style="font-size: 2rem;"></i>
                        </div>
                        <h5 class="fw-bold text-slate-800 mb-2" id="logoutConfirmModalLabel">Konfirmasi Keluar</h5>
                        <p class="text-secondary small mb-4">
                            Apakah Anda yakin ingin keluar dari sistem <strong>SMKP Minerba</strong>? Sesi aktif Anda saat ini akan diakhiri.
                        </p>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="btn btn-light border px-4 py-2 rounded-3 fw-semibold flex-fill" data-bs-dismiss="modal">
                                <i class="bi bi-x-lg me-1"></i> Batal
                            </button>
                            <form action="<?php echo route('logout'); ?>" method="POST" class="flex-fill m-0">
                                <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
                                <button type="submit" class="btn btn-danger px-4 py-2 rounded-3 fw-semibold w-100 shadow-sm" style="background: linear-gradient(135deg, #ef4444, #dc2626); border: none;">
                                    <i class="bi bi-check2-circle me-1"></i> Ya, Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Peringatan Inaktivitas Sesi & Auto-Logout -->
        <div class="modal fade" id="sessionTimeoutWarningModal" tabindex="-1" aria-labelledby="sessionTimeoutWarningModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                    <div class="modal-header border-0 pb-0 pt-4 px-4 justify-content-center">
                        <div class="d-flex align-items-center justify-content-center rounded-circle" 
                             style="width: 72px; height: 72px; background: rgba(245, 158, 11, 0.12); border: 2px solid rgba(245, 158, 11, 0.25);">
                            <i class="bi bi-hourglass-split text-warning" style="font-size: 2.2rem;"></i>
                        </div>
                    </div>
                    <div class="modal-body text-center px-4 pt-3 pb-4">
                        <h5 class="fw-bold text-slate-800 mb-2" id="sessionTimeoutWarningModalLabel">Peringatan Tidak Ada Aktivitas</h5>
                        <p class="text-secondary small mb-3">
                            Demi keamanan data audit internal <strong>SMKP Minerba</strong>, sistem akan otomatis mengeluarkan Anda karena tidak ada aktivitas dalam beberapa saat.
                        </p>
                        <div class="p-3 rounded-3 bg-light border mb-4">
                            <div class="text-muted small mb-1">Otomatis keluar dalam waktu:</div>
                            <div class="fw-bolder text-danger font-monospace" style="font-size: 2.3rem;" id="sessionCountdownDisplay">60s</div>
                            <small class="text-muted" style="font-size: 0.75rem;">Klik <strong>Tetap Masuk</strong> untuk melanjutkan sesi Anda.</small>
                        </div>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="btn btn-outline-danger px-3 py-2 rounded-3 fw-semibold flex-fill" id="btnTimeoutLogoutNow">
                                <i class="bi bi-box-arrow-right me-1"></i> Keluar
                            </button>
                            <button type="button" class="btn btn-primary px-4 py-2 rounded-3 fw-semibold flex-fill shadow-sm" id="btnTimeoutKeepAlive" style="background: linear-gradient(135deg, #0284c7, #0369a1); border: none;">
                                <i class="bi bi-arrow-repeat me-1"></i> Tetap Masuk
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content Area -->
    <div class="main-content-wrapper">
        <?php if (auth()->check()): ?>
            <!-- Top Header Bar -->
            <header class="top-header-bar">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-light d-lg-none rounded-3 border" id="sidebarOpenBtn">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <span class="fw-bold text-slate-800 d-none d-md-inline" style="font-size: 0.95rem;">
                        <i class="bi bi-calendar-event me-2 text-primary"></i> <?php echo date('l, d F Y'); ?>
                    </span>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-slate-100 text-slate-700 border p-2 px-3 rounded-pill d-flex align-items-center gap-2" style="background-color: #f1f5f9;">
                        <i class="bi bi-shield-check text-primary"></i>
                        <span>Kepdirjen ESDM 185</span>
                    </span>
                </div>
            </header>
        <?php endif; ?>

        <!-- Main Content -->
        <main class="<?php echo auth()->check() ? 'p-4 p-md-4' : ''; ?> flex-grow-1">
            <div class="<?php echo auth()->check() ? 'container-fluid max-width-xl' : 'h-100'; ?>">
                <!-- Global Alerts -->
                <?php if (session('success')): ?>
                    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> <?php echo e(session('success')); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (session('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo e(session('error')); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($errors) && $errors->any()): ?>
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i> Terjadi kesalahan input:</div>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors->all() as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (session('info')): ?>
                    <div class="alert alert-info alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i> <?php echo e(session('info')); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php echo $content ?? ''; ?>
            </div>
        </main>

        <!-- Footer -->
        <?php if (auth()->check()): ?>
            <footer class="bg-white border-top py-3 mt-auto text-center text-muted" style="font-size: 0.85rem;">
                <div class="container-fluid">
                    &copy; <?php echo date('Y'); ?> <strong>Sistem Informasi Audit Internal SMKP Minerba</strong> — Kepdirjen 185
                </div>
            </footer>
        <?php else: ?>
            <footer class="text-center text-light opacity-50 py-3 mt-auto" style="font-size: 0.85rem; background: transparent;">
                <div class="container-fluid">
                    &copy; <?php echo date('Y'); ?> <strong>Sistem Informasi Audit Internal SMKP Minerba</strong> — Kepdirjen 185
                </div>
            </footer>
        <?php endif; ?>
    </div>

    <!-- Bootstrap 5 JS (Hybrid Local & CDN Fallback) -->
    <script src="<?php echo asset('vendor/bootstrap/bootstrap.bundle.min.js'); ?>" nonce="<?php echo e($cspNonce ?? ''); ?>"></script>
    <script nonce="<?php echo e($cspNonce ?? ''); ?>">
        if (typeof bootstrap === 'undefined') {
            loadFallbackScript('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js');
        }
    </script>

    <!-- Tom Select JS for Searchable Dropdowns (Hybrid Local & CDN Fallback) -->
    <script src="<?php echo asset('vendor/tom-select/tom-select.complete.min.js'); ?>" nonce="<?php echo e($cspNonce ?? ''); ?>"></script>
    <script nonce="<?php echo e($cspNonce ?? ''); ?>">
        if (typeof TomSelect === 'undefined') {
            loadFallbackScript('https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js');
        }
    </script>

    <!-- Sidebar & Searchable Select Script -->
    <script nonce="<?php echo e($cspNonce ?? ''); ?>">
        function initSearchableSelects(container = document) {
            if (typeof TomSelect === 'undefined') return;

            container.querySelectorAll('select.select-searchable, select[data-searchable="true"]').forEach(function(selectEl) {
                if (selectEl.tomselect) return; // avoid duplicate initialization

                const allowCreate = selectEl.dataset.allowCreate === 'true';
                const hasOnChange = selectEl.dataset.autoSubmit === 'true' || (selectEl.getAttribute('onchange') && selectEl.getAttribute('onchange').includes('submit'));

                const ts = new TomSelect(selectEl, {
                    create: allowCreate,
                    plugins: ['dropdown_input'],
                    placeholder: selectEl.getAttribute('placeholder') || '-- Ketik untuk mencari --',
                    maxOptions: 1000,
                    render: {
                        no_results: function(data, escape) {
                            return '<div class="no-results p-2 text-muted small"><i class="bi bi-search me-1"></i> Tidak ada hasil untuk "' + escape(data.input) + '"</div>';
                        }
                    }
                });

                if (hasOnChange) {
                    ts.on('change', function() {
                        if (selectEl.form) selectEl.form.submit();
                    });
                }
            });
        }

        // Prevent Bootstrap 5 modal focus-trap from stealing focus from Tom Select elements
        document.addEventListener('focusin', function(e) {
            if (e.target && (e.target.closest('.ts-wrapper') || e.target.closest('.ts-dropdown'))) {
                e.stopPropagation();
            }
        }, true);

        // Global Form Confirmation Handler (CSP Compliant)
        document.addEventListener('submit', function(e) {
            const form = e.target;
            const confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg) {
                if (!confirm(confirmMsg)) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }
        });

        // Global Auto-Submit Handler (CSP Compliant)
        document.addEventListener('change', function(e) {
            if (e.target && e.target.matches('[data-auto-submit="true"]')) {
                if (e.target.form) {
                    e.target.form.submit();
                }
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const sidebarWrapper = document.getElementById('sidebarWrapper');
            const sidebarOpenBtn = document.getElementById('sidebarOpenBtn');
            const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

            if (sidebarOpenBtn && sidebarWrapper) {
                sidebarOpenBtn.addEventListener('click', function() {
                    sidebarWrapper.classList.add('show');
                });
            }

            if (sidebarCloseBtn && sidebarWrapper) {
                sidebarCloseBtn.addEventListener('click', function() {
                    sidebarWrapper.classList.remove('show');
                });
            }

            // Initialize searchable dropdowns on page load
            initSearchableSelects();
        });

        // Auto-initialize searchable dropdowns when any Bootstrap modal opens
        document.addEventListener('shown.bs.modal', function(event) {
            initSearchableSelects(event.target);
        });
    </script>

    <?php if (auth()->check()): ?>
        <!-- Client-Side Auto-Logout on Inactivity Watcher -->
        <script nonce="<?php echo e($cspNonce ?? ''); ?>">
            (function() {
                const idleTimeoutMinutes = <?php echo (int) config('session.idle_timeout', 60); ?>;
                const idleTimeoutSeconds = idleTimeoutMinutes * 60;
                const warningWindowSeconds = Math.min(60, Math.max(10, Math.floor(idleTimeoutSeconds * 0.2)));

                const keepAliveUrl = "<?php echo route('session.keep-alive'); ?>";
                const autoLogoutUrl = "<?php echo route('session.auto-logout'); ?>";
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "<?php echo csrf_token(); ?>";

                let lastActivityTime = Date.now();
                let isWarningModalShown = false;
                let warningModalInstance = null;
                let isLoggingOut = false;

                function getModal() {
                    if (!warningModalInstance) {
                        const modalEl = document.getElementById('sessionTimeoutWarningModal');
                        if (modalEl && typeof bootstrap !== 'undefined') {
                            warningModalInstance = new bootstrap.Modal(modalEl, {
                                backdrop: 'static',
                                keyboard: false
                            });
                        }
                    }
                    return warningModalInstance;
                }

                function recordUserActivity() {
                    if (isWarningModalShown || isLoggingOut) return;
                    const now = Date.now();
                    if (now - lastActivityTime > 3000) {
                        lastActivityTime = now;
                    }
                }

                function keepAlive() {
                    fetch(keepAliveUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        }
                    }).then(response => {
                        if (response.ok) {
                            lastActivityTime = Date.now();
                            hideWarningModal();
                        } else if (response.status === 401) {
                            window.location.href = "<?php echo route('login'); ?>";
                        }
                    }).catch(() => {
                        lastActivityTime = Date.now();
                        hideWarningModal();
                    });
                }

                function triggerAutoLogout() {
                    if (isLoggingOut) return;
                    isLoggingOut = true;

                    const countdownEl = document.getElementById('sessionCountdownDisplay');
                    if (countdownEl) {
                        countdownEl.textContent = '0s';
                    }

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = autoLogoutUrl;

                    const tokenInput = document.createElement('input');
                    tokenInput.type = 'hidden';
                    tokenInput.name = '_token';
                    tokenInput.value = csrfToken;
                    form.appendChild(tokenInput);

                    document.body.appendChild(form);
                    form.submit();
                }

                function showWarningModal(remainingSeconds) {
                    if (isLoggingOut) return;
                    isWarningModalShown = true;
                    const countdownEl = document.getElementById('sessionCountdownDisplay');
                    if (countdownEl) {
                        countdownEl.textContent = remainingSeconds + 's';
                    }
                    const modal = getModal();
                    if (modal) {
                        modal.show();
                    }
                }

                function hideWarningModal() {
                    isWarningModalShown = false;
                    const modal = getModal();
                    if (modal) {
                        modal.hide();
                    }
                }

                const activityEvents = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];
                activityEvents.forEach(evt => {
                    window.addEventListener(evt, recordUserActivity, { passive: true });
                });

                const inactivityInterval = setInterval(function() {
                    if (isLoggingOut) return;

                    const elapsedSeconds = Math.floor((Date.now() - lastActivityTime) / 1000);
                    const remainingSeconds = idleTimeoutSeconds - elapsedSeconds;

                    if (remainingSeconds <= 0) {
                        clearInterval(inactivityInterval);
                        triggerAutoLogout();
                    } else if (remainingSeconds <= warningWindowSeconds) {
                        showWarningModal(remainingSeconds);
                    } else if (isWarningModalShown) {
                        hideWarningModal();
                    }
                }, 1000);

                document.addEventListener('DOMContentLoaded', function() {
                    const btnKeepAlive = document.getElementById('btnTimeoutKeepAlive');
                    if (btnKeepAlive) {
                        btnKeepAlive.addEventListener('click', function() {
                            keepAlive();
                        });
                    }

                    const btnLogoutNow = document.getElementById('btnTimeoutLogoutNow');
                    if (btnLogoutNow) {
                        btnLogoutNow.addEventListener('click', function() {
                            triggerAutoLogout();
                        });
                    }
                });
            })();
        </script>
    <?php endif; ?>

    <?php echo $scripts ?? ''; ?>
</body>
</html>
