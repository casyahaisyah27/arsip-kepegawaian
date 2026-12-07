<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('arsip', 'view');

$namaUser    = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna';
$roleUser    = ucfirst(strtolower($_SESSION['role'] ?? 'pegawai'));
$inisialUser = strtoupper(mb_substr(trim($namaUser), 0, 1));
$isAdmin     = strtolower($_SESSION['role'] ?? '') === 'admin';

/* =========================================================
   1. PARAMETER FILTER
========================================================= */
$keyword        = trim($_GET['keyword'] ?? '');
$jenis          = trim($_GET['jenis'] ?? '');
$klasifikasi    = trim($_GET['klasifikasi'] ?? '');
$tanggal_dari   = trim($_GET['tanggal_dari'] ?? '');
$tanggal_sampai = trim($_GET['tanggal_sampai'] ?? '');

/* =========================================================
   2. DATA MASTER KLASIFIKASI
========================================================= */
$query_klasifikasi = mysqli_query(
    $koneksi,
    "SELECT kode, nama_klasifikasi
     FROM klasifikasi
     ORDER BY CAST(kode AS DECIMAL(10,2)) ASC, kode ASC"
);

/* =========================================================
   3. BANGUN QUERY DINAMIS + PREPARED STATEMENT
      (Struktur 11 kolom disamakan agar UNION ALL valid)
========================================================= */
$whereMasuk  = ["1=1"];
$whereKeluar = ["1=1"];
$paramsMasuk  = [];
$typesMasuk   = "";
$paramsKeluar = [];
$typesKeluar  = "";

if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $whereMasuk[] = "(nomor_surat LIKE ? OR asal_surat LIKE ? OR perihal LIKE ? OR klasifikasi LIKE ? OR nomor_arsip LIKE ?)";
    array_push($paramsMasuk, $like, $like, $like, $like, $like);
    $typesMasuk .= "sssss";

    $whereKeluar[] = "(nomor_surat LIKE ? OR tujuan_surat LIKE ? OR perihal LIKE ? OR klasifikasi LIKE ? OR nomor_arsip LIKE ?)";
    array_push($paramsKeluar, $like, $like, $like, $like, $like);
    $typesKeluar .= "sssss";
}

if ($klasifikasi !== '') {
    $whereMasuk[]  = "klasifikasi = ?";
    $paramsMasuk[] = $klasifikasi;
    $typesMasuk   .= "s";

    $whereKeluar[]  = "klasifikasi = ?";
    $paramsKeluar[] = $klasifikasi;
    $typesKeluar   .= "s";
}

if ($tanggal_dari !== '') {
    $whereMasuk[]  = "tanggal_surat >= ?";
    $paramsMasuk[] = $tanggal_dari;
    $typesMasuk   .= "s";

    $whereKeluar[]  = "tanggal_surat >= ?";
    $paramsKeluar[] = $tanggal_dari;
    $typesKeluar   .= "s";
}

if ($tanggal_sampai !== '') {
    $whereMasuk[]  = "tanggal_surat <= ?";
    $paramsMasuk[] = $tanggal_sampai;
    $typesMasuk   .= "s";

    $whereKeluar[]  = "tanggal_surat <= ?";
    $paramsKeluar[] = $tanggal_sampai;
    $typesKeluar   .= "s";
}

$sql_masuk = "
    SELECT
        id,
        'Surat Masuk' AS jenis,
        nomor_surat,
        klasifikasi,
        nomor_arsip,
        nomor_berkas,
        asal_surat AS pihak,
        perihal,
        tanggal_surat,
        tanggal_arsip,
        file_surat
    FROM surat_masuk
    WHERE " . implode(" AND ", $whereMasuk);

$sql_keluar = "
    SELECT
        id,
        'Surat Keluar' AS jenis,
        nomor_surat,
        klasifikasi,
        nomor_arsip,
        nomor_berkas,
        tujuan_surat AS pihak,
        perihal,
        tanggal_surat,
        tanggal_arsip,
        file_surat
    FROM surat_keluar
    WHERE " . implode(" AND ", $whereKeluar);

if ($jenis === 'masuk') {
    $sql_arsip = $sql_masuk;
    $params    = $paramsMasuk;
    $types     = $typesMasuk;
} elseif ($jenis === 'keluar') {
    $sql_arsip = $sql_keluar;
    $params    = $paramsKeluar;
    $types     = $typesKeluar;
} else {
    $sql_arsip = "SELECT * FROM ($sql_masuk UNION ALL $sql_keluar) AS gabungan_arsip";
    $params    = array_merge($paramsMasuk, $paramsKeluar);
    $types     = $typesMasuk . $typesKeluar;
}

