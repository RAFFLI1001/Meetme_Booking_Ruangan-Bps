<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}

// ================== NOTIFIKASI ==================
$notif_count = $conn->query("SELECT COUNT(*) as total FROM notifikasi WHERE status = 'unread'")
  ->fetch_assoc()['total'];

if (isset($_GET['hapus_notif'])) {
  $id = (int) $_GET['hapus_notif'];
  $stmt = $conn->prepare("DELETE FROM notifikasi WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->close();
  // balik ke user.php
  header("Location: user.php");
  exit();
}

if (isset($_GET['hapus_semua'])) {
  $conn->query("DELETE FROM notifikasi");
  header("Location: user.php");
  exit();
}

// Kirim notifikasi
if (isset($_POST['kirimNotif'])) {
  $pesan = $_POST['pesan'];
  $pengirim_id = $_SESSION['admin_id']; // ID admin dari session 

  $stmt = $conn->prepare("INSERT INTO notifikasi (pesan, pengirim_id, created_at, status) VALUES (?, ?, NOW(), 'unread')");
  $stmt->bind_param("si", $pesan, $pengirim_id);
  $stmt->execute();
  $stmt->close();
  header("Location: user.php");
  exit();
}

// Ambil daftar notifikasi
$notif_list = $conn->query("
  SELECT n.*, a.nama, a.foto 
  FROM notifikasi n
  LEFT JOIN admin a ON n.pengirim_id = a.id
  ORDER BY n.created_at DESC
  LIMIT 5
");

// Mengambil data user
$users = $conn->query("SELECT * FROM users ORDER BY id ASC");

// Tambah produk (Form Input Admin)
$message = "";
if (isset($_POST["kirim"])) {
  $nama = $_POST["nama"];
  $status = $_POST["status"];
  $detail = $_POST["detail"];
  $stok = $_POST["stok"];
  $foto = null;

  // Upload foto Produk
  if (!empty($_FILES["foto"]["name"])) {
    $target_dir = "picture/";
    if (!is_dir($target_dir))
      mkdir($target_dir, 0777, true);
    $foto = time() . "_" . basename($_FILES["foto"]["name"]);
    $target_file = $target_dir . $foto;

    if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
      $message = '<div class="alert alert-danger">Upload foto gagal!</div>';
    }
  }

  // Insert ke Database
  $stmt = $conn->prepare("INSERT INTO produk (nama, status, foto, detail, stok) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("ssssi", $nama, $status, $foto, $detail, $stok);

  if ($stmt->execute()) {
    $message = '<div class="alert alert-success">Ruangan berhasil ditambahkan!</div>';
  } else {
    $message = '<div class="alert alert-danger">Error: ' . $stmt->error . '</div>';
  }
  $stmt->close();
}

// ================== PENCARIAN USER ==================
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($search != "") {
  $stmt = $conn->prepare("
        SELECT * FROM users
        WHERE nama LIKE ? 
           OR username LIKE ?
           OR jabatan LIKE ?
           OR asal_ruangan LIKE ?
        ORDER BY id ASC
    ");
  $like = "%" . $search . "%";
  $stmt->bind_param("ssss", $like, $like, $like, $like);
  $stmt->execute();
  $users = $stmt->get_result();
  $stmt->close();
} else {
  $users = $conn->query("SELECT * FROM users ORDER BY id ASC");
}


// Statistik Produk
$totalRuangan = $conn->query("SELECT COUNT(*) as total FROM produk")->fetch_assoc()['total'];
$totalStok = $conn->query("SELECT SUM(stok) as total FROM produk")->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User - Meetme</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/user.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
</head>

<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-brand">
        <img src="../assets/image/Logo web.png" alt="Logo">
      </div>

      <!-- Sidebar profile: bisa diklik dan buka modal profil -->
      <div class="sidebar-profile" style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#zoomProfile">
        <img
          src="<?= isset($_SESSION['foto']) && $_SESSION['foto'] ? '../picture/gambar_admin/' . $_SESSION['foto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
          alt="Profile" class="img-fluid rounded-circle">
        <h5><?= htmlspecialchars($_SESSION['nama']); ?></h5>
        <small>
          <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?>
        </small>
      </div>

      <div class="sidebar-menu">
        <a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a>
        <a href="ruangan.php"><i class="bi bi-door-closed"></i> Ruangan</a>
        <a href="user.php" class="active"><i class="bi bi-people"></i> User</a>
        <a href="laporan.php"><i class="bi bi-graph-up"></i> Laporan</a>
      </div>
    </div>

    <div class="main-content">
      <div class="header">
        <div class="page-title">
          <h2>Selamat Datang, <br><?= htmlspecialchars($_SESSION['nama']); ?></h2>
          <p>Kelola ruangan meeting dengan mudah</p>
        </div>

        <div class="header-actions">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <form method="GET" action="">
              <input type="search" name="q" id="searchInput" placeholder="Cari user..."
                value="<?= htmlspecialchars($search) ?>">
            </form>
          </div>

         
        </div>
      </div>

      <?= $message; ?>

      <?php if ($search != ""): ?>
        <div class="alert alert-info fade-in">
          Menampilkan hasil pencarian: <strong><?= htmlspecialchars($search); ?></strong>
        </div>
      <?php endif; ?>
        
      <!-- Modal Booking (kalau dipakai) -->
      <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog">
          <form id="bookingForm" class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Tambah Booking</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label>Judul</label>
                <input type="text" name="title" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>Mulai</label>
                <input type="datetime-local" name="start" class="form-control" required>
              </div>
              <div class="mb-3">
                <label>Selesai</label>
                <input type="datetime-local" name="end" class="form-control" required>
              </div>
            </div>
            <div class="modal-footer">
              <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Profile (klik dari sidebar) -->
      <div class="modal fade" id="zoomProfile" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Profil Admin</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
              <img
                src="<?= isset($_SESSION['foto']) && $_SESSION['foto'] ? '../picture/gambar_admin/' . $_SESSION['foto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
                alt="Profile" class="img-fluid rounded-circle mb-3"
                style="width: 150px; height: 150px; object-fit: cover;">
              <h5><?= htmlspecialchars($_SESSION['nama']); ?></h5>
              <p class="text-muted">
                <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Tidak ada jabatan'; ?>
              </p>
              <!-- Di sini: Edit Profil dengan parameter from = halaman user sekarang -->
              <a href="edit_profile.php?from=<?= urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary btn-sm">
                Edit Profil
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal Zoom Gambar -->
      <div class="modal fade" id="imageZoomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content bg-transparent border-0">
            <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
              data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="modal-body text-center">
              <img src="" alt="Zoomed Image" class="img-fluid rounded" id="zoomedImage" style="max-height: 80vh;">
            </div>
          </div>
        </div>
      </div>

      <h3>Daftar Para User</h3>
      <table class="table table-bordered align-middle mt-3">
        <thead class="table-light">
          <tr>
            <th>No</th>
            <th>Foto</th>
            <th>Nama</th>
            <th>User Name</th>
            <th>Jabatan</th>
            <th>Asal Ruangan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($users->num_rows > 0): ?>
            <?php $no = 1;
            while ($row = $users->fetch_assoc()): ?>
              <tr>
                <td><?= $no++; ?></td>
                <td>
                  <img
                    src="<?= !empty($row['foto']) ? '../picture/gambar_user/' . $row['foto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
                    alt="Foto" class="zoomable"
                    style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%; cursor: pointer;">
                </td>
                <td><?= htmlspecialchars($row['nama']); ?></td>
                <td><?= htmlspecialchars($row['username']); ?></td>
                <td><?= htmlspecialchars($row['jabatan']); ?></td>
                <td><?= htmlspecialchars($row['asal_ruangan']); ?></td>
                <td>
                  <a href="data_user.php?id=<?= $row['id']; ?>" class="btn btn-success btn-sm mb-1">
                    <i class="bi bi-person-lines-fill"></i> Data User
                  </a>
                  <br>
                  <!-- TOMBOL BARU: LIHAT LAPORAN USER INI -->
                  <a href="laporan_detail_user.php?id_user=<?= $row['id']; ?>" class="btn btn-info btn-sm">
                    <i class="bi bi-graph-up"></i> Laporan
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center">Tidak ada data user</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>

      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
      <script src="../assets/js/Para_user.js/"></script>
</body>

</html>
