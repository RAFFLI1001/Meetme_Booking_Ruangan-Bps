<?php 
session_start();
require __DIR__ . "/../config/config.php";



if (!isset($_GET['id'])) {
    die("ID user tidak ditemukan");
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT id,nama,jabatan,asal_ruangan,username,email,foto 
                        FROM users WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if(!$user) die("User tidak ditemukan");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail User - MeetiGo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/dashboard.css">
<style>
    body{
        background:#f3f4f6;
    }
    .card{
        max-width:1000px;
        margin:auto;
        border-radius:12px;
        box-shadow:0 4px 10px rgba(0,0,0,.1);
    }
    .form-control[readonly]{
        background:#f8fafc;
    }
    /* ===== Foto User ===== */
    .photo-side{
        display:flex;
        justify-content:center;
        align-items:center;
    }
    .user-photo{
        width:200px;
        height:200px;
        border-radius:50%;
        object-fit:cover;
        border:5px solid #e5e7eb;
        box-shadow:0 4px 12px rgba(0,0,0,.15);
        transition:transform .3s ease;
        cursor:zoom-in;
    }
    .user-photo:hover{
        transform:scale(1.1);
    }
</style>
</head>
<body>
<div class="app-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <img src="../assets/image/Logo web.png" alt="Logo">
        </div>
        <div class="sidebar-profile">
            <img src="<?= $_SESSION['foto'] ? '../picture/gambar_admin/'.$_SESSION['foto'] :
                 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
                 class="img-fluid rounded-circle">
            <h5><?= $_SESSION['nama']; ?></h5>
           <small>
        <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?>
      </small>
        </div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php"><i class="bi bi-house-door"></i> Home</a>
            <a href="ruangan.php"><i class="bi bi-door-closed"></i> Ruangan</a>
            <a href="user.php" class="active"><i class="bi bi-people"></i> User</a>
            <a href="laporan.php"><i class="bi bi-graph-up"></i> Laporan</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header d-flex justify-content-between align-items-center">
            <div>
                <h2>Selamat Datang, <?= $_SESSION['nama']; ?></h2>
                <p>Kelola ruangan meeting dengan mudah</p>
            </div>
            
        </div>

        <div class="card bg-white p-4 mt-4">
            <h4 class="mb-4">Detail Data User</h4>

            <div class="row">
                <!-- Kolom Kiri : Data -->
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Nama User</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['nama']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jabatan</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['jabatan']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ruangan</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['asal_ruangan']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User Name</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    <div class="text-end mt-3">
                        <a href="user.php" class="btn btn-primary">Kembali</a>
                    </div>
                </div>

                <!-- Kolom Kanan : Foto -->
                <div class="col-md-4 photo-side">
                    <?php if($user['foto']): ?>
                        <img src="../picture/gambar_user/<?= htmlspecialchars($user['foto']); ?>"
                             alt="Foto User" class="user-photo">
                    <?php else: ?>
                        <span class="text-muted">Belum ada foto</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
