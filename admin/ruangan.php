<?php
session_start();
require __DIR__ . "/../config/config.php";

/* =======================
   CEK KONEKSI DB
======================= */
if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}

/* =======================
   SET TIMEZONE MySQL (WIB)
======================= */
if (!$conn->query("SET time_zone = '+07:00'")) {
  die("Gagal set timezone: " . $conn->error);
}

/* =========================
   NOTIFIKASI
========================= */
$notif_count = $conn->query("SELECT COUNT(*) as total FROM notifikasi WHERE status = 'unread'")
  ->fetch_assoc()['total'];

$notif_list = $conn->query("
  SELECT n.*, a.nama, a.foto
  FROM notifikasi n
  LEFT JOIN admin a ON n.pengirim_id = a.id
  ORDER BY n.created_at DESC
  LIMIT 5
");

/* =========================
   HAPUS NOTIFIKASI
========================= */
if (isset($_GET['hapus_notif'])) {
  $id = (int) $_GET['hapus_notif'];
  $stmt = $conn->prepare("DELETE FROM notifikasi WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->close();
  header("Location: ruangan.php");
  exit();
}

if (isset($_GET['hapus_semua'])) {
  $conn->query("DELETE FROM notifikasi");
  header("Location: ruangan.php");
  exit();
}

/* =========================
   KIRIM NOTIFIKASI
========================= */
if (isset($_POST['kirimNotif'])) {
  $pesan = $_POST['pesan'];
  $pengirim_id = $_SESSION['admin_id'] ?? null;

  $stmt = $conn->prepare("INSERT INTO notifikasi (pesan, pengirim_id, created_at, status) VALUES (?, ?, NOW(), 'unread')");
  $stmt->bind_param("si", $pesan, $pengirim_id);
  $stmt->execute();
  $stmt->close();
  header("Location: ruangan.php");
  exit();
}

$message = "";

/* =========================
   TAMBAH DATA RUANGAN
========================= */
if (isset($_POST["kirim"])) {
  $nama   = $_POST["nama"];
  $status = $_POST["status"];
  $detail = $_POST["detail"];
  $stok   = (int)$_POST["stok"];
  $foto   = null;

  if (!empty($_FILES["foto"]["name"])) {
    $target_dir = __DIR__ . "/../picture/upload/";
    if (!is_dir($target_dir)) {
      mkdir($target_dir, 0777, true);
    }

    $namaFileAsli   = basename($_FILES["foto"]["name"]);
    $namaFileBersih = preg_replace('/\s+/', '_', $namaFileAsli);
    $foto = time() . "_" . $namaFileBersih;

    $target_file = $target_dir . $foto;

    if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
      $message = '<div class="alert alert-danger mt-3">Upload foto gagal!</div>';
    }
  }

  $stmt = $conn->prepare("INSERT INTO produk (nama, status, foto, detail, stok) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("ssssi", $nama, $status, $foto, $detail, $stok);

  if ($stmt->execute()) {
    $message = '<div class="alert alert-success mt-3">Ruangan sukses ditambahkan!</div>';
  } else {
    $message = '<div class="alert alert-danger mt-3">Error: ' . htmlspecialchars($stmt->error) . '</div>';
  }
  $stmt->close();
}

/* =========================
   PENCARIAN RUANGAN
   (STATUS TAMPIL = otomatis berdasarkan booking,
    tapi TIDAK update DB)
========================= */
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($search != "") {
  $sql = "
    SELECT 
      p.*,
      CASE 
        WHEN EXISTS (
          SELECT 1 FROM booking b
          WHERE b.ruangan_id = p.id
            AND b.end > NOW()
        ) THEN 'Tidak Tersedia'
        ELSE p.status
      END AS status_tampil
    FROM produk p
    WHERE p.nama LIKE ?
    ORDER BY p.id DESC
  ";
  $stmt = $conn->prepare($sql);
  $like = "%".$search."%";
  $stmt->bind_param("s", $like);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
} else {
  $sql = "
    SELECT 
      p.*,
      CASE 
        WHEN EXISTS (
          SELECT 1 FROM booking b
          WHERE b.ruangan_id = p.id
            AND b.end > NOW()
        ) THEN 'Tidak Tersedia'
        ELSE p.status
      END AS status_tampil
    FROM produk p
    ORDER BY p.id DESC
  ";
  $result = $conn->query($sql);
}

$totalRuangan = $conn->query("SELECT COUNT(*) as total FROM produk")->fetch_assoc()['total'];
$totalStok    = $conn->query("SELECT SUM(stok) as total FROM produk")->fetch_assoc()['total'];

/* =============================
   DAFTAR AKUN UNTUK INVITE
============================= */
$currentUserId   = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : (int) ($_SESSION['admin_id'] ?? 0);
$currentUserType = isset($_SESSION['user_id']) ? 'user' : 'admin';

$inviteList = [];
$resInvite = $conn->query("
  SELECT id, nama, 'user' AS user_type FROM users
  UNION ALL
  SELECT id, nama, 'admin' AS user_type FROM admin
  ORDER BY nama
");
while ($r = $resInvite->fetch_assoc()) {
  if ((int)$r['id'] === $currentUserId && $r['user_type'] === $currentUserType) continue;
  $inviteList[] = $r;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ruangan - Meetme</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">

  <link rel="stylesheet" href="../assets/css/ruangan.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
</head>

<!-- =================== MODAL BOOKING RUANGAN =================== -->
<div class="modal fade" id="modalBooking" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content shadow-lg border-0 rounded-4">
      <form id="bookingForm" class="p-0">

        <div class="modal-header bg-primary text-white rounded-top-4">
          <h5 class="modal-title">
            <i class="bi bi-calendar-check me-2"></i> Booking Ruangan
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body p-4">
          <div id="bookingAlert" class="alert d-none mb-3"></div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Pemakai</label>
            <input type="text" class="form-control form-control-lg rounded-3"
              value="<?= htmlspecialchars($_SESSION['nama'] ?? ''); ?>" readonly>
          </div>

          <input type="hidden" id="modal_user_id"
            value="<?= isset($_SESSION['user_id']) ? $_SESSION['user_id'] : ($_SESSION['admin_id'] ?? ''); ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Ruangan</label>
            <input type="text" id="modal_nama_ruangan" class="form-control form-control-lg rounded-3" readonly>
            <input type="hidden" id="modal_ruangan_id">
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Nama Kegiatan / Keperluan</label>
            <input type="text" id="modal_title" class="form-control form-control-lg rounded-3"
              placeholder="Contoh: Rapat Proyek A" required>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Jumlah Peserta</label>
            <input type="number" id="modal_peserta" class="form-control form-control-lg rounded-3" min="1"
              placeholder="Masukkan jumlah peserta" required>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Invite Peserta (opsional)</label>

            <div class="invite-box border rounded-3 p-2" style="background-color:#f8f9fa;">
              <div class="d-flex align-items-center gap-2 mb-2">
                <input type="text" id="inviteSearch" class="form-control form-control-sm" placeholder="Cari nama...">

                <div class="form-check m-0">
                  <input class="form-check-input" type="checkbox" id="inviteSelectAll">
                  <label class="form-check-label small" for="inviteSelectAll">
                    Pilih semua
                  </label>
                </div>
              </div>

              <div class="invite-list" style="max-height: 200px; overflow-y:auto;">
                <?php foreach ($inviteList as $p): ?>
                  <div class="form-check invite-item mb-1">
                    <input class="form-check-input invite-checkbox" type="checkbox"
                      value="<?= $p['user_type'] . ':' . $p['id']; ?>"
                      id="invite_<?= $p['user_type'] . '_' . $p['id']; ?>">
                    <label class="form-check-label small" for="invite_<?= $p['user_type'] . '_' . $p['id']; ?>">
                      <?= htmlspecialchars($p['nama']); ?>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-text">Centang peserta yang ingin diundang. Gunakan kolom cari untuk mempermudah.</div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Tanggal Booking</label>
            <input type="text" id="modal_tanggal" class="form-control form-control-lg rounded-3"
              placeholder="Pilih tanggal" required>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Jam Mulai</label>
            <input type="text" id="modal_jam" class="form-control form-control-lg rounded-3" placeholder="Pilih jam..."
              required>
          </div>

        </div>

        <div class="modal-footer p-3">
          <button type="submit" class="btn btn-success w-100 py-2 rounded-3 fs-5">
            <i class="bi bi-check-circle me-2"></i> Booking Sekarang
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

<body>
  <div class="app-container">
    <div class="sidebar">
      <div class="sidebar-brand">
        <img src="../assets/image/Logo web.png" alt="Logo">
      </div>

      <div class="sidebar-profile" data-bs-toggle="modal" data-bs-target="#zoomProfile" style="cursor:pointer;">
        <img src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
          ? '../picture/gambar_admin/' . $_SESSION['foto']
          : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>" alt="Profile">
        <h5><?= htmlspecialchars($_SESSION['nama'] ?? ''); ?></h5>
        <small>
          <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?>
        </small>
      </div>

      <div class="sidebar-menu">
        <a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a>
        <a href="ruangan.php" class="active"><i class="bi bi-door-closed"></i> Ruangan</a>
        <a href="user.php"><i class="bi bi-people"></i> User</a>
        <a href="laporan.php"><i class="bi bi-graph-up"></i> Laporan</a>
      </div>
    </div>

    <div class="main-content">
      <div class="header">
        <div class="page-title">
          <h2>Selamat Datang, <br><?= htmlspecialchars($_SESSION['nama'] ?? ''); ?></h2>
          <p>Kelola ruangan meeting dengan mudah</p>
        </div>
        <div class="header-actions">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <form method="GET" action="">
              <input type="search" name="q" placeholder="Cari ruangan..." value="<?= htmlspecialchars($search) ?>">
            </form>
          </div>
        </div>
      </div>

      <?php if ($search != ""): ?>
        <div class="alert alert-info fade-in">
          Menampilkan hasil pencarian: <strong><?= htmlspecialchars($search); ?></strong>
        </div>
      <?php endif; ?>

      <?= $message; ?>

      <div class="content-card fade-in">
        <div class="card-header">
          <h5 class="card-title">Daftar Ruangan</h5>
          <button class="btn btn-success btn-icon" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah Ruangan
          </button>
        </div>

        <div class="card-body">
          <div class="table-container">
            <table class="table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Foto</th>
                  <th>Nama Ruangan</th>
                  <th>Status</th>
                  <th>Kapasitas</th>
                  <th>Detail</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td><?= $no++; ?></td>

                    <td>
                      <?php if (!empty($row["foto"])): ?>
                        <img src="../picture/upload/<?= rawurlencode($row["foto"]); ?>" class="room-image"
                          data-bs-toggle="modal" data-bs-target="#imageZoomModal"
                          onclick="document.getElementById('zoomedImage').src = this.src">
                      <?php else: ?>
                        <div class="room-image bg-light d-flex align-items-center justify-content-center">
                          <i class="bi bi-image text-secondary"></i>
                        </div>
                      <?php endif; ?>
                    </td>

                    <td><?= htmlspecialchars($row["nama"]); ?></td>

                    <td>
                      <?php if ($row["status_tampil"] == "Tersedia"): ?>
                        <span class="status-badge bg-success-light">Tersedia</span>
                      <?php else: ?>
                        <span class="status-badge bg-danger-light">Tidak Tersedia</span>
                      <?php endif; ?>
                    </td>

                    <td><?= htmlspecialchars($row["stok"]); ?></td>

                    <td style="max-width: 200px;" class="text-truncate" title="<?= htmlspecialchars($row["detail"]); ?>">
                      <?= htmlspecialchars($row["detail"]); ?>
                    </td>

                    <td>
                      <div class="action-buttons">
                        <?php if ($row["status_tampil"] == "Tersedia"): ?>
                          <button class="btn btn-primary btn-sm btn-icon" data-bs-toggle="modal"
                            data-bs-target="#modalBooking"
                            data-id="<?= $row['id']; ?>"
                            data-nama="<?= htmlspecialchars($row['nama']); ?>">
                            <i class="bi bi-calendar2-check"></i> Booking
                          </button>
                        <?php else: ?>
                          <button class="btn btn-secondary btn-sm btn-icon" disabled style="cursor:not-allowed;">
                            <i class="bi bi-x-circle"></i> Tidak Tersedia
                          </button>
                        <?php endif; ?>

                        <a href="edit_ruangan.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm btn-icon">
                          <i class="bi bi-pencil-square"></i>
                        </a>

                        <a href="hapus_ruangan.php?id=<?= $row['id']; ?>" class="btn btn-danger btn-sm btn-icon"
                          onclick="return confirm('Yakin hapus ruangan ini?')">
                          <i class="bi bi-trash"></i>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Modal Tambah Ruangan -->
  <div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTambahLabel">Tambah Ruangan Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="nama" class="form-label">Nama Ruangan</label>
                <input type="text" class="form-control" id="nama" name="nama" required>
              </div>
              <div class="col-md-6 mb-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status" required>
                  <option value="Tersedia">Tersedia</option>
                  <option value="Tidak Tersedia">Tidak Tersedia</option>
                </select>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="stok" class="form-label">Kapasitas</label>
                <input type="number" class="form-control" id="stok" name="stok" min="1" required>
              </div>
              <div class="col-md-6 mb-3">
                <label for="foto" class="form-label">Foto Ruangan</label>
                <input type="file" class="form-control" id="foto" name="foto" accept="image/*"
                  onchange="previewImage(event)">
              </div>
            </div>

            <div class="mb-3">
              <label for="detail" class="form-label">Detail</label>
              <textarea class="form-control" id="detail" name="detail" rows="3"></textarea>
            </div>

            <img id="preview" class="image-preview">
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="kirim" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Zoom Gambar Ruangan -->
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

  <!-- Modal Zoom Profile -->
  <div class="modal fade" id="zoomProfile" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Profil Admin</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <img src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
            ? '../picture/gambar_admin/' . $_SESSION['foto']
            : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>" alt="Profile"
            class="img-fluid rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
          <h5><?= htmlspecialchars($_SESSION['nama'] ?? ''); ?></h5>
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

  <!-- JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="../assets/js/ruangan_admin.js"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const inviteSearch = document.getElementById('inviteSearch');
      const inviteItems = document.querySelectorAll('.invite-item');
      const selectAll = document.getElementById('inviteSelectAll');

      if (inviteSearch) {
        inviteSearch.addEventListener('keyup', function () {
          const q = this.value.toLowerCase();
          inviteItems.forEach(item => {
            const name = item.textContent.toLowerCase();
            item.style.display = name.includes(q) ? '' : 'none';
          });
        });
      }

      if (selectAll) {
        selectAll.addEventListener('change', function () {
          const checked = this.checked;
          document.querySelectorAll('.invite-checkbox').forEach(cb => {
            cb.checked = checked;
          });
        });
      }
    });

    function previewImage(event) {
      const img = document.getElementById('preview');
      if (event.target.files && event.target.files[0]) {
        img.src = URL.createObjectURL(event.target.files[0]);
        img.style.display = 'block';
      } else {
        img.style.display = 'none';
      }
    }
  </script>
</body>
</html>
