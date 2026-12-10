
<?php
require_once __DIR__ . '/config/database.php';

if (!sudah_login()) {
    redirect(BASE_URL . 'login.php');
}

switch ($_SESSION['role']) {

    case 'siswa':
        redirect(BASE_URL . 'siswa/dashboard.php');
        break;

    case 'tu':
        redirect(BASE_URL . 'tu/dashboard.php');
        break;

    case 'pejabat':
        redirect(BASE_URL . 'pejabat/dashboard.php');
        break;

    default:
        session_destroy();
        redirect(BASE_URL . 'login.php');
}
