
<?php
require_once __DIR__ . '/../config/database.php';
wajib_role('tu');

$error = '';
$success = '';

function kembaliSiswa($pesan = '')
{
    $url = BASE_URL . 'tu/siswa.php';

    if ($pesan !== '') {
        $url .= '?pesan=' . urlencode($pesan);
    }

    redirect($url);
}

// ========================================
// PROSES TAMBAH / EDIT
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $aksi = $_POST['aksi'] ?? '';

    if (in_array($aksi, ['tambah', 'edit'], true)) {
        $id = (int)($_POST['id'] ?? 0);

        $nis = trim($_POST['nis'] ?? '');
        $nisn = trim($_POST['nisn'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $jk = $_POST['jenis_kelamin'] ?? '';
        $tempat = trim($_POST['tempat_lahir'] ?? '');
        $tanggal = $_POST['tanggal_lahir'] ?? '';
        $kelas = trim($_POST['kelas'] ?? '');
        $jurusan = trim($_POST['jurusan'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $hp = trim($_POST['no_hp'] ?? '');
        $status = $_POST['status'] ?? 'aktif';

        if ($nis === '' || $nama === '' || $kelas === '') {
            kembaliSiswa('kosong');
        }

        if (strlen($nis) > 30 || strlen($nama) > 100) {
            kembaliSiswa('format');
        }

        if (!in_array($jk, ['', 'L', 'P'], true)) {
            kembaliSiswa('format');
        }

        if (!in_array($status, ['aktif', 'lulus', 'pindah'], true)) {
            kembaliSiswa('format');
        }

        if ($tanggal !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $tanggal);

            if (!$date || $date->format('Y-m-d') !== $tanggal) {
                kembaliSiswa('format');
            }
        } else {
            $tanggal = null;
        }

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO siswa
                (nis, nisn, nama, jenis_kelamin, tempat_lahir,
                 tanggal_lahir, kelas, jurusan, alamat, no_hp, status)
                VALUES (?, ?, ?, NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sssssssssss',
                $nis, $nisn, $nama, $jk, $tempat,
                $tanggal, $kelas, $jurusan, $alamat, $hp, $status
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                kembaliSiswa('tambah');
            }

            $kode = mysqli_stmt_errno($stmt);
            mysqli_stmt_close($stmt);

            kembaliSiswa($kode === 1062 ? 'duplikat' : 'gagal');

        } else {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE siswa SET
                    nis = ?,
                    nisn = ?,
                    nama = ?,
                    jenis_kelamin = NULLIF(?, ''),
                    tempat_lahir = ?,
                    tanggal_lahir = ?,
                    kelas = ?,
                    jurusan = ?,
                    alamat = ?,
                    no_hp = ?,
                    status = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sssssssssssi',
                $nis, $nisn, $nama, $jk, $tempat,
                $tanggal, $kelas, $jurusan, $alamat, $hp, $status, $id
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                kembaliSiswa('edit');
            }

            $kode = mysqli_stmt_errno($stmt);
            mysqli_stmt_close($stmt);

            kembaliSiswa($kode === 1062 ? 'duplikat' : 'gagal');
        }
    }

    // ========================================
    // HAPUS SISWA
    // ========================================
    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE siswa_id = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $akun = mysqli_stmt_get_result($stmt);
        $punyaAkun = mysqli_num_rows($akun) > 0;
        mysqli_stmt_close($stmt);

        if ($punyaAkun) {
            kembaliSiswa('punya_akun');
        }

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM siswa WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $berhasil = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        kembaliSiswa($berhasil ? 'hapus' : 'gagal');
    }
}

// ========================================
// FILTER DAN PENCARIAN
// ========================================
$cari = trim($_GET['cari'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatus = ['aktif', 'lulus', 'pindah'];

$sql = "SELECT * FROM siswa WHERE 1=1";
$types = '';
$params = [];

if ($cari !== '') {
    $sql .= " AND (
        nis LIKE ? OR nama LIKE ?
        OR kelas LIKE ? OR jurusan LIKE ?
    )";

    $keyword = "%$cari%";

    $types .= 'ssss';
    array_push($params, $keyword, $keyword, $keyword, $keyword);
}

if (in_array($statusFilter, $allowedStatus, true)) {
    $sql .= " AND status = ?";
    $types .= 's';
    $params[] = $statusFilter;
}

$sql .= " ORDER BY nama ASC";

$stmt = mysqli_prepare($conn, $sql);

if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$dataSiswa = mysqli_stmt_get_result($stmt);

// ========================================
// STATISTIK
// ========================================
$statistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'aktif') AS aktif,
        SUM(status = 'lulus') AS lulus,
        SUM(status = 'pindah') AS pindah
     FROM siswa"
);

