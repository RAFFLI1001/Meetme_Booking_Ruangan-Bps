<?php
require __DIR__ . "/../config/config.php";

// Pastikan ada parameter id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ruangan.php");
    exit();
}

$id = intval($_GET['id']); // pastikan integer
$result = mysqli_query($conn, "SELECT * FROM produk WHERE id = $id");

if (!$result || mysqli_num_rows($result) === 0) {
    die("Data ruangan tidak ditemukan.");
}

$row = mysqli_fetch_assoc($result);

// fungsi untuk cek path gambar
function getImagePath($foto) {
    if (empty($foto)) return '';
    return '../picture/upload/' . $foto; // konsisten pakai folder upload
}

$imgPath = getImagePath($row['foto']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Ruangan</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/edit_ruangan.css">
</head>
<body>
  <div class="container my-5">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="card shadow-sm">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
              <i class="fas fa-edit me-2"></i>
              Edit Ruangan
            </h4>
          </div>
          
          <div class="card-body">
            <!-- penting: action langsung ke update_ruangan.php TANPA slash di belakang -->
            <form action="update_ruangan.php" method="POST" enctype="multipart/form-data">
              <input type="hidden" name="id" value="<?= $row['id']; ?>">
              <input type="hidden" name="fotoLama" value="<?= htmlspecialchars($row['foto']); ?>">
              
              <div class="row">
                <!-- Kolom kiri -->
                <div class="col-md-6">
                  <div class="mb-4">
                    <label class="form-label">Nama Ruangan</label>
                    <input type="text" name="nama"
                           value="<?= htmlspecialchars($row['nama']); ?>"
                           class="form-control" required>
                  </div>
                  
                  <div class="mb-4">
                    <label class="form-label">Detail Ruangan</label>
                    <textarea name="detail" class="form-control" rows="5"><?= htmlspecialchars($row['detail']); ?></textarea>
                  </div>
                  
                  <div class="row">
                    <div class="col-md-6">
                      <div class="mb-4">
                        <label class="form-label">Kapasitas</label>
                        <input type="number" name="stok"
                               value="<?= htmlspecialchars($row['stok']); ?>"
                               class="form-control" required>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="mb-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                          <option value="Tersedia" <?= $row['status'] == "Tersedia" ? "selected" : ""; ?>>
                            Tersedia
                          </option>
                          <option value="Tidak Tersedia" <?= $row['status'] == "Tidak Tersedia" ? "selected" : ""; ?>>
                            Tidak Tersedia
                          </option>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- Kolom kanan -->
                <div class="col-md-6">
                  <div class="mb-4">
                    <label class="form-label">Gambar Saat Ini</label>
                    <div class="d-flex flex-column align-items-center">
                      <?php if (!empty($row['foto'])): ?>
                        <img src="<?= htmlspecialchars($imgPath); ?>"
                             class="img-preview mb-3"
                             style="max-width:250px; border-radius:8px;">
                      <?php else: ?>
                        <div class="text-center py-4 bg-light rounded w-100">
                          <i class="fas fa-image fs-1 text-muted mb-2"></i>
                          <p class="text-muted mb-0"><i>Tidak ada gambar</i></p>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                  
                  <div class="mb-4">
                    <label class="form-label">Upload Gambar Baru (Opsional)</label>
                    <div class="file-upload">
                      <label class="file-upload-label">
                        <i class="fas fa-cloud-upload-alt me-2"></i> Pilih File Gambar
                        <input type="file" name="foto" class="file-upload-input" accept="image/*">
                      </label>
                    </div>
                    <div class="form-text">
                      Format: JPG, JPEG, PNG, GIF. Maksimal 2MB.
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="d-flex gap-2 justify-content-end pt-3 border-top">
                <a href="ruangan.php" class="btn btn-secondary">
                  <i class="fas fa-times me-1"></i> Batal
                </a>
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save me-1"></i> Simpan Perubahan
                </button>
              </div>
            </form>
          </div> <!-- card-body -->
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
