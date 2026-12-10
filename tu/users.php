
<?php
require_once __DIR__ . '/../config/database.php';
wajib_role('tu');

function kembaliUser($pesan)
{
    redirect(BASE_URL . 'tu/users.php?pesan=' . urlencode($pesan));
}

// ========================================
// PROSES DATA AKUN
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $aksi = $_POST['aksi'] ?? '';

    // ========================================
    // BUAT AKUN SISWA
    // ========================================
    if ($aksi === 'buat_siswa') {
        $nis = trim($_POST['nis'] ?? '');
        $username = trim($_POST['username'] ?? '');

        if (
            $nis === '' ||
            $username === '' ||
            strlen($username) < 4 ||
            strlen($username) > 50 ||
            !preg_match('/^[a-zA-Z0-9._-]+$/', $username)
        ) {
            kembaliUser('format');
        }

        // Periksa username
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE username = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);

        $usernameAda = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if ($usernameAda) {
            kembaliUser('duplikat');
        }

        // Cari siswa berdasarkan NIS
        $stmt = mysqli_prepare(
            $conn,
            "SELECT s.id, s.nama, s.nis
             FROM siswa s
             LEFT JOIN users u ON u.siswa_id = s.id
             WHERE s.nis = ?
             AND s.status = 'aktif'
             AND u.id IS NULL
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, 's', $nis);
        mysqli_stmt_execute($stmt);

        $siswa = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$siswa) {
            kembaliUser('siswa_tidak_ada');
        }

        // Password awal acak
        $passwordAwal = bin2hex(random_bytes(5));
        $passwordHash = password_hash(
            $passwordAwal,
            PASSWORD_DEFAULT
        );

        $nama = $siswa['nama'];
        $role = 'siswa';
        $idSiswa = (int) $siswa['id'];

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users
             (nama, username, password, role, siswa_id)
             VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'ssssi',
            $nama,
            $username,
            $passwordHash,
            $role,
            $idSiswa
        );

        $berhasil = mysqli_stmt_execute($stmt);
        $kodeError = mysqli_stmt_errno($stmt);

        mysqli_stmt_close($stmt);

        if ($berhasil) {
            $_SESSION['akun_baru'] = [
                'nama' => $nama,
                'username' => $username,
                'password' => $passwordAwal
            ];

            kembaliUser('berhasil_buat');
        }

        kembaliUser($kodeError === 1062 ? 'duplikat' : 'gagal');
    }

    // ========================================
    // TAMBAH AKUN TU / PEJABAT
    // ========================================
    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        if (
            $nama === '' ||
            $username === '' ||
            strlen($username) < 4 ||
            strlen($username) > 50 ||
            !preg_match('/^[a-zA-Z0-9._-]+$/', $username) ||
            strlen($password) < 8 ||
            !in_array($role, ['tu', 'pejabat'], true)
        ) {
            kembaliUser('format');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users
             (nama, username, password, role)
             VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'ssss',
            $nama,
            $username,
            $hash,
            $role
        );

        $berhasil = mysqli_stmt_execute($stmt);
        $kodeError = mysqli_stmt_errno($stmt);

        mysqli_stmt_close($stmt);

        if ($berhasil) {
            kembaliUser('tambah');
        }

        kembaliUser($kodeError === 1062 ? 'duplikat' : 'gagal');
    }

    // ========================================
    // RESET PASSWORD
    // ========================================
    if ($aksi === 'password') {
        $id = (int) ($_POST['id'] ?? 0);
        $password = $_POST['password'] ?? '';

        if ($id <= 0 || strlen($password) < 8) {
            kembaliUser('format');
        }

        if ($id === (int) $_SESSION['id_user']) {
            kembaliUser('akun_sendiri');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET password = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'si', $hash, $id);

        $ok = mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        kembaliUser($ok ? 'password' : 'gagal');
    }

    // ========================================
    // HAPUS AKUN
    // ========================================
    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            kembaliUser('gagal');
        }

        if ($id === (int) $_SESSION['id_user']) {
            kembaliUser('akun_sendiri');
        }

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM users WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);

        $ok = mysqli_stmt_execute($stmt);
        $kode = mysqli_stmt_errno($stmt);

        mysqli_stmt_close($stmt);

        kembaliUser(
            $ok ? 'hapus' : ($kode === 1451 ? 'masih_dipakai' : 'gagal')
        );
    }

    // ========================================
    // DAFTARKAN / GANTI KARTU RFID
    // ========================================
    if ($aksi === 'rfid_simpan') {
        $id = (int) ($_POST['id'] ?? 0);
        $rfidUid = trim($_POST['rfid_uid'] ?? '');

        if (
            $id <= 0 ||
            $rfidUid === '' ||
            strlen($rfidUid) > 100
        ) {
            kembaliUser('rfid_format');
        }

        // Pastikan akun tujuan tersedia
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE id = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        $akunAda = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$akunAda) {
            kembaliUser('gagal');
        }

        // Simpan UID kartu
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET rfid_uid = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'si', $rfidUid, $id);

        $berhasil = mysqli_stmt_execute($stmt);
        $kodeError = mysqli_stmt_errno($stmt);

        mysqli_stmt_close($stmt);

        if ($berhasil) {
            kembaliUser('rfid_berhasil');
        }

        kembaliUser(
            $kodeError === 1062 ? 'rfid_duplikat' : 'gagal'
        );
    }

    // ========================================
    // HAPUS KARTU RFID
    // ========================================
    if ($aksi === 'rfid_hapus') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            kembaliUser('gagal');
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET rfid_uid = NULL WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);

        $ok = mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        kembaliUser($ok ? 'rfid_hapus' : 'gagal');
    }
}

