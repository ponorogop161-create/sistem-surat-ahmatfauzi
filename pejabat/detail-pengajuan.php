<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('pejabat');

$id = (int) ($_GET['id'] ?? 0);
$error = '';

if ($id <= 0) {
    exit('ID pengajuan tidak valid.');
}

// ==========================================
// PROSES PERSETUJUAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan_pejabat'] ?? '');

    if (!in_array($aksi, ['setujui', 'tolak'], true)) {
        $error = 'Tindakan tidak valid.';
    } elseif ($aksi === 'tolak' && $catatan === '') {
        $error = 'Catatan wajib diisi jika pengajuan ditolak.';
    } else {
        $statusBaru = $aksi === 'setujui' ? 'Disetujui' : 'Ditolak';

        $stmtUpdate = mysqli_prepare(
            $conn,
            "UPDATE pengajuan_surat
             SET status = ?, catatan_pejabat = ?
             WHERE id = ?
             AND status = 'Menunggu Persetujuan'"
        );

        mysqli_stmt_bind_param(
            $stmtUpdate,
            'ssi',
            $statusBaru,
            $catatan,
            $id
        );

        mysqli_stmt_execute($stmtUpdate);
        $berhasil = mysqli_stmt_affected_rows($stmtUpdate);

        mysqli_stmt_close($stmtUpdate);

        if ($berhasil > 0) {
            $_SESSION['flash_pejabat'] = [
                'tipe' => 'success',
                'isi' => $aksi === 'setujui'
                    ? 'Pengajuan berhasil disetujui.'
                    : 'Pengajuan berhasil ditolak.'
            ];

            header('Location: ' . BASE_URL . 'pejabat/daftar-pengajuan.php');
            exit;
        }

        $error = 'Pengajuan tidak ditemukan atau sudah diproses sebelumnya.';
    }
}

// ==========================================
// AMBIL DETAIL PENGAJUAN
// ==========================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        p.*,
        u.nama AS nama_akun,
        u.username,
        s.nama AS nama_siswa,
        s.nis,
        s.nisn,
        s.kelas,
        s.jurusan,
        s.tempat_lahir,
        s.tanggal_lahir,
        s.alamat,
        s.no_hp
     FROM pengajuan_surat p
     INNER JOIN users u ON u.id = p.user_id
     LEFT JOIN siswa s ON s.id = u.siswa_id
     WHERE p.id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    http_response_code(404);
    exit('Data pengajuan tidak ditemukan.');
}

