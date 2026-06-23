<?php
session_start();
require __DIR__ . "/../config/config.php";
require __DIR__ . "/../vendor/autoload.php";

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../auth/login.php");
  exit();
}

$adminId = (int)$_SESSION['admin_id'];
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'all') ? 'all' : 'me';
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

/* ===== QUERY TABEL: COPAS DARI laporan.php ===== */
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
            DISTINCT COALESCE(u2.nama, a2.nama)
            ORDER BY COALESCE(u2.nama, a2.nama) ASC
            SEPARATOR ', '
          )
          FROM booking_invite bi2
          LEFT JOIN users u2  ON u2.id  = bi2.user_id
          LEFT JOIN admin a2 ON a2.id = bi2.user_id
          WHERE bi2.booking_id = b.id
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      WHERE (b.user_id = ? OR EXISTS(
        SELECT 1 FROM booking_invite bi
        WHERE bi.booking_id = b.id AND bi.user_id = ?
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
        p.foto AS foto_ruangan,
        (
          SELECT GROUP_CONCAT(
            DISTINCT COALESCE(u2.nama, a2.nama)
            ORDER BY COALESCE(u2.nama, a2.nama) ASC
            SEPARATOR ', '
          )
          FROM booking_invite bi2
          LEFT JOIN users u2  ON u2.id  = bi2.user_id
          LEFT JOIN admin a2 ON a2.id = bi2.user_id
          WHERE bi2.booking_id = b.id
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      WHERE (b.user_id = ? OR EXISTS(
        SELECT 1 FROM booking_invite bi
        WHERE bi.booking_id = b.id AND bi.user_id = ?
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
        p.foto AS foto_ruangan,
        GROUP_CONCAT(
          DISTINCT COALESCE(u2.nama, a2.nama)
          ORDER BY COALESCE(u2.nama, a2.nama) ASC
          SEPARATOR ', '
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      LEFT JOIN booking_invite bi ON bi.booking_id = b.id
      LEFT JOIN users u2  ON u2.id  = bi.user_id
      LEFT JOIN admin a2 ON a2.id = bi.user_id
      WHERE 
        p.nama LIKE ?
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
        p.foto AS foto_ruangan,
        GROUP_CONCAT(
          DISTINCT COALESCE(u2.nama, a2.nama)
          ORDER BY COALESCE(u2.nama, a2.nama) ASC
          SEPARATOR ', '
        ) AS peserta_rapat
      FROM booking b
      LEFT JOIN users u  ON u.id  = b.user_id
      LEFT JOIN admin a  ON a.id = b.user_id
      LEFT JOIN produk p ON p.id  = b.ruangan_id
      LEFT JOIN booking_invite bi ON bi.booking_id = b.id
      LEFT JOIN users u2  ON u2.id  = bi.user_id
      LEFT JOIN admin a2 ON a2.id = bi.user_id
      GROUP BY b.id
      ORDER BY b.start DESC
    ";
    $stmt = $conn->prepare($sqlTable);
  }
}

$stmt->execute();
$hasilTable = $stmt->get_result();
$stmt->close();

/* ===== BUAT WORD ===== */
$phpWord = new PhpWord();
$section = $phpWord->addSection();

$section->addText("Laporan Booking Ruangan (" . ($mode === 'me' ? 'Pribadi' : 'Semua User') . ")");
if ($search !== "") $section->addText("Filter: " . $search);

$phpWord->addTableStyle('tabel', [
  'borderSize' => 6,
  'borderColor' => '999999',
  'cellMargin' => 80
]);

$table = $section->addTable('tabel');

$headers = ['No','Nama Pemesan','Nama Ruangan','Keperluan','Tanggal','Jam','Peserta Rapat'];
$table->addRow();
foreach ($headers as $h) {
  $table->addCell(2200)->addText($h);
}

$no = 1;
while ($row = $hasilTable->fetch_assoc()) {
  $table->addRow();
  $table->addCell()->addText((string)$no++);
  $table->addCell()->addText($row['nama_pemesan'] ?? '-');
  $table->addCell()->addText($row['nama_ruangan'] ?? '-');
  $table->addCell()->addText($row['title'] ?? '-');
  $table->addCell()->addText(date("d-m-Y", strtotime($row['start'])));
  $table->addCell()->addText(date("H:i", strtotime($row['start'])) . " - " . date("H:i", strtotime($row['end'])));
  $table->addCell()->addText(!empty($row['peserta_rapat']) ? $row['peserta_rapat'] : '-');
}

$filename = "laporan_booking_" . date("Ymd_His") . ".docx";
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document");

$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save("php://output");
exit;