// ========================================
// PENCARIAN AKUN
// ========================================
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $keyword = "%$cari%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT u.*, s.nis, s.kelas
         FROM users u
         LEFT JOIN siswa s ON u.siswa_id = s.id
         WHERE u.nama LIKE ?
            OR u.username LIKE ?
            OR u.role LIKE ?
         ORDER BY u.id DESC"
    );

    mysqli_stmt_bind_param(
        $stmt,
        'sss',
        $keyword,
        $keyword,
        $keyword
    );

    mysqli_stmt_execute($stmt);

    $akun = mysqli_stmt_get_result($stmt);

} else {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT u.*, s.nis, s.kelas
         FROM users u
         LEFT JOIN siswa s ON u.siswa_id = s.id
         ORDER BY u.id DESC"
    );

    mysqli_stmt_execute($stmt);

    $akun = mysqli_stmt_get_result($stmt);
}

// Simpan hasil query agar dapat digunakan
// untuk tabel dan modal
$daftarAkun = mysqli_fetch_all($akun, MYSQLI_ASSOC);

// ========================================
// STATISTIK
// ========================================
$stat = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) total,
        SUM(role='siswa') siswa,
        SUM(role='tu') tu,
        SUM(role='pejabat') pejabat
     FROM users"
);

$jumlah = mysqli_fetch_assoc($stat);

$pesan = $_GET['pesan'] ?? '';

$pesanList = [
    'tambah' => 'Akun berhasil dibuat.',
    'hapus' => 'Akun berhasil dihapus.',
    'password' => 'Password berhasil diperbarui.',
    'duplikat' => 'Username sudah digunakan.',
    'siswa_tidak_ada' => 'NIS tidak ditemukan, siswa tidak aktif, atau akun sudah dibuat.',
    'format' => 'Data tidak valid. Periksa kembali username dan password.',
    'gagal' => 'Terjadi kesalahan.',
    'akun_sendiri' => 'Anda tidak dapat menghapus atau mengubah password akun sendiri di halaman ini.',
    'masih_dipakai' => 'Akun masih memiliki riwayat administrasi dan tidak dapat dihapus.',
    'berhasil_buat' => 'Akun siswa berhasil dibuat.',
    'rfid_berhasil' => 'Kartu RFID berhasil didaftarkan atau diperbarui.',
    'rfid_hapus' => 'Kartu RFID berhasil dihapus dari akun.',
    'rfid_duplikat' => 'Kartu RFID sudah terdaftar pada akun lain.',
    'rfid_format' => 'UID kartu RFID tidak valid.'
];

$pageTitle = 'Akun Pengguna';
include __DIR__ . '/../includes/header.php';
?>

<!-- ========================================
     JUDUL HALAMAN
======================================== -->
<div class="page-heading">
    <div>
        <h4>Akun Pengguna</h4>
        <p>Kelola akun siswa, staf TU, dan pejabat sekolah.</p>
    </div>

    <button class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#modalTambah">
        <i class="bi bi-person-plus me-1"></i>
        Tambah Akun
    </button>
</div>

<!-- ========================================
     PESAN
