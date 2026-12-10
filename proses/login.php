
<?php
require_once __DIR__ . '/../config/database.php';

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'login.php');
    exit;
}

// Verifikasi CSRF
csrf_verifikasi();

// Ambil data login
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi input
if ($username === '' || $password === '') {
    redirect(BASE_URL . 'login.php?metode=akun&error=kosong');
    exit;
}

// Cari akun berdasarkan username
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, username, password, role, siswa_id
     FROM users
     WHERE username = ?
     LIMIT 1"
);

if (!$stmt) {
    redirect(BASE_URL . 'login.php?metode=akun&error=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Periksa akun dan password
if (!$user || !password_verify($password, $user['password'])) {
    redirect(BASE_URL . 'login.php?metode=akun&error=akun');
    exit;
}

// Validasi role
$roleDiizinkan = ['siswa', 'tu', 'pejabat'];

if (!in_array($user['role'], $roleDiizinkan, true)) {
    redirect(BASE_URL . 'login.php?metode=akun&error=akses');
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
        redirect(BASE_URL . 'login.php?metode=akun&error=akses');
        exit;
}

redirect(BASE_URL . $halaman);
exit;
