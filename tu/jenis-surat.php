<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('tu');

$pesan = '';
$jenisEdit = null;

// ==========================================
// PROSES FORM
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $aksi = $_POST['aksi'] ?? '';

    // TAMBAH JENIS SURAT
    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama_surat'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $persyaratan = trim($_POST['persyaratan'] ?? '');

        if ($nama === '') {
            $_SESSION['flash'] = 'Nama jenis surat wajib diisi.';
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO jenis_surat (nama_surat, deskripsi, persyaratan)
                 VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sss',
                $nama,
                $deskripsi,
                $persyaratan
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = 'Jenis surat berhasil ditambahkan.';
            } else {
                $_SESSION['flash'] = 'Gagal menambahkan jenis surat.';
            }

            mysqli_stmt_close($stmt);
        }
    }

    // EDIT JENIS SURAT
    elseif ($aksi === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_surat'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $persyaratan = trim($_POST['persyaratan'] ?? '');

        if ($id <= 0 || $nama === '') {
            $_SESSION['flash'] = 'Data jenis surat tidak valid.';
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE jenis_surat
                 SET nama_surat = ?, deskripsi = ?, persyaratan = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sssi',
                $nama,
                $deskripsi,
                $persyaratan,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = 'Jenis surat berhasil diperbarui.';
            } else {
                $_SESSION['flash'] = 'Gagal memperbarui jenis surat.';
            }

            mysqli_stmt_close($stmt);
        }
    }

    // UBAH STATUS
    elseif ($aksi === 'status') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';

        if ($id > 0 && in_array($status, ['aktif', 'nonaktif'], true)) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE jenis_surat SET status = ? WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, 'si', $status, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash'] = 'Status jenis surat berhasil diperbarui.';
        }
    }

    // HAPUS JENIS SURAT
    elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM jenis_surat WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, 'i', $id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = mysqli_stmt_affected_rows($stmt) > 0
                    ? 'Jenis surat berhasil dihapus.'
                    : 'Jenis surat tidak ditemukan.';
            } else {
                $_SESSION['flash'] = 'Jenis surat gagal dihapus. Periksa apakah jenis surat sudah digunakan dalam pengajuan.';
            }

            mysqli_stmt_close($stmt);
        }
    }

    header('Location: ' . BASE_URL . 'tu/jenis-surat.php');
    exit;
}

// ==========================================
// PESAN NOTIFIKASI
// ==========================================
if (isset($_SESSION['flash'])) {
    $pesan = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// ==========================================
// DATA UNTUK EDIT
// ==========================================
if (isset($_GET['edit'])) {
    $idEdit = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM jenis_surat WHERE id = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, 'i', $idEdit);
    mysqli_stmt_execute($stmt);

    $resultEdit = mysqli_stmt_get_result($stmt);
    $jenisEdit = mysqli_fetch_assoc($resultEdit);

    mysqli_stmt_close($stmt);
}

// ==========================================
// PENCARIAN
// ==========================================
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $keyword = '%' . $cari . '%';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM jenis_surat
         WHERE nama_surat LIKE ?
         OR deskripsi LIKE ?
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param($stmt, 'ss', $keyword, $keyword);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query(
        $conn,
        "SELECT * FROM jenis_surat ORDER BY id DESC"
    );
}

// ==========================================
// STATISTIK
// ==========================================
$total = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM jenis_surat")
)['jumlah'] ?? 0;

$aktif = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM jenis_surat WHERE status = 'aktif'")
)['jumlah'] ?? 0;

$nonaktif = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM jenis_surat WHERE status = 'nonaktif'")
)['jumlah'] ?? 0;

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.jenis-card {
    border: 1px solid #e8edf4;
    border-radius: 14px;
    background: #fff;
    padding: 22px;
    height: 100%;
}

.jenis-icon {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #edf4ff;
    color: #2563eb;
    font-size: 21px;
}

.jenis-table th {
    background: #f8fafc;
    color: #64748b;
    font-size: 12px;
    text-transform: uppercase;
    white-space: nowrap;
}

.jenis-table td {
    vertical-align: middle;
}

.jenis-description {
    max-width: 250px;
    white-space: normal;
    color: #64748b;
    font-size: 13px;
}

.status-aktif {
    background: #dcfce7;
    color: #15803d;
}

.status-nonaktif {
    background: #fee2e2;
    color: #b91c1c;
}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Jenis Surat</h4>
        <p class="text-muted mb-0">
            Kelola jenis surat yang dapat diajukan oleh siswa.
        </p>
    </div>

    <a href="<?= BASE_URL ?>tu/dashboard.php" class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if ($pesan !== ''): ?>
    <div class="alert alert-info alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- STATISTIK -->
