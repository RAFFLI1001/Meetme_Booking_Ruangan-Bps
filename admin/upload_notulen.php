<?php
session_start();
require __DIR__ . "/../config/config.php";

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../auth/login.php");
  exit();
}

if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: laporan.php");
  exit();
}

$booking_id = (int)($_POST['booking_id'] ?? 0);
if ($booking_id <= 0) {
  echo "<script>alert('ID booking tidak valid!'); window.location.href='laporan.php';</script>";
  exit();
}

// cek booking + ambil notulen lama (kalau mau replace)
$cek = $conn->prepare("SELECT notulen FROM booking WHERE id = ? LIMIT 1");
$cek->bind_param("i", $booking_id);
$cek->execute();
$res = $cek->get_result();
$cek->close();

if (!$res || $res->num_rows === 0) {
  echo "<script>alert('Booking tidak ditemukan!'); window.location.href='laporan.php';</script>";
  exit();
}
$old = $res->fetch_assoc()['notulen'] ?? '';

// cek file
if (!isset($_FILES['notulen'])) {
  echo "<script>alert('File tidak terkirim. Pastikan input name=notulen dan enctype multipart/form-data.'); window.location.href='laporan.php';</script>";
  exit();
}

$f = $_FILES['notulen'];

// error upload yang lebih jelas
if ($f['error'] !== UPLOAD_ERR_OK) {
  $map = [
    UPLOAD_ERR_INI_SIZE   => "Ukuran file melebihi upload_max_filesize (limit PHP).",
    UPLOAD_ERR_FORM_SIZE  => "Ukuran file melebihi MAX_FILE_SIZE dari form.",
    UPLOAD_ERR_PARTIAL    => "File terupload sebagian.",
    UPLOAD_ERR_NO_FILE    => "Tidak ada file yang dipilih.",
    UPLOAD_ERR_NO_TMP_DIR => "Folder tmp upload tidak ada.",
    UPLOAD_ERR_CANT_WRITE => "Gagal menulis file ke disk (permission).",
    UPLOAD_ERR_EXTENSION  => "Upload dihentikan oleh ekstensi PHP.",
  ];
  $msg = $map[$f['error']] ?? ("Upload error code: " . $f['error']);
  echo "<script>alert('Gagal upload: {$msg}'); window.location.href='laporan.php';</script>";
  exit();
}

$namaAsli = $f['name'];
$tmp      = $f['tmp_name'];
$size     = (int)$f['size'];

$ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
$extValid = ['pdf', 'doc', 'docx'];

if (!in_array($ext, $extValid, true)) {
  echo "<script>alert('Format file tidak valid! Hanya PDF, DOC, DOCX.'); window.location.href='laporan.php';</script>";
  exit();
}

if ($size > 5 * 1024 * 1024) {
  echo "<script>alert('Ukuran file maksimal 5MB!'); window.location.href='laporan.php';</script>";
  exit();
}

// folder upload
$uploadDir = __DIR__ . "/../uploads/notulen/";
if (!is_dir($uploadDir)) {
  if (!mkdir($uploadDir, 0777, true)) {
    echo "<script>alert('Gagal membuat folder uploads/notulen. Cek permission server.'); window.location.href='laporan.php';</script>";
    exit();
  }
}
if (!is_writable($uploadDir)) {
  echo "<script>alert('Folder uploads/notulen tidak writable. Cek permission folder!'); window.location.href='laporan.php';</script>";
  exit();
}

// simpan file
$namaBaru = time() . "_" . uniqid("notulen_", true) . "." . $ext;
$target   = $uploadDir . $namaBaru;

if (!move_uploaded_file($tmp, $target)) {
  echo "<script>alert('Gagal menyimpan file di server (move_uploaded_file gagal).'); window.location.href='laporan.php';</script>";
  exit();
}

// update DB
$upd = $conn->prepare("UPDATE booking SET notulen = ? WHERE id = ?");
$upd->bind_param("si", $namaBaru, $booking_id);

if (!$upd->execute()) {
  @unlink($target);
  $err = htmlspecialchars($upd->error);
  $upd->close();
  echo "<script>alert('Gagal update DB: {$err}'); window.location.href='laporan.php';</script>";
  exit();
}
$upd->close();

// hapus notulen lama (optional)
if (!empty($old)) {
  $oldPath = $uploadDir . $old;
  if (file_exists($oldPath)) @unlink($oldPath);
}

echo "<script>alert('Notulen berhasil diupload!'); window.location.href='laporan.php';</script>";
exit();
