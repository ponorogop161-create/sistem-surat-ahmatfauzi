
<?php
require_once __DIR__ . '/../config/database.php';

wajib_role('siswa');

$idPengajuan = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$idUser = (int) $_SESSION['id_user'];

// Ambil data pengajuan milik siswa yang sedang login
$query = "SELECT
            p.id,
            p.kode_registrasi,
            p.jenis_surat,
            p.keperluan,
            p.status,
            p.tanggal_pengajuan,
            p.catatan_pejabat,
            u.nama AS nama_user,
            s.nis,
            s.nisn,
            s.nama AS nama_siswa,
            s.kelas,
            s.jurusan,
            s.tempat_lahir,
            s.tanggal_lahir,
            s.jenis_kelamin,
            s.alamat
          FROM pengajuan_surat p
          INNER JOIN users u ON p.user_id = u.id
          LEFT JOIN siswa s ON u.siswa_id = s.id
          WHERE p.id = ? AND p.user_id = ?
          LIMIT 1";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $idPengajuan, $idUser);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    http_response_code(404);
    exit('Data pengajuan tidak ditemukan.');
}

if ($data['status'] !== 'Disetujui') {
    exit('Surat belum dapat dicetak karena belum disetujui pejabat.');
}

function eSurat($value) {
    return htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

function tanggalIndonesia($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    $waktu = strtotime($tanggal);

    return date('d', $waktu) . ' ' .
           $bulan[(int) date('n', $waktu)] . ' ' .
           date('Y', $waktu);
}

// Sesuaikan identitas sekolah dan pejabat penandatangan.
$namaSekolah = 'SMK PGRI 2 PONOROGO';
$alamatSekolah = 'Jl. Soekarno-Hatta, Kertosari, Babadan, Ponorogo';
$namaKepalaSekolah = '........................................';
$nipKepalaSekolah = '........................................';

// Nomor surat resmi perlu ditentukan oleh Tata Usaha.
$nomorSurat = '........................................';
$tanggalSurat = date('Y-m-d');

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat - <?= eSurat($data['jenis_surat']) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #eef1f5;
            font-family: "Times New Roman", serif;
            color: #000;
        }

        .toolbar {
            max-width: 850px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .btn {
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-family: Arial, sans-serif;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-print {
            background: #2563eb;
            color: white;
        }

        .btn-back {
            background: #64748b;
            color: white;
        }

        .surat {
            max-width: 850px;
            min-height: 1050px;
            margin: auto;
            padding: 55px 65px;
            background: white;
            box-shadow: 0 3px 15px rgba(0,0,0,.12);
        }

        .kop {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    border-bottom: 3px solid black;
    padding-bottom: 12px;
    margin-bottom: 25px;
}

.kop img {
    width: 95px;
    height: 105px;
    object-fit: contain;
}

.kop-text {
    flex: 1;
    text-align: center;
}

.kop-text h2 {
    margin: 0;
    font-size: 22px;
    font-weight: bold;
}

.kop-text p {
    margin: 5px 0;
    font-size: 13px;
}

@media print {
    .kop {
        display: flex;
    }
}

        .judul {
            text-align: center;
            margin: 25px 0;
        }

        .judul h3 {
            margin: 0;
            text-decoration: underline;
            font-size: 18px;
        }

        .isi {
            font-size: 16px;
            line-height: 1.65;
            text-align: justify;
        }

        table.identitas {
            margin: 15px 0 15px 35px;
            font-size: 16px;
        }

        table.identitas td {
            padding: 3px 7px;
            vertical-align: top;
        }

        .ttd {
            width: 270px;
            margin: 45px 0 0 auto;
            text-align: center;
            line-height: 1.5;
        }

        .nama-pejabat {
            margin-top: 75px;
            font-weight: bold;
            text-decoration: underline;
        }

        @media print {
            @page {
                size: A4;
                margin: 0;
            }

            body {
                padding: 0;
                background: white;
            }

            .toolbar {
                display: none;
            }

            .surat {
                width: 210mm;
                min-height: 297mm;
                margin: 0;
                padding: 20mm 22mm;
                box-shadow: none;
            }
        }

        @media screen and (max-width: 600px) {
            body {
                padding: 10px;
            }

            .surat {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <a href="riwayat.php" class="btn btn-back">Kembali</a>
    <button onclick="window.print()" class="btn btn-print">
        Cetak / Simpan PDF
    </button>
</div>

<div class="surat">

    <div class="kop">
    <img src="<?= BASE_URL ?>assets/images/logo-sekolah.jfif"
         alt="Logo SMK PGRI 2 Ponorogo">

    <div class="kop-text">
        <h2><?= eSurat($namaSekolah) ?></h2>
        <p><?= eSurat($alamatSekolah) ?></p>
    </div>
</div>

    <div class="judul">
        <h3><?= strtoupper(eSurat($data['jenis_surat'])) ?></h3>
        <p>Nomor: <?= eSurat($nomorSurat) ?></p>
    </div>

    <div class="isi">
        <p>
            Yang bertanda tangan di bawah ini, atas nama
            <?= eSurat($namaSekolah) ?>, menerangkan bahwa:
        </p>

        <table class="identitas">
            <tr>
                <td>Nama</td>
                <td>:</td>
                <td><strong><?= eSurat($data['nama_siswa']) ?></strong></td>
            </tr>
            <tr>
                <td>NIS</td>
                <td>:</td>
                <td><?= eSurat($data['nis']) ?></td>
            </tr>
            <tr>
                <td>NISN</td>
                <td>:</td>
                <td><?= eSurat($data['nisn']) ?></td>
            </tr>
            <tr>
                <td>Kelas</td>
                <td>:</td>
                <td><?= eSurat($data['kelas']) ?></td>
            </tr>
            <tr>
                <td>Jurusan</td>
                <td>:</td>
                <td><?= eSurat($data['jurusan']) ?></td>
            </tr>
        </table>

        <p>
            Berdasarkan data pengajuan yang telah diperiksa dan
            disetujui, surat ini dibuat untuk keperluan:
        </p>

        <p>
            <strong><?= nl2br(eSurat($data['keperluan'])) ?></strong>
        </p>

        <p>
            Demikian surat ini dibuat agar dapat dipergunakan
            sebagaimana mestinya.
        </p>
    </div>

    <div class="ttd">
        <p>
            Ponorogo, <?= tanggalIndonesia($tanggalSurat) ?><br>
            Kepala Sekolah
        </p>

        <div class="nama-pejabat">
            <?= eSurat($namaKepalaSekolah) ?>
        </div>

        <p>NIP. <?= eSurat($nipKepalaSekolah) ?></p>
    </div>

</div>

</body>
</html>
