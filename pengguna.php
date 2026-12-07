<?php

include 'cek_login.php';
include 'cek_akses.php';
include 'koneksi.php';

/* =========================================================
   CEK AKSES
========================================================= */

cekAkses('pengguna', 'view');


/* =========================================================
   DATA USER LOGIN
========================================================= */

$nama_user = $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Administrator';
$role_user = strtolower($_SESSION['role'] ?? 'admin');

$huruf_avatar = strtoupper(substr($nama_user, 0, 1));


/* =========================================================
   AMBIL DATA PENGGUNA
========================================================= */

$query = mysqli_query(
    $koneksi,
    "SELECT id, nama_lengkap, username, role, status, created_at
     FROM users
     ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Manajemen Pengguna - Arsip Kepegawaian</title>

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

</head>

<body>

<div class="layout">


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <aside class="sidebar">

        <div class="logo-section">

            <div class="logo-header">

                <img
                    src="assets/images/logo_sumatera_utara.png"
                    alt="Logo Sumatera Utara"
                >

                <h2>
                    ARSIP SURAT<br>
                    KEPEGAWAIAN
                </h2>

            </div>

            <div class="nama-dinas">
                DINAS BINA MARGA BINA KONSTRUKSI DAN CIPTA KARYA
                PROVINSI SUMATERA UTARA
            </div>

        </div>


        <nav class="menu">

            <a href="index.php" class="menu-item">

                <img
                    src="assets/images/dashboard_baru.png"
                    alt=""
                >

                <span>Dashboard</span>

            </a>


            <a href="surat_masuk.php" class="menu-item">

                <img
                    src="assets/images/surat_masuk_baru.png"
                    alt=""
                >

                <span>Surat Masuk</span>

            </a>


            <a href="surat_keluar.php" class="menu-item">

                <img
                    src="assets/images/surat_keluar_baru.png"
                    alt=""
                >

                <span>Surat Keluar</span>

            </a>


            <a href="klasifikasi.php" class="menu-item">

                <img
                    src="assets/images/klasifikasi_baru.png"
                    alt=""
                >

                <span>Klasifikasi</span>

            </a>


            <a href="arsip.php" class="menu-item">

                <img
                    src="assets/images/arsip_baru.png"
                    alt=""
                >

                <span>Arsip</span>

            </a>


            

            <!-- PENGGUNA AKTIF -->

            <a
                href="pengguna.php"
                class="menu-item active"
            >

                <img
                    src="assets/images/manajemen_pengguna_baru.png"
                    alt=""
                >

                <span>Manajemen Pengguna</span>

            </a>

        </nav>


        <!-- LOGOUT -->

        <div class="logout">

            <a href="logout.php">

                <img
                    src="assets/images/logout_baru.png"
                    alt=""
                >

                <span>Keluar</span>

            </a>

        </div>

    </aside>


    <!-- =====================================================
         MAIN CONTENT
    ====================================================== -->

    <main class="main-content">


        <!-- TOPBAR -->

        <div class="topbar">

            <div>

                <h1>
                    Manajemen Pengguna
                </h1>

                <p>
                    Kelola akun dan hak akses pengguna sistem
                </p>

            </div>


            <div class="admin-info">

                <div class="admin-avatar">
                    <?= htmlspecialchars($huruf_avatar); ?>
                </div>

                <div>

                    <strong>
                        <?= htmlspecialchars($nama_user); ?>
                    </strong>

                    <small>
                        <?= htmlspecialchars(ucfirst($role_user)); ?>
                    </small>

                </div>

            </div>

        </div>


        <!-- CONTENT -->

        <section class="content">


            <!-- NOTIFIKASI -->

            <?php if (isset($_GET['status'])) { ?>


                <?php if ($_GET['status'] === 'tambah_berhasil') { ?>

                    <div class="alert-success">
                        ✓ Pengguna baru berhasil ditambahkan.
                    </div>

                <?php } ?>


                <?php if ($_GET['status'] === 'edit_berhasil') { ?>

                    <div class="alert-success">
                        ✓ Data pengguna berhasil diperbarui.
                    </div>

                <?php } ?>


                <?php if ($_GET['status'] === 'hapus_berhasil') { ?>

                    <div class="alert-success">
                        ✓ Pengguna berhasil dihapus.
                    </div>

                <?php } ?>


                <?php if ($_GET['status'] === 'tidak_bisa_hapus_diri_sendiri') { ?>

                    <div class="alert-error">
                        ! Anda tidak dapat menghapus akun sendiri.
                    </div>

                <?php } ?>


                <?php if ($_GET['status'] === 'username_sudah_ada') { ?>

                    <div class="alert-error">
                        ! Username sudah digunakan.
                    </div>

                <?php } ?>


            <?php } ?>


            <!-- HEADER -->

            <div class="surat-page-header">

                <div>

                    <div class="breadcrumb">
                        Dashboard
                        <span>›</span>
                        Manajemen Pengguna
                    </div>

                    <h2>
                        Daftar Pengguna
                    </h2>

                    <p>
                        Kelola pengguna dan hak akses sistem.
                    </p>

                </div>


                <a
                    href="tambah_pengguna.php"
                    class="btn-tambah-surat"
                >
                    + &nbsp; Tambah Pengguna
                </a>

            </div>


            <!-- TABLE -->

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

                        <?php

                        $no = 1;

                        if ($query && mysqli_num_rows($query) > 0) {

                            while ($data = mysqli_fetch_assoc($query)) {

                        ?>

                            <tr>

                                <td>
                                    <?= $no++; ?>
                                </td>


                                <td>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $data['nama_lengkap']
                                        ); ?>
                                    </strong>

                                </td>


                                <td>
                                    <?= htmlspecialchars(
                                        $data['username']
                                    ); ?>
                                </td>


                                <td>

                                    <span class="badge-klasifikasi">

                                        <?= htmlspecialchars(
                                            ucfirst($data['role'])
                                        ); ?>

                                    </span>

                                </td>


                                <td>

                                    <?php if ($data['status'] === 'aktif') { ?>

                                        <span class="status-aktif">
                                            Aktif
                                        </span>

                                    <?php } else { ?>

                                        <span class="status-nonaktif">
                                            Nonaktif
                                        </span>

                                    <?php } ?>

                                </td>


                                <td>

                                    <?= !empty($data['created_at'])
                                        ? date(
                                            'd M Y',
                                            strtotime(
                                                $data['created_at']
                                            )
                                        )
                                        : '-'; ?>

                                </td>


                                <td>

                                    <div class="aksi-buttons">


                                        <!-- EDIT -->

                                        <a
                                            href="edit_pengguna.php?id=<?= (int) $data['id']; ?>"
                                            class="aksi edit"
                                            title="Edit Pengguna"
                                        >
                                            ✎
                                        </a>


                                        <!-- HAPUS -->

                                        <?php if (
                                            (int) $data['id']
                                            !==
                                            (int) $_SESSION['user_id']
                                        ) { ?>

                                            <a
                                                href="hapus_pengguna.php?id=<?= (int) $data['id']; ?>"
                                                class="aksi hapus"
                                                title="Hapus Pengguna"
                                                onclick="return confirm('Yakin ingin menghapus pengguna ini?');"
                                            >
                                                🗑
                                            </a>

                                        <?php } ?>


                                    </div>

                                </td>

                            </tr>

                        <?php

                            }

                        } else {

                        ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="data-kosong"
                                >
                                    Belum ada pengguna.
                                </td>

                            </tr>

                        <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </main>

</div>

</body>
</html>