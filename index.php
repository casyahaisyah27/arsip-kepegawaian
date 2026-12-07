<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('dashboard', 'view');

$namaUser = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$roleUser = ucfirst(strtolower($_SESSION['role'] ?? 'pegawai'));
$inisialUser = strtoupper(mb_substr(trim($namaUser), 0, 1));
$isAdmin = strtolower($_SESSION['role'] ?? '') === 'admin';

/* =========================================================
   1. STATISTIK UTAMA (SURAT MASUK, KELUAR, KLASIFIKASI, USER)
========================================================= */
$total_surat_masuk = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM surat_masuk")
)['total'] ?? 0);

$total_surat_keluar = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM surat_keluar")
)['total'] ?? 0);

$total_klasifikasi = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM klasifikasi")
)['total'] ?? 0);

$total_pengguna = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users")
)['total'] ?? 0);

/* =========================================================
   2. DATA GRAFIK PERSENTASE SURAT BERDASARKAN KLASIFIKASI
      (Gabungan Surat Masuk & Keluar + Nama Klasifikasi)
========================================================= */
$query_grafik_klasifikasi = mysqli_query(
    $koneksi,
    "SELECT 
        g.klasifikasi AS kode,
        COALESCE(k.nama_klasifikasi, g.klasifikasi) AS label_klasifikasi,
        COUNT(*) AS total
     FROM (
        SELECT klasifikasi FROM surat_masuk WHERE klasifikasi IS NOT NULL AND klasifikasi != ''
        UNION ALL
        SELECT klasifikasi FROM surat_keluar WHERE klasifikasi IS NOT NULL AND klasifikasi != ''
     ) g
     LEFT JOIN klasifikasi k ON g.klasifikasi = k.kode
     GROUP BY g.klasifikasi, k.nama_klasifikasi
     ORDER BY total DESC"
);

$grafik_labels = [];
$grafik_data   = [];

if ($query_grafik_klasifikasi) {
    while ($row = mysqli_fetch_assoc($query_grafik_klasifikasi)) {
        $label = ($row['kode'] !== $row['label_klasifikasi'])
            ? $row['kode'] . ' - ' . $row['label_klasifikasi']
            : $row['kode'];
        $grafik_labels[] = $label;
        $grafik_data[]   = (int) $row['total'];
    }
}

/* =========================================================
   3. DATA GRAFIK SURAT PER BULAN (JAN - DES)
========================================================= */
$bulan_labels = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

$surat_masuk_bulanan  = array_fill(0, 12, 0);
$surat_keluar_bulanan = array_fill(0, 12, 0);

$query_masuk_bulanan = mysqli_query(
    $koneksi,
    "SELECT MONTH(tanggal_surat) AS bulan, COUNT(*) AS total
     FROM surat_masuk
     WHERE tanggal_surat IS NOT NULL AND tanggal_surat != '0000-00-00'
     GROUP BY MONTH(tanggal_surat)"
);

if ($query_masuk_bulanan) {
    while ($row = mysqli_fetch_assoc($query_masuk_bulanan)) {
        $bulan = (int) $row['bulan'];
        if ($bulan >= 1 && $bulan <= 12) {
            $surat_masuk_bulanan[$bulan - 1] = (int) $row['total'];
        }
    }
}

$query_keluar_bulanan = mysqli_query(
    $koneksi,
    "SELECT MONTH(tanggal_surat) AS bulan, COUNT(*) AS total
     FROM surat_keluar
     WHERE tanggal_surat IS NOT NULL AND tanggal_surat != '0000-00-00'
     GROUP BY MONTH(tanggal_surat)"
);

if ($query_keluar_bulanan) {
    while ($row = mysqli_fetch_assoc($query_keluar_bulanan)) {
        $bulan = (int) $row['bulan'];
        if ($bulan >= 1 && $bulan <= 12) {
            $surat_keluar_bulanan[$bulan - 1] = (int) $row['total'];
        }
    }
}

/* =========================================================
   4. SURAT MASUK & KELUAR TERBARU (5 DATA TERAKHIR)
========================================================= */
$query_surat_masuk_terbaru = mysqli_query(
    $koneksi,
    "SELECT * FROM surat_masuk ORDER BY id DESC LIMIT 5"
);

$query_surat_keluar_terbaru = mysqli_query(
    $koneksi,
    "SELECT * FROM surat_keluar ORDER BY id DESC LIMIT 5"
);

/**
 * Helper format tanggal aman (menghindari tampilan tahun 0002/0005 error)
 */
