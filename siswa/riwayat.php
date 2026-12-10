
<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('siswa');

$idUser = (int) ($_SESSION['id_user'] ?? 0);
$pesan = '';

if (isset($_SESSION['flash_pengajuan'])) {
    $pesan = $_SESSION['flash_pengajuan'];
    unset($_SESSION['flash_pengajuan']);
}

// ==========================================
// AMBIL RIWAYAT PENGAJUAN SISWA
// ==========================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM pengajuan_surat
     WHERE user_id = ?
     ORDER BY tanggal_pengajuan DESC, id DESC"
);

mysqli_stmt_bind_param($stmt, 'i', $idUser);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// ==========================================
// STATISTIK
// ==========================================
$stmtStat = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Menunggu Verifikasi TU') AS menunggu,
        SUM(status = 'Disetujui') AS disetujui,
        SUM(status = 'Ditolak') AS ditolak
     FROM pengajuan_surat
     WHERE user_id = ?"
);

mysqli_stmt_bind_param($stmtStat, 'i', $idUser);
mysqli_stmt_execute($stmtStat);

$statistik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStat));

mysqli_stmt_close($stmtStat);

// ==========================================
// WARNA STATUS
// ==========================================
function warnaStatusPengajuan($status)
{
    $status = strtolower($status);

    if (str_contains($status, 'menunggu')) {
        return 'bg-warning-subtle text-warning-emphasis';
    }

    if (str_contains($status, 'disetujui') || str_contains($status, 'selesai')) {
        return 'bg-success-subtle text-success';
    }

    if (str_contains($status, 'ditolak')) {
        return 'bg-danger-subtle text-danger';
    }

    if (str_contains($status, 'perbaikan')) {
        return 'bg-info-subtle text-info-emphasis';
    }

    return 'bg-secondary-subtle text-secondary';
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- HEADER HALAMAN -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Riwayat Pengajuan Surat</h4>
        <p class="text-muted mb-0">
            Pantau perkembangan pengajuan surat Anda.
        </p>
    </div>

    <a href="<?= BASE_URL ?>siswa/ajukan.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>
        Ajukan Surat
    </a>
</div>

<!-- PESAN NOTIFIKASI -->
<?php if ($pesan !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-1"></i>
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- STATISTIK -->
<div class="row g-3 mb-4">

    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Pengajuan</div>
                <h3 class="fw-bold mb-0">
                    <?= (int) ($statistik['total'] ?? 0) ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Menunggu Verifikasi TU</div>
                <h3 class="fw-bold text-warning mb-0">
                    <?= (int) ($statistik['menunggu'] ?? 0) ?>
                </h3>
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
            </div>
        </div>
    </div>

</div>

<!-- TABEL RIWAYAT -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <h5 class="fw-bold mb-3">Daftar Pengajuan</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Kode Registrasi</th>
                        <th>Jenis Surat</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Lampiran</th>
                        <th>Catatan</th>
                        <th class="text-center">Tindakan</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <!-- KODE REGISTRASI -->
                            <td>
                                <span class="fw-semibold text-primary">
                                    <?= e($row['kode_registrasi']) ?>
                                </span>
                            </td>

                            <!-- JENIS SURAT -->
                            <td>
                                <?= e($row['jenis_surat']) ?>

                                <div class="small text-muted mt-1">
                                    <?= e($row['keperluan']) ?>
                                </div>
                            </td>

                            <!-- TANGGAL PENGAJUAN -->
                            <td>
                                <?= e(date(
                                    'd-m-Y H:i',
                                    strtotime($row['tanggal_pengajuan'])
                                )) ?>
                            </td>

                            <!-- STATUS -->
                            <td>
                                <span class="badge rounded-pill px-3 py-2 <?= warnaStatusPengajuan($row['status']) ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>

                            <!-- LAMPIRAN -->
                            <td>
                                <?php if (!empty($row['lampiran'])): ?>
                                    <a href="<?= BASE_URL ?>siswa/lihat-lampiran.php?id=<?= (int) $row['id'] ?>"
                                       class="btn btn-sm btn-outline-primary"
                                       target="_blank">
                                        <i class="bi bi-file-earmark-arrow-down"></i>
                                        Lihat
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">
                                        Tidak ada
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- CATATAN -->
                            <td>
                                <?php if (!empty($row['catatan_tu'])): ?>
                                    <div class="small mb-2">
                                        <strong>Catatan TU:</strong><br>
                                        <?= nl2br(e($row['catatan_tu'])) ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($row['catatan_pejabat'])): ?>
                                    <div class="small">
                                        <strong>Catatan Pejabat:</strong><br>
                                        <?= nl2br(e($row['catatan_pejabat'])) ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (empty($row['catatan_tu']) && empty($row['catatan_pejabat'])): ?>
                                    <span class="text-muted small">
                                        Belum ada catatan
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- TINDAKAN -->
                            <td class="text-center">
                                <?php if ($row['status'] === 'Disetujui'): ?>

                                    <a href="<?= BASE_URL ?>siswa/cetak-surat.php?id=<?= (int) $row['id'] ?>"
                                       class="btn btn-success btn-sm"
                                       target="_blank">
                                        <i class="bi bi-printer me-1"></i>
                                        Cetak Surat
                                    </a>

                                <?php else: ?>

                                    <span class="text-muted small">
                                        Belum tersedia
                                    </span>

                                <?php endif; ?>
                            </td>

                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>

                            <div class="fw-semibold">
                                Belum Ada Pengajuan
                            </div>

                            <div class="text-muted small mb-3">
                                Anda belum pernah mengajukan surat.
                            </div>

                            <a href="<?= BASE_URL ?>siswa/ajukan.php"
                               class="btn btn-primary btn-sm">
                                Ajukan Surat Sekarang
                            </a>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>
</div>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
