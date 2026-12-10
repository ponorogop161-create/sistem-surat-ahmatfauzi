
<?php
require_once __DIR__ . '/../config/database.php';
wajib_role('tu');

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="template-data-siswa.csv"');

$output = fopen('php://output', 'w');

fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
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
], ';');

fputcsv($output, [
    '2026001',
    '0123456789',
    'Contoh Nama Siswa',
    'L',
    'Ponorogo',
    '2009-01-01',
    'XII RPL 2',
    'Rekayasa Perangkat Lunak',
    'Ponorogo',
    '081234567890',
    'aktif'
], ';');

fclose($output);
exit;
