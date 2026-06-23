                <?php
                session_start();
                require __DIR__ . "/../config/config.php";

                if ($_SERVER["REQUEST_METHOD"] == "POST") {
                    $nama           = htmlspecialchars(trim($_POST['nama']));
                    $jabatan        = htmlspecialchars(trim($_POST['jabatan']));
                    $asal_ruangan   = htmlspecialchars(trim($_POST['asal_ruangan']));
                    $username       = htmlspecialchars(trim($_POST['username']));
                    $email          = htmlspecialchars(trim($_POST['email']));
                    $password       = trim($_POST['password']);
                    $confirm_pass   = trim($_POST['confirm_password']);

                    // Validasi password cocok
                    if ($password !== $confirm_pass) {
                        echo "<script>alert('Password tidak sama!'); window.location.href='register.php';</script>";
                        exit();
                    }

                    // Cek email sudah ada
                    $sql  = "SELECT id FROM users WHERE email = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $stmt->store_result();

                    if ($stmt->num_rows > 0) {
                        echo "<script>alert('Email sudah terdaftar!'); window.location.href='register.php';</script>";
                        exit();
                    }
                    $stmt->close();

                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Upload foto (optional)
                    $foto = null;
                    if (!empty($_FILES["foto"]["name"])) {
                        $target_dir = "../picture/gambar_user/";
                        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

                        $foto = time() . "_" . basename($_FILES["foto"]["name"]);
                        $target_file = $target_dir . $foto;
                        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

                        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                        if (!in_array($file_type, $allowed_types)) {
                            echo "<script>alert('Hanya file gambar (JPG, PNG, GIF) yang diperbolehkan!'); window.location.href='register.php';</script>";
                            exit();
                        }

                        move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file);
                    }

                    // Insert ke database
                    $sql  = "INSERT INTO users (nama, jabatan, asal_ruangan, foto, username, email, password) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssss", $nama, $jabatan, $asal_ruangan, $foto, $username, $email, $hashed_password);

                    if ($stmt->execute()) {
                        echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location.href='login.php';</script>";
                    } else {
                        echo "<script>alert('Terjadi kesalahan: " . $conn->error . "'); window.location.href='register.php';</script>";
                    }

                    $stmt->close();
                    $conn->close();
                }
                ?>
                <!DOCTYPE html>
                <html lang="id">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Register - Meetme</title>
                    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                    <link rel="stylesheet" href="../assets/css/register.css">
                    <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
                </head>
                <body>
                    <div class="register-container">
                        <div class="register-box shadow-lg">
                            <div class="register-left">
                                <h3 class="mb-4 text-center text-primary fw-bold">Daftar ke Meetme</h3>
                                <form method="POST" action="register.php" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Lengkap</label>
                                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Jabatan</label>
                                        <input type="text" name="jabatan" class="form-control" placeholder="Masukkan jabatan">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Asal Ruangan</label>
                                        <input type="text" name="asal_ruangan" class="form-control" placeholder="Masukkan asal ruangan">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Foto (opsional)</label>
                                        <input type="file" name="foto" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label">Konfirmasi Password</label>
                                        <input type="password" name="confirm_password" class="form-control" placeholder="Konfirmasi password" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Daftar</button>
                                    <p class="text-center mt-3">Sudah punya akun? <a href="login.php" class="text-primary fw-bold text-decoration-none">Login Sekarang</a></p>
                                </form>
                            </div>
                            <div class="register-right">
                                <img src="../assets/image/Gambar login.jpg" alt="Register Image">
                            </div>
                        </div>
                    </div>
                </body>
                </html>
