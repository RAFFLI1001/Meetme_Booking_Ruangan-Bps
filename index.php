<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Meetme | Badan Pusat Statistik</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/index.css">
  <link rel="icon" type="image/png" href="../assets/image/Tap web.png">
  <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">
</head>
<body>
  <button id="btnScrollTop">
    <i class="fa-solid fa-arrow-up"></i>
  </button>
  <nav class="d-flex justify-content-between align-items-center px-4 py-3 shadow-sm fixed-top">
    <div class="navbar-brand d-flex align-items-center">
      <img src="assets/image/Logo web.png" alt="Logo" style="height: 40px;">
    </div>

    <div class="d-none d-md-flex align-items-center gap-3">
      <a href="#" class="text-white text-decoration-none">Beranda</a>
      <a href="#tentang" class="text-white text-decoration-none">Fasilitas</a>
      <a href="#fitur" class="text-white text-decoration-none">Fitur</a>
      <a href="#kontak" class="text-white text-decoration-none">Kontak</a>
      <a href="../auth/login.php" class="btn btn-light border-primary">Masuk</a>
      <a href="../auth/register.php" class="btn btn-primary text-white">Daftar</a>
    </div>
  </nav>

  <section class="hero">
    <div
      class="container text-center text-md-start d-flex flex-column flex-md-row align-items-center justify-content-between gap-4">

      <div class="hero-text" data-aos="fade-right">
        <h1 class="fw-bold mb-3">Booking Ruang Diskusi<br>Dengan Cepat & Praktis</h1>
        <p class="mb-4">Meetme memberikan kemudahan reservasi ruangan rapat, diskusi, hingga brainstorming secara online
          kapan saja.</p>

        <a href="../auth/login.php" class="btn btn-light text-primary fw-semibold px-4 py-2 rounded-pill">
          <i class="fa-solid fa-calendar-check me-2"></i>Booking Sekarang
        </a>
      </div>

      <div class="hero-img" data-aos="fade-left">
        <img src="assets/image/ruangan1.jpg" alt="">
        <img src="assets/image/ruangan2.jpg" alt="">
        <img src="assets/image/ruangan3.jpg" alt="">
      </div>

    </div>
  </section>

  <section id="tentang" class="py-5 bg-light">
    <div class="container text-center">
      <h2 class="fw-bold mb-3" data-aos="fade-up">Fasilitas Ruang Diskusi</h2>
      <p class="text-muted mb-5" data-aos="fade-up" data-aos-delay="100">
        Ruangan nyaman, bersih, dan dilengkapi fasilitas premium untuk kebutuhanmu.
      </p>

      <div class="row g-4 justify-content-center">
        <div class="col-md-4" data-aos="fade-up">
          <div class="image-card position-relative overflow-hidden shadow-sm">
            <img src="assets/image/ruangan1.jpg" class="w-100" style="height:260px; object-fit:cover;">
            <div
              class="overlay position-absolute w-100 h-100 top-0 d-flex flex-column justify-content-center align-items-center text-white"
              style="background:rgba(0,0,0,0.55); opacity:0; transition:.3s;">
              <h5 class="mb-1">Ruangan PDS</h5>
              <small>Fasilitas Lengkap</small>
            </div>
          </div>
        </div>

        <div class="col-md-4" data-aos="fade-up" data-aos-delay="150">
          <div class="image-card position-relative overflow-hidden shadow-sm">
            <img src="assets/image/ruangan2.jpg" class="w-100" style="height:260px; object-fit:cover;">
            <div
              class="overlay position-absolute w-100 h-100 top-0 d-flex flex-column justify-content-center align-items-center text-white"
              style="background:rgba(0,0,0,0.55); opacity:0; transition:.3s;">
              <h5 class="mb-1">Ruang Diskusi PKS</h5>
              <small>Proyektor & Papan Tulis</small>
            </div>
          </div>
        </div>

        <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
          <div class="image-card position-relative overflow-hidden shadow-sm">
            <img src="assets/image/ruangan3.jpg" class="w-100" style="height:260px; object-fit:cover;">
            <div
              class="overlay position-absolute w-100 h-100 top-0 d-flex flex-column justify-content-center align-items-center text-white"
              style="background:rgba(0,0,0,0.55); opacity:0; transition:.3s;">
              <h5 class="mb-1">Ruang Diskusi RUSA</h5>
              <small>Wi-Fi & Akses 24 Jam</small>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <section id="fitur" class="py-5 container text-center">
    <h2 data-aos="fade-up" class="fw-bold mb-5">Kenapa Harus Meetme?</h2>
    <div class="row g-4">

      <div class="col-md-4" data-aos="zoom-in">
        <div class="feature-box p-4 rounded-4 bg-white shadow-sm">
          <i class="fa-solid fa-clock fa-2x text-primary mb-3"></i>
          <h5>Booking Cepat</h5>
          <p class="text-muted">Cukup klik, pilih tempat, dan ruangan siap digunakan.</p>
        </div>
      </div>

      <div class="col-md-4" data-aos="zoom-in" data-aos-delay="150">
        <div class="feature-box p-4 rounded-4 bg-white shadow-sm">
          <i class="fa-solid fa-building fa-2x text-primary mb-3"></i>
          <h5>Pilihan Beragam</h5>
          <p class="text-muted">Tersedia berbagai ruangan sesuai kebutuhanmu.</p>
        </div>
      </div>

      <div class="col-md-4" data-aos="zoom-in" data-aos-delay="300">
        <div class="feature-box p-4 rounded-4 bg-white shadow-sm">
          <i class="fa-solid fa-lock fa-2x text-primary mb-3"></i>
          <h5>Aman & Terpercaya</h5>
          <p class="text-muted">Data pengguna aman dan terjaga.</p>
        </div>
      </div>

    </div>
  </section>

  <section class="text-center text-white py-5" style="background: linear-gradient(135deg, #2563eb, #1e3a8a);"
    data-aos="fade-up">
    <div class="container">
      <h3 class="fw-bold mb-2">Mulai Booking Ruangan Sekarang</h3>
      <p class="mb-4">Temukan ruang terbaik dan jadwalkan meeting dengan mudah.</p>
      <a href="auth/register.php" class="btn btn-light text-primary px-4 py-2 rounded-pill">
        <i class="fa-solid fa-user-plus me-2"></i>Daftar Gratis
      </a>
    </div>
  </section>

  <footer id="kontak" class="footer-gov text-white ">
  <div class="footer-top py-4">
    <div class="container">
      <div class="row gy-4 align-items-start">
        <div class="col-md-4">
          <div class="d-flex align-items-center mb-3">
            <img src="assets/image/Logo web.png" style="height:55px;" class="me-3" alt="Logo">
          </div>
        </div>
        <div class="col-md-4">
          <h6 class="text-uppercase small fw-bold mb-3">Tautan Cepat</h6>
          <ul class="list-unstyled small mb-0">
            <li><a href="#beranda" class="footer-link">Beranda</a></li>
            <li><a href="#fitur" class="footer-link">Fitur</a></li>
            <li><a href="#tentang" class="footer-link">Tentang Aplikasi</a></li>
            <li><a href="#kontak" class="footer-link">Kontak</a></li>
          </ul>
        </div>
        <div class="col-md-4">
          <h6 class="text-uppercase small fw-bold mb-3">Kontak</h6>
          <ul class="list-unstyled small mb-3 text-footer-muted">
            <li>
              <i class="fa-solid fa-location-dot me-2"></i>
              Dr. Sutomo No. 6-8, Jakarta 10710
            </li>
            <li>
              <i class="fa-solid fa-phone me-2"></i>
              (021) 1234567
            </li>
            <li>
              <i class="fa-solid fa-envelope me-2"></i>
              @meetme.go.id
            </li>
          </ul>
          <div class="d-flex gap-2">
            <a href="#" class="footer-sosmed"><i class="fa-brands fa-instagram"></i></a>
            <a href="#" class="footer-sosmed"><i class="fa-brands fa-facebook-f"></i></a>
            <a href="#" class="footer-sosmed"><i class="fa-brands fa-x-twitter"></i></a>
          </div>
        </div>

      </div>
    </div>
  </div>

  <div class="footer-bottom py-3">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center small">
      <span class="text-footer-muted">
        © <?= date('Y'); ?> Meetme — Semua hak dilindungi.
      </span>
      <span class="text-footer-muted">
        Badan Pusat Statistik RI
      </span>
    </div>
  </div>
</footer>


  <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
  <script src="assets/js/index.js"></script>
</body>
</html>