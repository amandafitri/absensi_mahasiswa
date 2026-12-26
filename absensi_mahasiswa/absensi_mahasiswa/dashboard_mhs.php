<?php
require 'config/koneksi.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: index.php");
    exit;
}

$id_mhs = $_SESSION['id_user'];
$pesan = "";

// Proses Submit Absen
if (isset($_POST['submit_absen'])) {
    $id_sesi = $_POST['id_sesi'];
    $status = $_POST['status_hadir'];
    $ket = mysqli_real_escape_string($conn, $_POST['keterangan']);

    // Cek apakah sudah pernah absen di sesi ini
    $cek = mysqli_query($conn, "SELECT * FROM kehadiran WHERE id_sesi = '$id_sesi' AND id_mahasiswa = '$id_mhs'");
    if (mysqli_num_rows($cek) == 0) {
        mysqli_query($conn, "INSERT INTO kehadiran (id_sesi, id_mahasiswa, status_hadir, keterangan) VALUES ('$id_sesi', '$id_mhs', '$status', '$ket')");
        $pesan = "<div class='alert alert-success'>Berhasil melakukan absensi!</div>";
    } else {
        $pesan = "<div class='alert alert-warning'>Anda sudah mengisi absensi untuk sesi ini.</div>";
    }
}

// Ambil sesi yang statusnya 'buka' dan belum diisi oleh mahasiswa ini
$sesi_aktif = mysqli_query($conn, "
    SELECT s.*, m.kode_mk, m.nama_mk 
    FROM sesi_absen s 
    JOIN matakuliah m ON s.id_mk = m.id_mk 
    WHERE s.status_sesi = 'buka' 
    AND s.id_sesi NOT IN (SELECT id_sesi FROM kehadiran WHERE id_mahasiswa = '$id_mhs')
");

// Ambil riwayat absensi mahasiswa
$riwayat = mysqli_query($conn, "
    SELECT k.*, s.pertemuan_ke, s.tanggal, m.nama_mk 
    FROM kehadiran k 
    JOIN sesi_absen s ON k.id_sesi = s.id_sesi 
    JOIN matakuliah m ON s.id_mk = m.id_mk 
    WHERE k.id_mahasiswa = '$id_mhs' 
    ORDER BY k.waktu_absen DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Mahasiswa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-4">
    <span class="navbar-brand">Portal Mahasiswa - <?= $_SESSION['nama'] ?> (<?= $_SESSION['nim_nip'] ?>)</span>
    <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
</nav>

<div class="container mt-4">
    <?= $pesan ?>
    <div class="row">
        <!-- Form Isi Absen -->
        <div class="col-md-5">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white fw-bold">Sesi Absensi Aktif</div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($sesi_aktif) > 0): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Pilih Mata Kuliah & Pertemuan</label>
                                <select name="id_sesi" class="form-select" required>
                                    <?php while ($sa = mysqli_fetch_assoc($sesi_aktif)): ?>
                                        <option value="<?= $sa['id_sesi'] ?>">
                                            <?= $sa['nama_mk'] ?> - Pertemuan <?= $sa['pertemuan_ke'] ?> (<?= $sa['tanggal'] ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Status Kehadiran</label>
                                <select name="status_hadir" class="form-select" required>
                                    <option value="Hadir">Hadir</option>
                                    <option value="Izin">Izin</option>
                                    <option value="Sakit">Sakit</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Keterangan (Opsional)</label>
                                <input type="text" name="keterangan" class="form-control" placeholder="Isi jika Izin/Sakit">
                            </div>
                            <button type="submit" name="submit_absen" class="btn btn-primary w-100">Kirim Kehadiran</button>
                        </form>
                    <?php else: ?>
                        <p class="text-muted mb-0">Tidak ada sesi absensi yang sedang dibuka atau Anda sudah mengisi semua sesi aktif.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Riwayat Kehadiran -->
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">Riwayat Kehadiran Saya</div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Mata Kuliah</th>
                                <th>Pertemuan</th>
                                <th>Status</th>
                                <th>Waktu Submit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($rw = mysqli_fetch_assoc($riwayat)): ?>
                            <tr>
                                <td><?= $rw['nama_mk'] ?></td>
                                <td>Ke-<?= $rw['pertemuan_ke'] ?></td>
                                <td><span class="badge bg-success"><?= $rw['status_hadir'] ?></span></td>
                                <td><?= $rw['waktu_absen'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>