<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('surat_masuk', 'delete');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header("Location: surat_masuk.php");
    exit;
}

// Ambil nama file surat sebelum data dihapus
$stmtGet = mysqli_prepare($koneksi, "SELECT file_surat FROM surat_masuk WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtGet, "i", $id);
mysqli_stmt_execute($stmtGet);
$resGet = mysqli_stmt_get_result($stmtGet);
$data   = mysqli_fetch_assoc($resGet);
mysqli_stmt_close($stmtGet);

if (!$data) {
    header("Location: surat_masuk.php");
    exit;
}

// Hapus data di database terlebih dahulu
$stmtDel = mysqli_prepare($koneksi, "DELETE FROM surat_masuk WHERE id = ?");
mysqli_stmt_bind_param($stmtDel, "i", $id);

if (mysqli_stmt_execute($stmtDel)) {
    mysqli_stmt_close($stmtDel);

    // Hapus file fisik jika ada
    if (!empty($data['file_surat'])) {
        $file = "uploads/" . basename($data['file_surat']);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    header("Location: surat_masuk.php?status=hapus_berhasil");
    exit;
}

mysqli_stmt_close($stmtDel);
header("Location: surat_masuk.php?status=hapus_gagal");
exit;