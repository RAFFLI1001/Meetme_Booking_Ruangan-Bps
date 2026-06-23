<?php
session_start();
require __DIR__ . "/../config/config.php";

$data = json_decode(file_get_contents("php://input"), true);

$user_id    = $data["user_id"];
$ruangan_id = $data["ruangan_id"];
$title      = $data["title"];
$peserta    = $data["peserta"];
$start      = $data["start"];
$end        = $data["end"];

$stmt = $conn->prepare("
    INSERT INTO booking (user_id, ruangan_id, title, peserta, start, end)
    VALUES (?, ?, ?, ?, ?, ?)
");

$stmt->bind_param("iissss", $user_id, $ruangan_id, $title, $peserta, $start, $end);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode([
        "success" => false, 
        "message" => "Gagal menyimpan booking!"
    ]);
}

$stmt->close();
?>
