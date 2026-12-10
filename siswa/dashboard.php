
<?php
require_once __DIR__ . '/../config/database.php';
wajib_role('siswa');

$idUser = (int) $_SESSION['id_user'];

function hitungPengajuan($conn, $idUser, $status = null)
{
    if ($status === null) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS total
             FROM pengajuan_surat
             WHERE user_id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $idUser);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS total
             FROM pengajuan_surat
             WHERE user_id = ? AND status = ?"
        );

        mysqli_stmt_bind_param($stmt, 'is', $idUser, $status);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return (int) $data['total'];
}

$total = hitungPengajuan($conn, $idUser);
$menunggu = hitungPengajuan($conn, $idUser, 'Menunggu Verifikasi TU');
$disetujui = hitungPengajuan($conn, $idUser, 'Disetujui')
    + hitungPengajuan($conn, $idUser, 'Selesai');
$ditolak = hitungPengajuan($conn, $idUser, 'Ditolak');

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pengajuan_surat
     WHERE user_id = ?
     ORDER BY tanggal_pengajuan DESC
     LIMIT 5"
);

mysqli_stmt_bind_param($stmt, 'i', $idUser);
mysqli_stmt_execute($stmt);
$riwayat = mysqli_stmt_get_result($stmt);

function badgeStatus($status)
{
    $class = 'status-info';

    if (in_array($status, ['Selesai', 'Disetujui'])) {
        $class = 'status-success';
    } elseif ($status === 'Ditolak') {
        $class = 'status-danger';
    } elseif ($status === 'Perlu Perbaikan') {
        $class = 'status-purple';
    } elseif (str_contains($status, 'Menunggu')) {
        $class = 'status-wait';
    }

    return '<span class="status-badge ' . $class . '">' .
        e($status) . '</span>';
}

$pageTitle = 'Dashboard Siswa';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h4>Selamat Datang, <?= e($_SESSION['nama']) ?>!</h4>
        <p>Berikut ringkasan pengajuan surat Anda.</p>
    </div>

    <a href="<?= BASE_URL ?>siswa/ajukan.php"
       class="btn btn-primary px-3">
        <i class="bi bi-plus-lg me-2"></i>
        Ajukan Surat
    </a>
</div>

<div class="row g-3 mb-4">

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon icon-blue">
                <i class="bi bi-files"></i>
            </div>
            <div class="stat-value"><?= $total ?></div>
            <div class="stat-label">Total Pengajuan</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon icon-orange">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div class="stat-value"><?= $menunggu ?></div>
            <div class="stat-label">Menunggu Verifikasi</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon icon-green">
                <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-value"><?= $disetujui ?></div>
            <div class="stat-label">Disetujui / Selesai</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon icon-red">
                <i class="bi bi-x-circle"></i>
            </div>
            <div class="stat-value"><?= $ditolak ?></div>
            <div class="stat-label">Ditolak</div>
        </div>
    </div>

</div>

<div class="content-card">

    <div class="card-heading">
        <h6>Riwayat Pengajuan Terbaru</h6>

        <a href="<?= BASE_URL ?>siswa/riwayat.php"
           class="small fw-semibold">
            Lihat Semua
        </a>
    </div>

    <div class="table-responsive">

        <table class="table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Registrasi</th>
                    <th>Jenis Surat</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Detail</th>
                </tr>
            </thead>

            <tbody>
            <?php if (mysqli_num_rows($riwayat) > 0): ?>

                <?php $no = 1; ?>
                <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>

                    <tr>
                        <td><?= $no++ ?></td>

                        <td class="fw-semibold">
                            <?= e($row['kode_registrasi']) ?>
                        </td>

                        <td><?= e($row['jenis_surat']) ?></td>

                        <td>
                            <?= date('d/m/Y', strtotime($row['tanggal_pengajuan'])) ?>
                        </td>

                        <td><?= badgeStatus($row['status']) ?></td>

                        <td>
                            <a href="<?= BASE_URL ?>siswa/detail.php?id=<?= (int)$row['id'] ?>"
                               class="btn btn-sm btn-light">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="text-center text-secondary py-5">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        Belum ada pengajuan surat.
                    </td>
                </tr>

            <?php endif; ?>
            </tbody>
        </table>

    </div>

</div>

<?php
mysqli_stmt_close($stmt);
include __DIR__ . '/../includes/footer.php';
?>