======================================== -->
<?php if (isset($pesanList[$pesan])): ?>
    <div class="alert alert-info alert-dismissible fade show">
        <?= e($pesanList[$pesan]) ?>

        <button class="btn-close"
                data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- ========================================
     INFORMASI AKUN BARU
======================================== -->
<?php if (!empty($_SESSION['akun_baru'])): ?>
    <?php $baru = $_SESSION['akun_baru']; ?>

    <div class="alert alert-success">
        <h6 class="fw-bold">
            <i class="bi bi-check-circle me-2"></i>
            Akun siswa berhasil dibuat
        </h6>

        <p class="mb-1">
            Nama: <?= e($baru['nama']) ?>
        </p>

        <p class="mb-1">
            Username: <?= e($baru['username']) ?>
        </p>

        <p class="mb-2">
            Password awal:
            <strong><?= e($baru['password']) ?></strong>
        </p>

        <button class="btn btn-sm btn-success"
                onclick="navigator.clipboard.writeText(<?= htmlspecialchars(json_encode('Username: ' . $baru['username'] . "\nPassword: " . $baru['password']), ENT_QUOTES, 'UTF-8') ?>)">
            <i class="bi bi-clipboard me-1"></i>
            Salin Informasi Login
        </button>

        <div class="small mt-2">
            Simpan informasi ini dan berikan kepada siswa secara aman.
            Password tidak akan ditampilkan kembali.
        </div>
    </div>

    <?php unset($_SESSION['akun_baru']); ?>
<?php endif; ?>

<!-- ========================================
     STATISTIK
======================================== -->
<div class="row g-3 mb-4">

    <?php
    $cards = [
        ['Total Akun', $jumlah['total'], 'bi-people', 'icon-blue'],
        ['Akun Siswa', $jumlah['siswa'], 'bi-mortarboard', 'icon-green'],
        ['Akun TU', $jumlah['tu'], 'bi-person-workspace', 'icon-orange'],
        ['Akun Pejabat', $jumlah['pejabat'], 'bi-person-badge', 'icon-purple']
    ];
    ?>

    <?php foreach ($cards as $card): ?>
        <div class="col-6 col-xl-3">
            <div class="stat-card">

                <div class="stat-icon <?= e($card[3]) ?>">
                    <i class="bi <?= e($card[2]) ?>"></i>
                </div>

                <div class="stat-value">
                    <?= (int) $card[1] ?>
                </div>

                <div class="stat-label">
                    <?= e($card[0]) ?>
                </div>

            </div>
        </div>
    <?php endforeach; ?>

</div>

<!-- ========================================
     FORM BUAT AKUN DAN INFORMASI
======================================== -->
<div class="row g-3 mb-4">

    <div class="col-lg-6">
        <div class="content-card">

            <h6 class="fw-bold mb-3">Buat Akun Siswa</h6>

            <p class="text-secondary small">
                Masukkan NIS untuk memilih data siswa, kemudian
                tentukan username yang akan digunakan untuk login.
            </p>

            <form method="POST">

                <?= csrf_field() ?>

                <input type="hidden"
                       name="aksi"
                       value="buat_siswa">

                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        NIS Siswa
                    </label>

                    <input type="text"
                           name="nis"
                           class="form-control"
                           placeholder="Masukkan NIS siswa"
                           required>

                    <div class="form-text">
                        NIS hanya digunakan untuk mencari data siswa.
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Username Login
                    </label>

                    <input type="text"
                           name="username"
                           class="form-control"
                           placeholder="Contoh: ahmadfauzi"
                           minlength="4"
                           maxlength="50"
                           pattern="[a-zA-Z0-9._-]+"
                           required>

                    <div class="form-text">
                        Username minimal 4 karakter. Gunakan huruf,
                        angka, titik, garis bawah, atau tanda hubung.
                    </div>
                </div>

                <button type="submit"
                        class="btn btn-primary w-100">
                    <i class="bi bi-person-plus me-1"></i>
                    Buat Akun Siswa
                </button>

            </form>

        </div>
    </div>

    <div class="col-lg-6">
        <div class="content-card">

            <h6 class="fw-bold mb-3">Informasi Akun</h6>

            <div class="d-flex gap-3 mb-3">
                <i class="bi bi-shield-check text-success fs-4"></i>

                <div>
                    <strong>Keamanan password</strong>

                    <div class="text-secondary small">
                        Password disimpan menggunakan password_hash().
                    </div>
                </div>
            </div>

            <div class="d-flex gap-3 mb-3">
                <i class="bi bi-person-check text-primary fs-4"></i>

                <div>
                    <strong>Relasi data siswa</strong>

                    <div class="text-secondary small">
                        Akun siswa terhubung langsung dengan data master siswa.
                    </div>
                </div>
            </div>

            <div class="d-flex gap-3">
                <i class="bi bi-credit-card text-primary fs-4"></i>

                <div>
                    <strong>Login kartu RFID</strong>

                    <div class="text-secondary small">
                        Setiap akun dapat didaftarkan satu kartu RFID
                        untuk login menggunakan reader USB.
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

