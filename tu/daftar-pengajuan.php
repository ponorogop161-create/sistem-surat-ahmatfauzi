<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('tu');

$pesan = '';
$error = '';

// ==========================================
// PROSES VERIFIKASI TU
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $id = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan_tu'] ?? '');

    $statusBaru = '';

    if ($aksi === 'setujui') {
        $statusBaru = 'Menunggu Persetujuan';
    } elseif ($aksi === 'perbaikan') {
        $statusBaru = 'Perlu Perbaikan';
    } elseif ($aksi === 'tolak') {
        $statusBaru = 'Ditolak';
    }

    if ($id <= 0 || $statusBaru === '') {
        $_SESSION['flash_tu'] = [
            'tipe' => 'danger',
            'isi' => 'Permintaan tidak valid.'
        ];
    } elseif ($aksi !== 'setujui' && $catatan === '') {
        $_SESSION['flash_tu'] = [
            'tipe' => 'danger',
            'isi' => 'Catatan wajib diisi untuk pengajuan yang diperbaiki atau ditolak.'
        ];
    } else {
        // Hanya pengajuan yang masih menunggu verifikasi TU
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pengajuan_surat
             SET status = ?, catatan_tu = ?
             WHERE id = ?
             AND status = 'Menunggu Verifikasi TU'"
        );

        mysqli_stmt_bind_param(
            $stmt,
            'ssi',
            $statusBaru,
            $catatan,
            $id
        );

        mysqli_stmt_execute($stmt);
        $berhasil = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($berhasil > 0) {
            $isiPesan = 'Pengajuan berhasil diperbarui.';

            if ($aksi === 'setujui') {
                $isiPesan = 'Pengajuan diteruskan ke pejabat untuk persetujuan.';
            } elseif ($aksi === 'perbaikan') {
                $isiPesan = 'Pengajuan dikembalikan kepada siswa untuk diperbaiki.';
            } elseif ($aksi === 'tolak') {
                $isiPesan = 'Pengajuan berhasil ditolak.';
            }

            $_SESSION['flash_tu'] = [
                'tipe' => 'success',
                'isi' => $isiPesan
            ];
        } else {
            $_SESSION['flash_tu'] = [
                'tipe' => 'warning',
                'isi' => 'Pengajuan tidak ditemukan atau sudah diproses sebelumnya.'
            ];
        }
    }

    header('Location: ' . BASE_URL . 'tu/daftar-pengajuan.php');
    exit;
}

// ==========================================
// NOTIFIKASI
// ==========================================
if (isset($_SESSION['flash_tu'])) {
    $pesan = $_SESSION['flash_tu']['isi'];
    $tipePesan = $_SESSION['flash_tu']['tipe'];
    unset($_SESSION['flash_tu']);
} else {
    $tipePesan = 'info';
}

