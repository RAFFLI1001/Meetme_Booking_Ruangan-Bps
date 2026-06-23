<?php
session_start();
require __DIR__ . "/../config/config.php";

header('Content-Type: application/json; charset=UTF-8');

if ($conn->connect_error) {
  http_response_code(500);
  echo json_encode(["status"=>"error","message"=>"Koneksi database gagal: ".$conn->connect_error]);
  exit();
}

$conn->query("SET time_zone = '+07:00'");

if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
  http_response_code(401);
  echo json_encode(["status"=>"error","message"=>"Silakan login dulu"]);
  exit();
}

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!is_array($data)) {
  http_response_code(400);
  echo json_encode(["status"=>"error","message"=>"Data tidak valid"]);
  exit();
}

$user_id    = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (int)$_SESSION['admin_id'];
$ruangan_id = (int)($data['ruangan_id'] ?? 0);
$title      = trim($data['title'] ?? '');
$peserta    = (int)($data['peserta'] ?? 0);
$tanggal    = trim($data['tanggal'] ?? '');
$jam        = trim($data['jam'] ?? '');
$invited_ids = (isset($data['invited_ids']) && is_array($data['invited_ids'])) ? $data['invited_ids'] : [];

if ($ruangan_id <= 0 || $title === "" || $tanggal === "" || $jam === "") {
  http_response_code(400);
  echo json_encode(["status"=>"error","message"=>"Data booking belum lengkap"]);
  exit();
}

$start = $tanggal . " " . $jam . ":00";
$end   = date("Y-m-d H:i:s", strtotime($start) + 3600);

$q_bentrok = $conn->prepare("
  SELECT 1
  FROM booking
  WHERE ruangan_id = ?
    AND (? < end) AND (? > start)
  LIMIT 1
");
$q_bentrok->bind_param("iss", $ruangan_id, $end, $start);
$q_bentrok->execute();
$conflict = $q_bentrok->get_result()->num_rows > 0;
$q_bentrok->close();

if ($conflict) {
  echo json_encode(["status"=>"error","message"=>"Jadwal bentrok dengan booking lain"]);
  exit();
}

$q_insert = $conn->prepare("
  INSERT INTO booking (user_id, ruangan_id, title, peserta, start, end)
  VALUES (?, ?, ?, ?, ?, ?)
");
$q_insert->bind_param("iisiss", $user_id, $ruangan_id, $title, $peserta, $start, $end);

if (!$q_insert->execute()) {
  http_response_code(500);
  echo json_encode(["status"=>"error","message"=>"Gagal menyimpan booking: ".$q_insert->error]);
  exit();
}

$booking_id = $q_insert->insert_id;
$q_insert->close();

function accountExists($conn, $type, $id) {
  if ($type === 'admin') {
    $stmt = $conn->prepare("SELECT 1 FROM admin WHERE id = ? LIMIT 1");
  } else {
    $stmt = $conn->prepare("SELECT 1 FROM users WHERE id = ? LIMIT 1");
  }
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $res = $stmt->get_result();
  $ok = $res->num_rows > 0;
  $stmt->close();
  return $ok;
}

if (!empty($invited_ids)) {
  $q_inv = $conn->prepare("
    INSERT INTO booking_invite (booking_id, user_id, user_type)
    VALUES (?, ?, ?)
  ");

  foreach ($invited_ids as $raw) {
    if (!is_string($raw)) continue;

    $parts = explode(":", $raw);
    if (count($parts) !== 2) continue;

    $type = ($parts[0] === 'admin') ? 'admin' : 'user';
    $uid  = (int)$parts[1];
    if ($uid <= 0) continue;

    if (!accountExists($conn, $type, $uid)) continue;

    $q_inv->bind_param("iis", $booking_id, $uid, $type);
    $q_inv->execute();
  }

  $q_inv->close();
}

echo json_encode([
  "status" => "success",
  "message" => "Booking berhasil dibuat",
  "booking_id" => $booking_id
]);
exit();
