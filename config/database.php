
<?php
// ========================================
// KONFIGURASI DATABASE
// ========================================

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_surat_sekolah';

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

// ========================================
// SESSION
// ========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========================================
// BASE URL
// ========================================

define('BASE_URL', '/sistem-surat/');

// ========================================
// FUNGSI UMUM
// ========================================

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header("Location: " . $url);
    exit;
}

// ========================================
// CEK LOGIN
// ========================================

function sudah_login()
{
    return isset($_SESSION['id_user']);
}

function wajib_login()
{
    if (!sudah_login()) {
        redirect(BASE_URL . 'login.php');
    }
}

// ========================================
// CEK HAK AKSES
// ========================================

function wajib_role($role)
{
    wajib_login();

    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        exit('403 - Anda tidak memiliki hak akses.');
    }
}

// ========================================
// CSRF TOKEN
// ========================================

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' .
        e(csrf_token()) . '">';
}

function csrf_verifikasi()
{
    if (
        empty($_POST['csrf_token']) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Silakan ulangi.');
    }
}
