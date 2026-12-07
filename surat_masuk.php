<?php
require_once 'cek_akses.php';
require_once 'koneksi.php';

cekAkses('surat_masuk', 'view');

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
   2. STATISTIK SURAT MASUK
========================================================= */
$total_surat = (int) (mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM surat_masuk")
)['total'] ?? 0);

$bulan_ini = (int) (mysqli_fetch_assoc(
    mysqli_query(
        $koneksi,
        "SELECT COUNT(*) AS total
         FROM surat_masuk
         WHERE MONTH(tanggal_surat) = MONTH(CURDATE())
           AND YEAR(tanggal_surat) = YEAR(CURDATE())"
    )
)['total'] ?? 0);

$tahun_ini = (int) (mysqli_fetch_assoc(
    mysqli_query(
        $koneksi,
        "SELECT COUNT(*) AS total
         FROM surat_masuk
         WHERE YEAR(tanggal_surat) = YEAR(CURDATE())"
    )
)['total'] ?? 0);

/* =========================================================
   3. FILTER & PREPARED STATEMENT
========================================================= */
$keyword        = trim($_GET['keyword'] ?? '');
$klasifikasi    = trim($_GET['klasifikasi'] ?? '');
$tanggal_dari   = trim($_GET['tanggal_dari'] ?? '');
$tanggal_sampai = trim($_GET['tanggal_sampai'] ?? '');

$where  = ["1=1"];
$params = [];
$types  = "";

if ($keyword !== '') {
    $like     = '%' . $keyword . '%';
    $where[]  = "(nomor_surat LIKE ? OR asal_surat LIKE ? OR perihal LIKE ? OR nomor_arsip LIKE ?)";
    array_push($params, $like, $like, $like, $like);
    $types   .= "ssss";
}

if ($klasifikasi !== '') {
    $where[]  = "klasifikasi = ?";
    $params[] = $klasifikasi;
    $types   .= "s";
}

if ($tanggal_dari !== '') {
    $where[]  = "tanggal_surat >= ?";
    $params[] = $tanggal_dari;
    $types   .= "s";
}

if ($tanggal_sampai !== '') {
    $where[]  = "tanggal_surat <= ?";
    $params[] = $tanggal_sampai;
    $types   .= "s";
}

$sql_where = implode(" AND ", $where);

/* =========================================================
   4. PAGINATION
========================================================= */
$jumlah_data_per_halaman = 10;
$halaman = max(1, (int) ($_GET['halaman'] ?? 1));

$stmt_total = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM surat_masuk WHERE $sql_where");
if ($types !== '') {
    mysqli_stmt_bind_param($stmt_total, $types, ...$params);
}
mysqli_stmt_execute($stmt_total);
$res_total  = mysqli_stmt_get_result($stmt_total);
$total_data = (int) (mysqli_fetch_assoc($res_total)['total'] ?? 0);
mysqli_stmt_close($stmt_total);

$total_halaman = $total_data > 0 ? (int) ceil($total_data / $jumlah_data_per_halaman) : 1;
if ($halaman > $total_halaman) {
    $halaman = $total_halaman;
}

// Perbaikan rumus offset pagination (perkalian, bukan pengurangan)
$mulai = ($halaman - 1) * $jumlah_data_per_halaman;

/* =========================================================
   5. AMBIL DATA SURAT MASUK
========================================================= */
$stmt_data = mysqli_prepare(
    $koneksi,
    "SELECT * FROM surat_masuk WHERE $sql_where ORDER BY tanggal_surat DESC, id DESC LIMIT ?, ?"
);
$typesData  = $types . "ii";
$paramsData = array_merge($params, [$mulai, $jumlah_data_per_halaman]);
mysqli_stmt_bind_param($stmt_data, $typesData, ...$paramsData);
mysqli_stmt_execute($stmt_data);
$query = mysqli_stmt_get_result($stmt_data);

/* =========================================================
   HELPER PAGINATION & FORMAT TANGGAL
========================================================= */
$parameter_filter = array_filter([
    'keyword'        => $keyword,
    'klasifikasi'    => $klasifikasi,
    'tanggal_dari'   => $tanggal_dari,
    'tanggal_sampai' => $tanggal_sampai,
], static fn($v) => $v !== '');

