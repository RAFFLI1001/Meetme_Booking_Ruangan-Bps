<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}

/* ============ CEK ADMIN LOGIN ============ */
if (!isset($_SESSION['admin_id'])) {
  header("Location: ../auth/login.php");
  exit();
}

$adminId = (int) $_SESSION['admin_id'];

/* ============ AMBIL ID USER YANG MAU DILIHAT ============ */
if (!isset($_GET['id_user'])) {
  header("Location: user.php");
  exit();
}
$userId = (int) $_GET['id_user'];

/* ============ AMBIL DATA USERNYA ============ */
$stmtUser = $conn->prepare("SELECT id, nama, jabatan, foto FROM users WHERE id = ?");
$stmtUser->bind_param("i", $userId);
$stmtUser->execute();
$resUser = $stmtUser->get_result();
$userData = $resUser->fetch_assoc();
$stmtUser->close();

if (!$userData) {
  die("User tidak ditemukan.");
}

/* ================= NOTIFIKASI (ADMIN) ================== */
$notif_count = $conn->query("SELECT COUNT(*) as total FROM notifikasi WHERE status = 'unread'")
  ->fetch_assoc()['total'];

$notif_list = $conn->query("
  SELECT n.*, a.nama, a.foto 
  FROM notifikasi n
  LEFT JOIN admin a ON n.pengirim_id = a.id
  ORDER BY n.created_at DESC
  LIMIT 5
");

/* ================= PENCARIAN ================== */
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

/* ==========================
   KONDISI: BOOKING MILIK USER
   ATAU BOOKING UNDANGAN (INVITE)
========================== */
$bookingConditionSql = "
  (
    b.user_id = ?
    OR EXISTS (
      SELECT 1
      FROM booking_invite bi
      WHERE bi.booking_id = b.id
        AND bi.user_id = ?
        AND bi.user_type = 'user'
    )
  )
";

/* ================= DATA GRAFIK ================== */

/* === HARI INI === */
$sqlHari = "
  SELECT DATE(b.start) AS periode, COUNT(DISTINCT b.id) AS total
  FROM booking b
  WHERE DATE(b.start) = CURDATE()
    AND $bookingConditionSql
  GROUP BY DATE(b.start)
";
$stmtHari = $conn->prepare($sqlHari);
$stmtHari->bind_param("ii", $userId, $userId);
$stmtHari->execute();
$resHari = $stmtHari->get_result();

$labelsHari = [];
$valuesHari = [];
while ($row = $resHari->fetch_assoc()) {
  $labelsHari[] = $row['periode'];
  $valuesHari[] = (int) $row['total'];
}
$stmtHari->close();

/* === BULAN INI === */
$sqlBulan = "
  SELECT DATE(b.start) AS periode, COUNT(DISTINCT b.id) AS total
  FROM booking b
  WHERE MONTH(b.start) = MONTH(NOW())
    AND YEAR(b.start)  = YEAR(NOW())
    AND $bookingConditionSql
  GROUP BY DATE(b.start)
  ORDER BY DATE(b.start)
";
$stmtBulan = $conn->prepare($sqlBulan);
$stmtBulan->bind_param("ii", $userId, $userId);
$stmtBulan->execute();
$resBulan = $stmtBulan->get_result();

$labelsBulan = [];
$valuesBulan = [];
while ($row = $resBulan->fetch_assoc()) {
  $labelsBulan[] = $row['periode'];
  $valuesBulan[] = (int) $row['total'];
}
$stmtBulan->close();

/* === TAHUN INI === */
$sqlTahun = "
  SELECT MONTH(b.start) AS periode, COUNT(DISTINCT b.id) AS total
  FROM booking b
  WHERE YEAR(b.start) = YEAR(NOW())
    AND $bookingConditionSql
  GROUP BY MONTH(b.start)
  ORDER BY MONTH(b.start)
";
$stmtTahun = $conn->prepare($sqlTahun);
$stmtTahun->bind_param("ii", $userId, $userId);
$stmtTahun->execute();
$resTahun = $stmtTahun->get_result();

$namaBulan = [
  1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
  7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$labelsTahun = [];
$valuesTahun = [];
while ($row = $resTahun->fetch_assoc()) {
  $bulanNum = (int) $row['periode'];
  $labelsTahun[] = $namaBulan[$bulanNum] ?? (string)$bulanNum;
  $valuesTahun[] = (int) $row['total'];
}
$stmtTahun->close();

/* ================== RIWAYAT BOOKING (USER INI + INVITE) ====================== */
if ($search !== "") {
  $sqlTable = "
    SELECT 
      b.*,
      u.nama AS nama_pemesan,
      p.nama AS nama_ruangan,
      p.foto AS foto_ruangan
    FROM booking b
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN produk p ON p.id = b.ruangan_id
    WHERE
      $bookingConditionSql
      AND (
        p.nama LIKE ?
        OR u.nama LIKE ?
        OR b.title LIKE ?
      )
    ORDER BY b.start DESC
  ";
  $stmt = $conn->prepare($sqlTable);
  $like = "%" . $search . "%";
  $stmt->bind_param("iisss", $userId, $userId, $like, $like, $like);
  $stmt->execute();
  $hasilTable = $stmt->get_result();
  $stmt->close();
} else {
  $sqlTable = "
    SELECT 
      b.*,
      u.nama AS nama_pemesan,
      p.nama AS nama_ruangan,
      p.foto AS foto_ruangan
    FROM booking b
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN produk p ON p.id = b.ruangan_id
    WHERE
      $bookingConditionSql
    ORDER BY b.start DESC
  ";
  $stmt = $conn->prepare($sqlTable);
  $stmt->bind_param("ii", $userId, $userId);
  $stmt->execute();
  $hasilTable = $stmt->get_result();
  $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan User - <?= htmlspecialchars($userData['nama']); ?> - Meetme</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../assets/css/laporan.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
<div class="app-container">

  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-brand">
      <img src="../assets/image/Logo web.png" alt="Logo">
    </div>

    <div class="sidebar-profile" data-bs-toggle="modal" data-bs-target="#zoomProfile" style="cursor:pointer;">
      <img
        src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
          ? '../picture/gambar_admin/' . $_SESSION['foto']
          : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
        class="rounded-circle" style="width:80px; height:80px; object-fit:cover;">
      <h5><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></h5>
      <small><?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?></small>
    </div>

    <div class="sidebar-menu">
      <a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a>
      <a href="ruangan.php"><i class="bi bi-door-closed"></i> Ruangan</a>
      <a href="user.php" class="active"><i class="bi bi-people"></i> User</a>
      <a href="laporan.php"><i class="bi bi-graph-up"></i> Laporan</a>
    </div>
  </div>

  <!-- MAIN CONTENT -->
  <div class="main-content">

    <div class="header">
      <div class="page-title">
        <h2>Laporan User</h2>
        <p><?= htmlspecialchars($userData['nama']); ?> (<?= htmlspecialchars($userData['jabatan'] ?? ''); ?>)</p>
      </div>

      
    </div>

    <?php if ($search != ""): ?>
      <div class="alert alert-info fade-in mt-3">
        Menampilkan hasil pencarian: <strong><?= htmlspecialchars($search); ?></strong>
      </div>
    <?php endif; ?>

    <!-- KARTU GRAFIK -->
    <div class="card p-3 mt-3 mb-3">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="mb-0">Grafik Booking (Termasuk Undangan)</h5>

        <div class="d-flex align-items-center gap-2">
          <ul class="nav nav-pills" id="modeTabs">
            <li class="nav-item"><button class="nav-link active" data-mode="hari" type="button">Harian</button></li>
            <li class="nav-item"><button class="nav-link" data-mode="bulan" type="button">Bulanan</button></li>
            <li class="nav-item"><button class="nav-link" data-mode="tahun" type="button">Tahunan</button></li>
          </ul>
          <select id="chartTypeSelect" class="form-select form-select-sm" style="width:auto;">
            <option value="line">Grafik Garis</option>
            <option value="bar">Diagram Batang</option>
            <option value="doughnut">Diagram Pie</option>
          </select>
        </div>
      </div>

      <canvas id="bookingChart" width="400" height="250" style="display:block; margin:0 auto;"></canvas>
    </div>

    <!-- TABEL RIWAYAT BOOKING -->
    <div class="card p-3 mt-3">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="mb-0">Riwayat Booking (Milik + Undangan)</h5>

        <div class="export-actions">
  <a href="laporan_export_excel.php?<?= $exportQuery ?>" class="btn-export excel">
    <i class="bi bi-file-earmark-excel"></i> Excel
  </a>

  <a href="laporan_export_pdf.php?<?= $exportQuery ?>" class="btn-export pdf">
    <i class="bi bi-file-earmark-pdf"></i> PDF
  </a>

  <a href="laporan_export_word.php?<?= $exportQuery ?>" class="btn-export word">
    <i class="bi bi-file-earmark-word"></i> Word
  </a>

</div>
      </div>

      <table class="table table-striped">
        <thead>
          <tr>
            <th>No</th>
            <th>Foto</th>
            <th>Nama Ruangan</th>
            <th>Keperluan</th>
            <th>Hari/Tanggal</th>
            <th>Jam</th>
            <th>Notulen</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $no = 1;
          while ($row = $hasilTable->fetch_assoc()):
        ?>
          <tr>
            <td><?= $no++ ?></td>

            <td>
              <?php if (!empty($row['foto_ruangan'])) : ?>
                <img src="../picture/upload/<?= htmlspecialchars($row['foto_ruangan']); ?>"
                     width="50" height="40" style="object-fit:cover;">
              <?php else: ?>
                <span class="text-muted">-</span>
              <?php endif; ?>
            </td>

            <td><?= htmlspecialchars($row['nama_ruangan']); ?></td>
            <td><?= htmlspecialchars($row['title']); ?></td>

            <td><?= date("l, d F Y", strtotime($row['start'])) ?></td>
            <td><?= date("H:i", strtotime($row['start'])) ?> - <?= date("H:i", strtotime($row['end'])) ?></td>

            <td>
              <?php if (!empty($row['notulen'])): ?>
                <a href="../uploads/notulen/<?= htmlspecialchars($row['notulen']); ?>"
                   class="btn btn-success btn-sm" target="_blank">
                  <i class="bi bi-file-earmark-check"></i> Lihat
                </a>
              <?php else: ?>
                <button class="btn btn-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#modalNotulen"
                        data-id="<?= $row['id']; ?>">
                  <i class="bi bi-upload"></i> Upload
                </button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>

        <?php if ($no === 1): ?>
          <tr>
            <td colspan="7" class="text-center text-muted">Belum ada riwayat booking</td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div><!-- /main-content -->
</div><!-- /app-container -->

<!-- MODAL UPLOAD NOTULEN -->
<div class="modal fade" id="modalNotulen" tabindex="-1">
  <div class="modal-dialog">
    <form action="upload_notulen.php" method="POST" enctype="multipart/form-data">
      <div class="modal-content">

        <div class="modal-header">
          <h5 class="modal-title">Upload Notulen</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <input type="hidden" name="booking_id" id="notulen_booking_id">

          <label class="form-label">File Notulen (PDF/DOC/DOCX)</label>
          <input type="file" name="notulen" class="form-control" required accept=".pdf,.doc,.docx">
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Upload</button>
        </div>

      </div>
    </form>
  </div>
</div>

<!-- MODAL PROFIL ADMIN -->
<div class="modal fade" id="zoomProfile" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Profil Admin</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <img
          src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
            ? '../picture/gambar_admin/' . $_SESSION['foto']
            : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
          class="img-fluid rounded-circle mb-3"
          style="width: 150px; height: 150px; object-fit: cover;">

        <h5><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></h5>
        <p class="text-muted"><?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Tidak ada jabatan'; ?></p>

        <a href="edit_profile.php?from=<?= urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-primary btn-sm">
          Edit Profil
        </a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Isi booking_id ke modal notulen -->
<script>
  document.addEventListener("DOMContentLoaded", () => {
    const modalNotulen = document.getElementById("modalNotulen");
    if (!modalNotulen) return;

    modalNotulen.addEventListener("show.bs.modal", function (event) {
      const button = event.relatedTarget;
      const id = button.getAttribute("data-id");
      document.getElementById("notulen_booking_id").value = id;
    });
  });
</script>

<!-- Chart.js -->
<script>
  const dataHari = { labels: <?= json_encode($labelsHari); ?>, values: <?= json_encode($valuesHari); ?> };
  const dataBulan = { labels: <?= json_encode($labelsBulan); ?>, values: <?= json_encode($valuesBulan); ?> };
  const dataTahun = { labels: <?= json_encode($labelsTahun); ?>, values: <?= json_encode($valuesTahun); ?> };

  const dataSets = { hari: dataHari, bulan: dataBulan, tahun: dataTahun };

  let currentMode = 'hari';
  let currentType = 'line';
  let chartInstance = null;

  function getSafeData(labels, values) {
    if (!labels || labels.length === 0) return { labels: ['Tidak ada data'], values: [0] };
    return { labels, values };
  }

  function renderChart() {
    const ctx = document.getElementById('bookingChart').getContext('2d');
    const dataset = dataSets[currentMode] || { labels: [], values: [] };
    const safe = getSafeData(dataset.labels, dataset.values);

    if (chartInstance) chartInstance.destroy();

    chartInstance = new Chart(ctx, {
      type: currentType,
      data: {
        labels: safe.labels,
        datasets: [{
          label: 'Jumlah Booking',
          data: safe.values,
          borderWidth: 2,
          borderColor: '#2563eb',
          backgroundColor: currentType === 'doughnut'
            ? 'rgba(37, 99, 235, .6)'
            : 'rgba(37, 99, 235, .25)',
          tension: 0.3,
          fill: currentType === 'line'
        }]
      },
      options: {
        responsive: true,
        scales: (currentType === 'doughnut') ? {} : {
          y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
      }
    });
  }

  document.querySelectorAll('#modeTabs .nav-link').forEach(btn => {
    btn.addEventListener('click', function () {
      document.querySelectorAll('#modeTabs .nav-link').forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      currentMode = this.getAttribute('data-mode');
      renderChart();
    });
  });

  document.getElementById('chartTypeSelect').addEventListener('change', function () {
    currentType = this.value;
    renderChart();
  });

  window.addEventListener('load', renderChart);
</script>

</body>
</html>
