<?php
/**
 * Halaman Registrasi Akun Baru - Dual Overlapping Card Mockup UI
 * 100% PHP Native, HTML Native, Vanilla CSS (Tanpa Framework)
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/flash.php';

// Jika sudah login, langsung alihkan ke dashboard
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$errors = [];
$username = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $namaLengkap = $username;

    // Validasi Username / User ID
    if (empty($username)) {
        $errors[] = 'User ID / Username wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username hanya boleh huruf, angka, dan underscore (_) 3-30 karakter.';
    } else {
        $stmtCheck = mysqli_prepare($conn, "SELECT id FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
        mysqli_stmt_bind_param($stmtCheck, "s", $username);
        mysqli_stmt_execute($stmtCheck);
        mysqli_stmt_store_result($stmtCheck);
        if (mysqli_stmt_num_rows($stmtCheck) > 0) {
            $errors[] = "Username '$username' sudah digunakan. Silakan pilih username lain.";
        }
        mysqli_stmt_close($stmtCheck);
    }

    // Validasi Password
    if (empty($password)) {
        $errors[] = 'Password wajib diisi.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password minimal harus 6 karakter.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    // Simpan jika lolos
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmtInsert = mysqli_prepare($conn, "INSERT INTO users (username, password, nama_lengkap) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmtInsert, "sss", $username, $passwordHash, $namaLengkap);

        if (mysqli_stmt_execute($stmtInsert)) {
            $newUserId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmtInsert);

            // Auto login
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['username'] = $username;
            $_SESSION['nama_lengkap'] = $namaLengkap;

            set_flash('success', "Akun '$namaLengkap' berhasil dibuat! Selamat datang di GameStock Pro.");
            header("Location: index.php");
            exit;
        } else {
            $errors[] = 'Gagal mendaftarkan akun baru: ' . mysqli_error($conn);
            mysqli_stmt_close($stmtInsert);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - GameStock Pro</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <style>
        /* CSS Reset & Body */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body.auth-screen-body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #eef2f6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 16px;
        }

        /* Dual Card Container */
        .auth-mockup-wrapper {
            position: relative;
            width: 100%;
            max-width: 820px;
            min-height: 480px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        /* 1. RIGHT BLUE CARD (Background Organic Wave Card) */
        .auth-blue-card {
            position: absolute;
            right: 0;
            top: 0;
            width: 58%;
            height: 100%;
            border-radius: 14px;
            overflow: hidden;
            background: linear-gradient(145deg, #004bbd 0%, #0056dc 45%, #003fa0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 15px 35px rgba(0, 75, 189, 0.22);
            z-index: 1;
        }

        .blue-waves-art {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .blue-card-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: #ffffff;
            padding: 30px 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-left: 22%; /* Shift content right, clear from overlapping white card */
        }

        .welcome-title {
            font-size: 1.3rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
            text-transform: uppercase;
            color: #ffffff;
        }

        .welcome-desc {
            font-size: 0.82rem;
            color: rgba(255, 255, 255, 0.88);
            line-height: 1.45;
            margin-bottom: 22px;
            max-width: 190px;
        }

        .btn-signup-pill {
            display: inline-block;
            padding: 8px 30px;
            border: 1.5px solid rgba(255, 255, 255, 0.6);
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            text-decoration: none;
            backdrop-filter: blur(4px);
            transition: all 0.25s ease;
        }

        .btn-signup-pill:hover {
            background: #ffffff;
            color: #0052cc;
            border-color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
        }

        /* 2. LEFT WHITE OVERLAPPING CARD */
        .auth-white-card {
            position: relative;
            z-index: 3;
            width: 52%;
            background: #ffffff;
            border-radius: 12px;
            padding: 38px 34px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12), 0 2px 6px rgba(0, 0, 0, 0.04);
            box-sizing: border-box;
        }

        .login-heading {
            text-align: center;
            font-size: 1.3rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 22px;
            letter-spacing: -0.01em;
        }

        /* Form Input Group (Exact Mockup: Icon | Input) */
        .mockup-input-box {
            position: relative;
            display: flex;
            align-items: center;
            border: 1px solid #dce4ec;
            border-radius: 8px;
            background-color: #ffffff;
            padding: 2px 10px;
            margin-bottom: 14px;
            transition: all 0.2s ease;
            overflow: hidden;
        }

        /* Active blue indicator on the left */
        .mockup-input-box::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3.5px;
            background-color: transparent;
            transition: background-color 0.2s ease;
        }

        .mockup-input-box:focus-within {
            border-color: #0052cc;
            box-shadow: 0 0 0 3px rgba(0, 82, 204, 0.08);
        }

        .mockup-input-box:focus-within::before {
            background-color: #0052cc;
        }

        .mockup-input-box:focus-within .input-icon {
            color: #0052cc;
        }

        .input-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 38px;
            color: #7a8b9e;
            flex-shrink: 0;
            transition: color 0.2s ease;
        }

        .input-pipe-divider {
            width: 1px;
            height: 18px;
            background-color: #e2e8f0;
            margin: 0 10px 0 4px;
            flex-shrink: 0;
        }

        .mockup-text-input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 10px 2px;
            font-size: 0.85rem;
            color: #1e293b;
            outline: none;
            font-family: inherit;
        }

        .mockup-text-input::placeholder {
            color: #94a3b8;
            font-size: 0.82rem;
        }

        .password-eye-btn {
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px 6px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s ease;
            flex-shrink: 0;
        }

        .password-eye-btn:hover {
            color: #0052cc;
        }

        /* Centered Blue Button */
        .btn-submit-container {
            display: flex;
            justify-content: center;
            margin-top: 18px;
        }

        .btn-mockup-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #0052cc;
            color: #ffffff;
            padding: 10px 28px;
            border-radius: 6px;
            border: none;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(0, 82, 204, 0.35);
            transition: all 0.2s ease;
        }

        .btn-mockup-submit:hover {
            background: #0043a8;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(0, 82, 204, 0.45);
        }

        .btn-mockup-submit:active {
            transform: translateY(0);
        }

        .btn-arrow-icon {
            width: 15px;
            height: 15px;
        }

        /* Alerts */
        .auth-alert-box {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.8rem;
            margin-bottom: 16px;
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        /* Responsive Mobile Styles */
        @media (max-width: 768px) {
            body.auth-screen-body {
                padding: 16px 10px;
            }

            .auth-mockup-wrapper {
                flex-direction: column;
                max-width: 420px;
                min-height: auto;
            }

            .auth-blue-card {
                position: static;
                width: 100%;
                min-height: 190px;
                border-radius: 12px 12px 0 0;
                box-shadow: none;
            }

            .blue-card-content {
                margin-left: 0;
                padding: 24px 20px;
            }

            .auth-white-card {
                width: 100%;
                border-radius: 0 0 12px 12px;
                padding: 32px 24px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            }
        }
    </style>
</head>
<body class="auth-screen-body">
    <div class="auth-mockup-wrapper">
        <!-- 1. RIGHT BLUE CARD (Background Organic Wave Card) -->
        <div class="auth-blue-card">
            <!-- Organic wave SVG curves matching the mockup -->
            <svg class="blue-waves-art" viewBox="0 0 450 500" preserveAspectRatio="none">
                <path d="M220,0 C270,90 320,130 450,110 L450,0 Z" fill="#00358a" opacity="0.85"></path>
                <path d="M0,280 C90,200 200,340 450,230 L450,500 L0,500 Z" fill="#003b9b" opacity="0.65"></path>
                <path d="M80,500 C180,410 320,440 450,360 L450,500 Z" fill="#002b70" opacity="0.85"></path>
                <path d="M0,320 C120,260 260,370 450,270 L450,300 C260,400 120,290 0,350 Z" fill="#2979ff" opacity="0.25"></path>
                <path d="M120,0 C220,60 300,160 450,160 L450,0 Z" fill="#0047ba" opacity="0.4"></path>
            </svg>

            <div class="blue-card-content">
                <h3 class="welcome-title">WELCOME BACK!</h3>
                <p class="welcome-desc">To keep connected with us please login with your personal info</p>
                <a href="login.php" class="btn-signup-pill">SIGNIN</a>
            </div>
        </div>

        <!-- 2. LEFT WHITE OVERLAPPING CARD -->
        <div class="auth-white-card">
            <h1 class="login-heading">Sign up please</h1>

            <?php if (!empty($errors)): ?>
                <div class="auth-alert-box">
                    <?php foreach ($errors as $err): ?>
                        <div>&bull; <?= clean($err); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php render_flash(); ?>

            <form action="register.php" method="POST" autocomplete="on">
                <!-- User ID or Username (Single unified field) -->
                <div class="mockup-input-box">
                    <div class="input-icon" title="User ID / Username">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                        </svg>
                    </div>
                    <div class="input-pipe-divider"></div>
                    <input type="text" name="username" id="username" class="mockup-text-input" 
                           placeholder="Input your user ID or username" required autofocus value="<?= clean($username); ?>">
                </div>

                <!-- Password -->
                <div class="mockup-input-box">
                    <div class="input-icon" title="Password">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="7.5" cy="15.5" r="5.5"></circle>
                            <path d="m11.5 11.5 9-9"></path>
                            <path d="m17 4 3 3"></path>
                            <path d="m14 7 3 3"></path>
                        </svg>
                    </div>
                    <div class="input-pipe-divider"></div>
                    <input type="password" name="password" id="regPassword" class="mockup-text-input" 
                           placeholder="Input your password (min 6 chars)" required minlength="6">
                    <button type="button" class="password-eye-btn" onclick="toggleAuthPassword('regPassword', this)" title="Lihat password" tabindex="-1">
                        👁️
                    </button>
                </div>

                <!-- Confirm Password -->
                <div class="mockup-input-box" style="margin-bottom: 22px;">
                    <div class="input-icon" title="Confirm Password">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </div>
                    <div class="input-pipe-divider"></div>
                    <input type="password" name="password_confirm" id="regPasswordConfirm" class="mockup-text-input" 
                           placeholder="Confirm your password" required minlength="6">
                    <button type="button" class="password-eye-btn" onclick="toggleAuthPassword('regPasswordConfirm', this)" title="Lihat password" tabindex="-1">
                        👁️
                    </button>
                </div>

                <!-- Sign Up button -->
                <div class="btn-submit-container">
                    <button type="submit" class="btn-mockup-submit">
                        <svg class="btn-arrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>SIGN UP</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function toggleAuthPassword(fieldId, btn) {
        const field = document.getElementById(fieldId);
        if (field.type === 'password') {
            field.type = 'text';
            btn.textContent = '🙈';
        } else {
            field.type = 'password';
            btn.textContent = '👁️';
        }
    }
    </script>
</body>
</html>
