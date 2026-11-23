<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/flash.php';

// Wajib Login
require_login();

$currentUser = get_logged_user();
$currentPage = basename($_SERVER['PHP_SELF']);

if (!isset($pageTitle)) {
    $pageTitle = 'Overview';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= clean($pageTitle); ?> - GameStock</title>
    <!-- Vanilla CSS Stylesheet (Murni Tanpa Framework) -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <style>
        /* Topbar Search Styling (Bypass Browser Cache) */
        .topbar-search-form {
            display: flex;
            align-items: center;
            margin: 0;
        }
        .topbar-search-box {
            display: flex;
            align-items: center;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9999px;
            height: 42px;
            width: 260px;
            padding: 0 14px;
            gap: 8px;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }
        .topbar-search-box:hover {
            border-color: #cbd5e1;
            background-color: #f1f5f9;
        }
        .topbar-search-box:focus-within {
            background-color: #ffffff;
            border-color: #16181a;
            box-shadow: 0 0 0 3px rgba(22, 24, 26, 0.08);
            width: 300px;
        }
        .topbar-search-btn {
            background: transparent !important;
            border: none !important;
            outline: none !important;
            padding: 0 !important;
            margin: 0 !important;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            cursor: pointer;
            transition: color 0.15s ease;
            flex-shrink: 0;
            box-shadow: none !important;
            border-radius: 0 !important;
        }
        .topbar-search-btn:hover {
            color: #16181a;
        }
        .topbar-search-input {
            border: none !important;
            background: transparent !important;
            outline: none !important;
            box-shadow: none !important;
            font-size: 0.86rem;
            color: #16181a;
            width: 100%;
            font-family: inherit;
            padding: 0 !important;
            margin: 0 !important;
        }
        .topbar-search-input::placeholder {
            color: #94a3b8;
            font-size: 0.83rem;
        }
        .topbar-search-clear {
            color: #94a3b8;
            text-decoration: none;
            font-size: 1.25rem;
            line-height: 1;
            padding: 2px 4px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }
        .topbar-search-clear:hover {
            color: #ef4444;
            background-color: rgba(239, 68, 68, 0.1);
        }
        /* Responsive Mobile Overrides (Bypass Browser Cache) */
        @media (max-width: 768px) {
            html, body {
                overflow-x: hidden !important;
                width: 100% !important;
                max-width: 100vw !important;
            }
            .app-wrapper {
                flex-direction: column !important;
                min-height: 100vh !important;
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
            }
            .app-sidebar {
                position: fixed !important;
                bottom: 0 !important;
                top: auto !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                height: 60px !important;
                flex-direction: row !important;
                padding: 0 !important;
                background-color: #121416 !important;
                border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.25) !important;
                z-index: 9999 !important;
                align-items: center !important;
                justify-content: center !important;
            }
            .sidebar-nav {
                flex-direction: row !important;
                justify-content: space-around !important;
                align-items: center !important;
                width: 100% !important;
                height: 100% !important;
                gap: 0 !important;
                margin: 0 !important;
                padding: 0 4px !important;
            }
            .nav-item {
                flex-direction: column !important;
                width: 33.33% !important;
                height: 100% !important;
                border-radius: 0 !important;
                padding: 6px 0 !important;
                gap: 3px !important;
                color: #94a3b8 !important;
                justify-content: center !important;
                align-items: center !important;
                background: transparent !important;
                text-decoration: none !important;
            }
            .nav-item svg {
                width: 20px !important;
                height: 20px !important;
            }
            .mobile-nav-label {
                display: block !important;
                font-size: 0.68rem !important;
                font-weight: 600 !important;
            }
            .nav-item.active {
                color: #ffffff !important;
            }
            .nav-item.active .mobile-nav-label {
                color: #ffffff !important;
                font-weight: 700 !important;
            }
            .desktop-only {
                display: none !important;
            }
            .mobile-logout-item {
                display: flex !important;
            }
            .mobile-logo-circle {
                display: flex !important;
                width: 34px !important;
                height: 34px !important;
                border-radius: 10px !important;
                background-color: #f6efe1 !important;
                color: #16181a !important;
                font-weight: 800 !important;
                font-size: 0.85rem !important;
                align-items: center !important;
                justify-content: center !important;
                flex-shrink: 0 !important;
            }
            .app-main {
                padding: 16px 14px 84px !important;
                width: 100% !important;
                max-width: 100vw !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
                overflow-x: hidden !important;
            }
            .topbar-header {
                display: flex !important;
                flex-wrap: wrap !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 12px !important;
                margin-bottom: 20px !important;
                width: 100% !important;
                min-width: 0 !important;
            }
            .topbar-brand-wrap {
                display: flex !important;
                align-items: center !important;
                gap: 10px !important;
                min-width: 0 !important;
                flex-shrink: 1 !important;
            }
            .topbar-title {
                font-size: 1.35rem !important;
                line-height: 1.2 !important;
                margin: 0 !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
            .topbar-actions {
                display: contents !important;
            }
            .user-profile-pill {
                order: 2 !important;
                padding: 4px 8px 4px 4px !important;
                font-size: 0.8rem !important;
                max-width: 140px !important;
                flex-shrink: 0 !important;
            }
            .user-profile-name {
                max-width: 80px !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
            .user-avatar-circle {
                width: 28px !important;
                height: 28px !important;
                font-size: 0.78rem !important;
            }
            .topbar-search-form {
                order: 3 !important;
                width: 100% !important;
                margin-top: 4px !important;
            }
            .topbar-search-box {
                width: 100% !important;
                height: 40px !important;
                box-sizing: border-box !important;
            }
            .top-dashboard-grid {
                grid-template-columns: 100% !important;
                gap: 14px !important;
                margin-bottom: 22px !important;
                min-width: 0 !important;
                width: 100% !important;
            }
            .portfolio-card {
                padding: 18px 16px !important;
                min-height: auto !important;
                border-radius: 16px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .portfolio-balance-amount {
                font-size: 1.55rem !important;
            }
            .assets-card-grid {
                grid-template-columns: 100% !important;
                gap: 12px !important;
                min-width: 0 !important;
                width: 100% !important;
            }
            .asset-card {
                padding: 16px 14px !important;
                min-height: auto !important;
                border-radius: 16px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .asset-main-val {
                font-size: 1.3rem !important;
            }
            .bottom-dashboard-grid {
                grid-template-columns: 100% !important;
                gap: 18px !important;
                width: 100% !important;
                min-width: 0 !important;
            }
            .table-section-card {
                padding: 16px 12px !important;
                border-radius: 16px !important;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
            }
            .table-top-actions {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 12px !important;
            }
            .table-filter-pills {
                width: 100% !important;
                display: flex !important;
                gap: 6px !important;
            }
            .filter-chip {
                flex: 1 !important;
                text-align: center !important;
                padding: 7px 0 !important;
                font-size: 0.78rem !important;
            }
            .table-swipe-hint {
                display: flex !important;
                align-items: center !important;
                gap: 6px !important;
                font-size: 0.74rem !important;
                color: #64748b !important;
                margin-bottom: 12px !important;
                background: #f8fafc !important;
                padding: 6px 10px !important;
                border-radius: 8px !important;
                border: 1px dashed #cbd5e1 !important;
            }
            .table-responsive {
                width: 100% !important;
                max-width: 100% !important;
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch !important;
                box-sizing: border-box !important;
                display: block !important;
            }
            .custom-table {
                min-width: 520px !important;
            }
            .action-dark-card {
                padding: 20px 16px !important;
                border-radius: 16px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .filter-form-box {
                flex-direction: column !important;
                align-items: stretch !important;
                width: 100% !important;
                gap: 10px !important;
            }
            .filter-dates-group {
                flex-direction: column !important;
                align-items: stretch !important;
                width: 100% !important;
                gap: 8px !important;
            }
            .date-field {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                width: 100% !important;
                gap: 8px !important;
            }
            .date-field .form-control {
                flex: 1 !important;
            }
            .date-sep {
                display: none !important;
            }
            .filter-buttons-group {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 8px !important;
                width: 100% !important;
            }
            .filter-buttons-group .btn {
                width: 100% !important;
                justify-content: center !important;
            }
        }
    </style>
</head>
<body>

<div class="app-wrapper">
    <!-- Sidebar Sempit Desktop / Fixed Bottom Bar Mobile -->
    <aside class="app-sidebar">
        <!-- Cream Logo Button (Desktop Only) -->
        <a href="index.php" class="brand-logo-btn desktop-only" title="GameStock">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="2" width="20" height="20" rx="5"></rect>
                <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path>
            </svg>
        </a>

        <!-- Navigation Icons -->
        <nav class="sidebar-nav">
            <!-- 1. Overview -->
            <a href="index.php" class="nav-item <?= ($currentPage == 'index.php') ? 'active' : ''; ?>" title="Overview / Stok">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
                <span class="mobile-nav-label">Stok</span>
            </a>

            <!-- 2. Penjualan -->
            <a href="penjualan.php" class="nav-item <?= ($currentPage == 'penjualan.php' || $currentPage == 'jual.php') ? 'active' : ''; ?>" title="Rekapan Laba & Penjualan">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"></line>
                    <line x1="12" y1="20" x2="12" y2="4"></line>
                    <line x1="6" y1="20" x2="6" y2="14"></line>
                </svg>
                <span class="mobile-nav-label">Laba</span>
            </a>

            <!-- 3. Logout (Mobile Only di Bottom Nav) -->
            <a href="logout.php" class="nav-item mobile-logout-item" title="Keluar" onclick="return confirm('Apakah Anda yakin ingin logout?');">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span class="mobile-nav-label">Keluar</span>
            </a>
        </nav>

        <!-- Footer Logout (Desktop Only) -->
        <div class="sidebar-footer desktop-only">
            <a href="logout.php" class="logout-item" title="Keluar / Logout" onclick="return confirm('Apakah Anda yakin ingin logout?');">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="app-main">
        <!-- Topbar Header -->
        <header class="topbar-header">
            <div class="topbar-brand-wrap" style="display: flex; align-items: center; gap: 12px;">
                <div class="mobile-logo-circle">GS</div>
                <h1 class="topbar-title"><?= clean($pageTitle); ?></h1>
            </div>

            <div class="topbar-actions">
                <!-- Search Form Bar -->
                <?php
                $currentScript = basename($_SERVER['PHP_SELF'] ?? '');
                $searchTarget = ($currentScript === 'penjualan.php') ? 'penjualan.php' : 'index.php';
                $currentSearch = trim($_GET['search'] ?? '');
                ?>
                <form action="<?= $searchTarget; ?>" method="GET" class="topbar-search-form">
                    <?php if (isset($_GET['filter']) && $_GET['filter'] !== 'semua' && $searchTarget === 'index.php'): ?>
                        <input type="hidden" name="filter" value="<?= clean($_GET['filter']); ?>">
                    <?php endif; ?>
                    <?php if (!empty($_GET['tgl_mulai']) && $searchTarget === 'penjualan.php'): ?>
                        <input type="hidden" name="tgl_mulai" value="<?= clean($_GET['tgl_mulai']); ?>">
                    <?php endif; ?>
                    <?php if (!empty($_GET['tgl_selesai']) && $searchTarget === 'penjualan.php'): ?>
                        <input type="hidden" name="tgl_selesai" value="<?= clean($_GET['tgl_selesai']); ?>">
                    <?php endif; ?>

                    <div class="topbar-search-box" style="display:flex; align-items:center; background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:9999px; height:42px; width:260px; padding:0 14px; gap:8px; box-sizing:border-box;">
                        <button type="submit" class="topbar-search-btn" title="Cari" style="background:transparent; border:none; outline:none; padding:0; margin:0; display:flex; align-items:center; justify-content:center; color:#64748b; cursor:pointer; flex-shrink:0;">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </button>
                        <input type="text" name="search" id="topbarSearchInput" class="topbar-search-input" placeholder="Cari stok atau catatan..." value="<?= clean($currentSearch); ?>" autocomplete="off" style="border:none; outline:none; background:transparent; font-family:inherit; font-size:0.86rem; color:#1e293b; width:100%; padding:0; margin:0; box-shadow:none;">
                        <a href="<?= $searchTarget; ?><?= (isset($_GET['filter']) && $_GET['filter'] !== 'semua') ? '?filter=' . urlencode($_GET['filter']) : ''; ?>" id="topbarSearchClear" class="topbar-search-clear" title="Hapus pencarian" style="<?= empty($currentSearch) ? 'display:none;' : 'display:flex;'; ?> color:#94a3b8; text-decoration:none; font-size:1.25rem; line-height:1; padding:2px 4px; border-radius:50%; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0;">&times;</a>
                    </div>
                </form>

                <!-- User Profile Pill -->
                <div class="user-profile-pill">
                    <div class="user-avatar-circle">
                        <?= strtoupper(substr($currentUser['username'] ?? 'A', 0, 1)); ?>
                    </div>
                    <span class="user-profile-name"><?= clean($currentUser['nama_lengkap'] ?? 'Admin'); ?></span>
                    <svg class="desktop-only" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        <?php render_flash(); ?>
