<?php
require __DIR__ . "/../config/config.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ruangan.php");
    exit();
}

$id = intval($_GET['id']);
$query = "DELETE FROM produk WHERE id=$id";

if ($conn->query($query)) {
    header("Location: ruangan.php?msg=hapus_success");
    exit();
} else {
    echo "Gagal menghapus ruangan: " . $conn->error;
}
?>
