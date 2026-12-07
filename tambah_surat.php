<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('surat_masuk', 'add');

$role_user    = strtolower($_SESSION['role'] ?? 'pegawai');
$nama_user    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$huruf_avatar = strtoupper(mb_substr(trim($nama_user), 0, 1));
$isAdmin      = ($role_user === 'admin');

/* =========================================================
   1. AMBIL DATA KLASIFIKASI
========================================================= */
$query_klasifikasi = mysqli_query(
    $koneksi,
    "SELECT kode, nama_klasifikasi
     FROM klasifikasi
     ORDER BY CAST(kode AS DECIMAL(10,2)) ASC, kode ASC"
);

/* =========================================================
   2. PROSES SIMPAN SURAT MASUK
========================================================= */
$error = '';
$form  = [
    'nomor_arsip'   => '',
    'nomor_berkas'  => '',
    'klasifikasi'   => '',
    'nomor_surat'   => '',
    'tanggal_surat' => '',
    'asal_surat'    => '',
    'perihal'       => '',
    'tanggal_arsip' => date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['nomor_arsip']   = trim($_POST['nomor_arsip'] ?? '');
    $form['nomor_berkas']  = trim($_POST['nomor_berkas'] ?? '');
    $form['klasifikasi']   = trim($_POST['klasifikasi'] ?? '');
    $form['nomor_surat']   = trim($_POST['nomor_surat'] ?? '');
    $form['tanggal_surat'] = trim($_POST['tanggal_surat'] ?? '');
    $form['asal_surat']    = trim($_POST['asal_surat'] ?? '');
    $form['perihal']       = trim($_POST['perihal'] ?? '');
    $form['tanggal_arsip'] = trim($_POST['tanggal_arsip'] ?? '');

    if (
        $form['nomor_arsip'] === '' || $form['nomor_berkas'] === '' ||
        $form['klasifikasi'] === '' || $form['nomor_surat'] === '' ||
        $form['tanggal_surat'] === '' || $form['asal_surat'] === '' ||
        $form['perihal'] === '' || $form['tanggal_arsip'] === ''
    ) {
        $error = 'Semua kolom wajib diisi dengan lengkap.';
    } else {
        // Cek duplikasi nomor surat
        $cek = mysqli_prepare($koneksi, "SELECT id FROM surat_masuk WHERE nomor_surat = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $form['nomor_surat']);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = 'Nomor surat sudah terdaftar. Silakan gunakan nomor surat yang berbeda.';
        }
        mysqli_stmt_close($cek);
    }

    // Proses upload PDF jika tidak ada error
    $file_surat = null;
    if ($error === '' && isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['file_surat']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Terjadi kegagalan saat mengunggah file surat.';
        } else {
            $nama_file = $_FILES['file_surat']['name'];
            $tmp_file  = $_FILES['file_surat']['tmp_name'];
            $ukuran    = $_FILES['file_surat']['size'];
            $ekstensi  = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $tmp_file);
            finfo_close($finfo);

            if ($ekstensi !== 'pdf' || $mime !== 'application/pdf') {
                $error = 'Format file tidak valid. Hanya file PDF yang diperbolehkan.';
            } elseif ($ukuran > 10 * 1024 * 1024) {
                $error = 'Ukuran file maksimal adalah 10 MB.';
            } else {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0755, true);
                }

                $nama_aman = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($nama_file));
                $nama_baru = time() . '_' . $nama_aman;

                if (move_uploaded_file($tmp_file, 'uploads/' . $nama_baru)) {
                    $file_surat = $nama_baru;
                } else {
                    $error = 'Gagal menyimpan file ke folder uploads.';
                }
            }
        }
    }

    // Simpan data ke database
    if ($error === '') {
        $sql = "INSERT INTO surat_masuk
                (klasifikasi, nomor_surat, tanggal_surat, asal_surat, perihal, tanggal_arsip, nomor_arsip, nomor_berkas, file_surat)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "sssssssss",
                $form['klasifikasi'],
                $form['nomor_surat'],
                $form['tanggal_surat'],
                $form['asal_surat'],
                $form['perihal'],
                $form['tanggal_arsip'],
                $form['nomor_arsip'],
                $form['nomor_berkas'],
                $file_surat
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: surat_masuk.php?status=tambah_berhasil");
                exit;
            } else {
                $error = 'Data gagal disimpan: ' . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Kesalahan sistem database: ' . mysqli_error($koneksi);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Surat Masuk | Arsip Kepegawaian</title>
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

            <a href="surat_masuk.php" class="menu-item active">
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
                <h1>Tambah Surat Masuk</h1>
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
            <div class="page-header">
                <div>
                    <h2>Tambah Surat Masuk</h2>
                    <p>Masukkan data surat masuk kepegawaian dengan lengkap.</p>
                </div>

                <a href="surat_masuk.php" class="btn-secondary">← Kembali</a>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert-error">
                    ⚠ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="form-card">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="nomor_arsip">Nomor Arsip</label>
                        <input
                            type="text"
                            name="nomor_arsip"
                            id="nomor_arsip"
                            value="<?= htmlspecialchars($form['nomor_arsip'], ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Contoh: ARS-001/2026"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="nomor_berkas">Nomor Berkas</label>
                        <input
                            type="text"
                            name="nomor_berkas"
                            id="nomor_berkas"
                            value="<?= htmlspecialchars($form['nomor_berkas'], ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Contoh: BK-001/2026"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="klasifikasi">Klasifikasi Surat</label>
                        <select name="klasifikasi" id="klasifikasi" required>
                            <option value="">-- Pilih Klasifikasi --</option>
                            <?php if ($query_klasifikasi): ?>
                                <?php while ($k = mysqli_fetch_assoc($query_klasifikasi)): ?>
                                    <option
                                        value="<?= htmlspecialchars($k['kode'], ENT_QUOTES, 'UTF-8'); ?>"
                                        <?= $form['klasifikasi'] === $k['kode'] ? 'selected' : ''; ?>
                                    >
                                        <?= htmlspecialchars($k['kode'] . ' - ' . $k['nama_klasifikasi'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nomor_surat">Nomor Surat</label>
                        <input
                            type="text"
                            name="nomor_surat"
                            id="nomor_surat"
                            value="<?= htmlspecialchars($form['nomor_surat'], ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Contoh: 800/125/2026"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="tanggal_surat">Tanggal Surat</label>
                        <input
                            type="date"
                            name="tanggal_surat"
                            id="tanggal_surat"
                            value="<?= htmlspecialchars($form['tanggal_surat'], ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="asal_surat">Asal Surat</label>
                        <input
                            type="text"
                            name="asal_surat"
                            id="asal_surat"
                            value="<?= htmlspecialchars($form['asal_surat'], ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Masukkan instansi/pengirim surat"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="perihal">Perihal</label>
                        <textarea
                            name="perihal"
                            id="perihal"
                            rows="4"
                            placeholder="Masukkan perihal surat"
                            required
                        ><?= htmlspecialchars($form['perihal'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="tanggal_arsip">Tanggal Arsip</label>
                        <input
                            type="date"
                            name="tanggal_arsip"
                            id="tanggal_arsip"
                            value="<?= htmlspecialchars($form['tanggal_arsip'], ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="file_surat">File Surat (Opsional)</label>
                        <input
                            type="file"
                            name="file_surat"
                            id="file_surat"
                            accept=".pdf,application/pdf"
                        >
                        <small>Format file yang diperbolehkan: PDF (maksimal 10 MB)</small>
                    </div>

                    <div class="form-actions">
                        <a href="surat_masuk.php" class="btn-secondary">Batal</a>
                        <button type="submit" class="btn-primary">Simpan Surat</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>

</body>
</html>