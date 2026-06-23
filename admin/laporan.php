<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}

/* ================= CEK ADMIN LOGIN ================== */
if (!isset($_SESSION['admin_id'])) {
  header("Location: ../auth/login.php");
  exit();
}

$adminId = (int)$_SESSION['admin_id'];

/* ================= MODE LAPORAN ================= */
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'all') ? 'all' : 'me';

/* ================= FILTER ASAL RUANGAN (users.asal_ruangan) ================= */
$asalRuangan = isset($_GET['asal_ruangan']) ? trim($_GET['asal_ruangan']) : '';
if ($asalRuangan === 'all') $asalRuangan = '';

/* ================= DATA DROPDOWN ASAL RUANGAN (AMBIL DARI USERS SAJA) ================= */
$asalList = [];
$sqlAsal = "
  SELECT DISTINCT asal_ruangan AS asal
  FROM users
  WHERE asal_ruangan IS NOT NULL AND asal_ruangan <> ''
  ORDER BY asal ASC
";
$resAsal = $conn->query($sqlAsal);
if ($resAsal) {
  while ($r = $resAsal->fetch_assoc()) {
    $asalList[] = $r['asal'];
  }
}

/* ================= DATA GRAFIK ================== */

/* === HARI INI === */
if ($mode === 'me') {
  $sqlHari = "
    SELECT DATE(b.start) AS periode, COUNT(DISTINCT b.id) AS total
    FROM booking b
    LEFT JOIN booking_invite bi 
      ON bi.booking_id = b.id 
     AND bi.user_type = 'admin'
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN admin a ON a.id = b.user_id
    WHERE DATE(b.start) = CURDATE()
      AND (b.user_id = ? OR bi.user_id = ?)
  ";
  if ($asalRuangan !== '') {
    $sqlHari .= " AND u.asal_ruangan = ? ";
  }
  $sqlHari .= " GROUP BY DATE(b.start) ";

  $stmtHari = $conn->prepare($sqlHari);
  if ($asalRuangan !== '') {
    $stmtHari->bind_param("iis", $adminId, $adminId, $asalRuangan);
  } else {
    $stmtHari->bind_param("ii", $adminId, $adminId);
  }
  $stmtHari->execute();
  $resHari = $stmtHari->get_result();
  $stmtHari->close();
} else {
  $sqlHari = "
    SELECT DATE(b.start) AS periode, COUNT(DISTINCT b.id) AS total
    FROM booking b
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN admin a ON a.id = b.user_id
    WHERE DATE(b.start) = CURDATE()
  ";
  if ($asalRuangan !== '') {
    $sqlHari .= " AND u.asal_ruangan = ? ";
  }
  $sqlHari .= " GROUP BY DATE(b.start) ";

  if ($asalRuangan !== '') {
    $stmtHari = $conn->prepare($sqlHari);
    $stmtHari->bind_param("s", $asalRuangan);
    $stmtHari->execute();
    $resHari = $stmtHari->get_result();
    $stmtHari->close();
  } else {
    $resHari = $conn->query($sqlHari);
  }
}

$labelsHari = [];
$valuesHari = [];
while ($row = $resHari->fetch_assoc()) {
  $labelsHari[] = $row['periode'];
  $valuesHari[] = (int)$row['total'];
}

/* === BULAN INI === */
if ($mode === 'me') {
  $sqlBulan = "
    SELECT DATE(b.start) AS periode, COUNT(DISTINCT b.id) AS total
    FROM booking b
    LEFT JOIN booking_invite bi 
      ON bi.booking_id = b.id
     AND bi.user_type = 'admin'
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN admin a ON a.id = b.user_id
    WHERE MONTH(b.start) = MONTH(NOW())
      AND YEAR(b.start)  = YEAR(NOW())
      AND (b.user_id = ? OR bi.user_id = ?)
  ";
  if ($asalRuangan !== '') {
    $sqlBulan .= " AND u.asal_ruangan = ? ";
  }
  $sqlBulan .= "
    GROUP BY DATE(b.start)
    ORDER BY DATE(b.start)
  ";

  $stmtBulan = $conn->prepare($sqlBulan);
  if ($asalRuangan !== '') {
    $stmtBulan->bind_param("iis", $adminId, $adminId, $asalRuangan);
  } else {
    $stmtBulan->bind_param("ii", $adminId, $adminId);
  }
  $stmtBulan->execute();
  $resBulan = $stmtBulan->get_result();
  $stmtBulan->close();
} else {
  $sqlBulan = "
    SELECT DATE(b.start) AS periode, COUNT(DISTINCT b.id) AS total
    FROM booking b
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN admin a ON a.id = b.user_id
    WHERE MONTH(b.start) = MONTH(NOW())
      AND YEAR(b.start)  = YEAR(NOW())
  ";
  if ($asalRuangan !== '') {
    $sqlBulan .= " AND u.asal_ruangan = ? ";
  }
  $sqlBulan .= "
    GROUP BY DATE(b.start)
    ORDER BY DATE(b.start)
  ";

  if ($asalRuangan !== '') {
    $stmtBulan = $conn->prepare($sqlBulan);
    $stmtBulan->bind_param("s", $asalRuangan);
    $stmtBulan->execute();
    $resBulan = $stmtBulan->get_result();
    $stmtBulan->close();
  } else {
    $resBulan = $conn->query($sqlBulan);
  }
}

