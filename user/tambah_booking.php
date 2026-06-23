<?php
require __DIR__ . "/../config/config.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Ambil input dan lakukan validasi sederhana
  $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
  $event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
  $tanggal_booking = trim($_POST['tanggal_booking'] ?? '');
  $status = trim($_POST['status'] ?? 'pending');

  // Pastikan semua data wajib diisi
  if ($user_id && $event_id && !empty($tanggal_booking) && !empty($status)) {
    $stmt = $conn->prepare("
      INSERT INTO booking (user_id, event_id, tanggal_booking, status)
      VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("iiss", $user_id, $event_id, $tanggal_booking, $status);

    if ($stmt->execute()) {
      header("Location: booking.php?success=1");
      exit;
    } else {
      header("Location: booking.php?error=db");
      exit;
    }
  } else {
    // Jika form tidak lengkap
    header("Location: booking.php?error=incomplete");
    exit;
  }
} else {
  // Jika akses langsung tanpa POST
  header("Location: booking.php");
  exit;
}
?>
