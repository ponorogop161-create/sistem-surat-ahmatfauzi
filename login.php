
<?php
require_once __DIR__ . '/config/database.php';

if (sudah_login()) {
    redirect(BASE_URL . 'index.php');
}

$error = $_GET['error'] ?? '';
$metode = $_GET['metode'] ?? 'akun';

if (!in_array($metode, ['akun', 'rfid'], true)) {
    $metode = 'akun';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Pengajuan Surat</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #102a43, #1769aa);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background: white;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 20px 60px rgba(0,0,0,.2);
        }

        .logo {
            width: 65px;
            height: 65px;
            margin: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8f1ff;
            color: #1769aa;
            font-size: 30px;
            border-radius: 18px;
        }

        .form-control {
            padding: 12px;
            border-radius: 10px;
        }

        .btn-login {
            padding: 12px;
            border-radius: 10px;
            background: #1769aa;
            border: none;
            color: white;
            font-weight: 600;
        }

        .btn-login:hover {
            background: #10558e;
            color: white;
        }

        .method-button {
            border: 1px solid #dce3eb;
            background: #f8fafc;
            color: #526477;
            padding: 10px;
            border-radius: 10px;
            font-weight: 600;
        }

        .method-button.active {
            background: #e8f1ff;
            color: #1769aa;
            border-color: #1769aa;
        }

        .rfid-icon {
            font-size: 55px;
            color: #1769aa;
        }

        .rfid-panel {
            text-align: center;
            padding-top: 10px;
        }

        .rfid-input {
            text-align: center;
            letter-spacing: 2px;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="text-center mb-4">
        <div class="logo mb-3">
            <i class="bi bi-envelope-paper"></i>
        </div>

        <h4 class="fw-bold mb-1">Sistem Pengajuan Surat</h4>

        <p class="text-secondary small">
            Silakan masuk menggunakan akun atau kartu RFID
        </p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger small">
            <i class="bi bi-exclamation-circle me-1"></i>

            <?php
if ($error === 'akses') {
    echo 'Anda tidak memiliki hak akses.';
} elseif ($error === 'rfid') {
    echo 'Kartu RFID belum terdaftar atau tidak valid.';
} elseif ($error === 'csrf') {
    echo 'Sesi keamanan tidak valid. Silakan coba kembali.';
} elseif ($error === 'kosong') {
    echo 'Username dan password wajib diisi.';
} elseif ($error === 'akun') {
    echo 'Username atau password salah.';
} else {
    echo 'Terjadi kesalahan. Silakan coba kembali.';
}
?>
        </div>
    <?php endif; ?>

    <div class="row g-2 mb-4">
        <div class="col-6">
            <button type="button"
                    class="method-button <?= $metode === 'akun' ? 'active' : '' ?> w-100"
                    id="btnAkun"
                    onclick="pilihMetode('akun')">
                <i class="bi bi-person me-1"></i>
                Login Akun
            </button>
        </div>

        <div class="col-6">
            <button type="button"
                    class="method-button <?= $metode === 'rfid' ? 'active' : '' ?> w-100"
                    id="btnRfid"
                    onclick="pilihMetode('rfid')">
                <i class="bi bi-credit-card me-1"></i>
                Kartu RFID
            </button>
        </div>
    </div>

    <!-- LOGIN AKUN -->
    <div id="panelAkun"
         style="<?= $metode === 'akun' ? '' : 'display:none;' ?>">

        <form action="<?= BASE_URL ?>proses/login.php" method="POST">

            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Username</label>

                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-person"></i>
                    </span>

                    <input type="text"
                           name="username"
                           class="form-control"
                           placeholder="Masukkan username"
                           maxlength="50"
                           autocomplete="username"
                           required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Password</label>

                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-lock"></i>
                    </span>

                    <input type="password"
                           name="password"
                           id="password"
                           class="form-control"
                           placeholder="Masukkan password"
                           autocomplete="current-password"
                           required>

                    <button type="button"
                            class="btn btn-outline-secondary"
                            onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100">
                <i class="bi bi-box-arrow-in-right me-2"></i>
                Masuk ke Aplikasi
            </button>

        </form>
    </div>

    <!-- LOGIN RFID -->
    <div id="panelRfid"
         style="<?= $metode === 'rfid' ? '' : 'display:none;' ?>">

        <form action="<?= BASE_URL ?>proses/login-rfid.php"
              method="POST"
              id="formRfid">

            <?= csrf_field() ?>

            <div class="rfid-panel">

                <i class="bi bi-credit-card-2-front rfid-icon"></i>

                <h5 class="fw-bold mt-3">Login dengan Kartu RFID</h5>

                <p class="text-secondary small">
                    Tempelkan kartu RFID pada reader USB.
                    UID kartu akan terbaca otomatis.
                </p>

                <div class="mb-3 text-start">
                    <label class="form-label fw-semibold">
                        UID Kartu RFID
                    </label>

                    <input type="text"
                           name="rfid_uid"
                           id="rfid_uid"
                           class="form-control rfid-input"
                           placeholder="Menunggu kartu..."
                           maxlength="100"
                           autocomplete="off"
                           required>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>
                    Login dengan Kartu
                </button>

                <p class="text-secondary small mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Pastikan kartu sudah terdaftar oleh petugas TU.
                </p>

            </div>

        </form>
    </div>

    <hr class="my-4">

    <div class="text-center">
        <small class="text-secondary">
            Sistem Administrasi Persuratan Sekolah
            <br>
            &copy; <?= date('Y') ?>
        </small>
    </div>

</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');

    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

function pilihMetode(metode) {
    const panelAkun = document.getElementById('panelAkun');
    const panelRfid = document.getElementById('panelRfid');

    const btnAkun = document.getElementById('btnAkun');
    const btnRfid = document.getElementById('btnRfid');

    const url = new URL(window.location.href);
    url.searchParams.set('metode', metode);
    url.searchParams.delete('error');
    window.history.replaceState({}, '', url);

    if (metode === 'rfid') {
        panelAkun.style.display = 'none';
        panelRfid.style.display = 'block';

        btnAkun.classList.remove('active');
        btnRfid.classList.add('active');

        document.getElementById('rfid_uid').focus();
    } else {
        panelAkun.style.display = 'block';
        panelRfid.style.display = 'none';

        btnRfid.classList.remove('active');
        btnAkun.classList.add('active');
    }

    const alert = document.querySelector('.alert-danger');
    if (alert) alert.remove();
}

document.getElementById('rfid_uid').addEventListener('keydown', function(event) {
    if (event.key === 'Enter') {
        event.preventDefault();

        if (this.value.trim() !== '') {
            document.getElementById('formRfid').requestSubmit();
        }
    }
});
</script>

</body>
</html>
