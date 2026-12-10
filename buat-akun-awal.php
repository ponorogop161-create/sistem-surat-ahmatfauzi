
<?php
require_once __DIR__ . '/config/database.php';

// Hanya dapat digunakan jika belum ada akun
$cek = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$data = mysqli_fetch_assoc($cek);

if ((int)$data['total'] > 0) {
    exit('Akun sudah tersedia. File setup tidak dapat digunakan lagi.');
}

$akun = [
    [
        'Administrator TU',
        'admin',
        'admin123',
        'tu'
    ],
    [
        'Kepala Sekolah',
        'kepala',
        'kepala123',
        'pejabat'
    ]
];

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users (nama, username, password, role)
     VALUES (?, ?, ?, ?)"
);

foreach ($akun as $item) {
    $nama = $item[0];
    $username = $item[1];
    $password = password_hash($item[2], PASSWORD_DEFAULT);
    $role = $item[3];

    mysqli_stmt_bind_param(
        $stmt,
        'ssss',
        $nama,
        $username,
        $password,
        $role
    );

    mysqli_stmt_execute($stmt);
}

mysqli_stmt_close($stmt);

echo "Akun awal berhasil dibuat. Segera hapus file buat-akun-awal.php!";