/* =========================================================
   4. HITUNG TOTAL DATA & PAGINATION
========================================================= */
$data_per_halaman = 10;
$halaman = max(1, (int) ($_GET['halaman'] ?? 1));

$sql_count = "SELECT COUNT(*) AS total FROM ($sql_arsip) AS data_count";
$stmt_count = mysqli_prepare($koneksi, $sql_count);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt_count, $types, ...$params);
}
mysqli_stmt_execute($stmt_count);
$res_count  = mysqli_stmt_get_result($stmt_count);
$total_data = (int) (mysqli_fetch_assoc($res_count)['total'] ?? 0);
mysqli_stmt_close($stmt_count);

$total_halaman = $total_data > 0 ? (int) ceil($total_data / $data_per_halaman) : 1;
if ($halaman > $total_halaman) {
    $halaman = $total_halaman;
}
$mulai = ($halaman - 1) * $data_per_halaman;

/* =========================================================
   5. AMBIL DATA ARSIP PER HALAMAN
========================================================= */
$sql_data = "
    SELECT *
    FROM ($sql_arsip) AS arsip_data
    ORDER BY tanggal_surat DESC, id DESC
    LIMIT ?, ?
";
$stmt_data = mysqli_prepare($koneksi, $sql_data);
$typesData  = $types . "ii";
$paramsData = array_merge($params, [$mulai, $data_per_halaman]);
mysqli_stmt_bind_param($stmt_data, $typesData, ...$paramsData);
mysqli_stmt_execute($stmt_data);
$res_data = mysqli_stmt_get_result($stmt_data);

$data_arsip = [];
while ($row = mysqli_fetch_assoc($res_data)) {
    $data_arsip[] = $row;
}
mysqli_stmt_close($stmt_data);

/* =========================================================
   6. STATISTIK KESELURUHAN
========================================================= */
$total_masuk = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM surat_masuk")
)['total'] ?? 0);

$total_keluar = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM surat_keluar")
)['total'] ?? 0);

$total_arsip = $total_masuk + $total_keluar;

