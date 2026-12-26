<?php
require 'config/koneksi.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'dosen') {
    header("Location: index.php");
    exit;
}

$id_dosen = $_SESSION['id_user'];

// Tambah Sesi Absensi Baru
if (isset($_POST['buka_sesi'])) {
    $id_mk = $_POST['id_mk'];
    $pertemuan = $_POST['pertemuan_ke'];
    $tanggal = $_POST['tanggal'];
    mysqli_query($conn, "INSERT INTO sesi_absen (id_mk, pertemuan_ke, tanggal, status_sesi) VALUES ('$id_mk', '$pertemuan', '$tanggal', 'buka')");
    header("Location: dashboard_admin.php");
}

// Ubah Status Sesi (Buka/Tutup)
if (isset($_GET['toggle_sesi'])) {
    $id_sesi = $_GET['toggle_sesi'];
    $status_baru = $_GET['status'] == 'buka' ? 'tutup' : 'buka';
    mysqli_query($conn, "UPDATE sesi_absen SET status_sesi = '$status_baru' WHERE id_sesi = '$id_sesi'");
    header("Location: dashboard_admin.php");
}

$matkul = mysqli_query($conn, "SELECT * FROM matakuliah WHERE id_dosen = '$id_dosen'");
$sesi_list = mysqli_query($conn, "SELECT s.*, m.kode_mk, m.nama_mk FROM sesi_absen s JOIN matakuliah m ON s.id_mk = m.id_mk WHERE m.id_dosen = '$id_dosen' ORDER BY s.id_sesi DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Dosen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary px-4">
    <span class="navbar-brand">Panel Dosen - <?= $_SESSION['nama'] ?></span>
    <a href="logout.php" class="btn btn-sm btn-light">Logout</a>
</nav>

<div class="container mt-4">
    <div class="row">
        <!-- Form Buka Sesi -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Buka Sesi Absensi</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Mata Kuliah</label>
                            <select name="id_mk" class="form-select" required>
                                <?php while ($m = mysqli_fetch_assoc($matkul)): ?>
                                    <option value="<?= $m['id_mk'] ?>"><?= $m['kode_mk'] ?> - <?= $m['nama_mk'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pertemuan Ke-</label>
                            <input type="number" name="pertemuan_ke" class="form-control" min="1" max="16" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <button type="submit" name="buka_sesi" class="btn btn-success w-100">Buat & Buka Absensi</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Daftar Sesi & Rekap -->
        <div class="col-md-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Daftar Sesi Perkuliahan</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Mata Kuliah</th>
                                <th>Pertemuan</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($s = mysqli_fetch_assoc($sesi_list)): ?>
                            <tr>
                                <td><?= $s['nama_mk'] ?></td>
                                <td>Ke-<?= $s['pertemuan_ke'] ?></td>
                                <td><?= $s['tanggal'] ?></td>
                                <td>
                                    <span class="badge bg-<?= $s['status_sesi'] == 'buka' ? 'success' : 'secondary' ?>">
                                        <?= strtoupper($s['status_sesi']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?toggle_sesi=<?= $s['id_sesi'] ?>&status=<?= $s['status_sesi'] ?>" class="btn btn-sm btn-warning">
                                        <?= $s['status_sesi'] == 'buka' ? 'Tutup Sesi' : 'Buka Sesi' ?>
                                    </a>
                                    <a href="?lihat_rekap=<?= $s['id_sesi'] ?>" class="btn btn-sm btn-info text-white">Rekap</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tabel Rekap Kehadiran (Muncul jika tombol Rekap diklik) -->
            <?php if (isset($_GET['lihat_rekap'])): 
                $id_sesi_rekap = $_GET['lihat_rekap'];
                $rekap = mysqli_query($conn, "SELECT k.*, u.nim_nip, u.nama_lengkap FROM kehadiran k JOIN users u ON k.id_mahasiswa = u.id_user WHERE k.id_sesi = '$id_sesi_rekap'");
            ?>
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white fw-bold">Rekap Mahasiswa Hadir (ID Sesi: <?= $id_sesi_rekap ?>)</div>
                <div class="card-body">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>NIM</th>
                                <th>Nama Mahasiswa</th>
                                <th>Status</th>
                                <th>Waktu Absen</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = mysqli_fetch_assoc($rekap)): ?>
                            <tr>
                                <td><?= $r['nim_nip'] ?></td>
                                <td><?= $r['nama_lengkap'] ?></td>
                                <td><span class="badge bg-primary"><?= $r['status_hadir'] ?></span></td>
                                <td><?= $r['waktu_absen'] ?></td>
                                <td><?= $r['keterangan'] ?: '-' ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>