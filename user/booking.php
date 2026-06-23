<?php
session_start();
require __DIR__ . "/../config/config.php";

header('Content-Type: application/json');

if ($conn->connect_error) {
  http_response_code(500);
  echo json_encode(["status" => "error", "message" => "Koneksi database gagal"]);
  exit();
}

if (!isset($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(["status" => "error", "message" => "Silakan login terlebih dahulu"]);
  exit();
}

$currentUserId = (int)$_SESSION['user_id'];

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!is_array($data)) {
  http_response_code(400);
  echo json_encode(["status" => "error", "message" => "Data tidak valid"]);
  exit();
}

$ruangan_id  = isset($data['ruangan_id']) ? (int)$data['ruangan_id'] : 0;
$title       = isset($data['title']) ? trim($data['title']) : '';
$peserta     = isset($data['peserta']) ? (int)$data['peserta'] : 0;
$tanggal     = isset($data['tanggal']) ? trim($data['tanggal']) : '';
$jam         = isset($data['jam']) ? trim($data['jam']) : '';
$invited_ids = (isset($data['invited_ids']) && is_array($data['invited_ids'])) ? $data['invited_ids'] : [];

if ($ruangan_id <= 0 || $title === "" || $tanggal === "" || $jam === "") {
  http_response_code(400);
  echo json_encode(["status" => "error", "message" => "Data booking belum lengkap"]);
  exit();
}

$start = $tanggal . ' ' . $jam . ':00';
$end   = date('Y-m-d H:i:s', strtotime($start) + 3600);

// cek bentrok
$sqlCek = "
  SELECT 1 FROM booking
  WHERE ruangan_id = ?
    AND (
      (start <= ? AND end > ?) OR
      (start < ? AND end >= ?) OR
      (? <= start AND ? > start)
    )
";
$stmtCek = $conn->prepare($sqlCek);
$stmtCek->bind_param("issssss", $ruangan_id, $start, $start, $end, $end, $start, $end);
$stmtCek->execute();
$stmtCek->store_result();

if ($stmtCek->num_rows > 0) {
  $stmtCek->close();
  echo json_encode(["status" => "error", "message" => "Jadwal bentrok dengan booking lain"]);
  exit();
}
$stmtCek->close();

// insert booking
$sqlIns = "INSERT INTO booking (user_id, ruangan_id, title, peserta, start, end) VALUES (?, ?, ?, ?, ?, ?)";
$stmtIns = $conn->prepare($sqlIns);
$stmtIns->bind_param("iissss", $currentUserId, $ruangan_id, $title, $peserta, $start, $end);

if (!$stmtIns->execute()) {
  http_response_code(500);
  echo json_encode(["status" => "error", "message" => "Gagal menyimpan booking: " . $stmtIns->error]);
  exit();
}

$booking_id = $stmtIns->insert_id;
$stmtIns->close();

/* ===== SIMPAN peserta ke booking_invite =====
   - pembuat booking: user_type = 'user'
   - undangan: dari invited_ids format "user:ID" / "admin:ID"
*/

function existsAccount(mysqli $conn, string $type, int $id): bool {
  $table = ($type === 'admin') ? 'admin' : 'users';
  $st = $conn->prepare("SELECT 1 FROM {$table} WHERE id = ? LIMIT 1");
  $st->bind_param("i", $id);
  $st->execute();
  $res = $st->get_result();
  $ok = $res->num_rows > 0;
  $st->close();
  return $ok;
}

$stmtInv = $conn->prepare("
  INSERT IGNORE INTO booking_invite (booking_id, user_id, user_type)
  VALUES (?, ?, ?)
");

// simpan pembuat booking sebagai peserta juga (kalau kamu mau)
$userTypeCreator = 'user';
$stmtInv->bind_param("iis", $booking_id, $currentUserId, $userTypeCreator);
$stmtInv->execute();

// simpan undangan
foreach ($invited_ids as $val) {
  // expect "user:12" atau "admin:3"
  if (!is_string($val) || strpos($val, ':') === false) continue;

  [$type, $idStr] = explode(':', $val, 2);
  $type = ($type === 'admin') ? 'admin' : 'user';
  $uid  = (int)$idStr;

  if ($uid <= 0) continue;
  if (!existsAccount($conn, $type, $uid)) continue;

  $stmtInv->bind_param("iis", $booking_id, $uid, $type);
  $stmtInv->execute();
}

$stmtInv->close();

echo json_encode(["status" => "success", "message" => "Booking berhasil dibuat", "booking_id" => $booking_id]);
exit();
