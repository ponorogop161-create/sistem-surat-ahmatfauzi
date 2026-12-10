<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('pejabat');


$pesan = '';
$tipePesan = 'info';

if (isset($_SESSION['flash_pejabat'])) {
    $pesan = $_SESSION['flash_pejabat']['isi'];
    $tipePesan = $_SESSION['flash_pejabat']['tipe'];
    unset($_SESSION['flash_pejabat']);
}

// ==========================================
// FILTER DAN PENCARIAN
// ==========================================
$cari = trim($_GET['cari'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$statusValid = [
    'Menunggu Persetujuan',
    'Disetujui',
    'Ditolak'
];

$sql = "
    SELECT
        p.id,
        p.kode_registrasi,
        p.jenis_surat,
        p.keperluan,
        p.status,
        p.tanggal_pengajuan,
        u.nama AS nama_akun,
        s.nama AS nama_siswa,
        s.nis,
        s.kelas,
        s.jurusan
    FROM pengajuan_surat p
    INNER JOIN users u ON u.id = p.user_id
    LEFT JOIN siswa s ON s.id = u.siswa_id
    WHERE 1=1
";

$types = '';
$params = [];

if ($cari !== '') {
    $sql .= "
        AND (
            p.kode_registrasi LIKE ?
            OR p.jenis_surat LIKE ?
            OR s.nama LIKE ?
            OR s.nis LIKE ?
        )
    ";

    $keyword = '%' . $cari . '%';

    $types .= 'ssss';
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if (in_array($statusFilter, $statusValid, true)) {
    $sql .= " AND p.status = ? ";
    $types .= 's';
    $params[] = $statusFilter;
}

$sql .= "
    ORDER BY
        CASE WHEN p.status = 'Menunggu Persetujuan' THEN 0 ELSE 1 END,
        p.tanggal_pengajuan DESC,
        p.id DESC
";

$stmt = mysqli_prepare($conn, $sql);

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$resultPengajuan = mysqli_stmt_get_result($stmt);

// ==========================================
// STATISTIK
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

function badgeStatusPejabat($status)
{
    if ($status === 'Menunggu Persetujuan') {
        return 'bg-warning-subtle text-warning-emphasis';
    }

    if ($status === 'Disetujui') {
        return 'bg-success-subtle text-success';
    }

    if ($status === 'Ditolak') {
        return 'bg-danger-subtle text-danger';
    }

    return 'bg-secondary-subtle text-secondary';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Persetujuan Surat</h4>
        <p class="text-muted mb-0">
            Periksa dan berikan keputusan atas pengajuan surat siswa.
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
    <div class="alert alert-<?= e($tipePesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

    <a href="<?= BASE_URL ?>pejabat/dashboard.php"
       class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Dashboard
    </a>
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
                <i class="bi bi-envelope-paper text-primary fs-4"></i>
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
                <i class="bi bi-hourglass-split text-warning fs-4"></i>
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
                <i class="bi bi-check-circle text-success fs-4"></i>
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
                <i class="bi bi-x-circle text-danger fs-4"></i>
            </div>
        </div>
    </div>

</div>

<!-- DAFTAR PENGAJUAN -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <div class="mb-3">
            <h5 class="fw-bold mb-1">Daftar Pengajuan Siswa</h5>
            <p class="text-muted small mb-0">
                Pengajuan yang menunggu persetujuan ditampilkan terlebih dahulu.
            </p>
        </div>

        <form method="GET" class="row g-2 mb-4">

            <div class="col-lg-5">
                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari kode, nama, NIS, atau jenis surat..."
                       value="<?= e($cari) ?>">
            </div>

            <div class="col-lg-4">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>

                    <?php foreach ($statusValid as $status): ?>
                        <option value="<?= e($status) ?>"
                            <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= e($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">
                    <i class="bi bi-search"></i> Cari
                </button>

                <a href="<?= BASE_URL ?>pejabat/daftar-pengajuan.php"
                   class="btn btn-light border">
                    Reset
                </a>
            </div>

        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Kode Registrasi</th>
                        <th>Nama Siswa</th>
                        <th>Jenis Surat</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($resultPengajuan) > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($resultPengajuan)): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <span class="fw-semibold text-primary">
                                    <?= e($row['kode_registrasi']) ?>
                                </span>
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    <?= e($row['nama_siswa'] ?? $row['nama_akun']) ?>
                                </div>
                                <small class="text-muted">
                                    NIS: <?= e($row['nis'] ?? '-') ?>
                                </small>
                            </td>

                            <td><?= e($row['jenis_surat']) ?></td>

                            <td>
                                <?= e(date(
                                    'd-m-Y H:i',
                                    strtotime($row['tanggal_pengajuan'])
                                )) ?>
                            </td>

                            <td>
                                <span class="badge rounded-pill px-3 py-2 <?= badgeStatusPejabat($row['status']) ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>

                            <td>
                                <a href="<?= BASE_URL ?>pejabat/detail-pengajuan.php?id=<?= (int) $row['id'] ?>"
                                   class="btn btn-sm btn-primary">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">Belum Ada Pengajuan</div>
                            <div class="text-muted small">
                                Tidak ada pengajuan yang sesuai dengan pencarian.
                            </div>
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