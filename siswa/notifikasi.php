
<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('siswa');

$idUser = (int) ($_SESSION['id_user'] ?? 0);

// ==========================================
// AMBIL NOTIFIKASI DARI STATUS PENGAJUAN
// ==========================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        kode_registrasi,
        jenis_surat,
        status,
        catatan_tu,
        catatan_pejabat,
        tanggal_pengajuan,
        updated_at
     FROM pengajuan_surat
     WHERE user_id = ?
     ORDER BY updated_at DESC, id DESC"
);

mysqli_stmt_bind_param($stmt, 'i', $idUser);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$notifikasi = [];

while ($row = mysqli_fetch_assoc($result)) {
    $judul = '';
    $deskripsi = '';
    $ikon = 'bi-info-circle';
    $warna = 'primary';

    switch ($row['status']) {
        case 'Menunggu Verifikasi TU':
            $judul = 'Pengajuan sedang menunggu verifikasi TU';
            $deskripsi = 'Pengajuan surat Anda telah diterima dan sedang menunggu pemeriksaan Tata Usaha.';
            $ikon = 'bi-hourglass-split';
            $warna = 'warning';
            break;

        case 'Perlu Perbaikan':
            $judul = 'Pengajuan perlu diperbaiki';
            $deskripsi = !empty($row['catatan_tu'])
                ? $row['catatan_tu']
                : 'Silakan periksa kembali pengajuan surat Anda.';
            $ikon = 'bi-exclamation-circle';
            $warna = 'info';
            break;

        case 'Menunggu Persetujuan':
            $judul = 'Menunggu persetujuan pejabat';
            $deskripsi = 'Pengajuan telah diperiksa oleh TU dan sedang menunggu persetujuan pejabat.';
            $ikon = 'bi-clock-history';
            $warna = 'warning';
            break;

        case 'Disetujui':
            $judul = 'Pengajuan surat disetujui';
            $deskripsi = 'Selamat! Pengajuan surat Anda telah disetujui dan dapat dicetak.';
            $ikon = 'bi-check-circle';
            $warna = 'success';
            break;

        case 'Ditolak':
            $judul = 'Pengajuan surat ditolak';
            $deskripsi = !empty($row['catatan_pejabat'])
                ? $row['catatan_pejabat']
                : 'Pengajuan surat Anda ditolak oleh pejabat.';
            $ikon = 'bi-x-circle';
            $warna = 'danger';
            break;

        case 'Selesai':
            $judul = 'Proses pengajuan selesai';
            $deskripsi = 'Pengajuan surat Anda telah selesai diproses.';
            $ikon = 'bi-check2-all';
            $warna = 'success';
            break;

        default:
            $judul = 'Status pengajuan diperbarui';
            $deskripsi = 'Silakan buka riwayat pengajuan untuk melihat informasi lebih lanjut.';
            break;
    }

    $row['judul_notifikasi'] = $judul;
    $row['deskripsi_notifikasi'] = $deskripsi;
    $row['ikon_notifikasi'] = $ikon;
    $row['warna_notifikasi'] = $warna;

    $notifikasi[] = $row;
}

mysqli_stmt_close($stmt);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Notifikasi</h4>
        <p class="text-muted mb-0">
            Informasi perkembangan pengajuan surat Anda.
        </p>
    </div>

    <a href="<?= BASE_URL ?>siswa/riwayat.php"
       class="btn btn-outline-primary">
        <i class="bi bi-clock-history me-1"></i>
        Riwayat Pengajuan
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <h5 class="fw-bold mb-4">
            Pemberitahuan Pengajuan
        </h5>

        <?php if (count($notifikasi) > 0): ?>

            <div class="d-flex flex-column gap-3">

                <?php foreach ($notifikasi as $item): ?>

                    <div class="border rounded-3 p-3">
                        <div class="d-flex gap-3">

                            <div class="flex-shrink-0">
                                <div class="rounded-circle bg-<?= e($item['warna_notifikasi']) ?>-subtle
                                            text-<?= e($item['warna_notifikasi']) ?>
                                            d-flex align-items-center justify-content-center"
                                     style="width:45px;height:45px;">
                                    <i class="bi <?= e($item['ikon_notifikasi']) ?> fs-5"></i>
                                </div>
                            </div>

                            <div class="flex-grow-1">

                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                                    <div>
                                        <h6 class="fw-bold mb-1">
                                            <?= e($item['judul_notifikasi']) ?>
                                        </h6>

                                        <div class="small text-muted mb-2">
                                            <?= e($item['kode_registrasi']) ?>
                                            &bull;
                                            <?= e($item['jenis_surat']) ?>
                                        </div>
                                    </div>

                                    <span class="badge rounded-pill bg-<?= e($item['warna_notifikasi']) ?>-subtle
                                                 text-<?= e($item['warna_notifikasi']) ?>">
                                        <?= e($item['status']) ?>
                                    </span>

                                </div>

                                <p class="mb-2">
                                    <?= nl2br(e($item['deskripsi_notifikasi'])) ?>
                                </p>

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                                    <small class="text-muted">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?= e(date(
                                            'd-m-Y H:i',
                                            strtotime($item['updated_at'])
                                        )) ?>
                                    </small>

                                    <a href="<?= BASE_URL ?>siswa/riwayat.php"
                                       class="btn btn-sm btn-outline-primary">
                                        Lihat Riwayat
                                        <i class="bi bi-arrow-right ms-1"></i>
                                    </a>

                                    <?php if ($item['status'] === 'Disetujui'): ?>
                                        <a href="<?= BASE_URL ?>siswa/cetak-surat.php?id=<?= (int) $item['id'] ?>"
                                           target="_blank"
                                           class="btn btn-sm btn-success">
                                            <i class="bi bi-printer me-1"></i>
                                            Cetak Surat
                                        </a>
                                    <?php endif; ?>

                                </div>

                            </div>
                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="text-center py-5">
                <i class="bi bi-bell-slash fs-1 text-muted d-block mb-3"></i>

                <h6 class="fw-bold">Belum Ada Notifikasi</h6>

                <p class="text-muted small mb-3">
                    Anda belum memiliki informasi pengajuan surat.
                </p>

                <a href="<?= BASE_URL ?>siswa/ajukan.php"
                   class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>
                    Ajukan Surat
                </a>
            </div>

        <?php endif; ?>

    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
