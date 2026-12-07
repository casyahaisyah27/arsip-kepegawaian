<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('manajemen_pengguna', 'edit');

$role_user     = strtolower($_SESSION['role'] ?? 'pegawai');
$nama_user     = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$huruf_avatar  = strtoupper(mb_substr(trim($nama_user), 0, 1));
$user_id_login = (int) ($_SESSION['user_id'] ?? 0);

/* =========================================================
   1. AMBIL & VALIDASI DATA PENGGUNA BERDASARKAN ID
========================================================= */
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: manajemen_pengguna.php');
    exit;
}

$stmtGet = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtGet, 'i', $id);
mysqli_stmt_execute($stmtGet);
$resGet = mysqli_stmt_get_result($stmtGet);
$user   = mysqli_fetch_assoc($resGet);
mysqli_stmt_close($stmtGet);

if (!$user) {
    header('Location: manajemen_pengguna.php?status=data_tidak_ditemukan');
    exit;
}

$error = '';

/* =========================================================
   2. PROSES UPDATE DATA PENGGUNA
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $password     = $_POST['password'] ?? '';
    $role         = in_array($_POST['role'] ?? '', ['admin', 'pegawai'], true) ? $_POST['role'] : 'pegawai';
    $status       = in_array($_POST['status'] ?? '', ['aktif', 'nonaktif'], true) ? $_POST['status'] : 'aktif';

    // Pertahankan nilai form jika validasi gagal
    $user['nama_lengkap'] = $nama_lengkap;
    $user['username']     = $username;
    $user['role']         = $role;
    $user['status']       = $status;

    if ($nama_lengkap === '' || $username === '') {
        $error = 'Nama lengkap dan username wajib diisi.';
    } elseif ($id === $user_id_login && ($role !== 'admin' || $status !== 'aktif')) {
        $error = 'Anda tidak dapat menurunkan role atau menonaktifkan akun yang sedang digunakan.';
    } elseif ($password !== '' && strlen($password) < 4) {
        $error = 'Password baru minimal terdiri dari 4 karakter.';
    } else {
        // Cek duplikasi username pada akun lain
        $stmtCek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
        mysqli_stmt_bind_param($stmtCek, 'si', $username, $id);
        mysqli_stmt_execute($stmtCek);
        mysqli_stmt_store_result($stmtCek);

        if (mysqli_stmt_num_rows($stmtCek) > 0) {
            $error = 'Username sudah digunakan oleh pengguna lain.';
            mysqli_stmt_close($stmtCek);
        } else {
            mysqli_stmt_close($stmtCek);

            if ($password !== '') {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $koneksi,
                    "UPDATE users
                     SET nama_lengkap = ?, username = ?, password = ?, role = ?, status = ?
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, 'sssssi', $nama_lengkap, $username, $password_hash, $role, $status, $id);
            } else {
                $stmt = mysqli_prepare(
                    $koneksi,
                    "UPDATE users
                     SET nama_lengkap = ?, username = ?, role = ?, status = ?
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, 'ssssi', $nama_lengkap, $username, $role, $status, $id);
            }

            if ($stmt && mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                // Perbarui session jika admin mengedit profilnya sendiri
                if ($id === $user_id_login) {
                    $_SESSION['username']     = $username;
                    $_SESSION['nama_lengkap'] = $nama_lengkap;
                    $_SESSION['role']         = $role;
                }

                header('Location: manajemen_pengguna.php?status=edit_berhasil');
                exit;
            } else {
                $error = 'Data pengguna gagal diperbarui.';
                if ($stmt) {
                    mysqli_stmt_close($stmt);
                }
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
    <title>Edit Pengguna | Arsip Kepegawaian</title>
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
                <h1>Edit Pengguna</h1>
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
                        Dashboard <span>›</span> Manajemen Pengguna <span>›</span> Edit Pengguna
                    </div>
                    <h2>Edit Pengguna</h2>
                    <p>Perbarui data akun, role, atau status pengguna sistem.</p>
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
                            value="<?= htmlspecialchars($user['nama_lengkap'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password Baru</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Kosongkan jika tidak ingin mengganti password"
                        >
                    </div>

                    <div class="form-group">
                        <label for="role">Role / Hak Akses</label>
                        <select id="role" name="role" required>
                            <option value="pegawai" <?= ($user['role'] ?? '') === 'pegawai' ? 'selected' : ''; ?>>Pegawai</option>
                            <option value="admin" <?= ($user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Status Akun</label>
                        <select id="status" name="status" required>
                            <option value="aktif" <?= strtolower($user['status'] ?? '') === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="nonaktif" <?= strtolower($user['status'] ?? '') !== 'aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <a href="manajemen_pengguna.php" class="btn-secondary">Batal</a>
                        <button type="submit" class="btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>

</body>
</html>