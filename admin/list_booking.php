<?php
session_start();
$conn = new mysqli("localhost", "root", "", "booking_system");

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

$sql = ($role == "admin") 
        ? "SELECT booking.*, ruangan.nama FROM booking JOIN ruangan ON booking.ruangan_id=ruangan.id" 
        : "SELECT booking.*, ruangan.nama FROM booking JOIN ruangan ON booking.ruangan_id=ruangan.id WHERE user_id=$user_id";

$result = $conn->query($sql);
?>

<h2>Daftar Booking</h2>
<table border="1">
<tr>
    <th>Ruangan</th>
    <th>Judul</th>
    <th>Waktu</th>
    <th>Status</th>
    <th>Tindakan</th>
</tr>

<?php while($row = $result->fetch_assoc()){ ?>
<tr>
    <td><?= $row['nama'] ?></td>
    <td><?= $row['title'] ?></td>
    <td><?= $row['start'] ?> - <?= $row['end'] ?></td>
    <td><?= $row['status'] ?></td>
    <td>
        <?php if($row['status'] == "Booked" && ($row['user_id'] == $user_id || $role == "admin")) { ?>
            <a href="selesai.php?id=<?= $row['id'] ?>&ruangan=<?= $row['ruangan_id'] ?>">Tandai Selesai</a>
        <?php } ?>
    </td>
</tr>
<?php } ?>
</table>
