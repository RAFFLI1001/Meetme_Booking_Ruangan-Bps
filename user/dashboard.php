<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}

/* ================= PENCARIAN PRODUK ================= */
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($search !== "") {
  $stmt = $conn->prepare("SELECT * FROM produk WHERE nama LIKE ? ORDER BY id DESC");
  $like = "%" . $search . "%";
  $stmt->bind_param("s", $like);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
} else {
  $result = $conn->query("SELECT * FROM produk ORDER BY id DESC");
  if (!$result)
    die("SQL error produk: " . $conn->error);
}

/* ================= STATISTIK DASHBOARD ================= */

// helper biar query count aman
function fetchCount(mysqli $conn, string $sql): int
{
  $q = $conn->query($sql);
  if (!$q)
    die("SQL error: " . $conn->error . " | SQL: " . $sql);
  $row = $q->fetch_assoc();
  return (int) ($row['total'] ?? 0);
}

// total ruangan & kapasitas
$totalRuangan = fetchCount($conn, "SELECT COUNT(*) AS total FROM produk");

$qStok = $conn->query("SELECT COALESCE(SUM(stok),0) AS total FROM produk");
if (!$qStok)
  die("SQL error stok: " . $conn->error);
$totalStok = (int) $qStok->fetch_assoc()['total'];

// booking hari ini
$bookingHariIni = fetchCount($conn, "
  SELECT COUNT(*) AS total
  FROM booking
  WHERE DATE(`start`) = CURDATE()
");

// booking bulan ini
$bookingBulanIni = fetchCount($conn, "
  SELECT COUNT(*) AS total
  FROM booking
  WHERE MONTH(`start`) = MONTH(NOW())
    AND YEAR(`start`) = YEAR(NOW())
");

// ruangan yang sedang dipakai sekarang
$ruanganDipakai = fetchCount($conn, "
  SELECT COUNT(DISTINCT ruangan_id) AS total
  FROM booking
  WHERE NOW() BETWEEN `start` AND `end`
");

// total user terdaftar
$totalUser = fetchCount($conn, "SELECT COUNT(*) AS total FROM users");

/* ================= DEFAULT AMAN UNTUK NOTIF (biar ga error kalau belum ada) ================= */
$notif_count = $notif_count ?? 0;
$notif_list = $notif_list ?? false;

?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard User - Meetme</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/user_dashboard.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
</head>

<body>

  <div class="app-container">

    <!-- ========== SIDEBAR ========== -->
    <div class="sidebar">
      <div class="sidebar-brand">
        <img src="../assets/image/Logo web.png" alt="Logo">
      </div>

      <div class="sidebar-profile" data-bs-toggle="modal" data-bs-target="#zoomProfile" style="cursor:pointer;">
        <img src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
          ? '../picture/gambar_user/' . $_SESSION['foto']
          : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>" alt="Profile">
        <h5><?= htmlspecialchars($_SESSION['nama']); ?></h5>
        <small>
          <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?>
        </small>
      </div>

      <div class="sidebar-menu">
        <a href="dashboard.php" class="active"><i class="bi bi-house-door"></i> Home</a>
        <a href="ruangan.php"><i class="bi bi-door-closed"></i> Ruangan</a>
        <a href="laporan.php"><i class="bi bi-graph-up"></i> Laporan</a>
      </div>
    </div>

    <!-- ========== MAIN CONTENT ========== -->
    <div class="main-content">

      <!-- HEADER -->
      <div class="header">
        <div class="page-title">
          <h2>Selamat Datang, <br><?= htmlspecialchars($_SESSION['nama']); ?></h2>
          <p>Kelola ruangan meeting dengan mudah</p>
        </div>

        <div class="header-actions">
          <!-- Search (opsional, walau belum dipakai di tampilan) -->



          <!-- Tombol Logout -->
          <div class="user-profile">
            <a href="../auth/logout.php" class="btn btn-danger">
              <i class="bi bi-box-arrow-right"></i> Logout
            </a>
          </div>
        </div>
      </div>

      <!-- Alert kecil jika sedang search -->
      <?php if ($search != ""): ?>
        <div class="alert alert-info fade-in mt-3">
          Menampilkan hasil pencarian ruangan: <strong><?= htmlspecialchars($search); ?></strong>
        </div>
      <?php endif; ?>

      <!-- ================== STAT CARDS (SAMA MODELNYA DENGAN ADMIN) ================== -->
      <div class="row mt-4">

        <!-- Kolom kiri: total ruangan & kapasitas -->
        <div class="col-md-4">
          <div class="stat-card primary fade-in mb-3">
            <div class="stat-icon"><i class="bi bi-door-closed"></i></div>
            <div class="stat-value"><?= $totalRuangan; ?></div>
            <div class="stat-title">Total Ruangan</div>
          </div>
          <div class="stat-card success fade-in">
            <div class="stat-icon"><i class="bi bi-people"></i></div>
            <div class="stat-value"><?= $totalStok; ?></div>
            <div class="stat-title">Total Kapasitas Ruangan</div>
          </div>
        </div>

        <!-- Kolom kanan: statistik pemakaian user -->
        <div class="col-md-8">
          <div class="row g-3">

            <div class="col-md-6">
              <div class="stat-card fade-in">
                <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-value"><?= $bookingHariIni; ?></div>
                <div class="stat-title">Booking Anda Hari Ini</div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="stat-card fade-in">
                <div class="stat-icon"><i class="bi bi-calendar-month"></i></div>
                <div class="stat-value"><?= $bookingBulanIni; ?></div>
                <div class="stat-title">Booking Anda Bulan Ini</div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="stat-card fade-in">
                <div class="stat-icon"><i class="bi bi-door-open"></i></div>
                <div class="stat-value"><?= $ruanganDipakai; ?></div>
                <div class="stat-title">Ruangan yang Sedang Anda Pakai</div>
              </div>
            </div>



          </div>
        </div>

      </div>
      <!-- /STAT CARDS -->

    </div> <!-- /main-content -->
  </div> <!-- /app-container -->


  <!-- ================== MODAL KIRIM NOTIFIKASI DARI USER ================== -->
  <div class="modal fade" id="kirimNotifModal" tabindex="-1">
    <div class="modal-dialog">
      <form method="POST" action="">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Kirim Pesan / Notifikasi</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="pesan" class="form-label">Pesan</label>
              <textarea name="pesan" id="pesan" class="form-control" rows="3" required
                placeholder="Tulis pesan untuk admin..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" name="kirimNotif" class="btn btn-primary">Kirim</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- ================== MODAL PROFIL USER ================== -->
  <div class="modal fade" id="zoomProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Profil User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <img src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
            ? '../picture/gambar_user/' . $_SESSION['foto']
            : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>" alt="Profile"
            class="img-fluid rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
          <h5><?= htmlspecialchars($_SESSION['nama']); ?></h5>
          <p class="text-muted">
            <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Tidak ada jabatan'; ?>
          </p>
          <a href="edit_profile_user.php?from=<?= urlencode($_SERVER['REQUEST_URI']); ?>"
            class="btn btn-primary btn-sm">
            Edit Profil
          </a>
        </div>
      </div>
    </div>
  </div>


  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>