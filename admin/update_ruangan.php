<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Hanya izinkan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ruangan.php");
    exit();
}

// Ambil data dari form dengan pengecekan
$id       = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$nama     = $_POST['nama']   ?? '';
$detail   = $_POST['detail'] ?? '';
$stok     = isset($_POST['stok']) ? (int)$_POST['stok'] : 0;
$status   = $_POST['status'] ?? 'Tersedia';
$fotoLama = $_POST['fotoLama'] ?? '';

if ($id <= 0 || $nama === '') {
    echo "<script>
            alert('Data tidak valid!');
            window.location.href='ruangan.php';
          </script>";
    exit();
}

// Default: pakai foto lama
$foto = $fotoLama;

// Cek apakah ada upload foto baru
if (isset($_FILES['foto']) && !empty($_FILES['foto']['name'])) {
    $target_dir = __DIR__ . "/../picture/upload/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $fileName   = $_FILES['foto']['name'];
    $tmpName    = $_FILES['foto']['tmp_name'];
    $fileSize   = $_FILES['foto']['size'];
    $ext        = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed    = ['jpg','jpeg','png','gif'];

    if (!in_array($ext, $allowed)) {
        echo "<script>
                alert('Format file tidak valid! Hanya JPG, JPEG, PNG, GIF.');
                window.history.back();
              </script>";
        exit();
    }

    if ($fileSize > 2 * 1024 * 1024) {
        echo "<script>
                alert('Ukuran file maksimal 2MB!');
                window.history.back();
              </script>";
        exit();
    }

    // Nama file unik
    $fileBaru = time() . "_" . uniqid() . "." . $ext;
    $target_file = $target_dir . $fileBaru;

    if (move_uploaded_file($tmpName, $target_file)) {
        // Hapus foto lama jika ada
        if (!empty($fotoLama)) {
            $oldPath = $target_dir . $fotoLama;
            if (file_exists($oldPath)) {
                unlink($oldPath);
            }
        }
        $foto = $fileBaru;
    } 
    // kalau gagal upload, tetap pakai $fotoLama
}

// Update ke database pakai prepared statement
$stmt = $conn->prepare("
    UPDATE produk 
    SET nama = ?, detail = ?, stok = ?, status = ?, foto = ?
    WHERE id = ?
");

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("ssissi", $nama, $detail, $stok, $status, $foto, $id);

if ($stmt->execute()) {
    echo "<script>
            alert('Ruangan berhasil diperbarui!');
            window.location.href='ruangan.php';
          </script>";
} else {
    echo "Error: " . htmlspecialchars($stmt->error);
}

$stmt->close();
$conn->close();
