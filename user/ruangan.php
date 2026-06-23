<?php
session_start();
require __DIR__ . "/../config/config.php";

// =========================
// CEK LOGIN USER
// =========================
if (!isset($_SESSION['user_id'])) {
  header("Location: ../auth/login.php");
  exit();
}

if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}

$currentUserId = (int) $_SESSION['user_id'];
$message = "";

/* =========================
   NOTIFIKASI (opsional)
   ========================= */
$notif_count = 0;
$notif_list = false;

$qc = $conn->query("SELECT COUNT(*) AS total FROM notifikasi WHERE status = 'unread'");
if ($qc) $notif_count = (int)($qc->fetch_assoc()['total'] ?? 0);

$notif_list = $conn->query("SELECT * FROM notifikasi ORDER BY created_at DESC LIMIT 5");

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

if (isset($_POST['kirimNotif'])) {
  $pesan = $_POST['pesan'];
  $stmt = $conn->prepare("
    INSERT INTO notifikasi (pesan, created_at, status) 
    VALUES (?, NOW(), 'unread')
  ");
  $stmt->bind_param("s", $pesan);
  $stmt->execute();
  $stmt->close();
  header("Location: ruangan.php");
  exit();
}

/* =========================
   TAMBAH DATA RUANGAN (opsional)
   ========================= */
if (isset($_POST["kirim"])) {
  $nama   = trim($_POST["nama"] ?? "");
  $status = trim($_POST["status"] ?? "Tersedia");
  $detail = trim($_POST["detail"] ?? "");
  $stok   = (int)($_POST["stok"] ?? 0);
  $foto   = null;

  if (!empty($_FILES["foto"]["name"])) {
    $target_dir = __DIR__ . "/../picture/upload/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    $namaFileAsli  = basename($_FILES["foto"]["name"]);
    $namaFileBersih = preg_replace('/\s+/', '_', $namaFileAsli);
    $foto = time() . "_" . $namaFileBersih;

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
    $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars($stmt->error) . '</div>';
  }
  $stmt->close();
}

/* =========================
   SEARCH RUANGAN
   - p.status = status manual admin
   - status_booking = dipakai sekarang? (NOW between start/end)
   - status_final = gabungan (manual override)
   ========================= */
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

$sqlBase = "
  SELECT 
    p.*,
    CASE 
      WHEN EXISTS (
        SELECT 1 FROM booking b
        WHERE b.ruangan_id = p.id
          AND b.`end` > NOW()
      ) THEN 'Tidak Tersedia'
      ELSE 'Tersedia'
    END AS status_booking
  FROM produk p
";


if ($search !== "") {
  $sql = $sqlBase . " WHERE p.nama LIKE ? ORDER BY p.id DESC";
  $stmt = $conn->prepare($sql);
  $like = "%" . $search . "%";
  $stmt->bind_param("s", $like);
  $stmt->execute();
  $result = $stmt->get_result();
  $stmt->close();
} else {
  $sql = $sqlBase . " ORDER BY p.id DESC";
  $result = $conn->query($sql);
  if (!$result) die("SQL error: " . $conn->error);
}

/* =========================
   DAFTAR SEMUA AKUN UNTUK INVITE
   ========================= */
$inviteAllRes = $conn->query("
  SELECT id, nama, 'user' AS user_type
  FROM users
  WHERE id != {$currentUserId}
  UNION ALL
  SELECT id, nama, 'admin' AS user_type
  FROM admin
  ORDER BY nama
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ruangan - Meetme (User)</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">

  <link rel="stylesheet" href="../assets/css/ruangan.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
</head>

<body>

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
              value="<?= htmlspecialchars($_SESSION['nama']); ?>" readonly>
          </div>

          <input type="hidden" id="modal_user_id" value="<?= $currentUserId; ?>">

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

          <!-- Invite -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Invite Peserta (opsional)</label>

            <div class="border rounded-3 p-2 invite-box" style="background-color:#f8f9fa;">
              <div class="d-flex align-items-center gap-2 mb-2">
                <input type="text" id="inviteSearch" class="form-control form-control-sm" placeholder="Cari nama...">
                <div class="form-check m-0">
                  <input class="form-check-input" type="checkbox" id="inviteSelectAll">
                  <label class="form-check-label small" for="inviteSelectAll">Pilih semua</label>
                </div>
              </div>

              <div class="invite-list" style="max-height: 220px; overflow-y:auto;">
                <?php if ($inviteAllRes): ?>
                  <?php while ($p = $inviteAllRes->fetch_assoc()): ?>
                    <div class="form-check invite-item mb-1">
                      <input class="form-check-input invite-checkbox" type="checkbox"
                        id="invite_<?= $p['user_type'] . '_' . $p['id']; ?>"
                        value="<?= $p['user_type'] . ':' . $p['id']; ?>">
                      <label class="form-check-label small" for="invite_<?= $p['user_type'] . '_' . $p['id']; ?>">
                        <?= htmlspecialchars($p['nama']); ?>
                      </label>
                    </div>
                  <?php endwhile; ?>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-text">Centang peserta yang ingin diundang. Kosongkan jika rapat pribadi.</div>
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

<div class="app-container">
  <div class="sidebar">
    <div class="sidebar-brand">
      <img src="../assets/image/Logo web.png" alt="Logo">
    </div>

    <div class="sidebar-profile" data-bs-toggle="modal" data-bs-target="#zoomProfile" style="cursor:pointer;">
      <img
        src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
              ? '../picture/gambar_user/' . $_SESSION['foto']
              : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
        alt="Profile">
      <h5><?= htmlspecialchars($_SESSION['nama']); ?></h5>
      <small><?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?></small>
    </div>

    <div class="sidebar-menu">
      <a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a>
      <a href="ruangan.php" class="active"><i class="bi bi-door-closed"></i> Ruangan</a>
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
            <input type="search" name="q" placeholder="Cari ruangan..." value="<?= htmlspecialchars($search) ?>">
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
              <?php
              $no = 1;
              while ($row = $result->fetch_assoc()):
                // status gabungan (1 status)
                // - kalau admin set Tidak Tersedia -> override
                // - kalau admin set Tersedia -> ikut status booking sekarang
                $statusFinal = ($row['status'] === 'Tidak Tersedia')
                  ? 'Tidak Tersedia'
                  : $row['status_booking'];

                $bolehBooking = ($statusFinal === 'Tersedia');
              ?>
                <tr>
                  <td><?= $no++; ?></td>

                  <td>
                    <?php if (!empty($row["foto"])): ?>
                      <img src="../picture/upload/<?= htmlspecialchars($row["foto"]); ?>" class="room-image"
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
                    <?php if ($statusFinal === "Tersedia"): ?>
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
                      <?php if ($bolehBooking): ?>
                        <button class="btn btn-primary btn-sm btn-icon"
                          data-bs-toggle="modal" data-bs-target="#modalBooking"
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

<!-- MODAL TAMBAH RUANGAN -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Ruangan Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form method="POST" action="" enctype="multipart/form-data">
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Nama Ruangan</label>
              <input type="text" class="form-control" name="nama" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Status</label>
              <select class="form-select" name="status" required>
                <option value="Tersedia">Tersedia</option>
                <option value="Tidak Tersedia">Tidak Tersedia</option>
              </select>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Kapasitas</label>
              <input type="number" class="form-control" name="stok" min="1" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Foto Ruangan</label>
              <input type="file" class="form-control" name="foto" accept="image/*">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Detail</label>
            <textarea class="form-control" name="detail" rows="3"></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="kirim" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Profil User -->
<div class="modal fade" id="zoomProfile" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Profil User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img
          src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
                ? '../picture/gambar_user/' . $_SESSION['foto']
                : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
          alt="Profile" class="img-fluid rounded-circle mb-3"
          style="width: 150px; height: 150px; object-fit: cover;">
        <h5><?= htmlspecialchars($_SESSION['nama']); ?></h5>
        <p class="text-muted">
          <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?>
        </p>
        <a href="edit_profile_user.php?from=<?= urlencode($_SERVER['REQUEST_URI']); ?>"
            class="btn btn-primary btn-sm">
            Edit Profil
          </a>
      </div>
    </div>
  </div>
</div>

<!-- Modal Zoom Gambar Ruangan -->
<div class="modal fade" id="imageZoomModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-transparent border-0">
      <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
        data-bs-dismiss="modal"></button>
      <div class="modal-body text-center">
        <img src="" alt="Zoomed Image" class="img-fluid rounded" id="zoomedImage" style="max-height: 80vh;">
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
  flatpickr("#modal_tanggal", {
    dateFormat: "Y-m-d",
    minDate: "today",
    altInput: true,
    altFormat: "l, d F Y"
  });

  flatpickr("#modal_jam", {
    enableTime: true,
    noCalendar: true,
    dateFormat: "H:i",
    time_24hr: true,
    minuteIncrement: 1
  });

  const bookingModal = document.getElementById('modalBooking');
  if (bookingModal) {
    bookingModal.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      const ruanganId = button.getAttribute('data-id');
      const ruanganNama = button.getAttribute('data-nama');

      document.getElementById('modal_ruangan_id').value = ruanganId;
      document.getElementById('modal_nama_ruangan').value = ruanganNama;

      document.getElementById('modal_title').value = '';
      document.getElementById('modal_peserta').value = '';
      document.getElementById('modal_tanggal').value = '';
      document.getElementById('modal_jam').value = '';

      document.querySelectorAll(".invite-checkbox").forEach(cb => cb.checked = false);
      const selectAll = document.getElementById('inviteSelectAll');
      if (selectAll) selectAll.checked = false;

      const alertBox = document.getElementById('bookingAlert');
      alertBox.classList.add('d-none');
      alertBox.innerHTML = '';
    });
  }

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
        if (cb.closest('.invite-item').style.display !== 'none') cb.checked = checked;
      });
    });
  }

  document.getElementById('bookingForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const userId = document.getElementById('modal_user_id').value;
    const roomId = document.getElementById('modal_ruangan_id').value;
    const title = document.getElementById('modal_title').value;
    const peserta = document.getElementById('modal_peserta').value;
    const tanggal = document.getElementById('modal_tanggal').value;
    const jamMulai = document.getElementById('modal_jam').value;

    const alertBox = document.getElementById('bookingAlert');

    let invitedIds = [];
    document.querySelectorAll(".invite-checkbox:checked").forEach(cb => invitedIds.push(cb.value));

    if (!roomId || !title || !peserta || !tanggal || !jamMulai) {
      alertBox.className = 'alert alert-danger mb-3';
      alertBox.classList.remove('d-none');
      alertBox.innerHTML = 'Harap lengkapi semua data booking.';
      return;
    }

    const payload = {
      user_id: userId,
      ruangan_id: roomId,
      title: title,
      peserta: peserta,
      tanggal: tanggal,
      jam: jamMulai,
      invited_ids: invitedIds
    };

    try {
      const response = await fetch("../admin/booking.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      });

      const result = await response.json();

      if (response.ok && result.status === "success") {
        alertBox.className = 'alert alert-success mb-3';
        alertBox.classList.remove('d-none');
        alertBox.innerHTML = result.message || 'Booking berhasil disimpan.';
        setTimeout(() => window.location.reload(), 800);
      } else {
        alertBox.className = 'alert alert-danger mb-3';
        alertBox.classList.remove('d-none');
        alertBox.innerHTML = result.message || 'Booking gagal.';
      }
    } catch (err) {
      console.error(err);
      alertBox.className = 'alert alert-danger mb-3';
      alertBox.classList.remove('d-none');
      alertBox.innerHTML = 'Terjadi kesalahan saat menyimpan booking.';
    }
  });
});
</script>

</body>
</html>
