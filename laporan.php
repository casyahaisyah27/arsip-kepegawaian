<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('laporan', 'view');

$role_user    = strtolower($_SESSION['role'] ?? 'pegawai');
$nama_user    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$huruf_avatar = strtoupper(mb_substr(trim($nama_user), 0, 1));
$isAdmin      = ($role_user === 'admin');

/* =========================================================
   1. PARAMETER FILTER LAPORAN
========================================================= */
$jenis_laporan  = trim($_GET['jenis_laporan'] ?? 'ringkasan');
$dari_tanggal   = trim($_GET['dari_tanggal'] ?? date('Y-01-01'));
$sampai_tanggal = trim($_GET['sampai_tanggal'] ?? date('Y-12-31'));
$jenis_surat    = trim($_GET['jenis_surat'] ?? 'semua');

// Sinkronisasi otomatis jika user memilih jenis_laporan spesifik
if ($jenis_laporan === 'surat_masuk') {
    $jenis_surat = 'masuk';
} elseif ($jenis_laporan === 'surat_keluar') {
    $jenis_surat = 'keluar';
}

/* =========================================================
   2. HITUNG TOTAL SURAT MASUK & KELUAR (PREPARED STATEMENT)
========================================================= */
$total_masuk  = 0;
$total_keluar = 0;

if ($jenis_surat === 'semua' || $jenis_surat === 'masuk') {
    $stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM surat_masuk WHERE tanggal_surat BETWEEN ? AND ?");
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $total_masuk = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0);
    mysqli_stmt_close($stmt);
}

if ($jenis_surat === 'semua' || $jenis_surat === 'keluar') {
    $stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM surat_keluar WHERE tanggal_surat BETWEEN ? AND ?");
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $total_keluar = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0);
    mysqli_stmt_close($stmt);
}

$total_arsip = $total_masuk + $total_keluar;

$total_klasifikasi = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM klasifikasi")
)['total'] ?? 0);

/* =========================================================
   3. DATA DISTRIBUSI KLASIFIKASI (EFISIEN TANPA LOOP QUERY)
========================================================= */
$daftar_klasifikasi = [];
$q_klas = mysqli_query(
    $koneksi,
    "SELECT id, kode, nama_klasifikasi FROM klasifikasi ORDER BY CAST(kode AS DECIMAL(10,2)) ASC, kode ASC"
);
if ($q_klas) {
    while ($row = mysqli_fetch_assoc($q_klas)) {
        $daftar_klasifikasi[$row['kode']] = [
            'kode'   => $row['kode'],
            'nama'   => $row['nama_klasifikasi'],
            'masuk'  => 0,
            'keluar' => 0,
            'jumlah' => 0,
        ];
    }
}

if ($jenis_surat === 'semua' || $jenis_surat === 'masuk') {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT TRIM(klasifikasi) AS kode, COUNT(*) AS total
         FROM surat_masuk
         WHERE tanggal_surat BETWEEN ? AND ?
         GROUP BY TRIM(klasifikasi)"
    );
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $k = $r['kode'];
        if (isset($daftar_klasifikasi[$k])) {
            $daftar_klasifikasi[$k]['masuk'] = (int) $r['total'];
        }
    }
    mysqli_stmt_close($stmt);
}

if ($jenis_surat === 'semua' || $jenis_surat === 'keluar') {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT TRIM(klasifikasi) AS kode, COUNT(*) AS total
         FROM surat_keluar
         WHERE tanggal_surat BETWEEN ? AND ?
         GROUP BY TRIM(klasifikasi)"
    );
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $k = $r['kode'];
        if (isset($daftar_klasifikasi[$k])) {
            $daftar_klasifikasi[$k]['keluar'] = (int) $r['total'];
        }
    }
    mysqli_stmt_close($stmt);
}

$data_klasifikasi_aktif = [];
$total_surat_klasifikasi = 0;

foreach ($daftar_klasifikasi as $item) {
    $item['jumlah'] = $item['masuk'] + $item['keluar'];
    if ($item['jumlah'] > 0) {
        $data_klasifikasi_aktif[] = $item;
        $total_surat_klasifikasi += $item['jumlah'];
    }
}

