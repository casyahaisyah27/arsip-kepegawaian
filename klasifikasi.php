<?php

include 'cek_login.php';
include "koneksi.php";

/* =========================
   AMBIL DATA KLASIFIKASI
========================= */

$query = mysqli_query(
    $koneksi,
    "SELECT * FROM klasifikasi ORDER BY kode ASC"
);

/* =========================
   HITUNG STATISTIK
========================= */

$total_klasifikasi = mysqli_num_rows($query);

$data_statistik = mysqli_query(
    $koneksi,
    "SELECT MIN(kode) AS kode_terendah,
            MAX(kode) AS kode_tertinggi
     FROM klasifikasi"
);

$statistik = mysqli_fetch_assoc($data_statistik);

$kode_terendah = $statistik['kode_terendah'];
$kode_tertinggi = $statistik['kode_tertinggi'];

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Klasifikasi Surat - Arsip Kepegawaian
    </title>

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


    <!-- =========================
         SIDEBAR
    ========================= -->

    <div class="sidebar">


        <!-- LOGO -->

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


        <!-- =========================
             MENU SIDEBAR
        ========================= -->

        <div class="menu">


            <!-- DASHBOARD -->

            <a
                href="index.php"
                class="menu-item"
            >

                <img
                    src="assets/images/dashboard_baru.png"
                    alt=""
                >

                <span>
                    Dashboard
                </span>

            </a>


            <!-- SURAT MASUK -->

            <a
                href="surat_masuk.php"
                class="menu-item"
            >

                <img
                    src="assets/images/surat_masuk_baru.png"
                    alt=""
                >

                <span>
                    Surat Masuk
                </span>

            </a>


            <!-- SURAT KELUAR -->

            <a
                href="surat_keluar.php"
                class="menu-item"
            >

                <img
                    src="assets/images/surat_keluar_baru.png"
                    alt=""
                >

                <span>
                    Surat Keluar
                </span>

            </a>


            <!-- KLASIFIKASI -->

            <a
                href="klasifikasi.php"
                class="menu-item active"
            >

                <img
                    src="assets/images/klasifikasi_baru.png"
                    alt=""
                >

                <span>
                    Klasifikasi
                </span>

            </a>


            <!-- ARSIP -->

            <a
                href="arsip.php"
                class="menu-item"
            >

                <img
                    src="assets/images/arsip_baru.png"
                    alt=""
                >

                <span>
                    Arsip
                </span>

            </a>


            

            <!-- MANAJEMEN PENGGUNA -->

            <a
                href="manajemen_pengguna.php"
                class="menu-item"
            >

                <img
                    src="assets/images/manajemen_pengguna_baru.png"
                    alt=""
                >

                <span>
                    Manajemen Pengguna
                </span>

            </a>


        </div>


        <!-- =========================
             LOGOUT
        ========================= -->

        <div class="logout">

            <a href="#">

                <img
                    src="assets/images/logout_baru.png"
                    alt=""
                >

                <span>
                    Keluar
                </span>

            </a>

        </div>


    </div>


    <!-- =========================
         MAIN CONTENT
    ========================= -->

    <main class="main-content">


        <!-- =========================
             TOPBAR
        ========================= -->

        <div class="topbar">


            <div>

                <h1>
                    Klasifikasi Surat
                </h1>

                <p>
                    Sistem Arsip Surat Kepegawaian
                </p>

            </div>


            <!-- ADMIN -->

            <div class="admin-info">

                <div class="admin-avatar">
                    A
                </div>

                <div>

                    <strong>
                        Administrator
                    </strong>

                    <small>
                        Admin Arsip
                    </small>

                </div>

            </div>


        </div>


        <!-- =========================
             CONTENT
        ========================= -->

        <section class="content">


            <!-- =========================
                 HEADER HALAMAN
            ========================= -->

            <div class="surat-page-header">


                <div>

                    <!-- BREADCRUMB -->

                    <div class="breadcrumb">

                        Dashboard

                        <span>
                            ›
                        </span>

                        Klasifikasi

                    </div>


                    <h2>
                        Klasifikasi Surat
                    </h2>


                    <p>
                        Daftar klasifikasi surat kepegawaian.
                    </p>

                </div>


            </div>


            <!-- =========================
                 STATISTIK KLASIFIKASI
            ========================= -->

            <div class="surat-stat-cards">


                <!-- TOTAL KLASIFIKASI -->

                <div class="surat-stat-card">

                    <div class="surat-stat-icon">
                        📑
                    </div>

                    <div>

                        <span>
                            Total Klasifikasi
                        </span>

                        <strong>
                            <?= $total_klasifikasi; ?>
                        </strong>

                        <small>
                            Klasifikasi
                        </small>

                    </div>

                </div>


                <!-- KODE AWAL -->

                <div class="surat-stat-card">

                    <div class="surat-stat-icon">
                        🔢
                    </div>

                    <div>

                        <span>
                            Kode Terendah
                        </span>

                        <strong>
                            <?= $kode_terendah; ?>
                        </strong>

                        <small>
                            Kode klasifikasi
                        </small>

                    </div>

                </div>


                <!-- KODE AKHIR -->

                <div class="surat-stat-card">

                    <div class="surat-stat-icon">
                        📋
                    </div>

                    <div>

                        <span>
                            Kode Tertinggi
                        </span>

                        <strong>
                            <?= $kode_tertinggi; ?>
                        </strong>

                        <small>
                            Kode klasifikasi
                        </small>

                    </div>

                </div>


            </div>


            <!-- =========================
                 TABEL KLASIFIKASI
            ========================= -->

            <div class="surat-table-card">


                <div class="klasifikasi-table-header">

