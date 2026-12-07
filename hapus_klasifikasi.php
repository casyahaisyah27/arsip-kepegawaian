<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('klasifikasi', 'delete');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header("Location: klasifikasi.php");
    exit;
}

// Ambil kode klasifikasi berdasarkan ID
$stmtGet = mysqli_prepare($koneksi, "SELECT kode FROM klasifikasi WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtGet, "i", $id);
mysqli_stmt_execute($stmtGet);
$resGet = mysqli_stmt_get_result($stmtGet);
$data   = mysqli_fetch_assoc($resGet);
mysqli_stmt_close($stmtGet);

if (!$data) {
    header("Location: klasifikasi.php");
    exit;
}

$kode = $data['kode'];

// Cek apakah kode klasifikasi masih digunakan di surat masuk atau surat keluar
$stmtCek = mysqli_prepare(
    $koneksi,
    "SELECT (
        (SELECT COUNT(*) FROM surat_masuk WHERE TRIM(klasifikasi) = ?) +
        (SELECT COUNT(*) FROM surat_keluar WHERE TRIM(klasifikasi) = ?)
     ) AS total_pakai"
);
mysqli_stmt_bind_param($stmtCek, "ss", $kode, $kode);
mysqli_stmt_execute($stmtCek);
$total_pakai = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCek))['total_pakai'] ?? 0);
mysqli_stmt_close($stmtCek);

if ($total_pakai > 0) {
    header("Location: klasifikasi.php?status=dipakai");
    exit;
}

// Hapus data klasifikasi
$stmtDel = mysqli_prepare($koneksi, "DELETE FROM klasifikasi WHERE id = ?");
mysqli_stmt_bind_param($stmtDel, "i", $id);

if (mysqli_stmt_execute($stmtDel)) {
    mysqli_stmt_close($stmtDel);
    header("Location: klasifikasi.php?status=hapus_berhasil");
    exit;
}

mysqli_stmt_close($stmtDel);
header("Location: klasifikasi.php?status=hapus_gagal");
exit;