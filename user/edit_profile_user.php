<?php
session_start();
require __DIR__ . "/../config/config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$id_user = (int)$_SESSION['user_id'];
$error = "";

/**
 * Redirect aman:
 * - menolak URL yang punya scheme/host (http:, https:, javascript:)
 * - menolak URL yang dimulai dengan //
 * - kalau kosong -> fallback dashboard.php
 */
function safeRedirect(?string $url = null, string $fallback = 'dashboard.php'): string {
    if (!$url) return $fallback;

    $url = trim($url);

    // cegah header injection
    $url = str_replace(["\r", "\n"], "", $url);

    // tolak protocol-relative: //evil.com
    if (strpos($url, "//") === 0) return $fallback;

    // tolak URL ber-scheme: http://, https://, javascript:, dll
    if (preg_match('#^[a-zA-Z][a-zA-Z0-9+\-.]*:#', $url)) return $fallback;

    // boleh relative path
    return $url;
}

// Ambil data user
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Data user tidak ditemukan.");
}

// Tentukan redirect dari GET(from) atau POST(redirect)
$redirectRaw = $_GET['from'] ?? ($_POST['redirect'] ?? null);
$redirect = safeRedirect($redirectRaw, 'dashboard.php');

// ================= PROSES UPDATE ==================
if (isset($_POST['simpan'])) {

    $nama         = trim($_POST['nama'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $jabatan      = trim($_POST['jabatan'] ?? '');
    $asal_ruangan = trim($_POST['asal_ruangan'] ?? '');
    $password     = $_POST['password'] ?? '';

    if ($nama === '' || $username === '' || $email === '') {
        $error = "Nama, username, dan email wajib diisi.";
    }

    // Proses foto
    $foto = $user['foto']; // default foto lama

    if (empty($error) && !empty($_FILES['foto']['name'])) {
        $target_dir = __DIR__ . "/../picture/gambar_user/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $ext = strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
        $allowed = ["jpg", "jpeg", "png", "gif"];

        if (!in_array($ext, $allowed)) {
            $error = "Format file tidak valid! Hanya JPG, JPEG, PNG, GIF.";
        } elseif ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
            $error = "Ukuran file maksimal 2MB!";
        } else {
            $foto_baru = time() . "_" . uniqid() . "." . $ext;
            $target_file = $target_dir . $foto_baru;

            if (move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
                // Hapus foto lama
                if (!empty($user["foto"]) && file_exists($target_dir . $user["foto"])) {
                    unlink($target_dir . $user["foto"]);
                }
                $foto = $foto_baru;
            } else {
                $error = "Upload foto gagal!";
            }
        }
    }

    // Jika tidak ada error, update ke database
    if (empty($error)) {

        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                UPDATE users 
                SET nama=?, username=?, email=?, jabatan=?, asal_ruangan=?, password=?, foto=? 
                WHERE id=?
            ");
            $stmt->bind_param(
                "sssssssi",
                $nama, $username, $email, $jabatan, $asal_ruangan, $hashed, $foto, $id_user
            );
        } else {
            $stmt = $conn->prepare("
                UPDATE users 
                SET nama=?, username=?, email=?, jabatan=?, asal_ruangan=?, foto=? 
                WHERE id=?
            ");
            $stmt->bind_param(
                "ssssssi",
                $nama, $username, $email, $jabatan, $asal_ruangan, $foto, $id_user
            );
        }

        if ($stmt->execute()) {
            // update session biar langsung berubah di sidebar/dll
            $_SESSION['nama']         = $nama;
            $_SESSION['username']     = $username;
            $_SESSION['email']        = $email;
            $_SESSION['jabatan']      = $jabatan;
            $_SESSION['asal_ruangan'] = $asal_ruangan;
            $_SESSION['foto']         = $foto;

            $stmt->close();
            header("Location: " . $redirect);
            exit();
        } else {
            $error = "Gagal memperbarui data!";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profil - Meetme</title>
<link rel="icon" type="image/png" href="../assets/image/Tap web.png">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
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

  <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <!-- penting: simpan redirect asal -->
    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect); ?>">

    <div class="row g-4">

      <!-- FOTO -->
      <div class="col-md-4 text-center">
        <div class="profile-img-wrapper">
          <img id="previewFoto"
               src="<?= !empty($user['foto'])
                      ? '../picture/gambar_user/'.htmlspecialchars($user['foto'])
                      : 'https://cdn-icons-png.flaticon.com/512/149/149071.png' ?>"
               class="profile-img" alt="Foto Profil">

          <label class="camera-badge" for="fotoInput">
            <i class="bi bi-camera-fill"></i>
          </label>
        </div>

        <input type="file" name="foto" id="fotoInput"
               class="form-control mt-3" accept="image/*">
      </div>

      <!-- FORM -->
      <div class="col-md-8">

        <div class="mb-3">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama" class="form-control"
                 value="<?= htmlspecialchars($user['nama'] ?? ''); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($user['email'] ?? ''); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Asal Ruangan</label>
          <input type="text" name="asal_ruangan" class="form-control"
                 value="<?= htmlspecialchars($user['asal_ruangan'] ?? ''); ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Jabatan</label>
          <input type="text" name="jabatan" class="form-control"
                 value="<?= htmlspecialchars($user['jabatan'] ?? ''); ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control"
                 value="<?= htmlspecialchars($user['username'] ?? ''); ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Password Baru (Opsional)</label>
          <input type="password" name="password" class="form-control"
                 placeholder="Kosongkan jika tidak ingin mengubah">
        </div>

        <button type="submit" name="simpan" class="btn btn-primary">
          <i class="bi bi-check-circle"></i> Simpan
        </button>

        <!-- Batal balik ke halaman asal -->
        <a href="<?= htmlspecialchars($redirect); ?>" class="btn btn-secondary ms-2">Batal</a>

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
