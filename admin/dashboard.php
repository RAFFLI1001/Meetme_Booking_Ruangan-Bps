<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}


// Tambah produk (ruangan) //
$message = "";
if (isset($_POST["kirim"])) {
  $nama = $_POST["nama"];
  $status = $_POST["status"];
  $detail = $_POST["detail"];
  $stok = $_POST["stok"];
  $foto = null;

  if (!empty($_FILES["foto"]["name"])) {
    $target_dir = "picture/gambar_admin/";
    if (!is_dir($target_dir))
      mkdir($target_dir, 0777, true);
    $foto = time() . "_" . basename($_FILES["foto"]["name"]);
    $target_file = $target_dir . $foto;

    if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
      $message = '<div class="alert alert-danger">Upload foto gagal!</div>';
    }
  }

  $stmt = $conn->prepare("INSERT INTO produk (nama, status, foto, detail, stok) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("ssssi", $nama, $status, $foto, $detail, $stok);

  if ($stmt->execute()) {
    $message = '<div class="alert alert-success">Ruangan berhasil ditambahkan!</div>';
  } else {
    $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
  }
  $stmt->close();
}

// Tambah & update Jadwal//
if (isset($_POST['tambahJadwal'])) {
  $ruangan = $_POST['ruangan'];
  $tanggal = $_POST['tanggal'];
  $jam = $_POST['jam'];
  $peserta = $_POST['peserta'];

  $stmt = $conn->prepare("INSERT INTO jadwal (ruangan, tanggal, jam, peserta) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("ssss", $ruangan, $tanggal, $jam, $peserta);
  $stmt->execute();
  $stmt->close();
  header("Location: dashboard.php");
  exit();
}

if (isset($_POST['updateJadwal'])) {
  $id = $_POST['id'];
  $ruangan = $_POST['ruangan'];
  $tanggal = $_POST['tanggal'];
  $jam = $_POST['jam'];
  $peserta = $_POST['peserta'];

  $stmt = $conn->prepare("UPDATE jadwal SET ruangan=?, tanggal=?, jam=?, peserta=? WHERE id=?");
  $stmt->bind_param("ssssi", $ruangan, $tanggal, $jam, $peserta, $id);
  $stmt->execute();
  $stmt->close();
  header("Location: dashboard.php");
  exit();
}

if (isset($_GET['hapus'])) {
  $id = $_GET['hapus'];
  $stmt = $conn->prepare("DELETE FROM jadwal WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();

  header("Location: dashboard.php");
  exit();
}

// Pencarian produk//
$search = isset($_GET['q']) ? trim($_GET['q']) : "";
if ($search != "") {
  $stmt = $conn->prepare("SELECT * FROM produk WHERE nama LIKE ? ORDER BY id DESC");
  $like = "%" . $search . "%";
  $stmt->bind_param("s", $like);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
} else {
  $result = $conn->query("SELECT * FROM produk ORDER BY id DESC");
}

/* ================= STATISTIK DASHBOARD ================= */

// total ruangan & kapasitas
$totalRuangan = $conn->query("SELECT COUNT(*) as total FROM produk")->fetch_assoc()['total'];
$totalStok = $conn->query("SELECT SUM(stok) as total FROM produk")->fetch_assoc()['total'];

// booking hari ini
$bookingHariIni = $conn->query("
    SELECT COUNT(*) AS total 
    FROM booking 
    WHERE DATE(start) = CURDATE()
")->fetch_assoc()['total'];

// booking bulan ini
$bookingBulanIni = $conn->query("
    SELECT COUNT(*) AS total 
    FROM booking 
    WHERE MONTH(start) = MONTH(NOW())
      AND YEAR(start) = YEAR(NOW())
")->fetch_assoc()['total'];

// ruangan yang sedang dipakai sekarang
$ruanganDipakai = $conn->query("
    SELECT COUNT(DISTINCT ruangan_id) AS total
    FROM booking
    WHERE NOW() BETWEEN start AND end
")->fetch_assoc()['total'];

// total user terdaftar
$totalUser = $conn->query("
    SELECT COUNT(*) AS total FROM users
")->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Meetme</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
</head>

<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-brand">
        <img src="../assets/image/Logo web.png" alt="Logo">
      </div>
      <div class="sidebar-profile" data-bs-toggle="modal" data-bs-target="#zoomProfile" style="cursor: pointer;">
        <img
          src="<?= isset($_SESSION['foto']) && $_SESSION['foto'] ? '../picture/gambar_admin/' . $_SESSION['foto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
          alt="Profile" class="img-fluid rounded-circle">
        <h5><?= $_SESSION['nama']; ?></h5>
        <small>
          <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?>
        </small>
      </div>
      <div class="sidebar-menu">
        <a href="dashboard.php" class="active"><i class="bi bi-house-door"></i> Home</a>
        <a href="ruangan.php"><i class="bi bi-door-closed"></i> Ruangan</a>
        <a href="user.php"><i class="bi bi-people"></i> User</a>
        <a href="laporan.php"><i class="bi bi-graph-up"></i> Laporan</a>
      </div>
    </div>

    <div class="main-content">
      <div class="header">
        <div class="page-title">
          <h2>Selamat Datang, <br><?= $_SESSION['nama']; ?></h2>
          <p>Kelola ruangan meeting dengan mudah</p>
        </div>

        <div class="header-actions">
          <div class="user-profile">
            <a href="../auth/logout.php" class="btn btn-danger">
              <i class="bi bi-box-arrow-right"></i> Logout
            </a>
          </div>
        </div>
      </div>

      <?= $message; ?>
      <?php if ($search != ""): ?>
        <div class="alert alert-info fade-in">
          Menampilkan hasil pencarian: <strong><?= htmlspecialchars($search); ?></strong>
        </div>
      <?php endif; ?>

      <!-- ================== STAT CARDS ================== -->
      <div class="row mt-4">

        <!-- Kolom kiri: ruangan & kapasitas -->
        <div class="col-md-4">
          <div class="stat-card primary fade-in mb-3">
            <div class="stat-icon"><i class="bi bi-door-closed"></i></div>
            <div class="stat-value"><?= $totalRuangan; ?></div>
            <div class="stat-title">Total Ruangan</div>
          </div>
          <div class="stat-card success fade-in">
            <div class="stat-icon"><i class="bi bi-people"></i></div>
            <div class="stat-value"><?= $totalStok; ?></div>
            <div class="stat-title">Total Kapasitas</div>
          </div>
        </div>

        <!-- Kolom kanan: statistik tambahan -->
        <div class="col-md-8">
          <div class="row g-3">

            <div class="col-md-6">
              <div class="stat-card warning fade-in">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-value"><?= $bookingHariIni; ?></div>
                <div class="stat-title">Booking Hari Ini</div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="stat-card info fade-in">
                <div class="stat-icon"><i class="bi bi-calendar-month"></i></div>
                <div class="stat-value"><?= $bookingBulanIni; ?></div>
                <div class="stat-title">Booking Bulan Ini</div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="stat-card danger fade-in">
                <div class="stat-icon"><i class="bi bi-door-open"></i></div>
                <div class="stat-value"><?= $ruanganDipakai; ?></div>
                <div class="stat-title">Ruangan Sedang Dipakai</div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="stat-card dark fade-in">
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stat-value"><?= $totalUser; ?></div>
                <div class="stat-title">Total Pengguna</div>
              </div>
            </div>

          </div>
        </div>

      </div>
      <!-- /STAT CARDS -->

    </div><!-- /main-content -->
  </div><!-- /app-container -->

  <!-- Modal profil -->
  <div class="modal fade" id="zoomProfile" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Profil Admin</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <img
            src="<?= isset($_SESSION['foto']) && $_SESSION['foto'] ? '../picture/gambar_admin/' . $_SESSION['foto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
            alt="Profile" class="img-fluid rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
          <h5><?= $_SESSION['nama']; ?></h5>
          <p class="text-muted">
            <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Tidak ada jabatan'; ?>
          </p>
          <a href="edit_profile.php?from=<?= urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary btn-sm">
            Edit Profil
          </a>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js"></script>
  <script src="../assets/js/admin_dashboard.js"></script>
</body>

</html>