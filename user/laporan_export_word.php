<?php
session_start();
require __DIR__ . "/../config/config.php";

if (!isset($_SESSION['user_id'])) {
  header("Location: ../auth/login.php");
  exit();
}

$currentUserId = (int)$_SESSION['user_id'];
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

// header Word
header("Content-Type: application/vnd.ms-word");
header("Content-Disposition: attachment; filename=Laporan_User.doc");

$params = [];
$types  = "ii";
$params[] = $currentUserId;
$params[] = $currentUserId;

$sql = "
  SELECT
    b.*,
    COALESCE(u.nama, a.nama) AS nama_pemesan,
    p.nama AS nama_ruangan,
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
      LEFT JOIN users u2 ON bi2.user_type='user'  AND u2.id = bi2.user_id
      LEFT JOIN admin a2 ON bi2.user_type='admin' AND a2.id = bi2.user_id
      WHERE bi2.booking_id = b.id
    ) AS peserta_rapat
  FROM booking b
  LEFT JOIN users u  ON u.id = b.user_id
  LEFT JOIN admin a  ON a.id = b.user_id
  LEFT JOIN produk p ON p.id = b.ruangan_id
  WHERE
    (
      b.user_id = ?
      OR EXISTS (
        SELECT 1 FROM booking_invite bi
        WHERE bi.booking_id = b.id
          AND bi.user_id = ?
          AND bi.user_type = 'user'
      )
    )
";

if ($search !== "") {
  $sql .= " AND (p.nama LIKE ? OR b.title LIKE ? OR COALESCE(u.nama, a.nama) LIKE ?)";
  $like = "%".$search."%";
  $types .= "sss";
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}

$sql .= " ORDER BY b.start DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close();
?>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body{font-family: Arial, sans-serif; font-size:12pt;}
    table{width:100%; border-collapse:collapse;}
    th,td{border:1px solid #000; padding:6px;}
    th{background:#f2f2f2;}
  </style>
</head>
<body>
  <h2>Laporan / Riwayat Booking (User)</h2>
  <?php if ($search !== ""): ?>
    <p>Filter: <b><?= htmlspecialchars($search) ?></b></p>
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
        <td><?= htmlspecialchars($row['nama_pemesan'] ?? '-') ?></td>
        <td><?= htmlspecialchars($row['nama_ruangan'] ?? '-') ?></td>
        <td><?= htmlspecialchars($row['title'] ?? '-') ?></td>
        <td><?= !empty($row['start']) ? date("d-m-Y", strtotime($row['start'])) : '-' ?></td>
        <td>
          <?= (!empty($row['start']) && !empty($row['end']))
            ? date("H:i", strtotime($row['start'])) . " - " . date("H:i", strtotime($row['end']))
            : '-' ?>
        </td>
        <td><?= htmlspecialchars($row['peserta_rapat'] ?: '-') ?></td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</body>
</html>
