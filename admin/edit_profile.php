<?php
session_start();
require __DIR__ . "/../config/config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$id_admin = intval($_SESSION['admin_id']);
$error = "";

// ================= Ambil data admin ==================
$stmt = $conn->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->bind_param("i", $id_admin);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ================= Tentukan halaman tujuan ==================
$redirect = isset($_GET['from'])
    ? $_GET['from']
    : (isset($_POST['redirect']) ? $_POST['redirect'] : 'dashboard.php');

// ================= PROSES UPDATE ==================
if (isset($_POST['simpan'])) {

    $nama     = $_POST['nama'];
    $username = $_POST['username'];
    $jabatan  = $_POST['jabatan'];     // <── JABATAN
    $password = $_POST['password'];

    // Default foto lama
    $foto = $admin['foto'];

    // Upload foto baru jika ada
    if (!empty($_FILES['foto']['name'])) {
        $file_name = time() . "_" . $_FILES['foto']['name'];
        $target = "../picture/gambar_admin/" . $file_name;

        if (move_uploaded_file($_FILES['foto']['tmp_name'], $target)) {

            // Hapus foto lama bila ada
            if (!empty($admin['foto']) && file_exists("../picture/gambar_admin/" . $admin['foto'])) {
                unlink("../picture/gambar_admin/" . $admin['foto']);
            }

            $foto = $file_name;
        }
    }

    // Query update
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE admin 
                  SET nama=?, username=?, jabatan=?, password=?, foto=? 
                  WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssi", $nama, $username, $jabatan, $hashed, $foto, $id_admin);
    } else {
        $query = "UPDATE admin 
                  SET nama=?, username=?, jabatan=?, foto=? 
                  WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssi", $nama, $username, $jabatan, $foto, $id_admin);
    }

    if ($stmt->execute()) {

        // Update session
        $_SESSION['nama']    = $nama;
        $_SESSION['foto']    = $foto;
        $_SESSION['jabatan'] = $jabatan;     // <── simpan di session juga

        header("Location: " . $redirect);
        exit;
    } else {
        $error = "Gagal memperbarui data!";
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profil - Meetme</title>
<link rel="icon" type="image/png" href="../assets/image/Tap web.png">

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
*{font-family:'Poppins',sans-serif;}
body{
  min-height:100vh;
  display:flex;
  justify-content:center;
  align-items:center;
  background:radial-gradient(circle at top left,#ffffff 0,#2563eb 35%,#0f172a 100%);
}
.edit-wrapper{
  width:100%;
  max-width:940px;
  background:#fff;
  border-radius:24px;
  padding:40px;
  box-shadow:0 25px 70px rgba(0,0,0,.25);
}
.profile-img-wrapper{
  width:170px;height:170px;margin:auto;position:relative;
}
.profile-img{
  width:100%;height:100%;object-fit:cover;border-radius:50%;
  border:6px solid #fff;
}
.camera-badge{
  position:absolute;right:8px;bottom:8px;width:38px;height:38px;border-radius:50%;
  background:#2563eb;color:#fff;display:flex;align-items:center;justify-content:center;
  cursor:pointer;box-shadow:0 5px 15px rgba(0,0,0,.3);
}
.btn-primary{
  border-radius:999px;padding-inline:25px;background:#2563eb;border:none;
}
.btn-secondary{
  border-radius:999px;padding-inline:25px;
}
</style>
</head>

<body>

<div class="edit-wrapper">

  <h3 class="mb-1">Edit Profil Anda</h3>
  <p class="text-muted mb-4">Perbarui informasi akun Meetme Anda.</p>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error; ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect); ?>">

    <div class="row g-4">

      <!-- FOTO -->
      <div class="col-md-4 text-center">
        <div class="profile-img-wrapper">
          <img id="previewFoto"
               src="<?= !empty($admin['foto']) ? '../picture/gambar_admin/'.$admin['foto'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png' ?>"
               class="profile-img">

          <label class="camera-badge" for="fotoInput"><i class="bi bi-camera-fill"></i></label>
        </div>

        <input type="file" name="foto" id="fotoInput"
               class="form-control mt-3" accept="image/*">
      </div>

      <!-- FORM -->
      <div class="col-md-8">

        <div class="mb-3">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama" class="form-control"
                 value="<?= htmlspecialchars($admin['nama']); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Jabatan</label> <!-- JABATAN -->
          <input type="text" name="jabatan" class="form-control"
                 value="<?= htmlspecialchars($admin['jabatan'] ?? ''); ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control"
                 value="<?= htmlspecialchars($admin['username']); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Password Baru (Opsional)</label>
          <input type="password" name="password" class="form-control"
                 placeholder="Kosongkan jika tidak ingin mengubah">
        </div>

        <button type="submit" name="simpan" class="btn btn-primary">
          <i class="bi bi-check-circle"></i> Simpan
        </button>

        <a href="<?= htmlspecialchars($redirect); ?>" 
           class="btn btn-secondary ms-2">
          Batal
        </a>

      </div>

    </div>
  </form>

</div>

<script>
// Preview foto
document.getElementById('fotoInput').addEventListener('change', function(e){
  const file = e.target.files[0];
  if(file){
    document.getElementById('previewFoto').src = URL.createObjectURL(file);
  }
});
</script>

</body>
</html>