function formatTanggalIndo(?string $tanggal): string
{
    if (empty($tanggal) || $tanggal === '0000-00-00') {
        return '-';
    }
    $time = strtotime($tanggal);
    return $time ? date('d-m-Y', $time) : '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Arsip Surat Kepegawaian</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .main-content {
            margin-top: 0;
            padding-top: 0;
        }

        .topbar {
            margin-top: 0;
            top: 0;
            position: relative;
        }

        .alert-notif {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 12px 18px;
            border-radius: 10px;
            margin: 0 25px 18px;
            font-size: 13px;
            font-weight: 500;
        }

        /* Desain Tabel Surat Terbaru */
        .dashboard-section {
            background: #ffffff;
            border: 1px solid #dbe4ef;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 24px;
            box-shadow: 0 5px 18px rgba(9, 42, 85, 0.08);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .dashboard-section:hover {
            box-shadow: 0 9px 25px rgba(9, 42, 85, 0.14);
            transform: translateY(-2px);
        }

        .dashboard-section .section-header {
            background: linear-gradient(135deg, #092a55, #1769a8);
            padding: 17px 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .dashboard-section .section-header h2 {
            color: #ffffff;
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 3px;
        }

        .dashboard-section .section-header p {
            color: #dcecff;
            font-size: 12px;
            margin: 0;
        }

        .dashboard-section .section-header button {
            background: #ffffff;
            color: #092a55;
            border: none;
            border-radius: 7px;
            padding: 9px 15px;
            font-family: 'Poppins', sans-serif;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.22s ease;
        }

        .dashboard-section .section-header button:hover {
            background: #0e183a;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(58, 137, 171, 0.35);
        }

        .dashboard-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .dashboard-section table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
        }

        .dashboard-section table th {
            background: #eef4fa;
            color: #183453;
            padding: 13px 14px;
            font-size: 12px;
            font-weight: 700;
            border-bottom: 2px solid #d7e2ee;
            text-align: left;
            white-space: nowrap;
        }

        .dashboard-section table td {
            padding: 13px 14px;
            color: #43536b;
            font-size: 12px;
            border-bottom: 1px solid #e8edf3;
            white-space: nowrap;
        }

        .dashboard-section table tbody tr {
            transition: background-color 0.2s ease;
        }

        .dashboard-section table tbody tr:hover {
            background: #f0f7ff;
        }

        .dashboard-section table td:nth-child(2) {
            color: #092a55;
            font-weight: 700;
        }

        .badge-klasifikasi {
            display: inline-block;
            padding: 5px 10px;
            background: #eaf3ff;
            color: #1769e0;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-berkas {
            display: inline-block;
            background: #092a55;
            color: #ffffff;
            padding: 6px 11px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.22s ease;
        }

        .badge-berkas:hover {
            background: #1769a8;
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(23, 105, 168, 0.30);
        }

        .tidak-ada-data {
            text-align: center;
            padding: 25px;
            color: #7a8798;
            font-size: 12.5px;
        }

        .dashboard-section table tr:last-child td {
            border-bottom: none;
        }

        .chart-empty {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7a8798;
            font-size: 13px;
            text-align: center;
        }

        @media (max-width: 900px) {
            .dashboard-section table {
                min-width: 920px;
            }
        }
    </style>
</head>
<body>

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
            <a href="index.php" class="menu-item active">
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

            <?php if ($isAdmin): ?>
                <a href="manajemen_pengguna.php" class="menu-item">
                    <img src="assets/images/manajemen_pengguna_baru.png" alt="">
                    <span>Manajemen Pengguna</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="logout">
            <a href="logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                <img src="assets/images/logout_baru.png" alt="Logout">
                <span>Keluar</span>
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Sistem Arsip Surat Kepegawaian</p>
            </div>
        </div>

        <div class="admin-info">
            <div class="admin-avatar">
                <?= htmlspecialchars($inisialUser, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div>
                <strong><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8'); ?></strong>
                <small><?= htmlspecialchars($roleUser, ENT_QUOTES, 'UTF-8'); ?> Arsip</small>
            </div>
        </div>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'akses_ditolak'): ?>
            <div class="alert-notif">
                Anda tidak memiliki hak akses untuk membuka halaman atau melakukan tindakan tersebut.
            </div>
        <?php endif; ?>

        <div class="welcome-banner">
            <div class="welcome-banner-content">
                <div class="welcome-banner-text">
                    <h2>Selamat Datang, <?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p>Kelola arsip surat kepegawaian dengan lebih mudah, cepat, dan terorganisir.</p>
                </div>
                <div class="welcome-banner-logo">
                    <img src="assets/images/logo_dinas.png" alt="Logo Dinas">
                </div>
            </div>
        </div>

        <section class="content">
            <!-- STATISTIK -->
            <div class="stat-cards">
                <a href="surat_masuk.php" class="stat-card">
                    <div class="stat-icon">
                        <img src="assets/images/surat_masuk.png" alt="">
                    </div>
                    <div>
                        <p>Surat Masuk</p>
                        <h3><?= $total_surat_masuk; ?></h3>
                    </div>
                </a>

                <a href="surat_keluar.php" class="stat-card">
                    <div class="stat-icon">
                        <img src="assets/images/surat_keluar.png" alt="">
                    </div>
                    <div>
                        <p>Surat Keluar</p>
                        <h3><?= $total_surat_keluar; ?></h3>
                    </div>
                </a>

                <a href="klasifikasi.php" class="stat-card">
                    <div class="stat-icon">
                        <img src="assets/images/klasifikasi.png" alt="">
                    </div>
                    <div>
                        <p>Klasifikasi</p>
                        <h3><?= $total_klasifikasi; ?></h3>
                    </div>
                </a>

                <a href="<?= $isAdmin ? 'manajemen_pengguna.php' : '#'; ?>" class="stat-card">
                    <div class="stat-icon">
                        <img src="assets/images/manajemen_pengguna.png" alt="">
                    </div>
                    <div>
                        <p>Pengguna</p>
                        <h3><?= $total_pengguna; ?></h3>
                    </div>
                </a>
            </div>

            <!-- GRAFIK DASHBOARD -->
            <div class="dashboard-grafik">
                <div class="grafik-card">
                    <div class="grafik-header">
                        <h2>Grafik Surat Per Bulan</h2>
                        <p>Jumlah surat masuk dan surat keluar berdasarkan bulan</p>
                    </div>
                    <div class="grafik-container">
                        <canvas id="grafikBulanan"></canvas>
                    </div>
                </div>

                <div class="grafik-card">
                    <div class="grafik-header">
                        <h2>Persentase Surat Berdasarkan Klasifikasi</h2>
                        <p>Distribusi total surat masuk dan keluar per kode klasifikasi</p>
                    </div>
                    <div class="grafik-container" id="containerGrafikKlasifikasi">
                        <?php if (!empty($grafik_data)): ?>
                            <canvas id="grafikKlasifikasi"></canvas>
                        <?php else: ?>
                            <div class="chart-empty">Belum ada data klasifikasi surat untuk ditampilkan.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- SURAT MASUK TERBARU -->
            <div class="dashboard-section">
                <div class="section-header">
                    <div>
                        <h2>Surat Masuk Terbaru</h2>
                        <p>Daftar 5 surat masuk terakhir yang diinput</p>
                    </div>
                    <button type="button" onclick="window.location.href='surat_masuk.php'">
                        Lihat Semua
                    </button>
                </div>

                <div class="dashboard-table-wrapper">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Surat</th>
                                <th>Klasifikasi</th>
                                <th>Asal Surat</th>
                                <th>Perihal</th>
                                <th>Tgl. Surat</th>
                                <th>Tgl. Arsip</th>
                                <th>Berkas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no_masuk = 1;
                            if ($query_surat_masuk_terbaru && mysqli_num_rows($query_surat_masuk_terbaru) > 0):
                                while ($sm = mysqli_fetch_assoc($query_surat_masuk_terbaru)):
                            ?>
                                <tr>
                                    <td class="nomor"><?= $no_masuk++; ?></td>
                                    <td><?= htmlspecialchars($sm['nomor_surat'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge-klasifikasi">
                                            <?= htmlspecialchars($sm['klasifikasi'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($sm['asal_surat'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($sm['perihal'] ?? '-'); ?></td>
                                    <td><?= formatTanggalIndo($sm['tanggal_surat'] ?? null); ?></td>
                                    <td><?= formatTanggalIndo($sm['tanggal_arsip'] ?? null); ?></td>
                                    <td>
                                        <?php if (!empty($sm['file_surat'])): ?>
                                            <a href="uploads/<?= rawurlencode($sm['file_surat']); ?>" target="_blank" class="badge-berkas">
                                                Lihat Berkas
                                            </a>
                                        <?php else: ?>
                                            <span>-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="8" class="tidak-ada-data">Belum ada data surat masuk.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SURAT KELUAR TERBARU -->
            <div class="dashboard-section">
                <div class="section-header">
                    <div>
                        <h2>Surat Keluar Terbaru</h2>
                        <p>Daftar 5 surat keluar terakhir yang diinput</p>
                    </div>
                    <button type="button" onclick="window.location.href='surat_keluar.php'">
                        Lihat Semua
                    </button>
                </div>

                <div class="dashboard-table-wrapper">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Surat</th>
                                <th>Klasifikasi</th>
                                <th>Tujuan Surat</th>
                                <th>Perihal</th>
                                <th>Tgl. Surat</th>
                                <th>Tgl. Arsip</th>
                                <th>Berkas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no_keluar = 1;
                            if ($query_surat_keluar_terbaru && mysqli_num_rows($query_surat_keluar_terbaru) > 0):
                                while ($sk = mysqli_fetch_assoc($query_surat_keluar_terbaru)):
                            ?>
                                <tr>
                                    <td class="nomor"><?= $no_keluar++; ?></td>
                                    <td><?= htmlspecialchars($sk['nomor_surat'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge-klasifikasi">
                                            <?= htmlspecialchars($sk['klasifikasi'] ?? '-'); ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($sk['tujuan_surat'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($sk['perihal'] ?? '-'); ?></td>
                                    <td><?= formatTanggalIndo($sk['tanggal_surat'] ?? null); ?></td>
                                    <td><?= formatTanggalIndo($sk['tanggal_arsip'] ?? null); ?></td>
                                    <td>
                                        <?php if (!empty($sk['file_surat'])): ?>
                                            <a href="uploads/<?= rawurlencode($sk['file_surat']); ?>" target="_blank" class="badge-berkas">
                                                Lihat Berkas
                                            </a>
                                        <?php else: ?>
                                            <span>-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="8" class="tidak-ada-data">Belum ada data surat keluar.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <script>
        const bulanLabels        = <?= json_encode($bulan_labels); ?>;
        const suratMasukBulanan  = <?= json_encode($surat_masuk_bulanan); ?>;
        const suratKeluarBulanan = <?= json_encode($surat_keluar_bulanan); ?>;

        const ctxBulanan = document.getElementById('grafikBulanan');
        if (ctxBulanan) {
            new Chart(ctxBulanan, {
                type: 'line',
                data: {
                    labels: bulanLabels,
                    datasets: [
                        {
                            label: 'Surat Masuk',
                            data: suratMasukBulanan,
                            borderColor: '#092a55',
                            backgroundColor: 'rgba(9, 42, 85, 0.08)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 4,
                            pointHoverRadius: 7,
                            pointBorderWidth: 2,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#092a55'
                        },
                        {
                            label: 'Surat Keluar',
                            data: suratKeluarBulanan,
                            borderColor: '#1769a8',
                            backgroundColor: 'rgba(23, 105, 168, 0.07)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 4,
                            pointHoverRadius: 7,
                            pointBorderWidth: 2,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#1769a8'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'end',
                            labels: {
                                color: '#43536b',
                                font: { family: 'Poppins', size: 11, weight: '500' },
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 18
                            }
                        },
                        tooltip: {
                            backgroundColor: '#092a55',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: ctx => ` ${ctx.dataset.label}: ${ctx.raw} surat`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: 'rgba(9, 42, 85, 0.07)', drawTicks: false },
                            ticks: { precision: 0, color: '#8290a3', padding: 10, font: { family: 'Poppins', size: 10 } }
                        },
                        x: {
                            border: { display: false },
                            grid: { display: false },
                            ticks: { color: '#8290a3', padding: 8, font: { family: 'Poppins', size: 10 } }
                        }
                    }
                }
            });
        }

        const grafikLabels = <?= json_encode($grafik_labels); ?>;
        const grafikData   = <?= json_encode($grafik_data); ?>;

        const ctxKlasifikasi = document.getElementById('grafikKlasifikasi');
        if (ctxKlasifikasi && grafikData.length > 0) {
            new Chart(ctxKlasifikasi, {
                type: 'doughnut',
                data: {
                    labels: grafikLabels,
                    datasets: [{
                        data: grafikData,
                        backgroundColor: [
                            '#092a55', '#1769a8', '#3b82c4', '#5b9bd5',
                            '#7aaed6', '#9bc2df', '#bfd8eb', '#d9e8f5'
                        ],
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 8,
                        spacing: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#43536b',
                                font: { family: 'Poppins', size: 10, weight: '500' },
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 12
                            }
                        },
                        tooltip: {
                            backgroundColor: '#092a55',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const value = context.raw;
                                    const pct   = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                    return ` ${context.label}: ${value} surat (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>