$labelsBulan = [];
$valuesBulan = [];
while ($row = $resBulan->fetch_assoc()) {
  $labelsBulan[] = $row['periode'];
  $valuesBulan[] = (int)$row['total'];
}

/* === TAHUN INI === */
if ($mode === 'me') {
  $sqlTahun = "
    SELECT MONTH(b.start) AS periode, COUNT(DISTINCT b.id) AS total
    FROM booking b
    LEFT JOIN booking_invite bi 
      ON bi.booking_id = b.id
     AND bi.user_type = 'admin'
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN admin a ON a.id = b.user_id
    WHERE YEAR(b.start) = YEAR(NOW())
      AND (b.user_id = ? OR bi.user_id = ?)
  ";
  if ($asalRuangan !== '') {
    $sqlTahun .= " AND u.asal_ruangan = ? ";
  }
  $sqlTahun .= "
    GROUP BY MONTH(b.start)
    ORDER BY MONTH(b.start)
  ";

  $stmtTahun = $conn->prepare($sqlTahun);
  if ($asalRuangan !== '') {
    $stmtTahun->bind_param("iis", $adminId, $adminId, $asalRuangan);
  } else {
    $stmtTahun->bind_param("ii", $adminId, $adminId);
  }
  $stmtTahun->execute();
  $resTahun = $stmtTahun->get_result();
  $stmtTahun->close();
} else {
  $sqlTahun = "
    SELECT MONTH(b.start) AS periode, COUNT(DISTINCT b.id) AS total
    FROM booking b
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN admin a ON a.id = b.user_id
    WHERE YEAR(b.start) = YEAR(NOW())
  ";
  if ($asalRuangan !== '') {
    $sqlTahun .= " AND u.asal_ruangan = ? ";
  }
  $sqlTahun .= "
    GROUP BY MONTH(b.start)
    ORDER BY MONTH(b.start)
  ";

  if ($asalRuangan !== '') {
    $stmtTahun = $conn->prepare($sqlTahun);
    $stmtTahun->bind_param("s", $asalRuangan);
    $stmtTahun->execute();
    $resTahun = $stmtTahun->get_result();
    $stmtTahun->close();
  } else {
    $resTahun = $conn->query($sqlTahun);
  }
}

$namaBulan = [
  1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
       'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
];

$labelsTahun = [];
$valuesTahun = [];
while ($row = $resTahun->fetch_assoc()) {
  $bulanNum = (int)$row['periode'];
  $labelsTahun[] = $namaBulan[$bulanNum] ?? $bulanNum;
  $valuesTahun[] = (int)$row['total'];
}

