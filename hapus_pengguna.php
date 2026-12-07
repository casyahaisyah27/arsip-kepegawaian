<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('manajemen_pengguna', 'delete');

$id            = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$user_id_login = (int) ($_SESSION['user_id'] ?? 0);

if ($id <= 0) {
    header('Location: manajemen_pengguna.php');
    exit;
}

/* =========================================================
   1. CEGAH HAPUS AKUN YANG SEDANG DIGUNAKAN
========================================================= */
if ($id === $user_id_login) {
    header('Location: manajemen_pengguna.php?status=hapus_diri_sendiri');
    exit;
}

/* =========================================================
   2. CEK KEBERADAAN DATA & ROLE PENGGUNA
========================================================= */
$stmtGet = mysqli_prepare($koneksi, "SELECT id, role FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtGet, 'i', $id);
mysqli_stmt_execute($stmtGet);
$resGet = mysqli_stmt_get_result($stmtGet);
$target = mysqli_fetch_assoc($resGet);
mysqli_stmt_close($stmtGet);

if (!$target) {
    header('Location: manajemen_pengguna.php?status=hapus_gagal');
    exit;
}

// Cegah penghapusan jika target adalah satu-satunya admin tersisa
if (strtolower($target['role'] ?? '') === 'admin') {
    $resAdmin = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users WHERE LOWER(role) = 'admin'");
    $jmlAdmin = (int) (mysqli_fetch_assoc($resAdmin)['total'] ?? 0);
    if ($jmlAdmin <= 1) {
        header('Location: manajemen_pengguna.php?status=hapus_gagal');
        exit;
    }
}

/* =========================================================
   3. HAPUS DATA PENGGUNA
========================================================= */
$stmtDel = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmtDel, 'i', $id);

if (mysqli_stmt_execute($stmtDel)) {
    mysqli_stmt_close($stmtDel);
    header('Location: manajemen_pengguna.php?status=hapus_berhasil');
    exit;
}

mysqli_stmt_close($stmtDel);
header('Location: manajemen_pengguna.php?status=hapus_gagal');
exit;