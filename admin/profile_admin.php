<?php
session_start();
require "config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login(admin).php");
    exit();
}

// Ambil data admin dari database
$id_admin = $_SESSION['admin']; // asumsi yang disimpan ID admin
$query = $conn->query("SELECT * FROM admin WHERE id = $id_admin");
$admin = $query->fetch_assoc();

$message = "";
if (isset($_POST['update'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];

    // Upload foto baru kalau ada
    $foto = $admin['foto']; // default pakai foto lama
    if (!empty($_FILES['foto']['name'])) {
        $target_dir = "picture/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $foto = time() . "_" . basename($_FILES["foto"]["name"]);
        $target_file = $target_dir . $foto;
        move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file);
    }

    // Update password jika diisi
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE admin SET nama=?, email=?, password=?, foto=? WHERE id=?");
        $stmt->bind_param("ssssi", $nama, $email, $password, $foto, $id_admin);
    } else {
        $stmt = $conn->prepare("UPDATE admin SET nama=?, email=?, foto=? WHERE id=?");
        $stmt->bind_param("sssi", $nama, $email, $foto, $id_admin);
    }

    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Profil berhasil diperbarui!</div>';
        $_SESSION['nama'] = $nama; // update nama di session
    } else {
        $message = '<div class="alert alert-danger">Gagal update profil!</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Profil Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
  <h3>Profil Admin</h3>
  <?= $message; ?>
  <div class="card p-4">
    <div class="text-center">
      <img src="<?= $admin['foto'] ? 'picture/'.$admin['foto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png'; ?>" 
           class="rounded-circle mb-3" width="120" height="120">
    </div>
    <form method="post" enctype="multipart/form-data">
      <div class="mb-3">
        <label>Nama</label>
        <input type="text" name="nama" class="form-control" value="<?= $admin['nama']; ?>" required>
      </div>
      <div class="mb-3">
        <label>Email</label>
        <input type="email" name="email" class="form-control" value="<?= $admin['email']; ?>" required>
      </div>
      <div class="mb-3">
        <label>Password (kosongkan jika tidak ganti)</label>
        <input type="password" name="password" class="form-control">
      </div>
      <div class="mb-3">
        <label>Foto Profil</label>
        <input type="file" name="foto" class="form-control" accept="image/*">
      </div>
      <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
      <a href="admin_dashboard.php" class="btn btn-secondary">Kembali</a>
    </form>
  </div>
</div>
</body>
</html>
