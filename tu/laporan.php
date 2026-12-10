
<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('tu');

// ==========================================
// FILTER LAPORAN
// ==========================================
$tanggalAwal  = trim($_GET['tanggal_awal'] ?? '');
$tanggalAkhir = trim($_GET['tanggal_akhir'] ?? '');
$status       = trim($_GET['status'] ?? '');
$jenisSurat   = trim($_GET['jenis_surat'] ?? '');

$statusValid = [
    'Menunggu Verifikasi TU',
    'Perlu Perbaikan',
    'Menunggu Persetujuan',
    'Disetujui',
    'Ditolak',
    'Selesai'
];

// Validasi tanggal
if ($tanggalAwal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAwal)) {
    $tanggalAwal = '';
}

if ($tanggalAkhir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir)) {
    $tanggalAkhir = '';
}

if ($tanggalAwal !== '' && $tanggalAkhir !== '' && $tanggalAwal > $tanggalAkhir) {
    [$tanggalAwal, $tanggalAkhir] = [$tanggalAkhir, $tanggalAwal];
}

if (!in_array($status, $statusValid, true)) {
    $status = '';
}

// ==========================================
// AMBIL PILIHAN JENIS SURAT
// ==========================================
$resultJenis = mysqli_query(
    $conn,
    "SELECT DISTINCT jenis_surat
     FROM pengajuan_surat
     WHERE jenis_surat <> ''
     ORDER BY jenis_surat ASC"
);

// ==========================================
// SUSUN FILTER SQL
// ==========================================
$where = [];
$params = [];
$types = '';

if ($tanggalAwal !== '') {
    $where[] = 'DATE(p.tanggal_pengajuan) >= ?';
    $params[] = $tanggalAwal;
    $types .= 's';
}

if ($tanggalAkhir !== '') {
    $where[] = 'DATE(p.tanggal_pengajuan) <= ?';
    $params[] = $tanggalAkhir;
    $types .= 's';
}

if ($status !== '') {
    $where[] = 'p.status = ?';
    $params[] = $status;
    $types .= 's';
}

if ($jenisSurat !== '') {
    $where[] = 'p.jenis_surat = ?';
    $params[] = $jenisSurat;
    $types .= 's';
}

$whereSQL = count($where) > 0
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// ==========================================
// QUERY DATA LAPORAN
// ==========================================
$sql = "SELECT
            p.id,
            p.kode_registrasi,
            p.jenis_surat,
            p.keperluan,
            p.status,
            p.tanggal_pengajuan,
            p.catatan_tu,
            p.catatan_pejabat,
            u.nama AS nama_user,
            s.nis,
            s.kelas,
            s.jurusan,
            s.nama AS nama_siswa
        FROM pengajuan_surat p
        INNER JOIN users u ON p.user_id = u.id
        LEFT JOIN siswa s ON u.siswa_id = s.id
        $whereSQL
        ORDER BY p.tanggal_pengajuan DESC, p.id DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    exit('Gagal menyiapkan laporan: ' . e(mysqli_error($conn)));
}