$stat = mysqli_fetch_assoc($statistik);

$pesan = $_GET['pesan'] ?? '';

$pesanList = [
    'tambah' => 'Data siswa berhasil ditambahkan.',
    'edit' => 'Data siswa berhasil diperbarui.',
    'hapus' => 'Data siswa berhasil dihapus.',
    'duplikat' => 'NIS sudah digunakan oleh siswa lain.',
    'punya_akun' => 'Siswa memiliki akun. Hapus atau putuskan akun melalui pengelolaan pengguna terlebih dahulu.',
    'kosong' => 'NIS, nama, dan kelas wajib diisi.',
    'format' => 'Data yang dimasukkan tidak valid.',
    'gagal' => 'Terjadi kesalahan saat memproses data.'
];

if (isset($_GET['pesan']) &&
    str_starts_with($_GET['pesan'], 'Import selesai:')) {
    $pesanList[$_GET['pesan']] = $_GET['pesan'];
}

$pageTitle = 'Data Siswa';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h4>Data Master Siswa</h4>
        <p>Kelola seluruh identitas siswa sekolah.</p>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-outline-primary"
                data-bs-toggle="modal"
                data-bs-target="#modalImport">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>
            Import CSV
        </button>

        <button class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#modalSiswa"
                onclick="formTambah()">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Siswa
        </button>
    </div>
</div>

<?php if (isset($pesanList[$pesan])): ?>
    <div class="alert <?= in_array($pesan, ['tambah','edit','hapus']) ? 'alert-success' : 'alert-danger' ?> alert-dismissible fade show">
        <?= e($pesanList[$pesan]) ?>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">

    <?php
    $cards = [
        ['Total Siswa', $stat['total'], 'bi-people', 'icon-blue'],
        ['Siswa Aktif', $stat['aktif'] ?? 0, 'bi-person-check', 'icon-green'],
        ['Siswa Lulus', $stat['lulus'] ?? 0, 'bi-mortarboard', 'icon-purple'],
        ['Siswa Pindah', $stat['pindah'] ?? 0, 'bi-person-dash', 'icon-orange']
    ];
    ?>

    <?php foreach ($cards as $card): ?>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon <?= $card[3] ?>">
                    <i class="bi <?= $card[2] ?>"></i>
                </div>
                <div class="stat-value"><?= (int)$card[1] ?></div>
                <div class="stat-label"><?= e($card[0]) ?></div>
            </div>
        </div>
    <?php endforeach; ?>

</div>

<div class="content-card">

    <div class="card-heading">
        <div>
            <h6>Daftar Siswa</h6>
            <small class="text-secondary">
                Data identitas siswa sekolah
            </small>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-4">

        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white">
                    <i class="bi bi-search"></i>
                </span>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari NIS, nama, kelas, jurusan..."
                       value="<?= e($cari) ?>">
            </div>
        </div>

        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="lulus" <?= $statusFilter === 'lulus' ? 'selected' : '' ?>>Lulus</option>
                <option value="pindah" <?= $statusFilter === 'pindah' ? 'selected' : '' ?>>Pindah</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">
                Cari
            </button>

            <a href="<?= BASE_URL ?>tu/siswa.php"
               class="btn btn-light">
                Reset
            </a>
        </div>

    </form>

    <div class="table-responsive">

        <table class="table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>NISN</th>
                    <th>Kelas</th>
                    <th>Jurusan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($dataSiswa) > 0): ?>

                <?php $no = 1; ?>

                <?php while ($row = mysqli_fetch_assoc($dataSiswa)): ?>

                    <tr>
                        <td><?= $no++ ?></td>
                        <td class="fw-semibold"><?= e($row['nis']) ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['nisn'] ?: '-') ?></td>
                        <td><?= e($row['kelas']) ?></td>
                        <td><?= e($row['jurusan'] ?: '-') ?></td>

                        <td>
                            <?php
                            $warna = [
                                'aktif' => 'status-success',
                                'lulus' => 'status-info',
                                'pindah' => 'status-danger'
                            ];
                            ?>
                            <span class="status-badge <?= $warna[$row['status']] ?>">
                                <?= ucfirst(e($row['status'])) ?>
                            </span>
                        </td>

                        <td>
                            <div class="d-flex gap-1">

                                <button type="button"
                                    class="btn btn-sm btn-light"
                                    onclick='formEdit(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>
                                    <i class="bi bi-pencil"></i>
                                </button>

                                <form method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus data siswa ini?')">

                                    <?= csrf_field() ?>

                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

                                    <button class="btn btn-sm btn-light text-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="text-center py-5 text-secondary">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        Data siswa tidak ditemukan.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

