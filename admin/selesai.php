<?php
$conn = new mysqli("localhost", "root", "", "booking_system");

$booking_id = $_GET['id'];
$ruangan_id = $_GET['ruangan'];

// Update status booking jadi selesai
$conn->query("UPDATE booking SET status='Selesai' WHERE id=$booking_id");

// Buka kembali ruangan
$conn->query("UPDATE ruangan SET status='Tersedia' WHERE id=$ruangan_id");

echo "<script>alert('Ruangan berhasil ditandai selesai!'); window.location='list_booking.php';</script>";
?>