<!-- ========================================
     DAFTAR AKUN
======================================== -->
<div class="content-card">

    <div class="card-heading">
        <h6>Daftar Akun Pengguna</h6>
    </div>

    <form method="GET" class="row g-2 mb-3">

        <div class="col-md-9">
            <input type="text"
                   name="cari"
                   class="form-control"
                   placeholder="Cari nama, username, atau role..."
                   value="<?= e($cari) ?>">
        </div>

        <div class="col-md-3">
            <button class="btn btn-primary w-100">
                <i class="bi bi-search me-1"></i>
                Cari
            </button>
        </div>

    </form>

    <div class="table-responsive">

        <table class="table align-middle">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>NIS</th>
                    <th>Kelas</th>
                    <th>Kartu RFID</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($daftarAkun) > 0): ?>

                <?php foreach ($daftarAkun as $index => $row): ?>

                    <tr>

                        <td><?= $index + 1 ?></td>

                        <td class="fw-semibold">
                            <?= e($row['nama']) ?>
                        </td>

                        <td>
                            <?= e($row['username']) ?>
                        </td>

                        <td>
                            <span class="status-badge <?= $row['role'] === 'siswa' ? 'status-info' : ($row['role'] === 'tu' ? 'status-success' : 'status-purple') ?>">
                                <?= e(ucfirst($row['role'])) ?>
                            </span>
                        </td>

                        <td>
                            <?= e($row['nis'] ?? '-') ?>
                        </td>

                        <td>
                            <?= e($row['kelas'] ?? '-') ?>
                        </td>

                        <!-- STATUS RFID -->
                        <td>

                            <?php if (!empty($row['rfid_uid'])): ?>

                                <span class="badge bg-success">
                                    <i class="bi bi-credit-card me-1"></i>
                                    Terdaftar
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    Belum Terdaftar
                                </span>

                            <?php endif; ?>

                            <div class="mt-1">

                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalRFID"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-nama="<?= e($row['nama']) ?>"
                                        data-uid="<?= e($row['rfid_uid'] ?? '') ?>">

                                    <i class="bi bi-credit-card-2-front"></i>
                                    Atur

                                </button>

                            </div>

                        </td>

                        <!-- AKSI AKUN -->
                        <td>

                            <?php if ((int) $row['id'] !== (int) $_SESSION['id_user']): ?>

                                <button type="button"
                                        class="btn btn-sm btn-light"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPassword<?= (int) $row['id'] ?>">

                                    <i class="bi bi-key"></i>

                                </button>

                                <form method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus akun ini?')">

                                    <?= csrf_field() ?>

                                    <input type="hidden"
                                           name="aksi"
                                           value="hapus">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int) $row['id'] ?>">

                                    <button type="submit"
                                            class="btn btn-sm btn-light text-danger">

                                        <i class="bi bi-trash"></i>

                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="text-secondary small">
                                    Akun Anda
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8"
                        class="text-center py-5 text-secondary">

                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        Belum ada akun ditemukan.

                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- ========================================
     MODAL RESET PASSWORD
     Diletakkan di luar tabel
======================================== -->
<?php foreach ($daftarAkun as $row): ?>

    <?php if ((int) $row['id'] !== (int) $_SESSION['id_user']): ?>

        <div class="modal fade"
             id="modalPassword<?= (int) $row['id'] ?>"
             tabindex="-1">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content">

                    <form method="POST">

                        <?= csrf_field() ?>

                        <input type="hidden"
                               name="aksi"
                               value="password">

                        <input type="hidden"
                               name="id"
                               value="<?= (int) $row['id'] ?>">

                        <div class="modal-header">

                            <h5 class="modal-title">
                                Reset Password
                            </h5>

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal">
                            </button>

                        </div>

                        <div class="modal-body">

                            <p class="small text-secondary">
                                Akun: <?= e($row['username']) ?>
                            </p>

                            <label class="form-label">
                                Password Baru
                            </label>

                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   minlength="8"
                                   required>

                        </div>

                        <div class="modal-footer">

                            <button type="button"
                                    class="btn btn-light"
                                    data-bs-dismiss="modal">
                                Batal
                            </button>

                            <button type="submit"
                                    class="btn btn-primary">
                                Simpan Password
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    <?php endif; ?>