if (count($params) > 0) {
    $bindParams = [$types];

    foreach ($params as $key => &$value) {
        $bindParams[] = &$value;
    }
    unset($value);

    call_user_func_array(
        'mysqli_stmt_bind_param',
        array_merge([$stmt], $bindParams)
    );
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// ==========================================
// HITUNG STATISTIK DARI HASIL FILTER
// ==========================================
$daftarLaporan = [];

$statistik = [
    'total' => 0,
    'menunggu' => 0,
    'disetujui' => 0,
    'ditolak' => 0,
    'perbaikan' => 0,
    'selesai' => 0
];

while ($row = mysqli_fetch_assoc($result)) {
    $daftarLaporan[] = $row;

    $statistik['total']++;

    switch ($row['status']) {
        case 'Menunggu Verifikasi TU':
        case 'Menunggu Persetujuan':
            $statistik['menunggu']++;
            break;

        case 'Disetujui':
            $statistik['disetujui']++;
            break;

        case 'Ditolak':
            $statistik['ditolak']++;
            break;

        case 'Perlu Perbaikan':
            $statistik['perbaikan']++;
            break;

        case 'Selesai':
            $statistik['selesai']++;
            break;
    }
}

function warnaStatusLaporan($status)
{
    if (str_contains($status, 'Menunggu')) {
        return 'bg-warning-subtle text-warning-emphasis';
    }

    if ($status === 'Disetujui' || $status === 'Selesai') {
        return 'bg-success-subtle text-success';
    }

    if ($status === 'Ditolak') {
        return 'bg-danger-subtle text-danger';
    }

    if ($status === 'Perlu Perbaikan') {
        return 'bg-info-subtle text-info-emphasis';
    }

    return 'bg-secondary-subtle text-secondary';
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .report-stat {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,.05);
        height: 100%;
    }

    .report-stat h3 {
        font-weight: 700;
        margin: 8px 0 0;
    }

    .report-filter {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,.05);
    }

    @media print {
        body {
            background: white !important;
        }

        .sidebar,
        .topbar,
        .page-header,
        .report-filter,
        .no-print,
        .main-footer,
        footer {
            display: none !important;
        }

        .main-wrapper,
        .page-content {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }

        .card {
            box-shadow: none !important;
            border: none !important;
        }

        .table {
            font-size: 10px;
        }

        .table th,
        .table td {
            padding: 6px !important;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }
    }

    .kop-laporan {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    margin-bottom: 15px;
    padding-bottom: 12px;
    border-bottom: 3px solid #000;
    color: #000;
}

.kop-laporan img {
    width: 85px;
    height: 100px;
    object-fit: contain;
}

.kop-laporan-text {
    flex: 1;
    text-align: center;
}

.kop-laporan-text h4 {
    font-size: 22px;
    font-weight: bold;
    margin: 0 0 5px;
}

.kop-laporan-text p {
    font-size: 13px;
    margin: 0;
}
</style>

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 page-header">
    <div>
        <h4 class="fw-bold mb-1">Laporan Pengajuan Surat</h4>
        <p class="text-muted mb-0">
            Rekapitulasi seluruh pengajuan surat siswa.
        </p>
    </div>

    <button onclick="window.print()" class="btn btn-success no-print">
        <i class="bi bi-printer me-1"></i>
        Cetak Laporan
    </button>
</div>