function linkHalaman(int $nomor_halaman, array $parameter_filter): string
{
    $parameter_filter['halaman'] = $nomor_halaman;
    return '?' . http_build_query($parameter_filter);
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
    <title>Surat Masuk | Arsip Kepegawaian</title>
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
                <h1>Surat Masuk</h1>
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
            <!-- NOTIFIKASI -->
            <?php
            $status = $_GET['status'] ?? '';
            $pesanSukses = [
                'tambah_berhasil' => 'Surat masuk berhasil ditambahkan.',
                'edit_berhasil'   => 'Data surat masuk berhasil diperbarui.',
                'hapus_berhasil'  => 'Surat masuk berhasil dihapus.',
            ];
            if (isset($pesanSukses[$status])):
            ?>
                <div class="alert-success">
                    ✓ <?= htmlspecialchars($pesanSukses[$status], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <!-- HEADER HALAMAN -->
            <div class="surat-page-header">
                <div>
                    <div class="breadcrumb">
                        Dashboard <span>›</span> Surat Masuk
                    </div>
                    <h2>Surat Masuk</h2>
                    <p>Kelola arsip surat masuk kepegawaian.</p>
                </div>

                <?php if ($isAdmin): ?>
                    <a href="tambah_surat.php" class="btn-tambah-surat">
                        + &nbsp; Tambah Surat Masuk
                    </a>
                <?php endif; ?>
            </div>

            <!-- FILTER -->
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="filter-item search-box">
                        <label for="keyword">Cari Surat</label>
                        <div class="search-input">
                            <span>⌕</span>
                            <input
                                type="text"
                                id="keyword"
                                name="keyword"
                                placeholder="Cari nomor surat, perihal, instansi..."
                                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>"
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

                    <button type="submit" class="btn-cari">🔍 Cari</button>
                    <a href="surat_masuk.php" class="btn-reset">↻ Reset</a>
                </form>
            </div>

            <!-- STATISTIK -->
            <div class="surat-stat-cards">
                <div class="surat-stat-card">
                    <div class="surat-stat-icon">✉</div>
                    <div>
                        <span>Total Surat</span>
                        <strong><?= $total_surat; ?></strong>
                        <small>Surat</small>
                    </div>
                </div>

                <div class="surat-stat-card">
                    <div class="surat-stat-icon">📄</div>
                    <div>
                        <span>Surat Bulan Ini</span>
                        <strong><?= $bulan_ini; ?></strong>
                        <small>Surat</small>
                    </div>
                </div>

                <div class="surat-stat-card">
                    <div class="surat-stat-icon">📅</div>
                    <div>
                        <span>Tahun Ini</span>
                        <strong><?= $tahun_ini; ?></strong>
                        <small>Surat</small>
                    </div>
                </div>
            </div>

            <!-- TABEL SURAT -->
            <div class="surat-table-card">
                <div class="table-wrapper">
                    <table class="surat-table">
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
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = $mulai + 1;
                            if ($query && mysqli_num_rows($query) > 0):
                                while ($data = mysqli_fetch_assoc($query)):
                            ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <strong class="nomor-surat">
                                            <?= htmlspecialchars($data['nomor_surat'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <span class="badge-klasifikasi">
                                            <?= htmlspecialchars($data['klasifikasi'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($data['asal_surat'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?= htmlspecialchars($data['perihal'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?= formatTanggal($data['tanggal_surat'] ?? null); ?></td>
                                    <td><?= formatTanggal($data['tanggal_arsip'] ?? null); ?></td>
                                    <td>
                                        <?php if (!empty($data['file_surat'])): ?>
                                            <a
                                                href="uploads/<?= rawurlencode($data['file_surat']); ?>"
                                                target="_blank"
                                                class="btn-berkas"
                                                title="Lihat PDF"
                                            >📄</a>
                                        <?php else: ?>
                                            <span class="no-berkas">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="aksi-buttons">
                                            <a
                                                href="detail_surat_masuk.php?id=<?= (int) $data['id']; ?>"
                                                class="aksi lihat"
                                                title="Lihat Detail Surat"
                                            >👁</a>

                                            <?php if ($isAdmin): ?>
                                                <a
                                                    href="edit_surat.php?id=<?= (int) $data['id']; ?>"
                                                    class="aksi edit"
                                                    title="Edit Surat"
                                                >✎</a>

                                                <a
                                                    href="hapus_surat.php?id=<?= (int) $data['id']; ?>"
                                                    class="aksi hapus"
                                                    title="Hapus Surat"
                                                    onclick="return confirm('Yakin ingin menghapus surat ini?');"
                                                >🗑</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="9" class="data-kosong">
                                        Belum ada data surat masuk.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER TABLE -->
                <div class="table-footer">
                    <span>
                        <?php if ($total_data > 0): ?>
                            Menampilkan <?= $mulai + 1; ?> sampai <?= min($mulai + $jumlah_data_per_halaman, $total_data); ?> dari <?= $total_data; ?> data
                        <?php else: ?>
                            Tidak ada data surat
                        <?php endif; ?>
                    </span>

                    <div class="pagination">
                        <?php if ($halaman > 1): ?>
                            <a href="<?= htmlspecialchars(linkHalaman($halaman - 1, $parameter_filter), ENT_QUOTES, 'UTF-8'); ?>">‹</a>
                        <?php else: ?>
                            <button disabled>‹</button>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_halaman; $i++): ?>
                            <a
                                href="<?= htmlspecialchars(linkHalaman($i, $parameter_filter), ENT_QUOTES, 'UTF-8'); ?>"
                                class="<?= $i === $halaman ? 'active' : ''; ?>"
                            >
                                <?= $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($halaman < $total_halaman): ?>
                            <a href="<?= htmlspecialchars(linkHalaman($halaman + 1, $parameter_filter), ENT_QUOTES, 'UTF-8'); ?>">›</a>
                        <?php else: ?>
                            <button disabled>›</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

</body>
</html>