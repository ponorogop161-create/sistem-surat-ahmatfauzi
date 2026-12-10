<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('siswa');

$idUser = (int) ($_SESSION['id_user'] ?? 0);
$pesan = '';
$jenisTerpilih = '';
$keperluan = '';

// ==========================================
// AMBIL DATA IDENTITAS SISWA
// ==========================================
$stmt = mysqli_prepare(
    $conn,
    "SELECT s.*
     FROM users u
     INNER JOIN siswa s ON s.id = u.siswa_id
     WHERE u.id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, 'i', $idUser);
mysqli_stmt_execute($stmt);

$resultSiswa = mysqli_stmt_get_result($stmt);
$dataSiswa = mysqli_fetch_assoc($resultSiswa);

mysqli_stmt_close($stmt);

if (!$dataSiswa) {
    exit('Data siswa belum terhubung dengan akun. Silakan hubungi petugas TU.');
}

// ==========================================
// PROSES PENGAJUAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifikasi();

    $jenisTerpilih = trim($_POST['jenis_surat'] ?? '');
    $keperluan = trim($_POST['keperluan'] ?? '');

    $error = '';

    if ($jenisTerpilih === '') {
        $error = 'Silakan pilih jenis surat.';
    } elseif (mb_strlen($jenisTerpilih) > 100) {
        $error = 'Nama jenis surat terlalu panjang.';
    } elseif ($keperluan === '') {
        $error = 'Keperluan surat wajib diisi.';
    }

    // Pastikan jenis surat masih aktif
    if ($error === '') {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id
             FROM jenis_surat
             WHERE nama_surat = ?
             AND status = 'aktif'
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, 's', $jenisTerpilih);
        mysqli_stmt_execute($stmt);

        $cekJenis = mysqli_stmt_get_result($stmt);
        $jenisValid = mysqli_fetch_assoc($cekJenis);

        mysqli_stmt_close($stmt);

        if (!$jenisValid) {
            $error = 'Jenis surat tidak tersedia atau sudah dinonaktifkan.';
        }
    }

    // ======================================
    // VALIDASI DAN UPLOAD LAMPIRAN
    // ======================================
    $namaFile = null;
    $fileTersimpan = null;

    if ($error === '' && isset($_FILES['lampiran'])) {
        $file = $_FILES['lampiran'];

        if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Terjadi kesalahan saat mengunggah dokumen.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = 'Ukuran dokumen maksimal 2 MB.';
            } else {
                $ekstensi = strtolower(
                    pathinfo($file['name'], PATHINFO_EXTENSION)
                );

                $ekstensiDiizinkan = ['pdf', 'jpg', 'jpeg', 'png'];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $mimeDiizinkan = [
                    'pdf'  => 'application/pdf',
                    'jpg'  => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png'  => 'image/png'
                ];

                if (
                    !in_array($ekstensi, $ekstensiDiizinkan, true) ||
                    !isset($mimeDiizinkan[$ekstensi]) ||
                    $mime !== $mimeDiizinkan[$ekstensi]
                ) {
                    $error = 'Format dokumen harus PDF, JPG, atau PNG.';
                } else {
                    $folderUpload = __DIR__ . '/../uploads/pengajuan/';

                    if (
                        !is_dir($folderUpload) &&
                        !mkdir($folderUpload, 0755, true)
                    ) {
                        $error = 'Folder penyimpanan dokumen tidak dapat dibuat.';
                    } else {
                        $namaFile = bin2hex(random_bytes(16)) . '.' . $ekstensi;
                        $fileTersimpan = $folderUpload . $namaFile;

                        if (!move_uploaded_file($file['tmp_name'], $fileTersimpan)) {
                            $error = 'Dokumen gagal disimpan.';
                            $namaFile = null;
                            $fileTersimpan = null;
                        }
                    }
                }
            }
        }
    }

    // ======================================
    // SIMPAN PENGAJUAN KE DATABASE
    // ======================================
    if ($error === '') {
        try {
            $kodeRegistrasi = '';

            // Kode registrasi unik
            for ($i = 0; $i < 5; $i++) {
                $kodeRegistrasi = 'REG-' . date('Ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(3)));

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id FROM pengajuan_surat
                     WHERE kode_registrasi = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($stmt, 's', $kodeRegistrasi);
                mysqli_stmt_execute($stmt);

                $cekKode = mysqli_stmt_get_result($stmt);
                $kodeAda = mysqli_fetch_assoc($cekKode);

                mysqli_stmt_close($stmt);

                if (!$kodeAda) {
                    break;
                }

                $kodeRegistrasi = '';
            }

            if ($kodeRegistrasi === '') {
                throw new Exception('Gagal membuat kode registrasi. Silakan coba kembali.');
            }

            $statusAwal = 'Menunggu Verifikasi TU';

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO pengajuan_surat
                 (
                    kode_registrasi,
                    user_id,
                    jenis_surat,
                    keperluan,
                    lampiran,
                    status
                 )
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'sissss',
                $kodeRegistrasi,
                $idUser,
                $jenisTerpilih,
                $keperluan,
                $namaFile,
                $statusAwal
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Pengajuan gagal disimpan ke database.');
            }

            mysqli_stmt_close($stmt);

            $_SESSION['flash_pengajuan'] =
                'Pengajuan berhasil dikirim. Kode registrasi: ' . $kodeRegistrasi;

            header('Location: ' . BASE_URL . 'siswa/riwayat.php');
            exit;

        } catch (Throwable $e) {
            if ($fileTersimpan && is_file($fileTersimpan)) {
                unlink($fileTersimpan);
            }

            $error = $e->getMessage();
        }
    }

    if ($error !== '') {
        $pesan = $error;
    }
}