$namaSiswa = $data['nama_siswa'] ?? $data['nama_akun'];
$bolehDiproses = $data['status'] === 'Menunggu Persetujuan';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Detail Persetujuan Surat</h4>
        <p class="text-muted mb-0">
            Periksa data siswa dan hasil verifikasi petugas TU.
        </p>
    </div>

    <a href="<?= BASE_URL ?>pejabat/daftar-pengajuan.php"
       class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= e($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">

    <!-- IDENTITAS SISWA -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    <i class="bi bi-person-badge text-primary me-2"></i>
                    Identitas Siswa
                </h5>

                <table class="table table-borderless table-sm">
                    <tr>
                        <td class="text-muted" width="42%">Nama</td>
                        <td class="fw-semibold"><?= e($namaSiswa) ?></td>
                    </tr>

                    <tr>
                        <td class="text-muted">NIS</td>
                        <td><?= e($data['nis'] ?? '-') ?></td>
                    </tr>

                    <tr>
                        <td class="text-muted">NISN</td>
                        <td><?= e($data['nisn'] ?? '-') ?></td>
                    </tr>

                    <tr>
                        <td class="text-muted">Kelas</td>
                        <td><?= e($data['kelas'] ?? '-') ?></td>
                    </tr>

                    <tr>
                        <td class="text-muted">Jurusan</td>
                        <td><?= e($data['jurusan'] ?? '-') ?></td>
                    </tr>

                    <tr>
                        <td class="text-muted">Tempat Lahir</td>
                        <td><?= e($data['tempat_lahir'] ?? '-') ?></td>
                    </tr>

                    <tr>
                        <td class="text-muted">Tanggal Lahir</td>
                        <td>
                            <?= !empty($data['tanggal_lahir'])
                                ? e(date('d-m-Y', strtotime($data['tanggal_lahir'])))
                                : '-' ?>
                        </td>
                    </tr>

                    <tr>
                        <td class="text-muted">No. HP</td>
                        <td><?= e($data['no_hp'] ?? '-') ?></td>
                    </tr>

                    <tr>
                        <td class="text-muted">Alamat</td>
                        <td><?= e($data['alamat'] ?? '-') ?></td>
                    </tr>
                </table>

            </div>
        </div>
    </div>

    <!-- DETAIL SURAT -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i>
                    Informasi Pengajuan
                </h5>

                <div class="mb-3">
                    <small class="text-muted d-block">Kode Registrasi</small>
                    <h5 class="fw-bold text-primary">
                        <?= e($data['kode_registrasi']) ?>
                    </h5>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">Jenis Surat</small>
                    <strong><?= e($data['jenis_surat']) ?></strong>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">Tanggal Pengajuan</small>
                    <?= e(date(
                        'd-m-Y H:i',
                        strtotime($data['tanggal_pengajuan'])
                    )) ?>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">Keperluan</small>
                    <div class="border rounded p-3 bg-light">
                        <?= nl2br(e($data['keperluan'])) ?>
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block mb-2">Lampiran</small>

                    <?php if (!empty($data['lampiran'])): ?>
                        <a href="<?= BASE_URL ?>pejabat/lihat-lampiran.php?id=<?= (int) $data['id'] ?>"
                           target="_blank"
                           class="btn btn-outline-primary">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i>
                            Lihat Lampiran
                        </a>
                    <?php else: ?>
                        <span class="text-muted">Tidak ada lampiran.</span>
                    <?php endif; ?>
                </div>

                <hr>

                <h6 class="fw-bold mb-2">Hasil Verifikasi TU</h6>

                <div class="mb-3">
                    <small class="text-muted d-block">Status</small>
                    <span class="badge bg-info text-dark px-3 py-2">
                        <?= e($data['status']) ?>
                    </span>
                </div>

                <div class="border rounded p-3 bg-light">
                    <?= !empty($data['catatan_tu'])
                        ? nl2br(e($data['catatan_tu']))
                        : '<span class="text-muted">Tidak ada catatan dari TU.</span>' ?>
                </div>

                <?php if (!empty($data['catatan_pejabat'])): ?>
                    <hr>
                    <h6 class="fw-bold">Catatan Pejabat Sebelumnya</h6>
                    <div class="border rounded p-3 bg-light">
                        <?= nl2br(e($data['catatan_pejabat'])) ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

</div>

<!-- FORM KEPUTUSAN -->
<?php if ($bolehDiproses): ?>

<div class="card border-0 shadow-sm mt-4">
    <div class="card-body p-4">

        <h5 class="fw-bold mb-1">Keputusan Pejabat</h5>
        <p class="text-muted small mb-4">
            Tentukan apakah pengajuan surat disetujui atau ditolak.
        </p>

        <form method="POST">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Catatan Pejabat
                </label>

                <textarea name="catatan_pejabat"
                          class="form-control"
                          rows="4"
                          placeholder="Tuliskan catatan atau alasan keputusan..."></textarea>

                <div class="form-text">
                    Catatan wajib diisi apabila pengajuan ditolak.
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">

                <button type="submit"
                        name="aksi"
                        value="setujui"
                        class="btn btn-success"
                        onclick="return confirm('Apakah Anda yakin ingin menyetujui pengajuan surat ini?')">
                    <i class="bi bi-check-circle me-1"></i>
                    Setujui Pengajuan
                </button>

                <button type="submit"
                        name="aksi"
                        value="tolak"
                        class="btn btn-danger"
                        onclick="return confirm('Apakah Anda yakin ingin menolak pengajuan surat ini?')">
                    <i class="bi bi-x-circle me-1"></i>
                    Tolak Pengajuan
                </button>

            </div>
        </form>

    </div>
</div>

<?php else: ?>

<div class="alert alert-secondary mt-4">
    <i class="bi bi-info-circle me-1"></i>
    Pengajuan ini sudah diproses. Keputusan tidak dapat diubah melalui halaman ini.
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>