<!-- FILTER -->
<div class="card report-filter mb-4 no-print">
    <div class="card-body p-4">

        <h5 class="fw-bold mb-3">
            <i class="bi bi-funnel me-2"></i>
            Filter Laporan
        </h5>

        <form method="GET">
            <div class="row g-3">

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Awal</label>
                    <input type="date"
                           name="tanggal_awal"
                           class="form-control"
                           value="<?= e($tanggalAwal) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Akhir</label>
                    <input type="date"
                           name="tanggal_akhir"
                           class="form-control"
                           value="<?= e($tanggalAkhir) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>

                        <?php foreach ($statusValid as $item): ?>
                            <option value="<?= e($item) ?>"
                                <?= $status === $item ? 'selected' : '' ?>>
                                <?= e($item) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Jenis Surat</label>
                    <select name="jenis_surat" class="form-select">
                        <option value="">Semua Jenis Surat</option>

                        <?php while ($jenis = mysqli_fetch_assoc($resultJenis)): ?>
                            <option value="<?= e($jenis['jenis_surat']) ?>"
                                <?= $jenisSurat === $jenis['jenis_surat'] ? 'selected' : '' ?>>
                                <?= e($jenis['jenis_surat']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-12 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>
                        Tampilkan Laporan
                    </button>

                    <a href="laporan.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </a>
                </div>

            </div>
        </form>

    </div>
</div>

<!-- KOP LAPORAN -->
<div class="kop-laporan d-none d-print-flex">

    <img src="<?= BASE_URL ?>assets/images/logo-sekolah.jfif"
         alt="Logo SMK PGRI 2 Ponorogo">

    <div class="kop-laporan-text">
        <h4>SMK PGRI 2 PONOROGO</h4>
        <p>
            Jl. Soekarno-Hatta, Kertosari, Babadan, Ponorogo
        </p>
        <p class="fw-bold mt-2">
            LAPORAN REKAPITULASI PENGAJUAN SURAT
        </p>
    </div>

</div>

<!-- KETERANGAN FILTER -->
<div class="mb-3 small text-muted">
    Periode:
    <strong><?= $tanggalAwal ? e($tanggalAwal) : 'Semua tanggal' ?></strong>
    sampai
    <strong><?= $tanggalAkhir ? e($tanggalAkhir) : 'Sekarang' ?></strong>

    <?php if ($status !== ''): ?>
        | Status: <strong><?= e($status) ?></strong>
    <?php endif; ?>

    <?php if ($jenisSurat !== ''): ?>
        | Jenis Surat: <strong><?= e($jenisSurat) ?></strong>
    <?php endif; ?>
</div>

<!-- STATISTIK -->
<div class="row g-3 mb-4">

    <div class="col-md-4 col-6">
        <div class="card report-stat">
            <div class="card-body">
                <div class="text-muted small">Total Pengajuan</div>
                <h3><?= $statistik['total'] ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4 col-6">
        <div class="card report-stat">
            <div class="card-body">
                <div class="text-muted small">Menunggu Proses</div>
                <h3 class="text-warning"><?= $statistik['menunggu'] ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4 col-6">
        <div class="card report-stat">
            <div class="card-body">
                <div class="text-muted small">Disetujui</div>
                <h3 class="text-success"><?= $statistik['disetujui'] ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4 col-6">
        <div class="card report-stat">
            <div class="card-body">
                <div class="text-muted small">Ditolak</div>
                <h3 class="text-danger"><?= $statistik['ditolak'] ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4 col-6">
        <div class="card report-stat">
            <div class="card-body">
                <div class="text-muted small">Perlu Perbaikan</div>
                <h3 class="text-info"><?= $statistik['perbaikan'] ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4 col-6">
        <div class="card report-stat">
            <div class="card-body">
                <div class="text-muted small">Selesai</div>
                <h3 class="text-success"><?= $statistik['selesai'] ?></h3>
            </div>
        </div>
    </div>

</div>

<!-- TABEL LAPORAN -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Data Pengajuan Surat</h5>
            <span class="text-muted small">
                <?= count($daftarLaporan) ?> data ditemukan
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Kode Registrasi</th>
                        <th>Nama Siswa</th>
                        <th>NIS</th>
                        <th>Kelas</th>
                        <th>Jenis Surat</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($daftarLaporan) > 0): ?>

                    <?php foreach ($daftarLaporan as $no => $row): ?>
                        <tr>
                            <td><?= $no + 1 ?></td>

                            <td>
                                <?= e($row['kode_registrasi']) ?>
                            </td>

                            <td>
                                <?= e($row['nama_siswa'] ?: $row['nama_user']) ?>
                            </td>

                            <td>
                                <?= e($row['nis'] ?? '-') ?>
                            </td>

                            <td>
                                <?= e($row['kelas'] ?? '-') ?>
                            </td>

                            <td>
                                <?= e($row['jenis_surat']) ?>
                            </td>

                            <td>
                                <?= e(date(
                                    'd-m-Y H:i',
                                    strtotime($row['tanggal_pengajuan'])
                                )) ?>
                            </td>

                            <td>
                                <span class="badge <?= warnaStatusLaporan($row['status']) ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="bi bi-inbox fs-2 text-muted d-block mb-2"></i>
                            Tidak ada data pengajuan sesuai filter.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div class="mt-4 text-end d-none d-print-block">
            <p>Ponorogo, <?= date('d-m-Y') ?></p>
            <p>Petugas Tata Usaha</p>
            <br><br><br>
            <strong>(........................................)</strong>
        </div>

    </div>
</div>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
