<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('tu');

$id = (int) ($_GET['id'] ?? 0);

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

$menungguVerifikasi = $data['status'] === 'Menunggu Verifikasi TU';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Detail Pengajuan Surat</h4>
        <p class="text-muted mb-0">
            Periksa informasi dan lakukan verifikasi pengajuan.
        </p>
    </div>

    <a href="<?= BASE_URL ?>tu/daftar-pengajuan.php"
       class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="row g-4">

    <!-- IDENTITAS SISWA -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    <i class="bi bi-person-badge text-primary me-2"></i>
                    Identitas Siswa
                </h5>

                <table class="table table-borderless table-sm">
                    <tr>
                        <td class="text-muted" width="40%">Nama</td>
                        <td class="fw-semibold">
                            <?= e($data['nama_siswa'] ?? $data['nama_akun']) ?>
                        </td>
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
                        <td class="text-muted">Tempat, Tanggal Lahir</td>
                        <td>
                            <?= e($data['tempat_lahir'] ?? '-') ?>,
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

    <!-- INFORMASI PENGAJUAN -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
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
                    <div class="fw-semibold">
                        <?= e($data['jenis_surat']) ?>
                    </div>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">Tanggal Pengajuan</small>
                    <div>
                        <?= e(date(
                            'd-m-Y H:i',
                            strtotime($data['tanggal_pengajuan'])
                        )) ?>
                    </div>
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
                        <a href="<?= BASE_URL ?>tu/lihat-lampiran.php?id=<?= (int) $data['id'] ?>"
                           target="_blank"
                           class="btn btn-outline-primary">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i>
                            Lihat Dokumen Lampiran
                        </a>
                    <?php else: ?>
                        <span class="text-muted">Tidak ada lampiran.</span>
                    <?php endif; ?>
                </div>

                <hr>

                <div>
                    <small class="text-muted d-block">Status Saat Ini</small>
                    <span class="badge bg-primary px-3 py-2">
                        <?= e($data['status']) ?>
                    </span>
                </div>

                <?php if (!empty($data['catatan_tu'])): ?>
                    <div class="alert alert-info mt-3 mb-0">
                        <strong>Catatan TU sebelumnya:</strong><br>
                        <?= nl2br(e($data['catatan_tu'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($data['catatan_pejabat'])): ?>
                    <div class="alert alert-secondary mt-3 mb-0">
                        <strong>Catatan Pejabat:</strong><br>
                        <?= nl2br(e($data['catatan_pejabat'])) ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

</div>

<!-- FORM VERIFIKASI -->
<?php if ($menungguVerifikasi): ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <h5 class="fw-bold mb-1">Tindakan Verifikasi TU</h5>
        <p class="text-muted small mb-4">
            Tentukan hasil pemeriksaan pengajuan surat ini.
        </p>

        <form method="POST" action="<?= BASE_URL ?>tu/daftar-pengajuan.php">
            <?= csrf_field() ?>

            <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Catatan Pemeriksaan
                </label>

                <textarea name="catatan_tu"
                          class="form-control"
                          rows="4"
                          placeholder="Tuliskan catatan untuk siswa atau pejabat..."></textarea>

                <div class="form-text">
                    Catatan wajib diisi apabila pengajuan perlu diperbaiki atau ditolak.
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">

                <button type="submit"
                        name="aksi"
                        value="setujui"
                        class="btn btn-success"
                        onclick="return confirm('Teruskan pengajuan ini kepada pejabat?')">
                    <i class="bi bi-check-circle me-1"></i>
                    Setujui dan Teruskan
                </button>

                <button type="submit"
                        name="aksi"
                        value="perbaikan"
                        class="btn btn-warning"
                        onclick="return confirm('Kembalikan pengajuan kepada siswa untuk diperbaiki?')">
                    <i class="bi bi-pencil-square me-1"></i>
                    Minta Perbaikan
                </button>

                <button type="submit"
                        name="aksi"
                        value="tolak"
                        class="btn btn-danger"
                        onclick="return confirm('Yakin ingin menolak pengajuan ini?')">
                    <i class="bi bi-x-circle me-1"></i>
                    Tolak Pengajuan
                </button>

            </div>
        </form>

    </div>
</div>

<?php else: ?>

<div class="alert alert-secondary">
    <i class="bi bi-info-circle me-1"></i>
    Pengajuan ini sudah diproses oleh TU. Tindakan verifikasi tidak tersedia.
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>