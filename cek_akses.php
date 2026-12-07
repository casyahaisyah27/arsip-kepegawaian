<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan user sudah login
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

/**
 * Daftar hak akses default untuk role 'pegawai'
 */
function daftarAksesPegawai(): array
{
    return [
        'dashboard'    => ['view'],
        'surat_masuk'  => ['view'],
        'surat_keluar' => ['view'],
        'klasifikasi'  => ['view'],
        'arsip'        => ['view'],
        'laporan'      => ['view'],
    ];
}

/**
 * Mengecek apakah user boleh melakukan aksi tertentu (untuk menyembunyikan tombol di UI)
 */
function punyaAkses(string $menu, string $aksi = 'view'): bool
{
    $role = strtolower($_SESSION['role'] ?? 'pegawai');

    if ($role === 'admin') {
        return true;
    }

    $aksesPegawai = daftarAksesPegawai();
    return isset($aksesPegawai[$menu]) && in_array($aksi, $aksesPegawai[$menu], true);
}

/**
 * Membatasi akses halaman/aksi secara langsung (redirect jika tidak berhak)
 */
function cekAkses(string $menu, string $aksi = 'view'): bool
{
    if (punyaAkses($menu, $aksi)) {
        return true;
    }

    header('Location: index.php?error=akses_ditolak');
    exit;
}