<div>

        <h3>
            Daftar Klasifikasi
        </h3>

    </div>


                    <!-- TOMBOL TAMBAH -->

                    <a
                        href="tambah_klasifikasi.php"
                        class="btn-tambah-klasifikasi"
                    >
                        + Tambah Klasifikasi
                    </a>

                </div>


                <div class="table-wrapper">


                    <table class="surat-table">


                        <thead>

                            <tr>

                                <th>
                                    No
                                </th>

                                <th>
                                    Kode Klasifikasi
                                </th>

                                <th>
                                    Nama Klasifikasi
                                </th>

                                <th>
                                    Aksi
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php

                        $no = 1;

                        while ($data = mysqli_fetch_assoc($query)) {

                        ?>

                            <tr>

                                <td>
                                    <?= $no++; ?>
                                </td>


                                <td>

                                    <span class="badge-klasifikasi">
                                        <?= htmlspecialchars($data['kode']); ?>
                                    </span>

                                </td>


                                <td class="nomor-surat">

                                    <?= htmlspecialchars(
                                        $data['nama_klasifikasi']
                                    ); ?>

                                </td>


                                <!-- AKSI -->

                                <td>

                                    <div class="aksi-klasifikasi">


                                        <!-- EDIT -->

                                        <a
                                            href="edit_klasifikasi.php?id=<?= $data['id']; ?>"
                                            class="btn-edit-klasifikasi"
                                        >
                                            ✎
                                        </a>


                                        <!-- HAPUS -->

                                        <a
                                            href="hapus_klasifikasi.php?id=<?= $data['id']; ?>"
                                            class="btn-hapus-klasifikasi"
                                            onclick="return confirm('Yakin ingin menghapus klasifikasi ini?');"
                                        >
                                            🗑
                                        </a>


                                    </div>

                                </td>

                            </tr>


                        <?php

                        }

                        ?>


                        <?php if ($total_klasifikasi == 0) { ?>

                            <tr>

                                <td
                                    colspan="4"
                                    style="text-align:center;"
                                >

                                    Belum ada data klasifikasi.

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