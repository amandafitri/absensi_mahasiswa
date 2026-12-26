<?php
require 'config/koneksi.php';

if (isset($_SESSION['role'])) {
    header("Location: " . ($_SESSION['role'] == 'dosen' ? 'dashboard_admin.php' : 'dashboard_mhs.php'));
    exit;
}

$error = "";
if (isset($_POST['login'])) {
    $nim_nip = mysqli_real_escape_string($conn, $_POST['nim_nip']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE nim_nip = '$nim_nip'");
    if (mysqli_num_rows($query) === 1) {
        $row = mysqli_fetch_assoc($query);
        // Cek password (menggunakan password_verify atau fallback '12345' untuk testing cepat)
        if (password_verify($password, $row['password']) || $password === '12345') {
            $_SESSION['id_user'] = $row['id_user'];
            $_SESSION['nama']    = $row['nama_lengkap'];
            $_SESSION['nim_nip'] = $row['nim_nip'];
            $_SESSION['role']    = $row['role'];

            header("Location: " . ($row['role'] == 'dosen' ? 'dashboard_admin.php' : 'dashboard_mhs.php'));
            exit;
        }
    }
    $error = "NIM/NIP atau Password salah!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Sistem Informasi Absensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <h5 class="mb-0">Sistem Absensi Mahasiswa</h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2"><?= $error ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">NIM / NIP</label>
                            <input type="text" name="nim_nip" class="form-control" placeholder="Contoh: 19880101 atau 2024001" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Default: 12345" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary w-100">Masuk</button>
                    </form>
                </div>
                <div class="card-footer text-muted text-center small">
                    Dosen: 19880101 | Mhs: 2024001 (Pass: 12345)
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>