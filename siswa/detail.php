
<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('siswa');

$idUser = (int) ($_SESSION['id_user'] ?? 0);
$idPengajuan = (int) ($_GET['id'] ?? 0);

if ($idPengajuan <= 0) {
    header('Location: ' . BASE_URL . 'siswa/riwayat.php');
    exit;
}

// ==========================================
// AMBIL DETAIL PENGAJUAN MILIK SISWA
// ==========================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM pengajuan_surat
     WHERE id = ?
     AND user_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, 'ii', $idPengajuan, $idUser);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    http_response_code(404);
    exit('Data pengajuan tidak ditemukan atau bukan milik akun Anda.');
}

// ==========================================
// FORMAT STATUS
// ==========================================
$status = $data['status'];

$warnaStatus = [
    'Menunggu Verifikasi TU' => 'warning',
    'Perlu Perbaikan' => 'danger',
    'Menunggu Persetujuan' => 'info',
    'Disetujui' => 'success',
    'Ditolak' => 'danger',
    'Selesai' => 'success'
];

$badgeStatus = $warnaStatus[$status] ?? 'secondary';

// ==========================================
// FORMAT TANGGAL
// ==========================================
$tanggalPengajuan = !empty($data['tanggal_pengajuan'])
    ? date('d-m-Y H:i', strtotime($data['tanggal_pengajuan']))
    : '-';

$tanggalUpdate = !empty($data['updated_at'])
    ? date('d-m-Y H:i', strtotime($data['updated_at']))
    : '-';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Detail Pengajuan Surat</h4>
        <p class="text-muted mb-0">
            Informasi lengkap pengajuan surat Anda.
        </p>
    </div>

    <a href="<?= BASE_URL ?>siswa/riwayat.php"
       class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i>
        Kembali
    </a>
</div>

<!-- STATUS PENGAJUAN -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <div class="text-muted small mb-1">Kode Registrasi</div>
                <h5 class="fw-bold mb-0">
                    <?= e($data['kode_registrasi']) ?>
                </h5>
            </div>

            <div>
                <span class="badge bg-<?= e($badgeStatus) ?> px-3 py-2">
                    <?= e($status) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- INFORMASI PENGAJUAN -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i>
                    Informasi Pengajuan
                </h5>

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">
                        Jenis Surat
                    </small>
                    <div class="fw-semibold">
                        <?= e($data['jenis_surat']) ?>
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">
                        Tanggal Pengajuan
                    </small>
                    <div class="fw-semibold">
                        <?= e($tanggalPengajuan) ?>
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">
                        Terakhir Diperbarui
                    </small>
                    <div class="fw-semibold">
                        <?= e($tanggalUpdate) ?>
                    </div>
                </div>

                <hr>

                <div>
                    <small class="text-muted d-block mb-2">
                        Keperluan Surat
                    </small>

                    <div class="p-3 bg-light rounded">
                        <?= nl2br(e($data['keperluan'])) ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- INFORMASI PROSES -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-4">
                    <i class="bi bi-clipboard-check text-primary me-2"></i>
                    Informasi Proses
                </h5>

                <div class="mb-3">
                    <div class="fw-semibold mb-2">
                        Catatan Petugas TU
                    </div>

                    <div class="p-3 bg-light rounded">
                        <?php if (!empty($data['catatan_tu'])): ?>
                            <?= nl2br(e($data['catatan_tu'])) ?>
                        <?php else: ?>
                            <span class="text-muted">
                                Belum ada catatan dari petugas TU.
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <div class="fw-semibold mb-2">
                        Catatan Pejabat
                    </div>

                    <div class="p-3 bg-light rounded">
                        <?php if (!empty($data['catatan_pejabat'])): ?>
                            <?= nl2br(e($data['catatan_pejabat'])) ?>
                        <?php else: ?>
                            <span class="text-muted">
                                Belum ada catatan dari pejabat.
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>

        <!-- DOKUMEN LAMPIRAN -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    <i class="bi bi-paperclip text-primary me-2"></i>
                    Dokumen Lampiran
                </h5>

                <?php if (!empty($data['lampiran'])): ?>

                    <div class="alert alert-light border small">
                        <i class="bi bi-file-earmark-check text-success me-2"></i>
                        Dokumen lampiran tersedia.
                    </div>

                    <a href="<?= BASE_URL ?>siswa/lihat-lampiran.php?id=<?= (int) $data['id'] ?>"
                       class="btn btn-outline-primary w-100"
                       target="_blank">
                        <i class="bi bi-eye me-2"></i>
                        Lihat Lampiran
                    </a>

                <?php else: ?>

                    <div class="text-muted small">
                        <i class="bi bi-info-circle me-1"></i>
                        Tidak ada dokumen lampiran pada pengajuan ini.
                    </div>

                <?php endif; ?>

                <?php if ($status === 'Disetujui'): ?>
                    <hr>

                    <a href="<?= BASE_URL ?>siswa/cetak-surat.php?id=<?= (int) $data['id'] ?>"
                       class="btn btn-success w-100"
                       target="_blank">
                        <i class="bi bi-printer me-2"></i>
                        Cetak Surat
                    </a>
                <?php endif; ?>

            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
