<?php
date_default_timezone_set('Asia/Jakarta');

$host     = "127.0.0.1";
$user     = "root";
$password = "";
$database = "arsip_kepegawaian_binamarga";
$port     = 3306; // Ubah ke 3307 jika port MySQL di XAMPP kamu 3307

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = @mysqli_connect($host, $user, $password, $database, $port);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");