<?php endforeach; ?>

<!-- ========================================
     MODAL PENGELOLAAN RFID
======================================== -->
<div class="modal fade"
     id="modalRFID"
     tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-4">

            <div class="modal-header">

                <h5 class="modal-title fw-bold">
                    <i class="bi bi-credit-card me-2"></i>
                    Pengaturan Kartu RFID
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                </button>

            </div>

            <div class="modal-body">

                <div class="alert alert-info small">
                    <i class="bi bi-info-circle me-1"></i>

                    Tempelkan kartu RFID ke reader USB.
                    UID kartu akan masuk otomatis ke kolom di bawah.
                </div>

                <!-- FORM SIMPAN RFID -->
                <form method="POST"
                      id="formSimpanRFID">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="aksi"
                           value="rfid_simpan">

                    <input type="hidden"
                           name="id"
                           id="rfidId">

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Nama Pengguna
                        </label>

                        <input type="text"
                               id="rfidNama"
                               class="form-control"
                               readonly>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            UID Kartu RFID
                        </label>

                        <input type="text"
                               name="rfid_uid"
                               id="rfidInput"
                               class="form-control text-center"
                               placeholder="Tempelkan kartu RFID"
                               maxlength="100"
                               autocomplete="off"
                               required>

                        <div class="form-text">
                            Pastikan UID yang terbaca sudah benar.
                        </div>

                    </div>

                    <button type="submit"
                            class="btn btn-primary w-100">

                        <i class="bi bi-save me-1"></i>
                        Simpan Kartu

                    </button>

                </form>

                <hr>

                <!-- FORM HAPUS RFID -->
                <form method="POST"
                      id="formHapusRFID"
                      onsubmit="return confirm('Yakin ingin menghapus kartu RFID dari akun ini?')">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="aksi"
                           value="rfid_hapus">

                    <input type="hidden"
                           name="id"
                           id="rfidIdHapus">

                    <button type="submit"
                            class="btn btn-outline-danger w-100">

                        <i class="bi bi-trash me-1"></i>
                        Hapus Kartu RFID

                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

<!-- ========================================
     MODAL TAMBAH AKUN TU / PEJABAT
======================================== -->
<div class="modal fade"
     id="modalTambah"
     tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-4">

            <form method="POST">

                <?= csrf_field() ?>

                <input type="hidden"
                       name="aksi"
                       value="tambah">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Tambah Akun TU / Pejabat
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <div class="mb-3">

                        <label class="form-label">
                            Nama Lengkap
                        </label>

                        <input type="text"
                               name="nama"
                               class="form-control"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Username
                        </label>

                        <input type="text"
                               name="username"
                               class="form-control"
                               minlength="4"
                               maxlength="50"
                               pattern="[a-zA-Z0-9._-]+"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Password
                        </label>

                        <input type="password"
                               name="password"
                               class="form-control"
                               minlength="8"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Role
                        </label>

                        <select name="role"
                                class="form-select"
                                required>

                            <option value="">
                                Pilih Role
                            </option>

                            <option value="tu">
                                Staf TU
                            </option>

                            <option value="pejabat">
                                Kepala Sekolah / Pejabat
                            </option>

                        </select>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-save me-1"></i>
                        Simpan Akun

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // MODAL RFID
    // ========================================
    const modalRFID = document.getElementById('modalRFID');

    modalRFID.addEventListener('show.bs.modal', function (event) {

        const tombol = event.relatedTarget;

        const id = tombol.getAttribute('data-id');
        const nama = tombol.getAttribute('data-nama');
        const uid = tombol.getAttribute('data-uid');

        document.getElementById('rfidId').value = id;
        document.getElementById('rfidIdHapus').value = id;

        document.getElementById('rfidNama').value = nama;
        document.getElementById('rfidInput').value = uid || '';

    });

    // Fokus ke kolom UID setelah modal terbuka
    modalRFID.addEventListener('shown.bs.modal', function () {
        document.getElementById('rfidInput').focus();
    });

});
</script>

<?php
mysqli_stmt_close($stmt);
include __DIR__ . '/../includes/footer.php';
?>