$chart_klasifikasi_labels = [];
$chart_klasifikasi_data   = [];
$chart_klasifikasi_kode   = [];
$chart_klasifikasi_masuk  = [];
$chart_klasifikasi_keluar = [];
$chart_klasifikasi_persen = [];

foreach ($data_klasifikasi_aktif as $data) {
    $chart_klasifikasi_labels[] = $data['nama'];
    $chart_klasifikasi_data[]   = $data['jumlah'];
    $chart_klasifikasi_kode[]   = $data['kode'];
    $chart_klasifikasi_masuk[]  = $data['masuk'];
    $chart_klasifikasi_keluar[] = $data['keluar'];
    $chart_klasifikasi_persen[] = $total_surat_klasifikasi > 0
        ? round(($data['jumlah'] / $total_surat_klasifikasi) * 100, 1)
        : 0;
}

/* =========================================================
   4. GRAFIK SURAT PER BULAN (2 QUERY RINGKAS)
========================================================= */
$nama_bulan   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
$chart_masuk  = array_fill(1, 12, 0);
$chart_keluar = array_fill(1, 12, 0);

if ($jenis_surat === 'semua' || $jenis_surat === 'masuk') {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT MONTH(tanggal_surat) AS bulan, COUNT(*) AS total
         FROM surat_masuk
         WHERE tanggal_surat BETWEEN ? AND ?
         GROUP BY MONTH(tanggal_surat)"
    );
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $b = (int) $r['bulan'];
        if ($b >= 1 && $b <= 12) {
            $chart_masuk[$b] = (int) $r['total'];
        }
    }
    mysqli_stmt_close($stmt);
}

if ($jenis_surat === 'semua' || $jenis_surat === 'keluar') {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT MONTH(tanggal_surat) AS bulan, COUNT(*) AS total
         FROM surat_keluar
         WHERE tanggal_surat BETWEEN ? AND ?
         GROUP BY MONTH(tanggal_surat)"
    );
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $b = (int) $r['bulan'];
        if ($b >= 1 && $b <= 12) {
            $chart_keluar[$b] = (int) $r['total'];
        }
    }
    mysqli_stmt_close($stmt);
}

/* =========================================================
   5. DATA RINCIAN DAFTAR SURAT (UNTUK TABEL DETAIL & PRINT)
========================================================= */
$daftar_rincian_surat = [];

if ($jenis_surat === 'masuk') {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT 'Surat Masuk' AS jenis, nomor_surat, klasifikasi, asal_surat AS pihak, perihal, tanggal_surat, tanggal_arsip
         FROM surat_masuk
         WHERE tanggal_surat BETWEEN ? AND ?
         ORDER BY tanggal_surat DESC, id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $daftar_rincian_surat[] = $r;
    }
    mysqli_stmt_close($stmt);
} elseif ($jenis_surat === 'keluar') {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT 'Surat Keluar' AS jenis, nomor_surat, klasifikasi, tujuan_surat AS pihak, perihal, tanggal_surat, tanggal_arsip
         FROM surat_keluar
         WHERE tanggal_surat BETWEEN ? AND ?
         ORDER BY tanggal_surat DESC, id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ss", $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $daftar_rincian_surat[] = $r;
    }
    mysqli_stmt_close($stmt);
} else {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM (
            SELECT 'Surat Masuk' AS jenis, nomor_surat, klasifikasi, asal_surat AS pihak, perihal, tanggal_surat, tanggal_arsip
            FROM surat_masuk
            WHERE tanggal_surat BETWEEN ? AND ?
            UNION ALL
            SELECT 'Surat Keluar' AS jenis, nomor_surat, klasifikasi, tujuan_surat AS pihak, perihal, tanggal_surat, tanggal_arsip
            FROM surat_keluar
            WHERE tanggal_surat BETWEEN ? AND ?
         ) AS gabungan
         ORDER BY tanggal_surat DESC"
    );
    mysqli_stmt_bind_param($stmt, "ssss", $dari_tanggal, $sampai_tanggal, $dari_tanggal, $sampai_tanggal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $daftar_rincian_surat[] = $r;
    }
    mysqli_stmt_close($stmt);
}

