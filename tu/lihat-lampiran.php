
<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('tu');

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    exit('ID pengajuan tidak valid.');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT lampiran
     FROM pengajuan_surat
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data || empty($data['lampiran'])) {
    http_response_code(404);
    exit('Lampiran tidak ditemukan.');
}

$namaFile = basename(str_replace('\\', '/', $data['lampiran']));
$pathFile = __DIR__ . '/../uploads/pengajuan/' . $namaFile;

if (!is_file($pathFile) || !is_readable($pathFile)) {
    http_response_code(404);
    exit('File lampiran tidak tersedia.');
}

$ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));

$mimeMap = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png'
];

if (!isset($mimeMap[$ekstensi])) {
    http_response_code(403);
    exit('Format file tidak diizinkan.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($pathFile);

if ($mime !== $mimeMap[$ekstensi]) {
    http_response_code(403);
    exit('Format file tidak sesuai.');
}

// Bersihkan buffer sebelum mengirim file
while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($pathFile));
header('Content-Disposition: inline; filename="' . $namaFile . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($pathFile);
exit;
