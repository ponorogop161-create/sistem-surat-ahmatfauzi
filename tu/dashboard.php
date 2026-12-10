
<?php
require_once __DIR__ . '/../config/database.php';
wajib_role('tu');

function hitungDataTU($conn, $status = null)
{
    if ($status === null) {
        $sql = "SELECT COUNT(*) AS total FROM pengajuan_surat";
        $result = mysqli_query($conn, $sql);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS total
             FROM pengajuan_surat
             WHERE status = ?"
        );

        mysqli_stmt_bind_param($stmt, 's', $status);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    }

    $data = mysqli_fetch_assoc($result);

    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }

    return (int)$data['total'];
}

$total = hitungDataTU($conn);
$menunggu = hitungDataTU($conn, 'Menunggu Verifikasi TU');
$perbaikan = hitungDataTU($conn, 'Perlu Perbaikan');
$selesai = hitungDataTU($conn, 'Selesai');

$pengajuan = mysqli_query(
    $conn,
    "SELECT
        p.*,
        u.nama AS nama_siswa,
        s.nis,
        s.kelas
     FROM pengajuan_surat p
     JOIN users u ON p.user_id = u.id
     LEFT JOIN siswa s ON u.siswa_id = s.id
     ORDER BY p.tanggal_pengajuan DESC
     LIMIT 7"
);

function statusBadgeTU($status)
{
    $class = 'status-info';

    if ($status === 'Selesai') {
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

$pageTitle = 'Dashboard TU';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h4>Dashboard Tata Usaha</h4>
        <p>Kelola dan pantau seluruh pengajuan surat siswa.</p>
    </div>

    <a href="<?= BASE_URL ?>tu/daftar-pengajuan.php"
       class="btn btn-primary">
        <i class="bi bi-inbox me-2"></i>
        Pengajuan Masuk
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
            <div class="stat-icon icon-purple">
                <i class="bi bi-arrow-repeat"></i>
            </div>
            <div class="stat-value"><?= $perbaikan ?></div>
            <div class="stat-label">Perlu Perbaikan</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon icon-green">
                <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-value"><?= $selesai ?></div>
            <div class="stat-label">Sudah Selesai</div>
        </div>
    </div>

</div>

<div class="row g-3">

    <div class="col-12">
        <div class="content-card">

            <div class="card-heading">
                <div>
                    <h6>Pengajuan Surat Terbaru</h6>
                    <small class="text-secondary">
                        Daftar permohonan dari siswa
                    </small>
                </div>

                <a href="<?= BASE_URL ?>tu/daftar-pengajuan.php"
                   class="btn btn-sm btn-light">
                    Lihat Semua
                    <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">

                <table class="table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Registrasi</th>
                            <th>Nama Siswa</th>
                            <th>NIS</th>
                            <th>Jenis Surat</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($pengajuan) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($pengajuan)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td class="fw-semibold">
                                    <?= e($row['kode_registrasi']) ?>
                                </td>

                                <td><?= e($row['nama_siswa']) ?></td>

                                <td><?= e($row['nis'] ?? '-') ?></td>

                                <td><?= e($row['jenis_surat']) ?></td>

                                <td>
                                    <?= date('d/m/Y', strtotime($row['tanggal_pengajuan'])) ?>
                                </td>

                                <td>
                                    <?= statusBadgeTU($row['status']) ?>
                                </td>

                                <td>
                                    <a href="<?= BASE_URL ?>tu/detail-pengajuan.php?id=<?= (int)$row['id'] ?>"
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-eye me-1"></i>
                                        Periksa
                                    </a>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center py-5 text-secondary">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada pengajuan surat.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>
    </div>

</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>
