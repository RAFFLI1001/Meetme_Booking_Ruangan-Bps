<?php
session_start();
require __DIR__ . "/../config/config.php";
require __DIR__ . "/../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../auth/login.php"); exit();
}

$adminId = (int)$_SESSION['admin_id'];
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'all') ? 'all' : 'me';
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

// ===== ambil data tabel (copy query yg sama dari laporan.php) =====
if ($mode === 'me') {
  if ($search !== "") {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        (
          SELECT GROUP_CONCAT(DISTINCT COALESCE(u2.nama, a2.nama)
                  ORDER BY COALESCE(u2.nama, a2.nama) ASC SEPARATOR ', ')
          FROM booking_invite bi2
          LEFT JOIN users u2 ON u2.id = bi2.user_id
          LEFT JOIN admin a2 ON a2.id = bi2.user_id
          WHERE bi2.booking_id = b.id
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id = b.ruangan_id
      WHERE (b.user_id = ? OR EXISTS(
        SELECT 1 FROM booking_invite bi WHERE bi.booking_id = b.id AND bi.user_id = ?
      ))
      AND (p.nama LIKE ? OR b.title LIKE ?)
      ORDER BY b.start DESC
    ";
    $stmt = $conn->prepare($sqlTable);
    $like = "%".$search."%";
    $stmt->bind_param("iiss", $adminId, $adminId, $like, $like);
  } else {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        (
          SELECT GROUP_CONCAT(DISTINCT COALESCE(u2.nama, a2.nama)
                  ORDER BY COALESCE(u2.nama, a2.nama) ASC SEPARATOR ', ')
          FROM booking_invite bi2
          LEFT JOIN users u2 ON u2.id = bi2.user_id
          LEFT JOIN admin a2 ON a2.id = bi2.user_id
          WHERE bi2.booking_id = b.id
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id = b.ruangan_id
      WHERE (b.user_id = ? OR EXISTS(
        SELECT 1 FROM booking_invite bi WHERE bi.booking_id = b.id AND bi.user_id = ?
      ))
      ORDER BY b.start DESC
    ";
    $stmt = $conn->prepare($sqlTable);
    $stmt->bind_param("ii", $adminId, $adminId);
  }
} else {
  if ($search !== "") {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        GROUP_CONCAT(DISTINCT COALESCE(u2.nama, a2.nama)
          ORDER BY COALESCE(u2.nama, a2.nama) ASC SEPARATOR ', '
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id = b.ruangan_id
      LEFT JOIN booking_invite bi ON bi.booking_id = b.id
      LEFT JOIN users u2  ON u2.id = bi.user_id
      LEFT JOIN admin a2 ON a2.id = bi.user_id
      WHERE p.nama LIKE ?
         OR COALESCE(u.nama, a.nama) LIKE ?
         OR b.title LIKE ?
         OR COALESCE(u2.nama, a2.nama) LIKE ?
      GROUP BY b.id
      ORDER BY b.start DESC
    ";
    $stmt = $conn->prepare($sqlTable);
    $like = "%".$search."%";
    $stmt->bind_param("ssss", $like, $like, $like, $like);
  } else {
    $sqlTable = "
      SELECT 
        b.*,
        COALESCE(u.nama, a.nama) AS nama_pemesan,
        p.nama AS nama_ruangan,
        GROUP_CONCAT(DISTINCT COALESCE(u2.nama, a2.nama)
          ORDER BY COALESCE(u2.nama, a2.nama) ASC SEPARATOR ', '
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id = b.ruangan_id
      LEFT JOIN booking_invite bi ON bi.booking_id = b.id
      LEFT JOIN users u2  ON u2.id = bi.user_id
      LEFT JOIN admin a2 ON a2.id = bi.user_id
      GROUP BY b.id
      ORDER BY b.start DESC
    ";
    $stmt = $conn->prepare($sqlTable);
  }
}

$stmt->execute();
$res = $stmt->get_result();
$stmt->close();

// ===== build HTML =====
ob_start();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
    h2 { margin: 0 0 8px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ccc; padding: 6px; vertical-align: top; }
    th { background: #f2f2f2; }
    .muted { color: #666; }
  </style>
</head>
<body>
  <h2>Laporan Booking Ruangan (<?= htmlspecialchars($mode) ?>)</h2>
  <?php if ($search !== ""): ?>
    <div class="muted">Filter: <?= htmlspecialchars($search) ?></div>
  <?php endif; ?>

  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Nama Pemesan</th>
        <th>Nama Ruangan</th>
        <th>Keperluan</th>
        <th>Tanggal</th>
        <th>Jam</th>
        <th>Peserta Rapat</th>
      </tr>
    </thead>
    <tbody>
      <?php $no=1; while($row=$res->fetch_assoc()): ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($row['nama_pemesan']) ?></td>
        <td><?= htmlspecialchars($row['nama_ruangan']) ?></td>
        <td><?= htmlspecialchars($row['title']) ?></td>
        <td><?= date("d-m-Y", strtotime($row['start'])) ?></td>
        <td><?= date("H:i", strtotime($row['start'])) ?> - <?= date("H:i", strtotime($row['end'])) ?></td>
        <td><?= !empty($row['peserta_rapat']) ? htmlspecialchars($row['peserta_rapat']) : '-' ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</body>
</html>
<?php
$html = ob_get_clean();

// ===== render PDF =====
$options = new Options();
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$filename = "laporan_booking_" . date("Ymd_His") . ".pdf";
header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=\"$filename\"");
echo $dompdf->output();
exit;