<!-- MODAL SISWA -->
<div class="modal fade" id="modalSiswa" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">

            <form method="POST">

                <?= csrf_field() ?>

                <input type="hidden" name="aksi" id="aksi" value="tambah">
                <input type="hidden" name="id" id="id">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold" id="judulModal">
                            Tambah Data Siswa
                        </h5>
                        <small class="text-secondary">
                            Lengkapi identitas siswa berikut.
                        </small>
                    </div>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">NIS *</label>
                            <input type="text" name="nis" id="nis"
                                   class="form-control" maxlength="30" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">NISN</label>
                            <input type="text" name="nisn" id="nisn"
                                   class="form-control" maxlength="20">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Nama Lengkap *</label>
                            <input type="text" name="nama" id="nama"
                                   class="form-control" maxlength="100" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="jenis_kelamin"
                                    class="form-select">
                                <option value="">Pilih</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir"
                                   id="tempat_lahir" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir"
                                   id="tanggal_lahir" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kelas *</label>
                            <input type="text" name="kelas" id="kelas"
                                   class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Jurusan</label>
                            <input type="text" name="jurusan" id="jurusan"
                                   class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Nomor HP</label>
                            <input type="text" name="no_hp" id="no_hp"
                                   class="form-control" maxlength="20">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" id="alamat"
                                      class="form-control" rows="2"></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Status Siswa</label>
                            <select name="status" id="status"
                                    class="form-select">
                                <option value="aktif">Aktif</option>
                                <option value="lulus">Lulus</option>
                                <option value="pindah">Pindah</option>
                            </select>
                        </div>

                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Data
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- MODAL IMPORT -->
<div class="modal fade" id="modalImport" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">

            <form method="POST"
                  action="<?= BASE_URL ?>proses/siswa-import.php"
                  enctype="multipart/form-data">

                <?= csrf_field() ?>

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Import Data Siswa</h5>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <p class="text-secondary small">
                        Upload file CSV hasil ekspor dari Microsoft Excel.
                    </p>

                    <a href="<?= BASE_URL ?>proses/siswa-template.php"
                       class="btn btn-outline-primary btn-sm mb-3">
                        <i class="bi bi-download me-1"></i>
                        Download Template CSV
                    </a>

                    <input type="file"
                           name="file_csv"
                           class="form-control"
                           accept=".csv,text/csv"
                           required>

                    <div class="form-text">
                        Format maksimal 5 MB. Pastikan kolom sesuai template.
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">Batal</button>

                    <button type="submit" class="btn btn-primary">
                        Import Sekarang
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<script>
function formTambah() {
    document.getElementById('judulModal').textContent = 'Tambah Data Siswa';
    document.getElementById('aksi').value = 'tambah';
    document.getElementById('id').value = '';

    document.querySelector('#modalSiswa form').reset();
    document.getElementById('aksi').value = 'tambah';
}

function formEdit(data) {
    document.getElementById('judulModal').textContent = 'Edit Data Siswa';

    document.getElementById('aksi').value = 'edit';
    document.getElementById('id').value = data.id;

    const fields = [
        'nis', 'nisn', 'nama', 'jenis_kelamin',
        'tempat_lahir', 'tanggal_lahir', 'kelas',
        'jurusan', 'alamat', 'no_hp', 'status'
    ];

    fields.forEach(function(field) {
        document.getElementById(field).value = data[field] ?? '';
    });

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('modalSiswa')
    ).show();
}
</script>

<?php
mysqli_stmt_close($stmt);
include __DIR__ . '/../includes/footer.php';
?>
