<?php
/**
 * Halaman Manajemen & Daftar Stok Akun Game
 * PHP Native - Vanilla CSS
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/flash.php';

require_login();
$userId = (int)($_SESSION['user_id'] ?? 0);

$pageTitle = 'Stok Akun';
require_once __DIR__ . '/includes/header.php';

// Filter & Parameter
$filter = $_GET['filter'] ?? 'semua';
$search = trim($_GET['search'] ?? '');
$selectedBulan = $_GET['bulan'] ?? '';
$selectedMinggu = isset($_GET['minggu']) ? (int)$_GET['minggu'] : 0;

$where = ["user_id = $userId"];
if ($filter === 'ready') {
    $where[] = "sisa_stok > 0";
} elseif ($filter === 'habis') {
    $where[] = "sisa_stok = 0";
}

// Filter minggu jika diteruskan dari overview
$filterMingguText = '';
if (!empty($selectedBulan) && preg_match('/^\d{4}-\d{2}$/', $selectedBulan) && $selectedMinggu >= 1 && $selectedMinggu <= 4) {
    $tahun = (int)date('Y', strtotime($selectedBulan . '-01'));
    $bulan = (int)date('m', strtotime($selectedBulan . '-01'));
    $daysInMonth = (int)date('t', strtotime($selectedBulan . '-01'));
    
    $weeksDef = [
        1 => ['start' => sprintf('%04d-%02d-01', $tahun, $bulan), 'end' => sprintf('%04d-%02d-07', $tahun, $bulan), 'range' => '01 - 07'],
        2 => ['start' => sprintf('%04d-%02d-08', $tahun, $bulan), 'end' => sprintf('%04d-%02d-14', $tahun, $bulan), 'range' => '08 - 14'],
        3 => ['start' => sprintf('%04d-%02d-15', $tahun, $bulan), 'end' => sprintf('%04d-%02d-21', $tahun, $bulan), 'range' => '15 - 21'],
        4 => ['start' => sprintf('%04d-%02d-22', $tahun, $bulan), 'end' => sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth), 'range' => '22 - ' . $daysInMonth]
    ];
    
    $wInfo = $weeksDef[$selectedMinggu];
    $where[] = "tanggal_beli >= '{$wInfo['start']}' AND tanggal_beli <= '{$wInfo['end']}'";
    $filterMingguText = "Minggu $selectedMinggu ({$wInfo['range']} " . format_bulan_tahun($selectedBulan) . ")";
}

if (!empty($search)) {
    $safeSearch = mysqli_real_escape_string($conn, $search);
    $where[] = "(LOWER(nama_akun) LIKE LOWER('%$safeSearch%') OR LOWER(catatan_login) LIKE LOWER('%$safeSearch%'))";
}

$whereSql = "WHERE " . implode(" AND ", $where);
$qStok = mysqli_query($conn, "SELECT * FROM stok_akun $whereSql ORDER BY sisa_stok > 0 DESC, id DESC");

// Hitung ringkasan cepat stok
$qSummary = mysqli_query($conn, "SELECT 
    COUNT(id) AS total_item,
    COALESCE(SUM(jumlah_total), 0) AS total_unit,
    COALESCE(SUM(sisa_stok), 0) AS sisa_unit,
    COALESCE(SUM((modal / jumlah_total) * sisa_stok), 0) AS total_modal_ready
    FROM stok_akun 
    WHERE user_id = $userId");
$sumStok = mysqli_fetch_assoc($qSummary);
?>

<!-- RINGKASAN CEPAT STOK -->
<div class="assets-card-grid" style="margin-bottom: 24px;">
    <!-- Sisa Stok Ready -->
    <div class="asset-card asset-card-green" style="min-height: 140px;">
        <div class="asset-top-row">
            <div>
                <div class="asset-main-val"><?= (int)$sumStok['sisa_unit']; ?> Unit</div>
                <div class="asset-sub-val">Sisa Stok Siap Dijual</div>
            </div>
        </div>
        <div class="asset-bottom-row" style="padding-top: 10px;">
            <div class="asset-status-pill">Ready Stok</div>
        </div>
    </div>

    <!-- Modal Tertahan -->
    <div class="asset-card asset-card-purple" style="min-height: 140px;">
        <div class="asset-top-row">
            <div>
                <div class="asset-main-val"><?= format_rupiah($sumStok['total_modal_ready']); ?></div>
                <div class="asset-sub-val">Modal Tertahan di Stok Aktif</div>
            </div>
        </div>
        <div class="asset-bottom-row" style="padding-top: 10px;">
            <div class="asset-status-pill">Modal Aktif</div>
        </div>
    </div>

    <!-- Total Item Akun -->
    <div class="asset-card asset-card-yellow" style="min-height: 140px;">
        <div class="asset-top-row">
            <div>
                <div class="asset-main-val"><?= (int)$sumStok['total_item']; ?> Judul</div>
                <div class="asset-sub-val">Total Akun Pernah Diinput (<?= (int)$sumStok['total_unit']; ?> Unit)</div>
            </div>
        </div>
        <div class="asset-bottom-row" style="padding-top: 10px;">
            <div class="asset-status-pill">Total Inventaris</div>
        </div>
    </div>
</div>

<!-- TABEL DAFTAR STOK AKUN (FULL WIDTH) -->
<div class="table-section-card" id="daftarStok">
        <div class="table-top-actions">
            <div>
                <h3 style="font-size: 1.15rem; font-weight: 800; letter-spacing: -0.01em;">Daftar Stok Akun</h3>
                <span style="font-size: 0.8rem; color: var(--text-secondary);">Inventaris aktif & riwayat modal</span>
                
                <?php if (!empty($filterMingguText)): ?>
                    <div style="margin-top: 6px; display: inline-flex; align-items: center; gap: 8px; background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 700;">
                        <span>Memfilter: <strong><?= clean($filterMingguText); ?></strong></span>
                        <a href="stok.php<?= !empty($search) ? '?search=' . urlencode($search) : ''; ?>" style="color: #b45309; text-decoration: none; font-size: 1.1rem; line-height: 1;" title="Hapus filter minggu">&times;</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($search)): ?>
                    <div style="margin-top: 6px; display: inline-flex; align-items: center; gap: 8px; background: #e0f2fe; color: #0369a1; padding: 4px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 600;">
                        <span>Pencarian: <strong>"<?= clean($search); ?>"</strong></span>
                        <a href="stok.php<?= ($filter !== 'semua') ? '?filter=' . urlencode($filter) : ''; ?><?= ($selectedMinggu > 0) ? '&bulan='.$selectedBulan.'&minggu='.$selectedMinggu : ''; ?>" style="color: #0284c7; text-decoration: none; font-size: 1.1rem; line-height: 1;" title="Hapus filter pencarian">&times;</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Filter Pills Tabs -->
            <div class="table-filter-pills">
                <?php
                $baseQuery = [];
                if (!empty($selectedBulan)) $baseQuery['bulan'] = $selectedBulan;
                if ($selectedMinggu > 0) $baseQuery['minggu'] = $selectedMinggu;
                if (!empty($search)) $baseQuery['search'] = $search;

                $urlSemua = 'stok.php?' . http_build_query(array_merge($baseQuery, ['filter' => 'semua']));
                $urlReady = 'stok.php?' . http_build_query(array_merge($baseQuery, ['filter' => 'ready']));
                $urlHabis = 'stok.php?' . http_build_query(array_merge($baseQuery, ['filter' => 'habis']));
                ?>
                <a href="<?= $urlSemua; ?>" class="filter-chip <?= ($filter === 'semua') ? 'active' : ''; ?>">Semua</a>
                <a href="<?= $urlReady; ?>" class="filter-chip <?= ($filter === 'ready') ? 'active' : ''; ?>">Ready</a>
                <a href="<?= $urlHabis; ?>" class="filter-chip <?= ($filter === 'habis') ? 'active' : ''; ?>">Habis</a>
            </div>
        </div>

        <div class="table-swipe-hint">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="13 17 18 12 13 7"></polyline>
                <polyline points="6 17 11 12 6 7"></polyline>
            </svg>
            <span>Geser tabel ke samping untuk melihat aksi & detail</span>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Akun</th>
                        <th>Total Modal</th>
                        <th>Sisa Unit</th>
                        <th>Modal/Unit</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($qStok) > 0): ?>
                        <?php while ($s = mysqli_fetch_assoc($qStok)): 
                            $modalPerAkun = ($s['jumlah_total'] > 0) ? ($s['modal'] / $s['jumlah_total']) : $s['modal'];
                            $isReady = $s['sisa_stok'] > 0;
                            $inisial = strtoupper(substr($s['nama_akun'], 0, 2));
                            $searchData = strtolower(clean($s['nama_akun'] . ' ' . $s['catatan_login'] . ' ' . $s['tanggal_beli'] . ' ' . $s['modal']));
                        ?>
                            <tr class="stok-row" data-search="<?= $searchData; ?>">
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div class="account-avatar-sq"><?= $inisial; ?></div>
                                        <div>
                                            <strong style="display: block; font-size: 0.92rem; color: var(--text-primary);"><?= clean($s['nama_akun']); ?></strong>
                                            <span style="font-size: 0.78rem; color: var(--text-secondary);"><?= format_tanggal($s['tanggal_beli']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= format_rupiah($s['modal']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge <?= $isReady ? 'badge-tersedia' : 'badge-habis'; ?>">
                                        <?= (int)$s['sisa_stok']; ?> / <?= (int)$s['jumlah_total']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="color: var(--text-secondary); font-size: 0.85rem;">
                                        <?= format_rupiah($modalPerAkun); ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="btn-group">
                                        <?php if ($isReady): ?>
                                             <a href="jual.php?id=<?= $s['id']; ?>" class="btn btn-dark btn-sm" title="Jual Akun">
                                                Jual
                                            </a>
                                        <?php endif; ?>

                                        <?php if (!empty($s['catatan_login'])): ?>
                                            <button type="button" class="btn btn-outline btn-sm" onclick="alert('Catatan Akun:\n\n<?= addslashes(clean($s['catatan_login'])); ?>')">
                                                Intip
                                            </button>
                                        <?php endif; ?>

                                        <a href="stok_form.php?id=<?= $s['id']; ?>" class="btn btn-outline btn-sm" title="Edit">
                                            Edit
                                        </a>

                                        <a href="stok_hapus.php?id=<?= $s['id']; ?>" 
                                           class="btn btn-danger-outline btn-sm btn-confirm-delete" 
                                           data-confirm-msg="Yakin ingin menghapus stok '<?= clean($s['nama_akun']); ?>'?" 
                                           title="Hapus">
                                            Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="initial-empty-row">
                            <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-secondary);">
                                <?php if (!empty($search)): ?>
                                    Tidak ditemukan stok akun dengan kata kunci <strong>"<?= clean($search); ?>"</strong>.
                                    <div style="margin-top: 12px;">
                                        <a href="stok.php" class="btn btn-outline btn-sm">Reset Pencarian</a>
                                    </div>
                                <?php else: ?>
                                    Belum ada data stok akun.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
