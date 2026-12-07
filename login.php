<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard
if (!empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $usernameInput = trim($_POST['username'] ?? '');
    $password      = $_POST['password'] ?? '';

    if ($usernameInput === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id, username, nama_lengkap, password, role, status FROM users WHERE username = ? LIMIT 1");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $usernameInput);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user   = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user) {
                if (isset($user['status']) && strtolower($user['status']) !== 'aktif') {
                    $error = 'Akun Anda tidak aktif. Silakan hubungi Administrator.';
                } elseif (password_verify($password, $user['password'])) {
                    session_regenerate_id(true);

                    $_SESSION['user_id']      = $user['id'];
                    $_SESSION['username']     = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['role']         = $user['role'];

                    header("Location: index.php");
                    exit;
                } else {
                    $error = 'Username atau password salah.';
                }
            } else {
                $error = 'Username atau password salah.';
            }
        } else {
            $error = 'Terjadi kesalahan sistem saat memproses login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Arsip Surat Kepegawaian</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #092a55 0%, #1769a8 100%);
        }

        .login-container {
            width: 100%;
            max-width: 920px;
            min-height: 540px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(9, 42, 85, 0.32);
        }

        .login-left {
            background: linear-gradient(145deg, #092a55 0%, #124e87 60%, #1769a8 100%);
            color: #ffffff;
            padding: 50px 40px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .login-left img {
            width: 105px;
            height: 105px;
            object-fit: contain;
            margin-bottom: 22px;
            filter: drop-shadow(0 6px 12px rgba(0, 0, 0, 0.2));
        }

        .login-left h1 {
            font-size: 22px;
            font-weight: 700;
            margin: 0 0 12px;
            line-height: 1.45;
            letter-spacing: 0.4px;
        }

        .login-left p {
            color: #dcecff;
            font-size: 13px;
            line-height: 1.75;
            margin: 0;
        }

        .login-left small {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.22);
            line-height: 1.7;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.3px;
            color: #e2e8f0;
        }

        .login-right {
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-right h2 {
            margin: 0 0 6px;
            color: #092a55;
            font-size: 26px;
            font-weight: 700;
        }

        .subtitle {
            color: #64748b;
            font-size: 13px;
            margin: 0 0 28px;
        }

        .alert {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            outline: none;
            font-size: 13.5px;
            color: #1e293b;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-group input:focus {
            border-color: #1769a8;
            box-shadow: 0 0 0 3.5px rgba(23, 105, 168, 0.14);
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            padding: 4px 6px;
        }

        .toggle-password:hover {
            color: #092a55;
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            margin-top: 6px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #092a55, #1769a8);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(9, 42, 85, 0.25);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .login-container {
                grid-template-columns: 1fr;
                max-width: 440px;
            }
            .login-left {
                padding: 35px 25px;
            }
            .login-right {
                padding: 35px 25px;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-left">
        <img src="assets/images/logo_sumatera_utara.png" alt="Logo Provinsi Sumatera Utara">
        <h1>SISTEM ARSIP<br>SURAT KEPEGAWAIAN</h1>
        <p>Kelola surat masuk, surat keluar, dan arsip digital secara mudah, cepat, dan terorganisir.</p>
        <small>DINAS BINA MARGA, BINA KONSTRUKSI DAN CIPTA KARYA<br>PROVINSI SUMATERA UTARA</small>
    </div>

    <div class="login-right">
        <h2>Selamat Datang</h2>
        <p class="subtitle">Silakan masuk menggunakan akun Anda untuk melanjutkan.</p>

        <?php if ($error !== ''): ?>
            <div class="alert" role="alert">
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="Masukkan username"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                    <button type="button" class="toggle-password" onclick="togglePass()">Lihat</button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">Masuk ke Sistem</button>
        </form>
    </div>
</div>

<script>
    function togglePass() {
        const input = document.getElementById('password');
        const btn   = document.querySelector('.toggle-password');
        if (input.type === 'password') {
            input.type = 'text';
            btn.textContent = 'Sembunyikan';
        } else {
            input.type = 'password';
            btn.textContent = 'Lihat';
        }
    }
</script>

</body>
</html>