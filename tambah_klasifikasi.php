<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('klasifikasi', 'add');

$role_user    = strtolower($_SESSION['role'] ?? 'pegawai');
$nama_user    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$huruf_avatar = strtoupper(mb_substr(trim($nama_user), 0, 1));
$isAdmin      = ($role_user === 'admin');

/* =========================================================
   PROSES SIMPAN KLASIFIKASI
========================================================= */
$error = '';
$kode  = '';
$nama  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $kode = trim($_POST['kode'] ?? '');
    $nama = trim($_POST['nama_klasifikasi'] ?? '');

    if ($kode === '' || $nama === '') {
        $error = 'Kode dan nama klasifikasi wajib diisi.';
    } else {
        // Cek apakah kode klasifikasi sudah terdaftar
        $cek = mysqli_prepare($koneksi, "SELECT id FROM klasifikasi WHERE kode = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $kode);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = 'Kode klasifikasi sudah digunakan. Silakan masukkan kode lain.';
            mysqli_stmt_close($cek);
        } else {
            mysqli_stmt_close($cek);

            $stmt = mysqli_prepare($koneksi, "INSERT INTO klasifikasi (kode, nama_klasifikasi) VALUES (?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ss", $kode, $nama);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    header("Location: klasifikasi.php?status=tambah_berhasil");
                    exit;
                } else {
                    $error = 'Data gagal disimpan: ' . mysqli_stmt_error($stmt);
                }
                mysqli_stmt_close($stmt);
            } else {
                $error = 'Kesalahan database: ' . mysqli_error($koneksi);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Klasifikasi | Arsip Kepegawaian</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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

            <a href="klasifikasi.php" class="menu-item active">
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

            <?php if ($isAdmin): ?>
                <a href="manajemen_pengguna.php" class="menu-item">
                    <img src="assets/images/manajemen_pengguna_baru.png" alt="">
                    <span>Manajemen Pengguna</span>
                </a>
            <?php endif; ?>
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
                <h1>Tambah Klasifikasi</h1>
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
            <!-- BREADCRUMB -->
            <div class="breadcrumb-custom">
                <a href="index.php" class="breadcrumb-button">🏠︎ Dashboard</a>
                <span class="breadcrumb-arrow">›</span>
                <a href="klasifikasi.php" class="breadcrumb-button">📑 Klasifikasi</a>
            </div>

            <!-- FORM -->
            <div class="surat-table-card tambah-klasifikasi-card">
                <div class="tambah-klasifikasi-header">
                    <h2>Tambah Klasifikasi</h2>
                    <p>Silakan masukkan kode dan nama klasifikasi surat.</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert-error">
                        ⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="kode">Kode Klasifikasi</label>
                        <input
                            type="text"
                            id="kode"
                            name="kode"
                            value="<?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Contoh: 800"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="nama_klasifikasi">Nama Klasifikasi</label>
                        <input
                            type="text"
                            id="nama_klasifikasi"
                            name="nama_klasifikasi"
                            value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Contoh: Kepegawaian"
                            required
                        >
                    </div>

                    <div class="form-button">
                        <a href="klasifikasi.php" class="btn-batal">Batal</a>
                        <button type="submit" name="simpan" class="btn-simpan">Simpan Klasifikasi</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>

</body>
</html>