<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="jenis-card">
            <div class="d-flex align-items-center gap-3">
                <div class="jenis-icon">
                    <i class="bi bi-envelope-paper"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Jenis Surat</div>
                    <h4 class="fw-bold mb-0"><?= (int) $total ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="jenis-card">
            <div class="d-flex align-items-center gap-3">
                <div class="jenis-icon text-success" style="background:#dcfce7;">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <div class="text-muted small">Jenis Surat Aktif</div>
                    <h4 class="fw-bold mb-0"><?= (int) $aktif ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="jenis-card">
            <div class="d-flex align-items-center gap-3">
                <div class="jenis-icon text-danger" style="background:#fee2e2;">
                    <i class="bi bi-x-circle"></i>
                </div>
                <div>
                    <div class="text-muted small">Jenis Surat Nonaktif</div>
                    <h4 class="fw-bold mb-0"><?= (int) $nonaktif ?></h4>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="row g-4">

    <!-- FORM TAMBAH / EDIT -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-1">
                    <?= $jenisEdit ? 'Edit Jenis Surat' : 'Tambah Jenis Surat' ?>
                </h5>

                <p class="text-muted small mb-4">
                    Isi informasi jenis surat di bawah ini.
                </p>

                <form method="POST">
                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="aksi"
                           value="<?= $jenisEdit ? 'edit' : 'tambah' ?>">

                    <?php if ($jenisEdit): ?>
                        <input type="hidden"
                               name="id"
                               value="<?= (int) $jenisEdit['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Nama Jenis Surat
                        </label>

                        <input type="text"
                               name="nama_surat"
                               class="form-control"
                               placeholder="Contoh: Surat Keterangan Aktif"
                               value="<?= e($jenisEdit['nama_surat'] ?? '') ?>"
                               maxlength="150"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Deskripsi
                        </label>

                        <textarea name="deskripsi"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Keterangan mengenai jenis surat"><?= e($jenisEdit['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            Persyaratan
                        </label>

                        <textarea name="persyaratan"
                                  class="form-control"
                                  rows="4"
                                  placeholder="Contoh: Fotokopi kartu pelajar, KK, dan dokumen pendukung"><?= e($jenisEdit['persyaratan'] ?? '') ?></textarea>

                        <div class="form-text">
                            Tuliskan persyaratan yang harus disiapkan siswa.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>
                        <?= $jenisEdit ? 'Simpan Perubahan' : 'Tambah Jenis Surat' ?>
                    </button>

                    <?php if ($jenisEdit): ?>
                        <a href="<?= BASE_URL ?>tu/jenis-surat.php"
                           class="btn btn-light border w-100 mt-2">
                            Batal Edit
                        </a>
                    <?php endif; ?>

                </form>

            </div>
        </div>
    </div>

    <!-- DAFTAR JENIS SURAT -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">

            <div class="card-body p-4">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">Daftar Jenis Surat</h5>
                        <p class="text-muted small mb-0">
                            Data jenis surat yang tersedia dalam sistem.
                        </p>
                    </div>
                </div>

                <form method="GET" class="mb-3">
                    <div class="input-group">
                        <input type="text"
                               name="cari"
                               class="form-control"
                               placeholder="Cari nama jenis surat..."
                               value="<?= e($cari) ?>">

                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search"></i> Cari
                        </button>

                        <?php if ($cari !== ''): ?>
                            <a href="<?= BASE_URL ?>tu/jenis-surat.php"
                               class="btn btn-light border">
                                Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table jenis-table table-hover align-middle">
                        <thead>
                            <tr>
                                <th width="45">No.</th>
                                <th>Jenis Surat</th>
                                <th>Status</th>
                                <th width="180">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php
                        $no = 1;
                        if ($result && mysqli_num_rows($result) > 0):
                            while ($row = mysqli_fetch_assoc($result)):
                        ?>
                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <div class="fw-semibold">
                                        <?= e($row['nama_surat']) ?>
                                    </div>

                                    <div class="jenis-description">
                                        <?= e($row['deskripsi'] ?: 'Tidak ada deskripsi') ?>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($row['status'] === 'aktif'): ?>
                                        <span class="badge status-aktif rounded-pill px-3 py-2">
                                            Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge status-nonaktif rounded-pill px-3 py-2">
                                            Nonaktif
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="d-flex gap-1 flex-wrap">

                                        <a href="?edit=<?= (int) $row['id'] ?>"
                                           class="btn btn-sm btn-warning"
                                           title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin mengubah status jenis surat ini?')">
                                            <?= csrf_field() ?>

                                            <input type="hidden" name="aksi" value="status">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">

                                            <input type="hidden"
                                                   name="status"
                                                   value="<?= $row['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-info text-white"
                                                    title="Ubah status">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                        </form>

                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus jenis surat ini?')">
                                            <?= csrf_field() ?>

                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-danger"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    Belum ada data jenis surat.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>