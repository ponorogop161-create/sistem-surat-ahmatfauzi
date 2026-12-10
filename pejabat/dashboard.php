<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('pejabat');

// ==========================================
// STATISTIK PENGAJUAN
// ==========================================
$resultStatistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Menunggu Persetujuan') AS menunggu,
        SUM(status = 'Disetujui') AS disetujui,
        SUM(status = 'Ditolak') AS ditolak
     FROM pengajuan_surat"
);

$statistik = mysqli_fetch_assoc($resultStatistik);

// ==========================================
// PENGAJUAN TERBARU
// ==========================================
$resultTerbaru = mysqli_query(
    $conn,
    "SELECT
        p.id,
        p.kode_registrasi,
        p.jenis_surat,
        p.status,
        p.tanggal_pengajuan,
        s.nama AS nama_siswa,
        s.nis
     FROM pengajuan_surat p
     INNER JOIN users u ON u.id = p.user_id
     LEFT JOIN siswa s ON s.id = u.siswa_id
     WHERE p.status = 'Menunggu Persetujuan'
     ORDER BY p.tanggal_pengajuan DESC
     LIMIT 5"
);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Dashboard Pejabat</h4>
    <p class="text-muted mb-0">
        Selamat datang. Berikut ringkasan persetujuan surat sekolah.
    </p>
</div>

<!-- STATISTIK -->
<div class="row g-3 mb-4">

    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Pengajuan</div>
                <h3 class="fw-bold mb-0">
                    <?= (int) ($statistik['total'] ?? 0) ?>
                </h3>
                <i class="bi bi-envelope-paper fs-4 text-primary"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Menunggu Persetujuan</div>
                <h3 class="fw-bold text-warning mb-0">
                    <?= (int) ($statistik['menunggu'] ?? 0) ?>
                </h3>
                <i class="bi bi-hourglass-split fs-4 text-warning"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Disetujui</div>
                <h3 class="fw-bold text-success mb-0">
                    <?= (int) ($statistik['disetujui'] ?? 0) ?>
                </h3>
                <i class="bi bi-check-circle fs-4 text-success"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Ditolak</div>
                <h3 class="fw-bold text-danger mb-0">
                    <?= (int) ($statistik['ditolak'] ?? 0) ?>
                </h3>
                <i class="bi bi-x-circle fs-4 text-danger"></i>
            </div>
        </div>
    </div>

</div>

<!-- PENGAJUAN TERBARU -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Pengajuan Menunggu Persetujuan</h5>
                <p class="text-muted small mb-0">
                    Pengajuan yang sudah diverifikasi oleh petugas TU.
                </p>
            </div>

            <a href="<?= BASE_URL ?>pejabat/daftar-pengajuan.php"
               class="btn btn-primary btn-sm">
                Lihat Semua Pengajuan
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Kode Registrasi</th>
                        <th>Nama Siswa</th>
                        <th>Jenis Surat</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($resultTerbaru) > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($resultTerbaru)): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td class="fw-semibold text-primary">
                                <?= e($row['kode_registrasi']) ?>
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    <?= e($row['nama_siswa'] ?? '-') ?>
                                </div>
                                <small class="text-muted">
                                    NIS: <?= e($row['nis'] ?? '-') ?>
                                </small>
                            </td>

                            <td><?= e($row['jenis_surat']) ?></td>

                            <td>
                                <?= e(date(
                                    'd-m-Y',
                                    strtotime($row['tanggal_pengajuan'])
                                )) ?>
                            </td>

                            <td>
                                <a href="<?= BASE_URL ?>pejabat/detail-pengajuan.php?id=<?= (int) $row['id'] ?>"
                                   class="btn btn-sm btn-primary">
                                    <i class="bi bi-eye"></i> Periksa
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                            <div class="fw-semibold">Tidak Ada Pengajuan Menunggu</div>
                            <div class="text-muted small">
                                Belum ada pengajuan yang perlu disetujui.
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>