function formatTanggal(?string $tgl): string
{
    if (empty($tgl) || $tgl === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($tgl);
    return $ts ? date('d M Y', $ts) : '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan | Arsip Kepegawaian</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <style>
        .laporan-page {
            width: 100%;
        }

        .laporan-page,
        .laporan-page input,
        .laporan-page select,
        .laporan-page button,
        .laporan-page a,
        .laporan-page table {
            font-family: 'Poppins', sans-serif;
        }

        .print-kop {
            display: none;
        }

        .laporan-header {
            background: #ffffff;
            border: 1px solid #e3e9f2;
            border-radius: 12px;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            box-shadow: 0 5px 18px rgba(22, 43, 77, 0.06);
        }

        .laporan-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .laporan-header-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #092a55, #1769b8);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 5px 12px rgba(9, 42, 85, 0.20);
        }

        .laporan-header h2 {
            margin: 0;
            font-size: 18px;
            color: #243957;
        }

        .laporan-header p {
            margin: 3px 0 0;
            font-size: 11.5px;
            color: #7a8798;
        }

        .btn-export {
            background: linear-gradient(135deg, #092a55, #1769b8);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 11px 18px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(9, 42, 85, 0.18);
            transition: all 0.22s ease;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(9, 42, 85, 0.28);
            background: linear-gradient(135deg, #1769b8, #2388df);
        }

        /* Filter */
        .laporan-filter {
            background: #ffffff;
            border: 1px solid #e3e9f2;
            border-radius: 12px;
            padding: 16px;
            display: grid;
            grid-template-columns: 1.1fr 1.5fr 1fr auto auto;
            gap: 12px;
            align-items: end;
            margin-bottom: 16px;
            box-shadow: 0 4px 14px rgba(22, 43, 77, 0.04);
        }

        .laporan-filter-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .laporan-filter-item label {
            font-size: 11px;
            color: #34445d;
            font-weight: 600;
        }

        .laporan-filter-item select,
        .laporan-filter-item input {
            height: 39px;
            box-sizing: border-box;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            padding: 0 11px;
            font-size: 11px;
            color: #43536b;
            background: #ffffff;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .laporan-filter-item select:focus,
        .laporan-filter-item input:focus {
            border-color: #1769e0;
            box-shadow: 0 0 0 3px rgba(23, 105, 224, 0.10);
        }

        .periode-input {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .periode-input input {
            min-width: 0;
            flex: 1;
        }

        .btn-filter-laporan,
        .btn-reset-laporan {
            height: 39px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.22s ease;
        }

        .btn-filter-laporan {
            padding: 0 19px;
            border: none;
            background: linear-gradient(135deg, #092a55, #1769b8);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(9, 42, 85, 0.15);
        }

        .btn-filter-laporan:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 17px rgba(9, 42, 85, 0.25);
        }

        .btn-reset-laporan {
            padding: 0 16px;
            border: 1px solid #1769e0;
            color: #1769e0;
            background: #ffffff;
            text-decoration: none;
        }

        .btn-reset-laporan:hover {
            background: #1769e0;
            color: #ffffff;
        }

        /* Statistik */
        .laporan-statistik {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 13px;
            margin-bottom: 16px;
        }

        .laporan-stat-card {
            background: linear-gradient(135deg, #092a55, #12477f);
            border-radius: 12px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 13px;
            min-height: 86px;
            box-sizing: border-box;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
            box-shadow: 0 5px 13px rgba(9, 42, 85, 0.12);
        }

        .laporan-stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 11px 23px rgba(9, 42, 85, 0.22);
        }

        .laporan-stat-icon {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border-radius: 10px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .laporan-stat-icon img {
            width: 26px;
            height: 26px;
            object-fit: contain;
        }

        .laporan-stat-info {
            display: flex;
            flex-direction: column;
        }

        .laporan-stat-info span {
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 500;
        }

        .laporan-stat-info strong {
            color: #ffffff;
            font-size: 24px;
            line-height: 1.2;
        }

        .laporan-stat-info small {
            color: #c9d6e8;
            font-size: 9px;
        }

        /* Grafik */
        .laporan-grafik {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 16px;
        }

        .laporan-chart-card {
            background: #ffffff;
            border: 1px solid #e3e9f2;
            border-radius: 12px;
            padding: 16px;
            min-width: 0;
            box-shadow: 0 4px 14px rgba(22, 43, 77, 0.04);
        }

        .laporan-chart-title {
            color: #243957;
            font-size: 13.5px;
            font-weight: 700;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .laporan-chart-title::before {
            content: "";
            width: 4px;
            height: 17px;
            border-radius: 5px;
            background: linear-gradient(#1769e0, #43b978);
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 280px;
        }

        .chart-container canvas {
            display: block !important;
            width: 100% !important;
            height: 100% !important;
        }

        /* Tabel Ringkasan & Rincian */
        .laporan-ringkasan {
            background: #ffffff;
            border: 1px solid #e3e9f2;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 18px;
            box-shadow: 0 4px 14px rgba(22, 43, 77, 0.04);
        }

        .laporan-ringkasan-title {
            padding: 15px 18px;
            color: #243957;
            font-size: 13.5px;
            font-weight: 700;
            border-bottom: 1px solid #edf0f4;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .laporan-ringkasan-title small {
            font-weight: 500;
            color: #7a8798;
            font-size: 11px;
        }

        .table-scroll {
            overflow-x: auto;
        }

        .laporan-ringkasan table {
            width: 100%;
            border-collapse: collapse;
        }

        .laporan-ringkasan th {
            background: #f5f8fc;
            padding: 11px 13px;
            text-align: left;
            font-size: 11px;
            color: #253754;
            font-weight: 700;
            white-space: nowrap;
        }

        .laporan-ringkasan td {
            padding: 11px 13px;
            font-size: 11px;
            color: #43536b;
            border-top: 1px solid #edf0f4;
        }

        .laporan-ringkasan tbody tr:hover {
            background: #f8fbff;
        }

        .progress-laporan {
            height: 7px;
            width: 120px;
            background: #edf0f4;
            border-radius: 10px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 7px;
        }

        .progress-laporan span {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, #1769e0, #43b978);
            border-radius: 10px;
        }

        @media (max-width: 1000px) {
            .laporan-filter {
                grid-template-columns: repeat(2, 1fr);
            }
            .laporan-statistik {
                grid-template-columns: repeat(2, 1fr);
            }
            .laporan-grafik {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 650px) {
            .laporan-filter {
                grid-template-columns: 1fr;
            }
            .laporan-statistik {
                grid-template-columns: 1fr;
            }
            .laporan-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            .btn-export {
                width: 100%;
            }
        }

        /* Print Mode */
        @media print {
            .sidebar,
            .topbar,
            .laporan-filter,
            .btn-export {
                display: none !important;
            }

            .main-content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            body {
                background: #ffffff !important;
            }

            .print-kop {
                display: flex;
                align-items: center;
                gap: 16px;
                border-bottom: 3px double #092a55;
                padding-bottom: 12px;
                margin-bottom: 18px;
            }

            .print-kop img {
                width: 64px;
                height: 64px;
                object-fit: contain;
            }

            .print-kop h3 {
                margin: 0;
                font-size: 14px;
                color: #092a55;
            }

            .print-kop p {
                margin: 3px 0 0;
                font-size: 11px;
                color: #43536b;
            }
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

            <a href="laporan.php" class="menu-item active">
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
                <h1>Laporan</h1>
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
            <div class="laporan-page">
                <!-- KOP SURAT (KHUSUS PRINT) -->
                <div class="print-kop">
                    <img src="assets/images/logo_sumatera_utara.png" alt="Logo">
                    <div>
                        <h3>PEMERINTAH PROVINSI SUMATERA UTARA<br>DINAS BINA MARGA, BINA KONSTRUKSI DAN CIPTA KARYA</h3>
                        <p>Laporan Rekapitulasi Arsip Surat Kepegawaian — Periode <?= formatTanggal($dari_tanggal); ?> s.d. <?= formatTanggal($sampai_tanggal); ?></p>
                    </div>
                </div>

                <!-- HEADER -->
                <div class="laporan-header">
                    <div class="laporan-header-left">
                        <div class="laporan-header-icon">📄</div>
                        <div>
                            <h2>Laporan Arsip Surat</h2>
                            <p>Ringkasan dan rincian data surat berdasarkan periode tertentu</p>
                        </div>
                    </div>

                    <button type="button" class="btn-export" onclick="window.print()">
                        ↓ &nbsp; Cetak / Export PDF
                    </button>
                </div>

                <!-- FILTER -->
                <form action="laporan.php" method="GET">
                    <div class="laporan-filter">
                        <div class="laporan-filter-item">
                            <label for="jenis_laporan">Jenis Laporan</label>
                            <select id="jenis_laporan" name="jenis_laporan">
                                <option value="ringkasan" <?= $jenis_laporan === 'ringkasan' ? 'selected' : ''; ?>>Ringkasan &amp; Rincian</option>
                                <option value="surat_masuk" <?= $jenis_laporan === 'surat_masuk' ? 'selected' : ''; ?>>Khusus Surat Masuk</option>
                                <option value="surat_keluar" <?= $jenis_laporan === 'surat_keluar' ? 'selected' : ''; ?>>Khusus Surat Keluar</option>
                            </select>
                        </div>

                        <div class="laporan-filter-item">
                            <label>Periode Tanggal Surat</label>
                            <div class="periode-input">
                                <input type="date" name="dari_tanggal" value="<?= htmlspecialchars($dari_tanggal, ENT_QUOTES, 'UTF-8'); ?>">
                                <span>-</span>
                                <input type="date" name="sampai_tanggal" value="<?= htmlspecialchars($sampai_tanggal, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>

                        <div class="laporan-filter-item">
                            <label for="jenis_surat">Filter Jenis Surat</label>
                            <select id="jenis_surat" name="jenis_surat">
                                <option value="semua" <?= $jenis_surat === 'semua' ? 'selected' : ''; ?>>Semua Surat</option>
                                <option value="masuk" <?= $jenis_surat === 'masuk' ? 'selected' : ''; ?>>Surat Masuk</option>
                                <option value="keluar" <?= $jenis_surat === 'keluar' ? 'selected' : ''; ?>>Surat Keluar</option>
                            </select>
                        </div>

                        <button type="submit" class="btn-filter-laporan">🔎 &nbsp; Filter</button>
                        <a href="laporan.php" class="btn-reset-laporan">↻ &nbsp; Reset</a>
                    </div>
                </form>

                <!-- STATISTIK -->
                <div class="laporan-statistik">
                    <div class="laporan-stat-card">
                        <div class="laporan-stat-icon">
                            <img src="assets/images/surat_masuk_baru.png" alt="Surat Masuk">
                        </div>
                        <div class="laporan-stat-info">
                            <span>Surat Masuk</span>
                            <strong><?= $total_masuk; ?></strong>
                            <small>Periode Terpilih</small>
                        </div>
                    </div>

                    <div class="laporan-stat-card">
                        <div class="laporan-stat-icon">
                            <img src="assets/images/surat_keluar_baru.png" alt="Surat Keluar">
                        </div>
                        <div class="laporan-stat-info">
                            <span>Surat Keluar</span>
                            <strong><?= $total_keluar; ?></strong>
                            <small>Periode Terpilih</small>
                        </div>
                    </div>

                    <div class="laporan-stat-card">
                        <div class="laporan-stat-icon">
                            <img src="assets/images/arsip_baru.png" alt="Arsip">
                        </div>
                        <div class="laporan-stat-info">
                            <span>Total Arsip</span>
                            <strong><?= $total_arsip; ?></strong>
                            <small>Gabungan Surat</small>
                        </div>
                    </div>

                    <div class="laporan-stat-card">
                        <div class="laporan-stat-icon">
                            <img src="assets/images/klasifikasi_baru.png" alt="Klasifikasi">
                        </div>
                        <div class="laporan-stat-info">
                            <span>Klasifikasi</span>
                            <strong><?= $total_klasifikasi; ?></strong>
                            <small>Kode Tersedia</small>
                        </div>
                    </div>
                </div>

                <!-- GRAFIK -->
                <div class="laporan-grafik">
                    <div class="laporan-chart-card">
                        <div class="laporan-chart-title">Grafik Surat per Bulan</div>
                        <div class="chart-container">
                            <canvas id="grafikSuratBulan"></canvas>
                        </div>
                    </div>

                    <div class="laporan-chart-card">
                        <div class="laporan-chart-title">Persentase Surat berdasarkan Klasifikasi</div>
                        <div class="chart-container">
                            <canvas id="grafikKlasifikasi"></canvas>
                        </div>
                    </div>
                </div>

                <!-- TABEL RINGKASAN -->
                <div class="laporan-ringkasan">
                    <div class="laporan-ringkasan-title">
                        <span>Ringkasan Rekapitulasi Surat</span>
                        <small>Periode: <?= formatTanggal($dari_tanggal); ?> s.d. <?= formatTanggal($sampai_tanggal); ?></small>
                    </div>

                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Surat</th>
                                    <th>Jumlah</th>
                                    <th>Arsip Aktif</th>
                                    <th>Arsip Inaktif</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $persen_masuk  = $total_arsip > 0 ? round(($total_masuk / $total_arsip) * 100) : 0;
                                $persen_keluar = $total_arsip > 0 ? round(($total_keluar / $total_arsip) * 100) : 0;
                                ?>
                                <tr>
                                    <td>1</td>
                                    <td>Surat Masuk</td>
                                    <td><?= $total_masuk; ?></td>
                                    <td><?= $total_masuk; ?></td>
                                    <td>0</td>
                                    <td>
                                        <div class="progress-laporan"><span style="width: <?= $persen_masuk; ?>%;"></span></div>
                                        <?= $persen_masuk; ?>%
                                    </td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td>Surat Keluar</td>
                                    <td><?= $total_keluar; ?></td>
                                    <td><?= $total_keluar; ?></td>
                                    <td>0</td>
                                    <td>
                                        <div class="progress-laporan"><span style="width: <?= $persen_keluar; ?>%;"></span></div>
                                        <?= $persen_keluar; ?>%
                                    </td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td><strong>Total</strong></td>
                                    <td><strong><?= $total_arsip; ?></strong></td>
                                    <td><?= $total_arsip; ?></td>
                                    <td>0</td>
                                    <td><strong><?= $total_arsip > 0 ? '100%' : '0%'; ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TABEL RINCIAN DAFTAR SURAT -->
                <div class="laporan-ringkasan">
                    <div class="laporan-ringkasan-title">
                        <span>Rincian Daftar Surat (<?= count($daftar_rincian_surat); ?> Dokumen)</span>
                        <small>Sesuai filter periode &amp; jenis surat</small>
                    </div>

                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Jenis</th>
                                    <th>Nomor Surat</th>
                                    <th>Klasifikasi</th>
                                    <th>Asal / Tujuan</th>
                                    <th>Perihal</th>
                                    <th>Tgl. Surat</th>
                                    <th>Tgl. Arsip</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($daftar_rincian_surat) > 0): ?>
                                    <?php $no = 1; foreach ($daftar_rincian_surat as $item): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><strong><?= htmlspecialchars($item['jenis'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                            <td><?= htmlspecialchars($item['nomor_surat'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?= htmlspecialchars($item['klasifikasi'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?= htmlspecialchars($item['pihak'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?= htmlspecialchars($item['perihal'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?= formatTanggal($item['tanggal_surat'] ?? null); ?></td>
                                            <td><?= formatTanggal($item['tanggal_arsip'] ?? null); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" style="text-align:center; padding: 25px; color: #8a96a8;">
                                            Tidak ada data surat pada rentang tanggal yang dipilih.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
    const bulanLabels       = <?= json_encode($nama_bulan, JSON_UNESCAPED_UNICODE); ?>;
    const dataSuratMasuk    = <?= json_encode(array_values($chart_masuk)); ?>;
    const dataSuratKeluar   = <?= json_encode(array_values($chart_keluar)); ?>;
    const klasifikasiLabels = <?= json_encode($chart_klasifikasi_labels, JSON_UNESCAPED_UNICODE); ?>;
    const klasifikasiKode   = <?= json_encode($chart_klasifikasi_kode, JSON_UNESCAPED_UNICODE); ?>;
    const klasifikasiData   = <?= json_encode($chart_klasifikasi_data); ?>;
    const klasifikasiPersen = <?= json_encode($chart_klasifikasi_persen); ?>;
    const klasifikasiMasuk  = <?= json_encode($chart_klasifikasi_masuk); ?>;
    const klasifikasiKeluar = <?= json_encode($chart_klasifikasi_keluar); ?>;

    const canvasBulan = document.getElementById('grafikSuratBulan');
    if (canvasBulan) {
        new Chart(canvasBulan, {
            type: 'line',
            data: {
                labels: bulanLabels,
                datasets: [
                    {
                        label: 'Surat Masuk',
                        data: dataSuratMasuk,
                        borderColor: '#2878d8',
                        backgroundColor: 'rgba(40,120,216,0.12)',
                        borderWidth: 3,
                        tension: 0.4,
                        pointRadius: 4,
                        pointHoverRadius: 7,
                        pointBackgroundColor: '#2878d8',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        fill: false
                    },
                    {
                        label: 'Surat Keluar',
                        data: dataSuratKeluar,
                        borderColor: '#32ad73',
                        backgroundColor: 'rgba(50,173,115,0.12)',
                        borderWidth: 3,
                        tension: 0.4,
                        pointRadius: 4,
                        pointHoverRadius: 7,
                        pointBackgroundColor: '#32ad73',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: { boxWidth: 12, boxHeight: 12, padding: 14, font: { size: 10, weight: '600' } }
                    },
                    tooltip: {
                        backgroundColor: '#092a55',
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 9 }, color: '#66758a' }, grid: { color: 'rgba(220,228,238,.7)' } },
                    x: { ticks: { font: { size: 9 }, color: '#66758a' }, grid: { display: false } }
                }
            }
        });
    }

    const canvasKlasifikasi = document.getElementById('grafikKlasifikasi');
    const warnaKlasifikasi  = [
        '#2563EB', '#10B981', '#F59E0B', '#8B5CF6', '#EF4444',
        '#06B6D4', '#EC4899', '#84CC16', '#F97316', '#6366F1'
    ];

    if (canvasKlasifikasi) {
        if (klasifikasiData.length === 0) {
            const ctx = canvasKlasifikasi.getContext('2d');
            ctx.font = '600 13px Poppins';
            ctx.fillStyle = '#718096';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('Belum ada data surat pada periode ini', canvasKlasifikasi.width / 2, canvasKlasifikasi.height / 2);
        } else {
            new Chart(canvasKlasifikasi, {
                type: 'doughnut',
                data: {
                    labels: klasifikasiLabels,
                    datasets: [{
                        data: klasifikasiData,
                        backgroundColor: warnaKlasifikasi,
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 12,
                        spacing: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            display: true,
                            position: 'right',
                            labels: {
                                boxWidth: 12,
                                boxHeight: 12,
                                padding: 10,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                font: { size: 9.5, weight: '500' },
                                color: '#43536b',
                                generateLabels: function(chart) {
                                    const data = chart.data;
                                    return data.labels.map(function(label, i) {
                                        return {
                                            text: `${klasifikasiKode[i]} - ${label} (${klasifikasiPersen[i]}%)`,
                                            fillStyle: data.datasets[0].backgroundColor[i % warnaKlasifikasi.length],
                                            strokeStyle: '#ffffff',
                                            lineWidth: 2,
                                            hidden: !chart.getDataVisibility(i),
                                            index: i
                                        };
                                    });
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: '#092a55',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                title: items => `${klasifikasiKode[items[0].dataIndex]} - ${klasifikasiLabels[items[0].dataIndex]}`,
                                label: ctx => {
                                    const i = ctx.dataIndex;
                                    return [
                                        `Jumlah total: ${klasifikasiData[i]}`,
                                        `Surat masuk: ${klasifikasiMasuk[i]}`,
                                        `Surat keluar: ${klasifikasiKeluar[i]}`,
                                        `Persentase: ${klasifikasiPersen[i]}%`
                                    ];
                                }
                            }
                        }
                    }
                }
            });
        }
    }
</script>

</body>
</html>