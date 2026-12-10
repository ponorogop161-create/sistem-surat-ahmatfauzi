
<?php
require_once __DIR__ . '/../config/database.php';

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'login.php?metode=rfid');
    exit;
}

// Verifikasi CSRF
csrf_verifikasi();

// Ambil UID kartu
$rfidUid = trim($_POST['rfid_uid'] ?? '');

if ($rfidUid === '' || strlen($rfidUid) > 100) {
    redirect(BASE_URL . 'login.php?metode=rfid&error=rfid');
    exit;
}

// Cari akun berdasarkan UID RFID
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, username, role, siswa_id
     FROM users
     WHERE rfid_uid = ?
     LIMIT 1"
);

if (!$stmt) {
    redirect(BASE_URL . 'login.php?metode=rfid&error=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $rfidUid);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Periksa kartu
if (!$user) {
    redirect(BASE_URL . 'login.php?metode=rfid&error=rfid');
    exit;
}

// Validasi role
$roleDiizinkan = ['siswa', 'tu', 'pejabat'];

if (!in_array($user['role'], $roleDiizinkan, true)) {
    redirect(BASE_URL . 'login.php?metode=rfid&error=akses');
    exit;
}

// Regenerasi session
session_regenerate_id(true);

// Simpan session
$_SESSION['id_user'] = (int) $user['id'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];
$_SESSION['siswa_id'] = $user['siswa_id'];

// Arahkan sesuai role
switch ($user['role']) {
    case 'siswa':
        $halaman = 'siswa/dashboard.php';
        break;

    case 'tu':
        $halaman = 'tu/dashboard.php';
        break;

    case 'pejabat':
        $halaman = 'pejabat/dashboard.php';
        break;

    default:
        redirect(BASE_URL . 'login.php?metode=rfid&error=akses');
        exit;
}

redirect(BASE_URL . $halaman);
exit;
