<?php
session_start();
require __DIR__ . "/../config/config.php";

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

/* ================= TENTUKAN USER YANG LOGIN ================== */
$currentUserId = 0;

if (isset($_SESSION['user_id'])) {
    $currentUserId = (int)$_SESSION['user_id'];   // user biasa
} elseif (isset($_SESSION['admin_id'])) {
    $currentUserId = (int)$_SESSION['admin_id']; // admin
}

if ($currentUserId === 0) {
    header("Location: ../auth/login.php");
    exit();
}

/* ============ OPTIONAL: FILTER PENCARIAN DARI GET ============ */
$search = isset($_GET['q']) ? trim($_GET['q']) : "";

/* ============ QUERY DATA RIWAYAT BOOKING SAMA DENGAN laporan.php ============ */
if ($search !== "") {
    $sql = "
        SELECT 
            b.*,
            COALESCE(u.nama, a.nama) AS nama_pemesan,
            p.nama AS nama_ruangan,
            p.foto AS foto_ruangan
        FROM booking b
        LEFT JOIN users u ON u.id = b.user_id
        LEFT JOIN admin a ON a.id = b.user_id
        LEFT JOIN produk p ON p.id = b.ruangan_id
        WHERE b.user_id = ?
          AND (
                 p.nama LIKE ?
              OR COALESCE(u.nama, a.nama) LIKE ?
              OR b.title LIKE ?
          )
        ORDER BY b.start DESC
    ";
    $stmt = $conn->prepare($sql);
    $like = "%".$search."%";
    $stmt->bind_param("isss", $currentUserId, $like, $like, $like);
} else {
    $sql = "
        SELECT 
            b.*,
            COALESCE(u.nama, a.nama) AS nama_pemesan,
            p.nama AS nama_ruangan,
            p.foto AS foto_ruangan
        FROM booking b
        LEFT JOIN users u ON u.id = b.user_id
        LEFT JOIN admin a ON a.id = b.user_id
        LEFT JOIN produk p ON p.id = b.ruangan_id
        WHERE b.user_id = ?
        ORDER BY b.start DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $currentUserId);
}

$stmt->execute();
$result = $stmt->get_result();

/* ============ HEADER AGAR BROWSER DOWNLOAD SEBAGAI EXCEL ============ */
$filename = "laporan_booking_ruangan_" . date('Y-m-d') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

/* ============ OUTPUT TABEL DALAM FORMAT HTML (AKAN DIBACA EXCEL) ============ */
echo "<table border='1'>";
echo "<tr>";
echo "<th>No</th>";
echo "<th>Nama Ruangan</th>";
echo "<th>Nama Pemesan</th>";
echo "<th>Keperluan</th>";
echo "<th>Hari/Tanggal</th>";
echo "<th>Jam Mulai</th>";
echo "<th>Jam Selesai</th>";
echo "</tr>";

$no = 1;
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $no++ . "</td>";
    echo "<td>" . htmlspecialchars($row['nama_ruangan']) . "</td>";
    echo "<td>" . htmlspecialchars($row['nama_pemesan']) . "</td>";
    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
    echo "<td>" . date("Y-m-d", strtotime($row['start'])) . "</td>";
    echo "<td>" . date("H:i", strtotime($row['start'])) . "</td>";
    echo "<td>" . date("H:i", strtotime($row['end'])) . "</td>";
    echo "</tr>";
}

echo "</table>";

$stmt->close();
$conn->close();
exit;
