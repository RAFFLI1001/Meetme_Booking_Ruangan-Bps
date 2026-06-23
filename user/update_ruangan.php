<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ruangan.php");
    exit();
}

$id       = (int)($_POST['id'] ?? 0);
$nama     = trim($_POST['nama'] ?? '');
$detail   = trim($_POST['detail'] ?? '');
$stok     = (int)($_POST['stok'] ?? 0);
$status   = trim($_POST['status'] ?? '');   // ✅ ambil status dari form
$fotoLama = $_POST['fotoLama'] ?? '';

if ($id <= 0 || $nama === '' || $stok <= 0 || ($status !== 'Tersedia' && $status !== 'Tidak Tersedia')) {
    echo "<script>alert('Data tidak valid!'); window.location.href='ruangan.php';</script>";
    exit();
}

$foto = $fotoLama;

// upload foto jika ada
if (!empty($_FILES['foto']['name'])) {
    $target_dir = "../picture/upload/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    $file_name = $_FILES['foto']['name'];
    $tmp       = $_FILES['foto']['tmp_name'];
    $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed   = ['jpg','jpeg','png','gif'];

    if (!in_array($ext, $allowed)) {
        echo "<script>alert('Format gambar tidak valid!');history.back();</script>";
        exit();
    }

    $fotoBaru = time() . '_' . uniqid() . '.' . $ext;
    $target   = $target_dir . $fotoBaru;

    if (move_uploaded_file($tmp, $target)) {
        // hapus gambar lama
        if (!empty($fotoLama) && file_exists($target_dir . $fotoLama)) {
            unlink($target_dir . $fotoLama);
        }
        $foto = $fotoBaru;
    }
}

// ✅ update termasuk status
$stmt = $conn->prepare("
    UPDATE produk
    SET nama = ?, detail = ?, stok = ?, status = ?, foto = ?
    WHERE id = ?
");

$stmt->bind_param("ssissi", $nama, $detail, $stok, $status, $foto, $id);

if ($stmt->execute()) {
    echo "<script>alert('Ruangan berhasil diperbarui!'); window.location.href='ruangan.php';</script>";
} else {
    echo "Error: " . htmlspecialchars($stmt->error);
}

$stmt->close();
$conn->close();
