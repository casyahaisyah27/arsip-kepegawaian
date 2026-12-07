<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('manajemen_pengguna', 'view');

$role_user    = strtolower($_SESSION['role'] ?? 'pegawai');
$nama_user    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$huruf_avatar = strtoupper(mb_substr(trim($nama_user), 0, 1));
$user_id_login = (int) ($_SESSION['user_id'] ?? 0);

/* =========================================================
   1. AMBIL DATA PENGGUNA & HITUNG STATISTIK
========================================================= */
$query_pengguna = mysqli_query($koneksi, "SELECT * FROM users ORDER BY id DESC");

$daftar_pengguna = [];
$total_admin     = 0;
$total_pegawai   = 0;

if ($query_pengguna) {
    while ($row = mysqli_fetch_assoc($query_pengguna)) {
        $daftar_pengguna[] = $row;
        if (strtolower($row['role'] ?? '') === 'admin') {
            $total_admin++;
        } else {
            $total_pegawai++;
        }
    }
}

$total_pengguna = count($daftar_pengguna);

/* =========================================================
   2. PESAN NOTIFIKASI STATUS
========================================================= */
$status = $_GET['status'] ?? '';
$pesan_sukses = '';
$pesan_error  = '';

if ($status === 'tambah_berhasil') {
    $pesan_sukses = 'Akun pengguna baru berhasil ditambahkan.';
} elseif ($status === 'edit_berhasil') {
    $pesan_sukses = 'Data akun pengguna berhasil diperbarui.';
} elseif ($status === 'hapus_berhasil') {
    $pesan_sukses = 'Akun pengguna berhasil dihapus.';
} elseif ($status === 'hapus_diri_sendiri') {
    $pesan_error = 'Anda tidak dapat menghapus akun yang sedang digunakan.';
} elseif ($status === 'hapus_gagal') {
    $pesan_error = 'Gagal menghapus data pengguna.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna | Arsip Kepegawaian</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .alert-sukses {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 500;
        }
        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 500;
        }
    </style>
</head>
<body>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo-section">
            <div class="logo-header">
                <img src="assets/images/logo_sumatera_utara.png" alt="Logo Sumatera Utara">
                <h2>ARSIP SURAT<br>KEPEGAWAIAN</h2>
            </div>
            <div class="nama-dinas">
                DINAS BINA MARGA, BINA KONSTRUKSI DAN CIPTA KARYA<br>
                PROVINSI SUMATERA UTARA
            </div>
        </div>

        <nav class="menu">
            <a href="index.php" class="menu-item">
                <img src="assets/images/dashboard_baru.png" alt="">
                <span>Dashboard</span>
            </a>

            <a href="surat_masuk.php" class="menu-item">
                <img src="assets/images/surat_masuk_baru.png" alt="">
                <span>Surat Masuk</span>
            </a>

            <a href="surat_keluar.php" class="menu-item">
                <img src="assets/images/surat_keluar_baru.png" alt="">
                <span>Surat Keluar</span>
            </a>

            <a href="klasifikasi.php" class="menu-item">
                <img src="assets/images/klasifikasi_baru.png" alt="">
                <span>Klasifikasi</span>
            </a>

            <a href="arsip.php" class="menu-item">
                <img src="assets/images/arsip_baru.png" alt="">
                <span>Arsip</span>
            </a>

            <a href="laporan.php" class="menu-item">
                <img src="assets/images/laporan_baru.png" alt="">
                <span>Laporan</span>
            </a>

            <a href="manajemen_pengguna.php" class="menu-item active">
                <img src="assets/images/manajemen_pengguna_baru.png" alt="">
                <span>Manajemen Pengguna</span>
            </a>
        </nav>

        <div class="logout">
            <a href="logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                <img src="assets/images/logout_baru.png" alt="">
                <span>Keluar</span>
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Manajemen Pengguna</h1>
                <p>Sistem Arsip Surat Kepegawaian</p>
            </div>

            <div class="admin-info">
                <div class="admin-avatar">
                    <?= htmlspecialchars($huruf_avatar, ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($nama_user, ENT_QUOTES, 'UTF-8'); ?></strong>
                    <small><?= htmlspecialchars(ucfirst($role_user), ENT_QUOTES, 'UTF-8'); ?> Arsip</small>
                </div>
            </div>
        </div>

        <section class="content">
            <!-- HEADER -->
            <div class="surat-page-header">
                <div>
                    <div class="breadcrumb">
                        Dashboard <span>›</span> Manajemen Pengguna
                    </div>
                    <h2>Manajemen Pengguna</h2>
                    <p>Kelola akun, peran (role), dan status akses pengguna sistem.</p>
                </div>

                <a href="tambah_pengguna.php" class="btn-tambah-surat">
                    + &nbsp; Tambah Pengguna
                </a>
            </div>

            <?php if ($pesan_sukses !== ''): ?>
                <div class="alert-sukses">✔ <?= htmlspecialchars($pesan_sukses, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert-error">⚠ <?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <!-- STATISTIK -->
            <div class="surat-stat-cards">
                <div class="surat-stat-card">
                    <div class="surat-stat-icon">👥</div>
                    <div>
                        <span>Total Pengguna</span>
                        <strong><?= $total_pengguna; ?></strong>
                        <small>Akun Terdaftar</small>
                    </div>
                </div>

                <div class="surat-stat-card">
                    <div class="surat-stat-icon">🛡</div>
                    <div>
                        <span>Administrator</span>
                        <strong><?= $total_admin; ?></strong>
                        <small>Akses Penuh</small>
                    </div>
                </div>

                <div class="surat-stat-card">
                    <div class="surat-stat-icon">👤</div>
                    <div>
                        <span>Pegawai</span>
                        <strong><?= $total_pegawai; ?></strong>
                        <small>Akses Lihat &amp; Unduh</small>
                    </div>
                </div>
            </div>

            <!-- TABEL PENGGUNA -->
            <div class="surat-table-card">
                <div class="table-wrapper">
                    <table class="surat-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_pengguna > 0): ?>
                                <?php $no = 1; foreach ($daftar_pengguna as $data): ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($data['nama_lengkap'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if ((int) $data['id'] === $user_id_login): ?>
                                                <small style="color:#1769b8; font-weight:600;">(Anda)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($data['username'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <span class="badge-klasifikasi">
                                                <?= htmlspecialchars(ucfirst($data['role'] ?? 'pegawai'), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (strtolower($data['status'] ?? '') === 'aktif'): ?>
                                                <span class="badge-klasifikasi">Aktif</span>
                                            <?php else: ?>
                                                <span class="no-berkas">Tidak Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= !empty($data['created_at']) ? date('d M Y', strtotime($data['created_at'])) : '-'; ?>
                                        </td>
                                        <td>
                                            <div class="aksi-buttons">
                                                <a
                                                    href="edit_pengguna.php?id=<?= (int) $data['id']; ?>"
                                                    class="aksi edit"
                                                    title="Edit Pengguna"
                                                >✎</a>

                                                <?php if ((int) $data['id'] !== $user_id_login): ?>
                                                    <a
                                                        href="hapus_pengguna.php?id=<?= (int) $data['id']; ?>"
                                                        class="aksi hapus"
                                                        title="Hapus Pengguna"
                                                        onclick="return confirm('Yakin ingin menghapus pengguna ini?');"
                                                    >🗑</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="data-kosong">Belum ada data pengguna.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

</body>
</html>