// ==========================================
// FILTER DAN PENCARIAN
// ==========================================
$cari = trim($_GET['cari'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$statusValid = [
    'Menunggu Verifikasi TU',
    'Perlu Perbaikan',
    'Menunggu Persetujuan',
    'Disetujui',
    'Ditolak',
    'Selesai'
];

$sql = "
    SELECT
        p.id,
        p.kode_registrasi,
        p.jenis_surat,
        p.keperluan,
        p.lampiran,
        p.status,
        p.catatan_tu,
        p.catatan_pejabat,
        p.tanggal_pengajuan,
        u.nama AS nama_akun,
        u.username,
        s.nis,
        s.nisn,
        s.nama AS nama_siswa,
        s.kelas,
        s.jurusan,
        s.no_hp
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

$sql .= " ORDER BY p.tanggal_pengajuan DESC, p.id DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$resultPengajuan = mysqli_stmt_get_result($stmt);

// ==========================================
// STATISTIK PENGAJUAN
// ==========================================
$statistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Menunggu Verifikasi TU') AS menunggu,
        SUM(status = 'Perlu Perbaikan') AS perbaikan,
        SUM(status = 'Menunggu Persetujuan') AS diteruskan,
        SUM(status = 'Ditolak') AS ditolak
     FROM pengajuan_surat"
);

$dataStatistik = mysqli_fetch_assoc($statistik);

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.pengajuan-stat {
    border: 1px solid #e8edf4;
    border-radius: 14px;
    background: #fff;
    padding: 20px;
    height: 100%;
}

.pengajuan-stat .angka {
    font-size: 27px;
    font-weight: 750;
    margin-top: 8px;
}

.pengajuan-table th {
    background: #f8fafc;
    color: #64748b;
    font-size: 12px;
    text-transform: uppercase;
    white-space: nowrap;
}

.pengajuan-table td {
    vertical-align: middle;
}

.badge-status {
    display: inline-block;
    padding: 7px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 650;
    white-space: nowrap;
}

.status-menunggu {
    background: #fef3c7;
    color: #92400e;
}

.status-perbaikan {
    background: #dbeafe;
    color: #1d4ed8;
}

.status-diteruskan {
    background: #ede9fe;
    color: #6d28d9;
}

.status-disetujui {
    background: #dcfce7;
    color: #166534;
}

.status-ditolak {
    background: #fee2e2;
    color: #991b1b;
}

.status-selesai {
    background: #ccfbf1;
    color: #115e59;
}
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pengajuan Surat Masuk</h4>
        <p class="text-muted mb-0">
            Periksa dan verifikasi pengajuan surat dari siswa.
        </p>
    </div>

    <a href="<?= BASE_URL ?>tu/dashboard.php" class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if ($pesan !== ''): ?>
    <div class="alert alert-<?= e($tipePesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- STATISTIK -->
<div class="row g-3 mb-4">

    <div class="col-md-3 col-6">
        <div class="pengajuan-stat">
            <div class="text-muted small">Total Pengajuan</div>
            <div class="angka"><?= (int) ($dataStatistik['total'] ?? 0) ?></div>
            <i class="bi bi-envelope-paper text-primary"></i>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="pengajuan-stat">
            <div class="text-muted small">Menunggu Verifikasi</div>
            <div class="angka text-warning">
                <?= (int) ($dataStatistik['menunggu'] ?? 0) ?>
            </div>
            <i class="bi bi-hourglass-split text-warning"></i>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="pengajuan-stat">
            <div class="text-muted small">Perlu Perbaikan</div>
            <div class="angka text-primary">
                <?= (int) ($dataStatistik['perbaikan'] ?? 0) ?>
            </div>
            <i class="bi bi-pencil-square text-primary"></i>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="pengajuan-stat">
            <div class="text-muted small">Menunggu Pejabat</div>
            <div class="angka" style="color:#7c3aed;">
                <?= (int) ($dataStatistik['diteruskan'] ?? 0) ?>
            </div>
            <i class="bi bi-person-check" style="color:#7c3aed;"></i>
        </div>
    </div>

</div>

<!-- DAFTAR PENGAJUAN -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <div class="mb-3">
            <h5 class="fw-bold mb-1">Daftar Pengajuan Siswa</h5>
            <p class="text-muted small mb-0">
                Pilih pengajuan untuk melihat detail dan melakukan verifikasi.
            </p>
        </div>

        <form method="GET" class="row g-2 mb-4">

            <div class="col-lg-5">
                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari kode, nama siswa, NIS, atau jenis surat..."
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

                <a href="<?= BASE_URL ?>tu/daftar-pengajuan.php"
                   class="btn btn-light border">
                    Reset
                </a>
            </div>

        </form>

        <div class="table-responsive">
            <table class="table table-hover pengajuan-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Registrasi</th>
                        <th>Nama Siswa</th>
                        <th>Jenis Surat</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($resultPengajuan) > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($resultPengajuan)): ?>

                        <?php
                        $classStatus = 'status-menunggu';

                        if ($row['status'] === 'Perlu Perbaikan') {
                            $classStatus = 'status-perbaikan';
                        } elseif ($row['status'] === 'Menunggu Persetujuan') {
                            $classStatus = 'status-diteruskan';
                        } elseif ($row['status'] === 'Disetujui') {
                            $classStatus = 'status-disetujui';
                        } elseif ($row['status'] === 'Ditolak') {
                            $classStatus = 'status-ditolak';
                        } elseif ($row['status'] === 'Selesai') {
                            $classStatus = 'status-selesai';
                        }
                        ?>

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
                                <div class="small text-muted">
                                    NIS: <?= e($row['nis'] ?? '-') ?>
                                </div>
                            </td>

                            <td><?= e($row['jenis_surat']) ?></td>

                            <td>
                                <?= e(date(
                                    'd-m-Y H:i',
                                    strtotime($row['tanggal_pengajuan'])
                                )) ?>
                            </td>

                            <td>
                                <span class="badge-status <?= $classStatus ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>

                            <td>
                                <a href="<?= BASE_URL ?>tu/detail-pengajuan.php?id=<?= (int) $row['id'] ?>"
                                   class="btn btn-sm btn-primary">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">Data pengajuan tidak ditemukan</div>
                            <div class="text-muted small">
                                Belum ada pengajuan yang sesuai dengan pencarian.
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