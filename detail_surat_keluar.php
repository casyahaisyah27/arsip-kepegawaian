<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('surat_keluar', 'view');

$role_user    = strtolower($_SESSION['role'] ?? 'pegawai');
$nama_user    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$huruf_avatar = strtoupper(mb_substr(trim($nama_user), 0, 1));
$isAdmin      = ($role_user === 'admin');

/* =========================================================
   1. AMBIL & VALIDASI ID SURAT KELUAR
========================================================= */
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header("Location: surat_keluar.php");
    exit;
}

/* =========================================================
   2. AMBIL DATA SURAT KELUAR BESERTA NAMA KLASIFIKASI
========================================================= */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT sk.*, k.nama_klasifikasi
     FROM surat_keluar sk
     LEFT JOIN klasifikasi k ON sk.klasifikasi = k.kode
     WHERE sk.id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    header("Location: surat_keluar.php");
    exit;
}

function formatTanggalLengkap(?string $tgl): string
{
    if (empty($tgl) || $tgl === '0000-00-00') {
        return '-';
    }
    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($tgl);
    if (!$ts) {
        return '-';
    }
    return date('d', $ts) . ' ' . $bulanIndo[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Surat Keluar | Arsip Kepegawaian</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .pdf-preview-box {
            margin-top: 16px;
            border: 1px solid #dbe4ef;
            border-radius: 10px;
            overflow: hidden;
            background: #f8fafc;
        }
        .pdf-preview-box iframe {
            width: 100%;
            height: 520px;
            border: none;
            display: block;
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

            <a href="surat_keluar.php" class="menu-item active">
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
                <h1>Detail Surat Keluar</h1>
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
            <div class="detail-page">
                <!-- HEADER DETAIL -->
                <div class="detail-header-card">
                    <div class="detail-header-left">
                        <div class="detail-header-icon">✉</div>
                        <div>
                            <h2>Detail Surat Keluar</h2>
                            <p>Informasi lengkap arsip surat keluar kepegawaian</p>
                        </div>
                    </div>

                    <div style="display:flex; gap:10px;">
                        <?php if ($isAdmin): ?>
                            <a href="edit_surat_keluar.php?id=<?= (int) $data['id']; ?>" class="btn-kembali-detail" style="background:#1769a8; color:#fff; border-color:#1769a8;">
                                ✎ Edit Surat
                            </a>
                        <?php endif; ?>
                        <a href="surat_keluar.php" class="btn-kembali-detail">← Kembali</a>
                    </div>
                </div>

                <!-- INFORMASI SURAT -->
                <div class="detail-surat-card">
                    <div class="detail-card-title">
                        <div class="detail-card-title-icon">📄</div>
                        <div>
                            <h3>Informasi Surat</h3>
                            <p>Rincian metadata surat keluar yang tersimpan dalam arsip</p>
                        </div>
                    </div>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Nomor Surat</span>
                            <span class="detail-value">
                                <?= htmlspecialchars($data['nomor_surat'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Klasifikasi</span>
                            <span class="detail-badge">
                                <?= htmlspecialchars($data['klasifikasi'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                <?php if (!empty($data['nama_klasifikasi'])): ?>
                                    - <?= htmlspecialchars($data['nama_klasifikasi'], ENT_QUOTES, 'UTF-8'); ?>
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Nomor Arsip</span>
                            <span class="detail-value">
                                <?= htmlspecialchars(!empty($data['nomor_arsip']) ? $data['nomor_arsip'] : '-', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Nomor Berkas</span>
                            <span class="detail-value">
                                <?= htmlspecialchars(!empty($data['nomor_berkas']) ? $data['nomor_berkas'] : '-', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Tanggal Surat</span>
                            <span class="detail-value">
                                <?= formatTanggalLengkap($data['tanggal_surat'] ?? null); ?>
                            </span>
                        </div>

                        <div class="detail-item">
                            <span class="detail-label">Tanggal Arsip</span>
                            <span class="detail-value">
                                <?= formatTanggalLengkap($data['tanggal_arsip'] ?? null); ?>
                            </span>
                        </div>

                        <div class="detail-item full">
                            <span class="detail-label">Tujuan Surat</span>
                            <span class="detail-value">
                                <?= htmlspecialchars($data['tujuan_surat'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>

                        <div class="detail-item full">
                            <span class="detail-label">Perihal</span>
                            <span class="detail-value">
                                <?= nl2br(htmlspecialchars($data['perihal'] ?? '-', ENT_QUOTES, 'UTF-8')); ?>
                            </span>
                        </div>
                    </div>

                    <!-- BERKAS -->
                    <div class="detail-file">
                        <div class="detail-file-title">📎 Berkas Digital Surat (PDF)</div>

                        <?php if (!empty($data['file_surat'])): ?>
                            <a
                                href="uploads/<?= rawurlencode($data['file_surat']); ?>"
                                target="_blank"
                                class="btn-file-detail"
                            >
                                👁 Buka PDF di Tab Baru
                            </a>

                            <?php if (is_file('uploads/' . basename($data['file_surat']))): ?>
                                <div class="pdf-preview-box">
                                    <iframe src="uploads/<?= rawurlencode($data['file_surat']); ?>"></iframe>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="no-berkas-detail">Berkas surat PDF belum tersedia.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

</body>
</html>