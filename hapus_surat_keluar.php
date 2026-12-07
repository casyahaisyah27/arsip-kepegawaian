<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('surat_keluar', 'delete');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header("Location: surat_keluar.php");
    exit;
}

// Ambil nama file PDF sebelum record dihapus
$stmtGet = mysqli_prepare($koneksi, "SELECT file_surat FROM surat_keluar WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtGet, "i", $id);
mysqli_stmt_execute($stmtGet);
$resGet = mysqli_stmt_get_result($stmtGet);
$data   = mysqli_fetch_assoc($resGet);
mysqli_stmt_close($stmtGet);

if (!$data) {
    header("Location: surat_keluar.php");
    exit;
}

// Hapus record di database terlebih dahulu
$stmtDel = mysqli_prepare($koneksi, "DELETE FROM surat_keluar WHERE id = ?");
mysqli_stmt_bind_param($stmtDel, "i", $id);

if (mysqli_stmt_execute($stmtDel)) {
    mysqli_stmt_close($stmtDel);

    // Hapus file fisik PDF jika ada
    if (!empty($data['file_surat'])) {
        $file = "uploads/" . basename($data['file_surat']);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    header("Location: surat_keluar.php?status=hapus_berhasil");
    exit;
}

mysqli_stmt_close($stmtDel);
header("Location: surat_keluar.php?status=hapus_gagal");
exit;