/* ================== RIWAYAT BOOKING (TABEL) ====================== */
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($mode === 'me') {
  if ($search !== "") {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        p.foto AS foto_ruangan,
        (
          SELECT GROUP_CONCAT(
            DISTINCT
              CASE
                WHEN bi2.user_type='user'  THEN u2.nama
                WHEN bi2.user_type='admin' THEN a2.nama
              END
            ORDER BY
              CASE
                WHEN bi2.user_type='user'  THEN u2.nama
                WHEN bi2.user_type='admin' THEN a2.nama
              END ASC
            SEPARATOR ', '
          )
          FROM booking_invite bi2
          LEFT JOIN users u2
            ON bi2.user_type='user' AND u2.id=bi2.user_id
          LEFT JOIN admin a2
            ON bi2.user_type='admin' AND a2.id=bi2.user_id
          WHERE bi2.booking_id = b.id
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      WHERE (b.user_id = ? OR EXISTS(
        SELECT 1 FROM booking_invite bi
        WHERE bi.booking_id = b.id
          AND bi.user_type = 'admin'
          AND bi.user_id = ?
      ))
      AND (p.nama LIKE ? OR b.title LIKE ?)
    ";
    if ($asalRuangan !== '') $sqlTable .= " AND u.asal_ruangan = ? ";
    $sqlTable .= " ORDER BY b.start DESC ";

    $stmt = $conn->prepare($sqlTable);
    $like = "%".$search."%";
    if ($asalRuangan !== '') {
      $stmt->bind_param("iisss", $adminId, $adminId, $like, $like, $asalRuangan);
    } else {
      $stmt->bind_param("iiss", $adminId, $adminId, $like, $like);
    }
  } else {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        p.foto AS foto_ruangan,
        (
          SELECT GROUP_CONCAT(
            DISTINCT
              CASE
                WHEN bi2.user_type='user'  THEN u2.nama
                WHEN bi2.user_type='admin' THEN a2.nama
              END
            ORDER BY
              CASE
                WHEN bi2.user_type='user'  THEN u2.nama
                WHEN bi2.user_type='admin' THEN a2.nama
              END ASC
            SEPARATOR ', '
          )
          FROM booking_invite bi2
          LEFT JOIN users u2
            ON bi2.user_type='user' AND u2.id=bi2.user_id
          LEFT JOIN admin a2
            ON bi2.user_type='admin' AND a2.id=bi2.user_id
          WHERE bi2.booking_id = b.id
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      WHERE (b.user_id = ? OR EXISTS(
        SELECT 1 FROM booking_invite bi
        WHERE bi.booking_id = b.id
          AND bi.user_type = 'admin'
          AND bi.user_id = ?
      ))
    ";
    if ($asalRuangan !== '') $sqlTable .= " AND u.asal_ruangan = ? ";
    $sqlTable .= " ORDER BY b.start DESC ";

    $stmt = $conn->prepare($sqlTable);
    if ($asalRuangan !== '') {
      $stmt->bind_param("iis", $adminId, $adminId, $asalRuangan);
    } else {
      $stmt->bind_param("ii", $adminId, $adminId);
    }
  }
} else {
  if ($search !== "") {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        p.foto AS foto_ruangan,
        GROUP_CONCAT(
          DISTINCT
            CASE
              WHEN bi.user_type='user'  THEN u2.nama
              WHEN bi.user_type='admin' THEN a2.nama
            END
          ORDER BY
            CASE
              WHEN bi.user_type='user'  THEN u2.nama
              WHEN bi.user_type='admin' THEN a2.nama
            END ASC
          SEPARATOR ', '
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      LEFT JOIN booking_invite bi ON bi.booking_id = b.id
      LEFT JOIN users u2
        ON bi.user_type='user' AND u2.id=bi.user_id
      LEFT JOIN admin a2
        ON bi.user_type='admin' AND a2.id=bi.user_id
      WHERE 
        (
          p.nama LIKE ?
          OR COALESCE(u.nama, a.nama) LIKE ?
          OR b.title LIKE ?
          OR u2.nama LIKE ?
          OR a2.nama LIKE ?
        )
    ";
    if ($asalRuangan !== '') $sqlTable .= " AND u.asal_ruangan = ? ";
    $sqlTable .= "
      GROUP BY b.id
      ORDER BY b.start DESC
    ";

    $stmt = $conn->prepare($sqlTable);
    $like = "%".$search."%";
    if ($asalRuangan !== '') {
      $stmt->bind_param("ssssss", $like, $like, $like, $like, $like, $asalRuangan);
    } else {
      $stmt->bind_param("sssss", $like, $like, $like, $like, $like);
    }
  } else {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        p.foto AS foto_ruangan,
        GROUP_CONCAT(
          DISTINCT
            CASE
              WHEN bi.user_type='user'  THEN u2.nama
              WHEN bi.user_type='admin' THEN a2.nama
            END
          ORDER BY
            CASE
              WHEN bi.user_type='user'  THEN u2.nama
              WHEN bi.user_type='admin' THEN a2.nama
            END ASC
          SEPARATOR ', '
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      LEFT JOIN booking_invite bi ON bi.booking_id = b.id
      LEFT JOIN users u2
        ON bi.user_type='user' AND u2.id=bi.user_id
      LEFT JOIN admin a2
        ON bi.user_type='admin' AND a2.id=bi.user_id
      WHERE 1=1
    ";
    if ($asalRuangan !== '') $sqlTable .= " AND u.asal_ruangan = ? ";
    $sqlTable .= "
      GROUP BY b.id
      ORDER BY b.start DESC
    ";

    $stmt = $conn->prepare($sqlTable);
    if ($asalRuangan !== '') {
      $stmt->bind_param("s", $asalRuangan);
    }
  }
}

$stmt->execute();
$hasilTable = $stmt->get_result();
$stmt->close();

/* ===== query export rapih + konsisten (mode + q + asal_ruangan) ===== */
$exportQuery = http_build_query(array_filter([
  'mode' => $mode,
  'q'    => $search !== '' ? $search : null,
  'asal_ruangan' => $asalRuangan !== '' ? $asalRuangan : null,
]));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan / Riwayat - Meetme (Admin)</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/laporan.css">

  <link rel="stylesheet" href="../assets/css/laporan.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
<div class="app-container">

  <!-- ========== SIDEBAR ========== -->
  <div class="sidebar">
    <div class="sidebar-brand">
      <img src="../assets/image/Logo web.png" alt="Logo">
    </div>

    <div class="sidebar-profile"
         data-bs-toggle="modal"
         data-bs-target="#zoomProfile"
         style="cursor:pointer;">
      <img
        src="<?= isset($_SESSION['foto']) && $_SESSION['foto']
          ? '../picture/gambar_admin/' . $_SESSION['foto']
          : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>"
        class="rounded-circle"
        style="width:80px; height:80px; object-fit:cover;">
      <h5><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></h5>
      <small>
        <?= isset($_SESSION['jabatan']) ? htmlspecialchars($_SESSION['jabatan']) : 'Jabatan tidak tersedia'; ?>
      </small>
    </div>

    <div class="sidebar-menu">
      <a href="dashboard.php"><i class="bi bi-house-door"></i> Home</a>
      <a href="ruangan.php"><i class="bi bi-door-closed"></i> Ruangan</a>
      <a href="user.php"><i class="bi bi-people"></i> User</a>
      <a href="laporan.php" class="active"><i class="bi bi-graph-up"></i> Laporan</a>
    </div>
  </div>

  <!-- ========== MAIN CONTENT ========== -->
  <div class="main-content">

    <div class="header">
      <div class="page-title">
        <h2>Selamat Datang, <br><?= htmlspecialchars($_SESSION['nama']); ?></h2>
        <p>Laporan & Riwayat Penggunaan Ruangan</p>
      </div>
    </div>

    <!-- ========== TOGGLE LAPORAN PRIBADI / SEMUA ========== -->
    <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
      <ul class="nav nav-pills">
        <li class="nav-item">
          <a href="laporan.php?<?= http_build_query(array_filter(['mode'=>'me','q'=>$search?:null,'asal_ruangan'=>$asalRuangan?:null])) ?>"
             class="nav-link <?= $mode === 'me' ? 'active' : '' ?>">
            Laporan Pribadi
          </a>
        </li>
        <li class="nav-item">
          <a href="laporan.php?<?= http_build_query(array_filter(['mode'=>'all','q'=>$search?:null,'asal_ruangan'=>$asalRuangan?:null])) ?>"
             class="nav-link <?= $mode === 'all' ? 'active' : '' ?>">
            Semua User
          </a>
        </li>
      </ul>

      <!-- DROPDOWN ASAL RUANGAN -->
      <form method="GET" class="d-flex align-items-center gap-2">
        <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">
        <?php if ($search !== ""): ?>
          <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
        <?php endif; ?>

        <select name="asal_ruangan" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
          <option value="all">Semua Asal Ruangan</option>
          <?php foreach ($asalList as $as): ?>
            <option value="<?= htmlspecialchars($as) ?>" <?= ($asalRuangan === $as ? 'selected' : '') ?>>
              <?= htmlspecialchars($as) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if ($search != ""): ?>
      <div class="alert alert-info fade-in mt-3">
        Menampilkan hasil pencarian: <strong><?= htmlspecialchars($search); ?></strong>
      </div>
    <?php endif; ?>

    <!-- ========== KARTU GRAFIK ========== -->
    <div class="card p-3 mt-2 mb-3">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="mb-0">
          Grafik & Diagram Penggunaan Ruangan
          <?php if ($mode === 'me'): ?>
            (Laporan Pribadi)
          <?php else: ?>
            (Semua User)
          <?php endif; ?>
          <?php if ($asalRuangan !== ''): ?>
            - Asal Ruangan: <?= htmlspecialchars($asalRuangan) ?>
          <?php endif; ?>
        </h5>

        <div class="d-flex align-items-center gap-2">
          <ul class="nav nav-pills" id="modeTabs">
            <li class="nav-item">
              <button class="nav-link active" data-mode="hari" type="button">Harian</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" data-mode="bulan" type="button">Bulanan</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" data-mode="tahun" type="button">Tahunan</button>
            </li>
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

    <!-- ========== TABEL RIWAYAT BOOKING ========== -->
    <div class="card p-3 mt-3">

      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="mb-0">
          <?php if ($mode === 'me'): ?>
            Riwayat Penggunaan Ruangan Saya
          <?php else: ?>
            Riwayat Penggunaan Ruangan (Semua User)
          <?php endif; ?>
        </h5>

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
            <th>Nama Pemesan</th>
            <th>Foto</th>
            <th>Nama Ruangan</th>
            <th>Keperluan</th>
            <th>Hari/Tanggal</th>
            <th>Jam</th>
            <th>Peserta Rapat</th>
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

            <td><?= htmlspecialchars($row['nama_pemesan']); ?></td>

            <td>
              <?php if (!empty($row['foto_ruangan'])): ?>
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
              <?php if (!empty($row['peserta_rapat'])): ?>
                <?= htmlspecialchars($row['peserta_rapat']); ?>
              <?php else: ?>
                <span class="text-muted">-</span>
              <?php endif; ?>
            </td>

            <td>
              <?php if (!empty($row['notulen'])): ?>
                <a href="../uploads/notulen/<?= htmlspecialchars($row['notulen']); ?>"
                   class="btn btn-success btn-sm"
                   target="_blank">
                  <i class="bi bi-file-earmark-check"></i> Lihat
                </a>
              <?php else: ?>
                <?php if ((int)$row['user_id'] == $adminId): ?>
                  <button class="btn btn-primary btn-sm"
                          data-bs-toggle="modal"
                          data-bs-target="#modalNotulen"
                          data-id="<?= $row['id']; ?>">
                    <i class="bi bi-upload"></i> Upload Notulen
                  </button>
                <?php else: ?>
                  <span class="badge bg-secondary">Notulen belum diupload</span>
                <?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>

        <?php if ($no === 1): ?>
          <tr>
            <td colspan="9" class="text-center text-muted">
              Belum ada riwayat booking
            </td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>

    </div>

  </div><!-- /main-content -->

</div><!-- /app-container -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
  const dataHari  = { labels: <?= json_encode($labelsHari); ?>,  values: <?= json_encode($valuesHari); ?> };
  const dataBulan = { labels: <?= json_encode($labelsBulan); ?>, values: <?= json_encode($valuesBulan); ?> };
  const dataTahun = { labels: <?= json_encode($labelsTahun); ?>, values: <?= json_encode($valuesTahun); ?> };

  const dataSets = { hari: dataHari, bulan: dataBulan, tahun: dataTahun };

  let currentModeChart = 'hari';
  let currentType = 'line';
  let chartInstance = null;

  function getSafeData(labels, values) {
    if (!labels || labels.length === 0) return { labels: ['Tidak ada data'], values: [0] };
    return { labels, values };
  }

  function labelForChart() {
    let modeText = '';
    if (currentModeChart === 'hari')  modeText = 'Harian (Hari Ini)';
    if (currentModeChart === 'bulan') modeText = 'Bulanan (Bulan Ini)';
    if (currentModeChart === 'tahun') modeText = 'Tahunan (Tahun Ini)';

    let typeText = '';
    if (currentType === 'line')     typeText = 'Grafik Garis';
    if (currentType === 'bar')      typeText = 'Diagram Batang';
    if (currentType === 'doughnut') typeText = 'Diagram Pie';

    return `Jumlah Booking - ${modeText} - ${typeText}`;
  }

  function renderChart() {
    const ctx = document.getElementById('bookingChart').getContext('2d');
    const dataset = dataSets[currentModeChart] || { labels: [], values: [] };
    const safe = getSafeData(dataset.labels, dataset.values);

    if (chartInstance) chartInstance.destroy();

    chartInstance = new Chart(ctx, {
      type: currentType,
      data: {
        labels: safe.labels,
        datasets: [{
          label: labelForChart(),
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
      currentModeChart = this.getAttribute('data-mode');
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
