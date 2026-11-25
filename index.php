<?php
/**
 * Dashboard Overview - Exact Fintech UI Layout
 * PHP Native
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/flash.php';

require_login();
$userId = (int)($_SESSION['user_id'] ?? 0);

// Handle Tambah Stok Akun Baru dari Dashboard Mingguan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_stok') {
    $tglBeli = $_POST['tanggal_beli'] ?? date('Y-m-d');
    $namaAkun = trim($_POST['nama_akun'] ?? '');
    $modal = (float)($_POST['modal'] ?? 0);
    $jumlah = (int)($_POST['jumlah_total'] ?? 1);
    if ($jumlah <= 0) $jumlah = 1;
    $catatanLogin = trim($_POST['catatan_login'] ?? '');
    $redirectBulan = preg_match('/^\d{4}-\d{2}$/', substr($tglBeli, 0, 7)) ? substr($tglBeli, 0, 7) : date('Y-m');

    if (empty($namaAkun)) {
        set_flash('error', 'Nama/keterangan akun tidak boleh kosong.');
    } elseif ($modal < 0) {
        set_flash('error', 'Modal tidak boleh bernilai negatif.');
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO stok_akun (user_id, tanggal_beli, nama_akun, modal, jumlah_total, sisa_stok, catatan_login) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issdiis", $userId, $tglBeli, $namaAkun, $modal, $jumlah, $jumlah, $catatanLogin);
        if (mysqli_stmt_execute($stmt)) {
            set_flash('success', "Stok '$namaAkun' berhasil ditambahkan dengan modal " . format_rupiah($modal) . ".");
        } else {
            set_flash('error', 'Gagal menambahkan stok: ' . mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);
    }
    header("Location: index.php?bulan=" . urlencode($redirectBulan) . "#rekapSection");
    exit;
}

$pageTitle = 'Overview';
require_once __DIR__ . '/includes/header.php';

// ==========================================
// LOGIKA REKAPITULASI MINGGUAN & BULANAN
// ==========================================
$selectedBulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $selectedBulan)) {
    $selectedBulan = date('Y-m');
}

$tahun = (int)date('Y', strtotime($selectedBulan . '-01'));
$bulan = (int)date('m', strtotime($selectedBulan . '-01'));
$daysInMonth = (int)date('t', strtotime($selectedBulan . '-01'));
$isCurrentMonth = ($selectedBulan === date('Y-m'));

$prevMonth = date('Y-m', strtotime($selectedBulan . '-01 -1 month'));
$nextMonth = date('Y-m', strtotime($selectedBulan . '-01 +1 month'));

// Filter minggu untuk tabel stok (1, 2, 3, 4, atau 0 untuk semua)
$selectedMinggu = isset($_GET['minggu']) ? (int)$_GET['minggu'] : 0;
if ($selectedMinggu < 0 || $selectedMinggu > 4) {
    $selectedMinggu = 0;
}

// 4 Pembagian Minggu per Bulan (7 hari per minggu, minggu ke-4 sampai akhir bulan)
$weeks = [
    1 => [
        'start' => sprintf('%04d-%02d-01', $tahun, $bulan),
        'end'   => sprintf('%04d-%02d-07', $tahun, $bulan),
        'label' => 'Minggu 1',
        'range' => '01 - 07',
        'days'  => 7
    ],
    2 => [
        'start' => sprintf('%04d-%02d-08', $tahun, $bulan),
        'end'   => sprintf('%04d-%02d-14', $tahun, $bulan),
        'label' => 'Minggu 2',
        'range' => '08 - 14',
        'days'  => 7
    ],
    3 => [
        'start' => sprintf('%04d-%02d-15', $tahun, $bulan),
        'end'   => sprintf('%04d-%02d-21', $tahun, $bulan),
        'label' => 'Minggu 3',
        'range' => '15 - 21',
        'days'  => 7
    ],
    4 => [
        'start' => sprintf('%04d-%02d-22', $tahun, $bulan),
        'end'   => sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth),
        'label' => 'Minggu 4',
        'range' => '22 - ' . $daysInMonth,
        'days'  => $daysInMonth - 21
    ]
];

$todayStr = date('Y-m-d');
$monthSummary = [
    'take_unit'   => 0,
    'uang_keluar' => 0,
    'unit_terjual'=> 0,
    'uang_masuk'  => 0,
    'laba_bersih' => 0,
    'arus_kas'    => 0
];
$weeklyData = [];

foreach ($weeks as $wNum => $w) {
    $isCurrentWeek = ($todayStr >= $w['start'] && $todayStr <= $w['end']);

    // 1. Akun Di-take & Uang Keluar (Modal Beli) pada minggu ini
    $qStokW = mysqli_query($conn, "SELECT 
        COUNT(id) AS jml_trx,
        COALESCE(SUM(jumlah_total), 0) AS total_unit,
        COALESCE(SUM(modal), 0) AS total_keluar 
        FROM stok_akun 
        WHERE user_id = $userId 
        AND tanggal_beli >= '{$w['start']}' AND tanggal_beli <= '{$w['end']}'");
    $dStokW = mysqli_fetch_assoc($qStokW);

    // 2. Akun Terjual, Uang Masuk (Omzet), dan Laba Bersih pada minggu ini
    $qJualW = mysqli_query($conn, "SELECT 
        COALESCE(SUM(p.jumlah_terjual), 0) AS unit_terjual,
        COALESCE(SUM(p.harga_jual), 0) AS total_masuk,
        COALESCE(SUM(p.laba_bersih), 0) AS total_laba 
        FROM penjualan p 
        JOIN stok_akun s ON p.stok_id = s.id 
        WHERE s.user_id = $userId 
        AND p.tanggal_jual >= '{$w['start']}' AND p.tanggal_jual <= '{$w['end']}'");
    $dJualW = mysqli_fetch_assoc($qJualW);

    $unitTake = (int)$dStokW['total_unit'];
    $uangKeluar = (float)$dStokW['total_keluar'];
    $unitJual = (int)$dJualW['unit_terjual'];
    $uangMasuk = (float)$dJualW['total_masuk'];
    $laba = (float)$dJualW['total_laba'];
    $arusKas = $uangMasuk - $uangKeluar;

    $weeklyData[$wNum] = [
        'info'          => $w,
        'is_current'    => $isCurrentWeek,
        'take_unit'     => $unitTake,
        'uang_keluar'   => $uangKeluar,
        'unit_terjual'  => $unitJual,
        'uang_masuk'    => $uangMasuk,
        'laba_bersih'   => $laba,
        'arus_kas'      => $arusKas
    ];

    $monthSummary['take_unit']    += $unitTake;
    $monthSummary['uang_keluar']  += $uangKeluar;
    $monthSummary['unit_terjual'] += $unitJual;
    $monthSummary['uang_masuk']   += $uangMasuk;
    $monthSummary['laba_bersih']  += $laba;
    $monthSummary['arus_kas']     += $arusKas;
}

?>

<!-- SECTION REKAPITULASI MINGGUAN & BULANAN -->
<div class="rekap-section-wrapper" id="rekapSection">
    <div class="rekap-header-row">
        <div class="rekap-title-block">
            <h2>Rekap Performa Mingguan & Bulanan</h2>
            <p>Pantau uang keluar beli akun, omzet masuk, dan perhitungan laba per 7 hari</p>
        </div>

        <div class="month-navigator-pill">
            <a href="index.php?bulan=<?= $prevMonth; ?><?= ($selectedMinggu > 0) ? '&minggu='.$selectedMinggu : ''; ?>#rekapSection" class="month-nav-btn" title="Bulan Sebelumnya">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </a>
            
            <span class="month-current-display">
                <?= format_bulan_tahun($selectedBulan); ?>
            </span>

            <a href="index.php?bulan=<?= $nextMonth; ?><?= ($selectedMinggu > 0) ? '&minggu='.$selectedMinggu : ''; ?>#rekapSection" class="month-nav-btn" title="Bulan Berikutnya">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </a>

            <?php if (!$isCurrentMonth): ?>
                <a href="index.php#rekapSection" class="month-today-btn" title="Kembali ke Bulan Sekarang">
                    Bulan Ini
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- GRAND TOTAL HIGHLIGHT (GABUNGAN 4 MINGGU) -->
    <div class="month-summary-banner">
        <div class="month-summary-grid">
            <!-- 1. Total Laba Bersih Sebulan (Hero) -->
            <div class="month-sum-col">
                <span class="month-sum-label">Laba Bersih Sebulan</span>
                <div class="month-sum-val-hero <?= ($monthSummary['laba_bersih'] >= 0) ? 'text-profit' : 'text-loss'; ?>">
                    <?= ($monthSummary['laba_bersih'] >= 0 ? '+' : '') . format_rupiah($monthSummary['laba_bersih']); ?>
                </div>
                <span class="month-sum-sub">Akumulasi laba bersih dari 4 minggu</span>
            </div>

            <!-- 2. Uang Masuk / Omzet -->
            <div class="month-sum-col">
                <span class="month-sum-label">Total Uang Masuk</span>
                <div class="month-sum-val"><?= format_rupiah($monthSummary['uang_masuk']); ?></div>
            </div>

            <!-- 3. Uang Keluar / Modal Beli -->
            <div class="month-sum-col">
                <span class="month-sum-label">Total Uang Keluar</span>
                <div class="month-sum-val"><?= format_rupiah($monthSummary['uang_keluar']); ?></div>
            </div>

            <!-- 4. Arus Kas Bersih (Net Cashflow) -->
            <div class="month-sum-col">
                <span class="month-sum-label">Arus Kas Bersih</span>
                <div class="month-sum-val <?= ($monthSummary['arus_kas'] >= 0) ? 'text-profit' : 'text-loss'; ?>">
                    <?= ($monthSummary['arus_kas'] >= 0 ? '+' : '') . format_rupiah($monthSummary['arus_kas']); ?>
                </div>
                <span class="month-sum-sub">Selisih uang masuk vs uang keluar</span>
            </div>
        </div>
    </div>

    <!-- 4 KARTU MINGGUAN (7 HARI PER MINGGU) -->
    <div class="weekly-cards-grid">
        <?php foreach ($weeklyData as $wNum => $wData): 
            $wInfo = $wData['info'];
            $isSelected = ($selectedMinggu === $wNum);
        ?>
            <div class="week-card <?= $wData['is_current'] ? 'active-week' : ''; ?>" style="<?= $isSelected ? 'border-color: #16181a; background-color: #fcfcfd;' : ''; ?>">
                <div>
                    <div class="week-card-header">
                        <div>
                            <div class="week-title"><?= $wInfo['label']; ?></div>
                            <div class="week-date-range"><?= $wInfo['range']; ?> <?= format_bulan_tahun($selectedBulan); ?> (<?= $wInfo['days']; ?> hari)</div>
                        </div>
                        <?php if ($wData['is_current']): ?>
                            <span class="week-badge week-badge-current">Minggu Ini</span>
                        <?php elseif ($wData['take_unit'] > 0 || $wData['unit_terjual'] > 0): ?>
                            <span class="week-badge week-badge-past">Ada Transaksi</span>
                        <?php endif; ?>
                    </div>

                    <div class="week-data-rows">
                        <!-- Akun Di-take (Stok Masuk) -->
                        <div class="week-data-row">
                            <span class="week-data-lbl">Akun Di-take:</span>
                            <span class="week-data-val">
                                <?= $wData['take_unit']; ?> Unit
                            </span>
                        </div>
                        <div class="week-data-row" style="margin-top: -4px;">
                            <span class="week-data-lbl" style="font-size: 0.74rem;">Uang Keluar:</span>
                            <span style="font-size: 0.8rem; font-weight: 600; color: #dc2626;">
                                -<?= format_rupiah($wData['uang_keluar']); ?>
                            </span>
                        </div>

                        <!-- Akun Terjual -->
                        <div class="week-data-row" style="margin-top: 6px;">
                            <span class="week-data-lbl">Akun Terjual:</span>
                            <span class="week-data-val">
                                <?= $wData['unit_terjual']; ?> Unit
                            </span>
                        </div>
                        <div class="week-data-row" style="margin-top: -4px;">
                            <span class="week-data-lbl" style="font-size: 0.74rem;">Uang Masuk:</span>
                            <span style="font-size: 0.8rem; font-weight: 600; color: var(--pastel-green-text);">
                                +<?= format_rupiah($wData['uang_masuk']); ?>
                            </span>
                        </div>

                        <div class="week-divider"></div>

                        <!-- Laba Bersih Minggu Ini -->
                        <div class="week-profit-highlight">
                            <span class="week-profit-lbl">Laba Bersih</span>
                            <span class="week-profit-val <?= ($wData['laba_bersih'] >= 0) ? 'text-profit' : 'text-loss'; ?>">
                                <?= ($wData['laba_bersih'] >= 0 ? '+' : '') . format_rupiah($wData['laba_bersih']); ?>
                            </span>
                        </div>

                        <!-- Net Cashflow Minggu Ini -->
                        <div class="week-data-row" style="padding: 0 4px; margin-top: 6px;">
                            <span class="week-data-lbl" style="font-size: 0.74rem;">Net Cashflow:</span>
                            <span style="font-size: 0.78rem; font-weight: 700; color: <?= ($wData['arus_kas'] >= 0) ? 'var(--pastel-green-text)' : '#dc2626'; ?>;">
                                <?= ($wData['arus_kas'] >= 0 ? '+' : '') . format_rupiah($wData['arus_kas']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi Minggu Ini -->
                <?php $defaultTglMinggu = $wData['is_current'] ? $todayStr : $wInfo['start']; ?>
                <div class="week-filter-action" style="display: flex; gap: 6px;">
                    <a href="stok.php?bulan=<?= $selectedBulan; ?>&minggu=<?= $wNum; ?>" class="week-filter-btn" style="flex: 1;">
                        Lihat Stok
                    </a>
                    <button type="button" class="week-filter-btn" style="flex: 1; cursor: pointer; background-color: #16181a; color: #ffffff; border-color: #16181a;" onclick="bukaModalTambahStok('<?= $defaultTglMinggu; ?>', '<?= clean($wInfo['label'] . ' (' . $wInfo['range'] . ' ' . format_bulan_tahun($selectedBulan) . ')'); ?>')">
                        + Tambah
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ACTION BANNER MENUJU INVENTARIS & STOK AKUN -->
<div style="background:#ffffff; border:1px solid var(--border-subtle); border-radius:var(--radius-card); padding:24px 28px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:18px; margin-top:10px; box-shadow:0 2px 8px rgba(0,0,0,0.02);">
    <div style="display:flex; align-items:center; gap:16px;">
        <div style="width:48px; height:48px; border-radius:14px; background-color:#16181a; color:#ffffff; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                <line x1="12" y1="22.08" x2="12" y2="12"></line>
            </svg>
        </div>
        <div>
            <h3 style="font-size:1.1rem; font-weight:800; margin:0; color:var(--text-primary); letter-spacing:-0.01em;">Kelola Inventaris & Stok Akun</h3>
            <p style="font-size:0.83rem; color:var(--text-secondary); margin:4px 0 0 0;">Buka halaman inventaris untuk melihat semua akun game, edit data, atau catat penjualan.</p>
        </div>
    </div>
    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
        <a href="stok.php" class="btn btn-dark" style="padding:10px 20px; border-radius:var(--radius-pill); font-weight:700;">
            Buka Halaman Stok &rarr;
        </a>
    </div>
</div>

<!-- MODAL POPUP TAMBAH STOK (MUNCUL SAAT KLIK + TAMBAH DI KARTU MINGGUAN) -->
<div id="modalTambahStok" style="display:none; position:fixed; inset:0; z-index:10000; background:rgba(15, 23, 42, 0.55); backdrop-filter:blur(3px); align-items:center; justify-content:center; padding:16px;" onclick="if(event.target === this) tutupModalTambahStok();">
    <div class="action-dark-card" id="formInputStok" style="width:100%; max-width:420px; margin:0; box-shadow:0 20px 50px rgba(0,0,0,0.35);">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:6px;">
            <div>
                <h3 class="action-dark-title" style="margin-bottom:4px;">Tambah Stok Akun Baru</h3>
                <span id="modalMingguLabel" style="display:inline-block; font-size:0.75rem; font-weight:700; color:#f6efe1; background:rgba(255,255,255,0.12); padding:3px 10px; border-radius:9999px; margin-bottom:8px;"></span>
            </div>
            <button type="button" onclick="tutupModalTambahStok()" title="Tutup" style="background:rgba(255,255,255,0.12); border:none; color:#ffffff; width:32px; height:32px; border-radius:50%; font-size:1.2rem; line-height:1; cursor:pointer; display:flex; align-items:center; justify-content:center; flex-shrink:0;">&times;</button>
        </div>
        <p class="action-dark-desc" style="margin-bottom:18px;">
            Input modal pembelian akun yang Anda take untuk langsung masuk ke rekap minggu ini.
        </p>

        <form action="index.php?bulan=<?= clean($selectedBulan); ?>" method="POST" autocomplete="off">
            <input type="hidden" name="action" value="tambah_stok">
            <input type="hidden" name="jumlah_total" value="1">

            <div class="form-group-dark">
                <label class="form-label-dark">Nama / Jenis Akun</label>
                <input type="text" id="inputNamaAkun" name="nama_akun" class="form-control-dark" placeholder="Contoh: Akun MLBB, Valorant" autocomplete="off" required>
            </div>

            <div class="form-group-dark">
                <label class="form-label-dark">Modal Beli (Rp)</label>
                <input type="number" name="modal" class="form-control-dark" placeholder="0" min="0" step="1000" autocomplete="off" required>
            </div>

            <div class="form-group-dark">
                <label class="form-label-dark">Tanggal Pembelian</label>
                <input type="date" id="inputTanggalBeli" name="tanggal_beli" class="form-control-dark" value="<?= date('Y-m-d'); ?>" autocomplete="off" required>
            </div>

            <div class="form-group-dark" style="margin-bottom: 22px;">
                <label class="form-label-dark">Catatan / Kredensial Login (Opsional)</label>
                <input type="text" name="catatan_login" class="form-control-dark" placeholder="Email / ID / Pass" autocomplete="off">
            </div>

            <div style="display:flex; gap:10px;">
                <button type="button" onclick="tutupModalTambahStok()" style="flex:1; padding:12px 16px; border-radius:9999px; border:1px solid rgba(255,255,255,0.22); background:transparent; color:#ffffff; font-weight:600; font-size:0.88rem; cursor:pointer;">
                    Batal
                </button>
                <button type="submit" class="btn-white-pill" style="flex:2;">
                    Simpan Stok
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalTambahStok(tgl, labelMinggu) {
    var modal = document.getElementById('modalTambahStok');
    var tglInput = document.getElementById('inputTanggalBeli');
    var namaInput = document.getElementById('inputNamaAkun');
    var labelEl = document.getElementById('modalMingguLabel');
    if (tglInput) tglInput.value = tgl;
    if (labelEl) labelEl.textContent = labelMinggu || '';
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    if (namaInput) setTimeout(function() { namaInput.focus(); }, 100);
}

function tutupModalTambahStok() {
    var modal = document.getElementById('modalTambahStok');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') tutupModalTambahStok();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