/* =========================================================
   HELPER FUNCTIONS
========================================================= */
function halaman_url(int $hal): string
{
    $parameter = $_GET;
    $parameter['halaman'] = $hal;
    return '?' . http_build_query($parameter);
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
    <title>Arsip Surat | Arsip Kepegawaian</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .surat-page-header {
            margin-bottom: 20px;
        }

        .breadcrumb {
            font-size: 11.5px;
            color: #8a96a8;
            margin-bottom: 6px;
        }

        .breadcrumb span {
            margin: 0 7px;
            color: #b4bdca;
        }

        .surat-page-header h2 {
            margin: 0;
            font-size: 21px;
            font-weight: 700;
            color: #162b4d;
        }

        .surat-page-header p {
            margin: 4px 0 0;
            color: #7c899d;
            font-size: 12.5px;
        }

        /* Filter Card */
        .filter-card {
            background: #ffffff;
            border: 1px solid #e5eaf1;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 18px;
            box-shadow: 0 4px 15px rgba(22, 43, 77, 0.05);
        }

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1.4fr 1.1fr auto auto;
            gap: 11px;
            align-items: end;
        }

        .filter-item label {
            display: block;
            margin-bottom: 6px;
            font-size: 11px;
            font-weight: 600;
            color: #65748a;
        }

        .search-input,
        .filter-item input,
        .filter-item select {
            height: 40px;
            box-sizing: border-box;
            border: 1px solid #dfe5ed;
            border-radius: 8px;
            background: #ffffff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .search-input {
            display: flex;
            align-items: center;
            padding: 0 11px;
        }

        .search-input span {
            color: #8b98aa;
            margin-right: 8px;
            font-size: 12px;
        }

        .search-input input {
            border: none;
            outline: none;
            width: 100%;
            height: 100%;
            font-family: 'Poppins', sans-serif;
            font-size: 11.5px;
        }

        .filter-item input,
        .filter-item select {
            width: 100%;
            padding: 0 10px;
            outline: none;
            font-family: 'Poppins', sans-serif;
            font-size: 11.5px;
            color: #4e5d73;
        }

        .search-input:focus-within,
        .filter-item input:focus,
        .filter-item select:focus {
            border-color: #1769e0;
            box-shadow: 0 0 0 3px rgba(23, 105, 224, 0.1);
        }

        .btn-cari,
        .btn-reset {
            height: 40px;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 11.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-cari {
            border: none;
            padding: 0 18px;
            color: #ffffff;
            background: #162b4d;
            box-shadow: 0 4px 10px rgba(22, 43, 77, 0.15);
        }

        .btn-cari:hover {
            background: #1769e0;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(23, 105, 224, 0.25);
        }

        .btn-reset {
            padding: 0 14px;
            text-decoration: none;
            color: #647287;
            border: 1px solid #dfe5ed;
            background: #f8fafc;
        }

        .btn-reset:hover {
            background: #edf5ff;
            color: #1769e0;
            border-color: #c8ddfb;
        }

        /* Statistik */
        .surat-stat-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 18px;
        }

        .surat-stat-card {
            position: relative;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #e5eaf1;
            border-radius: 12px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 4px 14px rgba(22, 43, 77, 0.05);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .surat-stat-card::after {
            content: "";
            position: absolute;
            width: 72px;
            height: 72px;
            right: -24px;
            bottom: -28px;
            background: #edf5ff;
            border-radius: 50%;
        }

        .surat-stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(22, 43, 77, 0.11);
            border-color: #d4e4f8;
        }

        .surat-stat-icon {
            width: 54px;
            height: 54px;
            min-width: 54px;
            border-radius: 12px;
            background: #edf5ff;
            color: #1769e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            transition: all 0.25s ease;
        }

        .surat-stat-card:hover .surat-stat-icon {
            background: #1769e0;
            color: #ffffff;
        }

        .surat-stat-card span {
            display: block;
            color: #738097;
            font-size: 11px;
            margin-bottom: 2px;
        }

        .surat-stat-card strong {
            display: block;
            color: #162b4d;
            font-size: 22px;
            line-height: 1.2;
        }

        .surat-stat-card small {
            color: #9aa4b3;
            font-size: 10px;
        }

        /* Tabel */
        .surat-table-card {
            background: #ffffff;
            border: 1px solid #e1e7ef;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 18px rgba(22, 43, 77, 0.06);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .surat-table {
            width: 100%;
            min-width: 1100px;
            border-collapse: separate;
            border-spacing: 0;
        }

        .surat-table thead {
            background: #f4f7fb;
        }

        .surat-table th {
            padding: 13px 12px;
            text-align: left;
            color: #34445d;
            font-size: 11px;
            font-weight: 700;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .surat-table td {
            padding: 13px 12px;
            color: #526178;
            font-size: 11.5px;
            border-bottom: 1px solid #edf1f5;
            vertical-align: middle;
        }

        .surat-table tbody tr {
            transition: background-color 0.2s ease;
        }

        .surat-table tbody tr:hover {
            background: #f8fbff;
        }

        .nomor-surat {
            color: #162b4d;
            font-weight: 600;
        }

        .badge-jenis,
        .badge-klasifikasi {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-jenis.masuk {
            background: #eaf4ff;
            color: #1769e0;
        }

        .badge-jenis.keluar {
            background: #f3eafa;
            color: #8b4bb0;
        }

        .badge-klasifikasi {
            background: #edf5ff;
            color: #1769e0;
        }

        .aksi-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-aksi-icon {
            width: 31px;
            height: 31px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 7px;
            text-decoration: none;
            font-size: 12px;
            transition: all 0.2s ease;
        }

        .btn-berkas {
            background: #fff0f0;
            color: #e53935;
        }

        .btn-berkas:hover {
            background: #e53935;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(229, 57, 53, 0.25);
        }

        .btn-detail {
            background: #edf5ff;
            color: #1769e0;
        }

        .btn-detail:hover {
            background: #1769e0;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(23, 105, 224, 0.25);
        }

        .no-berkas {
            color: #b0b8c4;
        }

        .data-kosong {
            text-align: center !important;
            padding: 50px !important;
            color: #929dad !important;
            font-size: 13px !important;
        }

        /* Footer Pagination */
        .table-footer {
            min-height: 56px;
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .pagination-info {
            color: #8490a1;
            font-size: 11px;
        }

        .pagination-info strong {
            color: #34445d;
        }

        .pagination {
            display: flex;
            gap: 5px;
        }

        .pagination a,
        .pagination .disabled {
            min-width: 31px;
            height: 31px;
            padding: 0 9px;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #dfe5ed;
            border-radius: 6px;
            background: #ffffff;
            color: #637188;
            text-decoration: none;
            font-size: 11px;
            transition: all 0.2s ease;
        }

        .pagination a:hover {
            background: #edf5ff;
            border-color: #1769e0;
            color: #1769e0;
        }

        .pagination a.active {
            background: #1769e0;
            border-color: #1769e0;
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(23, 105, 224, 0.22);
        }

        .pagination .disabled {
            color: #c6cdd7;
            background: #f8fafc;
        }

        @media (max-width: 1100px) {
            .filter-form {
                grid-template-columns: repeat(2, 1fr);
            }
            .surat-stat-cards {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            .table-footer {
                flex-direction: column;
                padding: 14px;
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

            <a href="arsip.php" class="menu-item active">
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
                <h1>Arsip</h1>
                <p>Sistem Arsip Surat Kepegawaian</p>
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
        </div>

        <section class="content">
            <!-- HEADER -->
            <div class="surat-page-header">
                <div class="breadcrumb">
                    Dashboard <span>›</span> Arsip
                </div>
                <h2>Arsip Surat</h2>
                <p>Kelola, cari, dan telusuri seluruh arsip surat masuk maupun surat keluar.</p>
            </div>

            <!-- FILTER -->
            <div class="filter-card">
                <form action="arsip.php" method="GET" class="filter-form">
                    <div class="filter-item">
                        <label for="keyword">Cari Arsip</label>
                        <div class="search-input">
                            <span><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input
                                type="text"
                                id="keyword"
                                name="keyword"
                                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="No. surat, no. arsip, perihal, atau instansi..."
                            >
                        </div>
                    </div>

                    <div class="filter-item">
                        <label for="tanggal_dari">Dari Tanggal</label>
                        <input
                            type="date"
                            id="tanggal_dari"
                            name="tanggal_dari"
                            value="<?= htmlspecialchars($tanggal_dari, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                    </div>

                    <div class="filter-item">
                        <label for="tanggal_sampai">Sampai Tanggal</label>
                        <input
                            type="date"
                            id="tanggal_sampai"
                            name="tanggal_sampai"
                            value="<?= htmlspecialchars($tanggal_sampai, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                    </div>

                    <div class="filter-item">
                        <label for="klasifikasi">Klasifikasi</label>
                        <select id="klasifikasi" name="klasifikasi">
                            <option value="">Semua Klasifikasi</option>
                            <?php if ($query_klasifikasi): ?>
                                <?php while ($k = mysqli_fetch_assoc($query_klasifikasi)): ?>
                                    <option
                                        value="<?= htmlspecialchars($k['kode'], ENT_QUOTES, 'UTF-8'); ?>"
                                        <?= $klasifikasi === $k['kode'] ? 'selected' : ''; ?>
                                    >
                                        <?= htmlspecialchars($k['kode'] . ' - ' . $k['nama_klasifikasi'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="filter-item">
                        <label for="jenis">Jenis Surat</label>
                        <select id="jenis" name="jenis">
                            <option value="">Semua Surat</option>
                            <option value="masuk" <?= $jenis === 'masuk' ? 'selected' : ''; ?>>Surat Masuk</option>
                            <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : ''; ?>>Surat Keluar</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-cari">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>

                    <a href="arsip.php" class="btn-reset">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </a>
                </form>
            </div>

            <!-- STATISTIK -->
            <div class="surat-stat-cards">
                <div class="surat-stat-card">
                    <div class="surat-stat-icon">
                        <i class="fa-solid fa-box-archive"></i>
                    </div>
                    <div>
                        <span>Total Arsip</span>
                        <strong><?= $total_arsip; ?></strong>
                        <small>Seluruh dokumen tersimpan</small>
                    </div>
                </div>

                <div class="surat-stat-card">
                    <div class="surat-stat-icon">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <div>
                        <span>Surat Masuk</span>
                        <strong><?= $total_masuk; ?></strong>
                        <small>Dokumen surat masuk</small>
                    </div>
                </div>

                <div class="surat-stat-card">
                    <div class="surat-stat-icon">
                        <i class="fa-solid fa-paper-plane"></i>
                    </div>
                    <div>
                        <span>Surat Keluar</span>
                        <strong><?= $total_keluar; ?></strong>
                        <small>Dokumen surat keluar</small>
                    </div>
                </div>
            </div>

            <!-- TABEL -->
            <div class="surat-table-card">
                <div class="table-wrapper">
                    <table class="surat-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nomor Surat</th>
                                <th>No. Arsip / Berkas</th>
                                <th>Jenis</th>
                                <th>Klasifikasi</th>
                                <th>Asal / Tujuan</th>
                                <th>Perihal</th>
                                <th>Tgl. Surat</th>
                                <th>Tgl. Arsip</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($data_arsip) > 0): ?>
                                <?php
                                $no = $mulai + 1;
                                foreach ($data_arsip as $data):
                                    $isMasuk = ($data['jenis'] === 'Surat Masuk');
                                    $detailUrl = $isMasuk
                                        ? 'detail_surat_masuk.php?id=' . (int) $data['id']
                                        : 'detail_surat_keluar.php?id=' . (int) $data['id'];
                                ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td>
                                            <strong class="nomor-surat">
                                                <?= htmlspecialchars($data['nomor_surat'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <div>Arsip: <strong><?= htmlspecialchars(!empty($data['nomor_arsip']) ? $data['nomor_arsip'] : '-', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                            <small style="color:#8a96a8;">Berkas: <?= htmlspecialchars(!empty($data['nomor_berkas']) ? $data['nomor_berkas'] : '-', ENT_QUOTES, 'UTF-8'); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($isMasuk): ?>
                                                <span class="badge-jenis masuk">
                                                    <i class="fa-solid fa-envelope"></i> Masuk
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-jenis keluar">
                                                    <i class="fa-solid fa-paper-plane"></i> Keluar
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge-klasifikasi">
                                                <?= htmlspecialchars($data['klasifikasi'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($data['pihak'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars($data['perihal'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= formatTanggal($data['tanggal_surat'] ?? null); ?></td>
                                        <td><?= formatTanggal($data['tanggal_arsip'] ?? null); ?></td>
                                        <td>
                                            <div class="aksi-group">
                                                <a href="<?= $detailUrl; ?>" class="btn-aksi-icon btn-detail" title="Lihat Detail Surat">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                                <?php if (!empty($data['file_surat'])): ?>
                                                    <a
                                                        href="uploads/<?= rawurlencode($data['file_surat']); ?>"
                                                        target="_blank"
                                                        class="btn-aksi-icon btn-berkas"
                                                        title="Buka File PDF"
                                                    >
                                                        <i class="fa-solid fa-file-pdf"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="data-kosong">
                                        <i class="fa-solid fa-box-open" style="font-size:30px;display:block;margin-bottom:10px;color:#b8c2d0;"></i>
                                        Tidak ada data arsip surat yang ditemukan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER PAGINATION -->
                <div class="table-footer">
                    <div class="pagination-info">
                        <?php if ($total_data > 0): ?>
                            Menampilkan <strong><?= $mulai + 1; ?></strong> -
                            <strong><?= min($mulai + $data_per_halaman, $total_data); ?></strong>
                            dari <strong><?= $total_data; ?></strong> data arsip
                        <?php else: ?>
                            Tidak ada data arsip
                        <?php endif; ?>
                    </div>

                    <?php if ($total_halaman > 1): ?>
                        <div class="pagination">
                            <?php if ($halaman > 1): ?>
                                <a href="<?= htmlspecialchars(halaman_url($halaman - 1), ENT_QUOTES, 'UTF-8'); ?>">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled"><i class="fa-solid fa-chevron-left"></i></span>
                            <?php endif; ?>

                            <?php
                            $awal  = max(1, $halaman - 2);
                            $akhir = min($total_halaman, $halaman + 2);
                            for ($i = $awal; $i <= $akhir; $i++):
                            ?>
                                <a
                                    href="<?= htmlspecialchars(halaman_url($i), ENT_QUOTES, 'UTF-8'); ?>"
                                    class="<?= $i === $halaman ? 'active' : ''; ?>"
                                >
                                    <?= $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($halaman < $total_halaman): ?>
                                <a href="<?= htmlspecialchars(halaman_url($halaman + 1), ENT_QUOTES, 'UTF-8'); ?>">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled"><i class="fa-solid fa-chevron-right"></i></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
</div>

</body>
</html>