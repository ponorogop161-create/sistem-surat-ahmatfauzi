
<?php
require_once __DIR__ . '/../config/database.php';
wajib_role('tu');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'tu/siswa.php');
}

csrf_verifikasi();

function gagalImport($pesan)
{
    redirect(BASE_URL . 'tu/siswa.php?pesan=' . urlencode($pesan));
}

if (!isset($_FILES['file_csv']) ||
    $_FILES['file_csv']['error'] !== UPLOAD_ERR_OK) {
    gagalImport('gagal');
}

$file = $_FILES['file_csv'];

if ($file['size'] > 5 * 1024 * 1024) {
    gagalImport('format');
}

$handle = fopen($file['tmp_name'], 'r');

if (!$handle) {
    gagalImport('gagal');
}

// Baca header
$header = fgetcsv($handle, 0, ';');

$headerWajib = [
    'nis',
    'nisn',
    'nama',
    'jenis_kelamin',
    'tempat_lahir',
    'tanggal_lahir',
    'kelas',
    'jurusan',
    'alamat',
    'no_hp',
    'status'
];

if ($header !== $headerWajib) {
    fclose($handle);
    gagalImport('format');
}

mysqli_begin_transaction($conn);

$berhasil = 0;
$gagal = 0;

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO siswa
    (nis, nisn, nama, jenis_kelamin, tempat_lahir,
     tanggal_lahir, kelas, jurusan, alamat, no_hp, status)
    VALUES (?, ?, ?, NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?)"
);

try {
    while (($data = fgetcsv($handle, 0, ';')) !== false) {

        if (count($data) !== 11) {
            $gagal++;
            continue;
        }

        $data = array_map('trim', $data);

        [
            $nis,
            $nisn,
            $nama,
            $jk,
            $tempat,
            $tanggal,
            $kelas,
            $jurusan,
            $alamat,
            $hp,
            $status
        ] = $data;

        if ($nis === '' || $nama === '' || $kelas === '') {
            $gagal++;
            continue;
        }

        if (!in_array($jk, ['', 'L', 'P'], true)) {
            $gagal++;
            continue;
        }

        if (!in_array($status, ['aktif', 'lulus', 'pindah'], true)) {
            $gagal++;
            continue;
        }

        if ($tanggal !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $tanggal);

            if (!$date || $date->format('Y-m-d') !== $tanggal) {
                $gagal++;
                continue;
            }
        } else {
            $tanggal = null;
        }

        mysqli_stmt_bind_param(
            $stmt,
            'sssssssssss',
            $nis,
            $nisn,
            $nama,
            $jk,
            $tempat,
            $tanggal,
            $kelas,
            $jurusan,
            $alamat,
            $hp,
            $status
        );

        if (mysqli_stmt_execute($stmt)) {
            $berhasil++;
        } else {
            if (mysqli_stmt_errno($stmt) === 1062) {
                $gagal++;
            } else {
                throw new Exception('Kesalahan database.');
            }
        }
    }

    mysqli_commit($conn);

} catch (Throwable $e) {
    mysqli_rollback($conn);
    mysqli_stmt_close($stmt);
    fclose($handle);
    gagalImport('gagal');
}

mysqli_stmt_close($stmt);
fclose($handle);

redirect(
    BASE_URL . 'tu/siswa.php?pesan=' .
    urlencode("Import selesai: $berhasil berhasil, $gagal dilewati.")
);
