<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('manajemen_pengguna', 'add');

$role_user    = strtolower($_SESSION['role'] ?? 'pegawai');
$nama_user    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$huruf_avatar = strtoupper(mb_substr(trim($nama_user), 0, 1));

$error = '';
$form  = [
    'nama_lengkap' => '',
    'username'     => '',
    'role'         => 'pegawai',
    'status'       => 'aktif',
];

/* =========================================================
   PROSES TAMBAH PENGGUNA
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $form['username']     = trim($_POST['username'] ?? '');
    $password             = $_POST['password'] ?? '';
    $form['role']         = in_array($_POST['role'] ?? '', ['admin', 'pegawai'], true) ? $_POST['role'] : 'pegawai';
    $form['status']       = in_array($_POST['status'] ?? '', ['aktif', 'nonaktif'], true) ? $_POST['status'] : 'aktif';

    if ($form['nama_lengkap'] === '' || $form['username'] === '' || $password === '') {
        $error = 'Nama lengkap, username, dan password wajib diisi.';
    } elseif (strlen($password) < 4) {
        $error = 'Password minimal terdiri dari 4 karakter.';
    } else {
        // Cek apakah username sudah terdaftar
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cek, 's', $form['username']);
        mysqli_stmt_execute($stmt_cek);
        mysqli_stmt_store_result($stmt_cek);

        if (mysqli_stmt_num_rows($stmt_cek) > 0) {
            $error = 'Username tersebut sudah digunakan. Silakan pilih username lain.';
            mysqli_stmt_close($stmt_cek);
        } else {
            mysqli_stmt_close($stmt_cek);

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO users (nama_lengkap, username, password, role, status, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())"
            );

            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssss',
                    $form['nama_lengkap'],
                    $form['username'],
                    $password_hash,
                    $form['role'],
                    $form['status']
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    header('Location: manajemen_pengguna.php?status=tambah_berhasil');
                    exit;
                } else {
                    $error = 'Pengguna gagal ditambahkan: ' . mysqli_stmt_error($stmt);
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
    <title>Tambah Pengguna | Arsip Kepegawaian</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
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
                <h1>Tambah Pengguna</h1>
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
            <div class="surat-page-header">
                <div>
                    <div class="breadcrumb">
                        Dashboard <span>›</span> Manajemen Pengguna <span>›</span> Tambah Pengguna
                    </div>
                    <h2>Tambah Pengguna</h2>
                    <p>Tambahkan akun pengguna baru ke dalam sistem.</p>
                </div>

                <a href="manajemen_pengguna.php" class="btn-secondary">← Kembali</a>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert-error">
                    ⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="form-card">
                <form method="POST" autocomplete="off">
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <input
                            type="text"
                            id="nama_lengkap"
                            name="nama_lengkap"
                            placeholder="Masukkan nama lengkap"
                            value="<?= htmlspecialchars($form['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Masukkan username"
                            value="<?= htmlspecialchars($form['username'], ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimal 4 karakter"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="role">Role / Hak Akses</label>
                        <select id="role" name="role" required>
                            <option value="pegawai" <?= $form['role'] === 'pegawai' ? 'selected' : ''; ?>>Pegawai</option>
                            <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Status Akun</label>
                        <select id="status" name="status" required>
                            <option value="aktif" <?= $form['status'] === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="nonaktif" <?= $form['status'] === 'nonaktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <a href="manajemen_pengguna.php" class="btn-secondary">Batal</a>
                        <button type="submit" class="btn-primary">Simpan Pengguna</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>

</body>
</html>