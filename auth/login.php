<?php
session_start();
require __DIR__ . "/../config/config.php";


$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Cek admin
    $sql_admin = "SELECT * FROM admin WHERE username = ? LIMIT 1";
    $stmt = $conn->prepare($sql_admin);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result_admin = $stmt->get_result();

    if ($result_admin && $result_admin->num_rows === 1) {
        $row = $result_admin->fetch_assoc();
        if ($row['password'] === md5($password)) {
            $_SESSION['admin_id'] = $row['id'];
            $_SESSION['role']     = "admin";
            $_SESSION['username'] = $row['username'];
            $_SESSION['nama']     = $row['nama'];
            $_SESSION['foto']     = $row['foto'];
            $_SESSION['jabatan'] = $row['jabatan'];
            header("Location: ../admin/dashboard.php");
            exit();
        }
    }

    // Cek user
    // Cek user
$sql_user = "SELECT * FROM users WHERE username = ? LIMIT 1";
$stmt = $conn->prepare($sql_user);
$stmt->bind_param("s", $username);
$stmt->execute();
$result_user = $stmt->get_result();

if ($result_user && $result_user->num_rows === 1) {
    $user = $result_user->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['role']      = "user";
        $_SESSION['username']  = $user['username'];
        $_SESSION['nama']      = $user['nama'];
        $_SESSION['foto']      = $user['foto'];
        $_SESSION['jabatan']   = $user['jabatan'];      // ← ini yang benar
        // kalau mau:
        // $_SESSION['asal_ruangan'] = $user['asal_ruangan'];

        header("Location: ../user/dashboard.php");
        exit();
    }
}


    $error = "Username atau Password salah!";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Meetme</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
  <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

  <div class="login-container">
    <!-- Kiri -->
    <div class="login-left">
      <h3><i class="fa-solid fa-right-to-bracket me-2"></i>Login ke Meetme</h3>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label fw-semibold">Username</label>
          <input type="text" name="username" class="form-control" placeholder="Masukkan username Anda" required>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-login">
          <i class="fa-solid fa-arrow-right-to-bracket me-2"></i>Masuk
        </button>
      </form>

      <div class="register-link text-center">
        Belum punya akun? <a href="register.php">Daftar Sekarang</a>
      </div>
    </div>

    <!-- Kanan -->
    <div class="login-right">
      <img src="../assets/image/Gambar login.jpg" alt="Login Illustration">
    </div>
  </div>

</body>
</html>