// ==========================================
// DAFTAR JENIS SURAT AKTIF
// ==========================================
$resultJenis = mysqli_query(
    $conn,
    "SELECT nama_surat, deskripsi, persyaratan
     FROM jenis_surat
     WHERE status = 'aktif'
     ORDER BY nama_surat ASC"
);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Ajukan Surat</h4>
        <p class="text-muted mb-0">
            Isi formulir untuk mengajukan surat keterangan sekolah.
        </p>
    </div>
</div>

<?php if ($pesan !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">

    <!-- IDENTITAS SISWA -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-person-badge fs-4 text-primary"></i>
                    <h5 class="fw-bold mb-0">Identitas Pemohon</h5>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">Nama Lengkap</small>
                    <strong><?= e($dataSiswa['nama']) ?></strong>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">NIS</small>
                    <strong><?= e($dataSiswa['nis']) ?></strong>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">NISN</small>
                    <strong><?= e($dataSiswa['nisn'] ?? '-') ?></strong>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block">Kelas</small>
                    <strong><?= e($dataSiswa['kelas']) ?></strong>
                </div>

                <div>
                    <small class="text-muted d-block">Jurusan</small>
                    <strong><?= e($dataSiswa['jurusan']) ?></strong>
                </div>

                <hr>

                <div class="alert alert-info small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Identitas diambil otomatis dari data akun siswa.
                </div>
            </div>
        </div>
    </div>

    <!-- FORM PENGAJUAN -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-1">Formulir Pengajuan Surat</h5>
                <p class="text-muted small mb-4">
                    Pastikan data yang dimasukkan sudah benar.
                </p>

                <form method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Jenis Surat <span class="text-danger">*</span>
                        </label>

                        <select name="jenis_surat"
                                id="jenisSurat"
                                class="form-select"
                                required>
                            <option value="">-- Pilih Jenis Surat --</option>

                            <?php while ($jenis = mysqli_fetch_assoc($resultJenis)): ?>
                                <option
                                    value="<?= e($jenis['nama_surat']) ?>"
                                    data-deskripsi="<?= e($jenis['deskripsi'] ?? '') ?>"
                                    data-persyaratan="<?= e($jenis['persyaratan'] ?? '') ?>"
                                    <?= $jenisTerpilih === $jenis['nama_surat'] ? 'selected' : '' ?>>
                                    <?= e($jenis['nama_surat']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div id="infoJenis"
                         class="alert alert-light border d-none mb-3">
                        <div class="fw-semibold mb-1">Informasi Jenis Surat</div>
                        <div id="deskripsiJenis" class="small mb-2"></div>

                        <div class="fw-semibold mb-1">Persyaratan</div>
                        <div id="persyaratanJenis" class="small"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Keperluan Surat <span class="text-danger">*</span>
                        </label>

                        <textarea name="keperluan"
                                  class="form-control"
                                  rows="4"
                                  placeholder="Jelaskan tujuan penggunaan surat..."
                                  required><?= e($keperluan) ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            Dokumen Lampiran
                        </label>

                        <input type="file"
                               name="lampiran"
                               class="form-control"
                               accept=".pdf,.jpg,.jpeg,.png">

                        <div class="form-text">
                            Format PDF, JPG, atau PNG. Maksimal 2 MB.
                            Lampiran bersifat opsional.
                        </div>
                    </div>

                    <div class="alert alert-warning small">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Periksa kembali formulir sebelum mengirim pengajuan.
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i>
                        Kirim Pengajuan
                    </button>

                    <a href="<?= BASE_URL ?>siswa/riwayat.php"
                       class="btn btn-light border">
                        Lihat Riwayat
                    </a>

                </form>
            </div>
        </div>
    </div>

</div>

<script>
const jenisSurat = document.getElementById('jenisSurat');
const infoJenis = document.getElementById('infoJenis');
const deskripsiJenis = document.getElementById('deskripsiJenis');
const persyaratanJenis = document.getElementById('persyaratanJenis');

function tampilkanInfoJenis() {
    const option = jenisSurat.options[jenisSurat.selectedIndex];

    if (!option || !option.value) {
        infoJenis.classList.add('d-none');
        return;
    }

    deskripsiJenis.textContent =
        option.dataset.deskripsi || 'Tidak ada deskripsi.';

    persyaratanJenis.textContent =
        option.dataset.persyaratan || 'Tidak ada persyaratan khusus.';

    infoJenis.classList.remove('d-none');
}

jenisSurat.addEventListener('change', tampilkanInfoJenis);
tampilkanInfoJenis();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>