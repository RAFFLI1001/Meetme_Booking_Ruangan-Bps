<?php
$host = "localhost";   
$user = "root";        
$pass = "";            
$db   = "mywebsite";   


$conn = new mysqli($host, $user, $pass, $db);


if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}


function query($query) {
    global $conn;
    $result = mysqli_query($conn, $query);

    if (!$result) {
        die("Query Error: " . mysqli_error($conn));
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function addProduk($data, $file) {
    global $conn;

    $nama   = htmlspecialchars($data["nama"]);
    $status = htmlspecialchars($data["status"]);
    $detail = htmlspecialchars($data["detail"]);
    $stok   = (int)$data["stok"];

    $foto = "";
    if ($file['foto']['error'] === 0) {
        $namaFile   = $file['foto']['name'];
        $tmpName    = $file['foto']['tmp_name'];
        $ekstensi   = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
        $namaBaru   = uniqid() . "." . $ekstensi;
        $targetDir  = "uploads/";

        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        move_uploaded_file($tmpName, $targetDir . $namaBaru);
        $foto = $namaBaru;
    }

    $query = "INSERT INTO produk (nama, status, foto, detail, stok) 
              VALUES ('$nama', '$status', '$foto', '$detail', '$stok')";
    
    mysqli_query($conn, $query);

    return mysqli_affected_rows($conn);
}
?>
