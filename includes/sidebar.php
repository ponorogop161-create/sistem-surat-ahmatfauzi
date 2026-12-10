
<?php
$role = $_SESSION['role'];
$halamanAktif = basename($_SERVER['PHP_SELF']);

$menu = [];

if ($role === 'siswa') {
    $menu = [
        ['dashboard.php', 'Dashboard', 'bi-grid'],
        ['ajukan.php', 'Ajukan Surat', 'bi-file-earmark-plus'],
        ['riwayat.php', 'Riwayat Pengajuan', 'bi-clock-history'],
        ['notifikasi.php', 'Notifikasi', 'bi-bell'],
    ];

} elseif ($role === 'tu') {
    $menu = [
        ['dashboard.php', 'Dashboard', 'bi-grid'],
        ['daftar-pengajuan.php', 'Pengajuan Masuk', 'bi-inbox'],
        ['siswa.php', 'Data Siswa', 'bi-people'],
        ['users.php', 'Akun Pengguna', 'bi-person-gear'],
        ['jenis-surat.php', 'Jenis Surat', 'bi-envelope-paper'],
        ['laporan.php', 'Laporan Surat', 'bi-file-earmark-bar-graph'],
    ];

} elseif ($role === 'pejabat') {
    $menu = [
        ['dashboard.php', 'Dashboard', 'bi-grid'],
        ['daftar-pengajuan.php', 'Persetujuan Surat', 'bi-file-earmark-check'],
    ];
}
?>

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-envelope-paper"></i>
        </div>

        <div>
            <div class="brand-title">SIPERSURAT</div>
            <div class="brand-subtitle">Administrasi Sekolah</div>
        </div>
    </div>

    <div class="sidebar-content">

        <div class="sidebar-label">MENU UTAMA</div>

        <div class="sidebar-menu">

            <?php foreach ($menu as $item): ?>

                <a href="<?= BASE_URL . $role . '/' . $item[0] ?>"
                   class="sidebar-link <?= $halamanAktif === $item[0] ? 'active' : '' ?>">

                    <i class="bi <?= e($item[2]) ?>"></i>
                    <span><?= e($item[1]) ?></span>

                </a>

            <?php endforeach; ?>

        </div>

    </div>

    <div class="sidebar-bottom">

        <div class="sidebar-user">

            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?>
            </div>

            <div class="flex-grow-1 overflow-hidden">
                <div class="fw-semibold text-truncate">
                    <?= e($_SESSION['nama']) ?>
                </div>

                <small class="text-white-50">
                    <?= ucfirst(e($role)) ?>
                </small>
            </div>

        </div>

        <a href="<?= BASE_URL ?>logout.php"
           class="sidebar-link text-danger"
           onclick="return confirm('Apakah Anda yakin ingin keluar?')">

            <i class="bi bi-box-arrow-left"></i>
            <span>Keluar Aplikasi</span>

        </a>

    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"
     onclick="toggleSidebar()"></div>
