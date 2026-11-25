<?php
/**
 * Hapus Stok Akun
 * PHP Native
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/flash.php';

require_login();
$userId = (int)($_SESSION['user_id'] ?? 0);

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id, nama_akun FROM stok_akun WHERE id = ? AND user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $id, $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $stok = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($stok) {
        mysqli_begin_transaction($conn);
        try {
            // 1. Hapus riwayat penjualan terkait stok ini di database
            $delJual = mysqli_prepare($conn, "DELETE FROM penjualan WHERE stok_id = ?");
            mysqli_stmt_bind_param($delJual, "i", $id);
            mysqli_stmt_execute($delJual);
            mysqli_stmt_close($delJual);

            // 2. Hapus data stok dari tabel stok_akun
            $delStok = mysqli_prepare($conn, "DELETE FROM stok_akun WHERE id = ? AND user_id = ?");
            mysqli_stmt_bind_param($delStok, "ii", $id, $userId);
            mysqli_stmt_execute($delStok);
            $affected = mysqli_stmt_affected_rows($delStok);
            mysqli_stmt_close($delStok);

            if ($affected > 0) {
                mysqli_commit($conn);
                set_flash('success', "Stok '{$stok['nama_akun']}' beserta data terkait di database berhasil dihapus.");
            } else {
                mysqli_rollback($conn);
                set_flash('error', "Data stok tidak ditemukan atau gagal dihapus dari database.");
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            set_flash('error', "Gagal menghapus stok dari database: " . $e->getMessage());
        }
    } else {
        set_flash('error', "Data stok tidak ditemukan atau bukan milik akun Anda.");
    }
} else {
    set_flash('error', "ID stok tidak valid.");
}

header("Location: stok.php");
exit;
