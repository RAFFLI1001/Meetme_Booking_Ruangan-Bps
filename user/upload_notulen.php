<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// 1) Cek USER login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// 2) Harus POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: laporan.php");
    exit();
}

$booking_id = (int)($_POST['booking_id'] ?? 0);
if ($booking_id <= 0) {
    echo "<script>alert('ID booking tidak valid!'); window.location.href='laporan.php';</script>";
    exit();
}

// 3) Cek booking ada + pastikan booking ini milik user (atau user diundang, opsional)
$stmt = $conn->prepare("
    SELECT id 
    FROM booking 
    WHERE id = ? AND user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close();

if (!$res || $res->num_rows === 0) {
    echo "<script>alert('Anda tidak punya akses upload notulen untuk booking ini!'); window.location.href='laporan.php';</script>";
    exit();
}

// 4) Cek file notulen
if (!isset($_FILES['notulen'])) {
    echo "<script>alert('File tidak terkirim. Pastikan form enctype=multipart/form-data dan input name=notulen'); window.location.href='laporan.php';</script>";
    exit();
}

$f = $_FILES['notulen'];

if ($f['error'] !== UPLOAD_ERR_OK) {
    $map = [
        UPLOAD_ERR_INI_SIZE   => "Ukuran file melebihi limit PHP (upload_max_filesize).",
        UPLOAD_ERR_FORM_SIZE  => "Ukuran file melebihi limit dari form.",
        UPLOAD_ERR_PARTIAL    => "File terupload sebagian.",
        UPLOAD_ERR_NO_FILE    => "Tidak ada file yang dipilih.",
        UPLOAD_ERR_NO_TMP_DIR => "Folder temporary upload tidak ada.",
        UPLOAD_ERR_CANT_WRITE => "Gagal menulis file ke disk (permission).",
        UPLOAD_ERR_EXTENSION  => "Upload dihentikan oleh ekstensi PHP.",
    ];
    $msg = $map[$f['error']] ?? ("Upload error code: " . $f['error']);
    echo "<script>alert('Upload gagal: " . addslashes($msg) . "'); window.location.href='laporan.php';</script>";
    exit();
}

$namaAsli = $f['name'];
$tmp      = $f['tmp_name'];
$size     = (int)$f['size'];

$extValid = ['pdf', 'doc', 'docx'];
$ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

if (!in_array($ext, $extValid, true)) {
    echo "<script>alert('Format file tidak valid! Hanya PDF, DOC, DOCX.'); window.location.href='laporan.php';</script>";
    exit();
}

// max 5MB
if ($size > 5 * 1024 * 1024) {
    echo "<script>alert('Ukuran file maksimal 5MB!'); window.location.href='laporan.php';</script>";
    exit();
}

// 5) Folder upload
$uploadDir = __DIR__ . "/../uploads/notulen/";
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0777, true)) {
        echo "<script>alert('Gagal membuat folder uploads/notulen. Cek permission server.'); window.location.href='laporan.php';</script>";
        exit();
    }
}

if (!is_writable($uploadDir)) {
    echo "<script>alert('Folder uploads/notulen tidak writable.'); window.location.href='laporan.php';</script>";
    exit();
}

// 6) Nama unik
$namaBaru = time() . "_" . uniqid("notulen_", true) . "." . $ext;
$target = $uploadDir . $namaBaru;

// 7) Pindah file
if (!move_uploaded_file($tmp, $target)) {
    echo "<script>alert('Gagal menyimpan file di server!'); window.location.href='laporan.php';</script>";
    exit();
}

// 8) Update DB
$stmt = $conn->prepare("UPDATE booking SET notulen = ? WHERE id = ?");
$stmt->bind_param("si", $namaBaru, $booking_id);

if ($stmt->execute()) {
    $stmt->close();
    echo "<script>alert('Notulen berhasil diupload!'); window.location.href='laporan.php';</script>";
    exit();
} else {
    @unlink($target);
    $err = htmlspecialchars($stmt->error);
    $stmt->close();
    echo "<script>alert('Gagal menyimpan notulen ke database: {$err}'); window.location.href='laporan.php';</script>";
    exit();
}
