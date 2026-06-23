<?php
session_start();
require __DIR__ . "/../config/config.php";

// Pastikan admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Tandai semua notifikasi sebagai terbaca
if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE notifikasi SET status='read' WHERE status='unread'");
    header("Location: notifikasi.php");
    exit();
}

// Ambil semua notifikasi
$result = $conn->query("SELECT * FROM notifikasi ORDER BY created_at DESC");
if (!$result) {
    die("Query gagal: " . $conn->error);
}

// Hitung unread untuk badge
$unreadCount = $conn
    ->query("SELECT COUNT(*) AS jml FROM notifikasi WHERE status = 'unread'")
    ->fetch_assoc()['jml'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - Meetme</title>

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Custom style -->
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            background: radial-gradient(circle at top left, #dbeafe, #eef2ff, #f9fafb);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 48px 16px;              /* lebih lega */
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .page-wrapper {
            width: 100%;
            max-width: 1200px;               /* dibesarkan dari 1000px */
        }

        h3.page-title {
            font-weight: 600;
            font-size: 1.7rem;               /* judul lebih besar */
        }

        .page-subtitle {
            font-size: 0.98rem;
        }

        .card-notif {
            border: none;
            border-radius: 22px;             /* radius lebih besar */
            overflow: hidden;
            box-shadow:
                0 24px 60px rgba(15, 23, 42, 0.14),
                0 0 0 1px rgba(148, 163, 184, 0.18);
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.94);
        }

        .card-notif .card-header {
            border-bottom: 1px solid rgba(226, 232, 240, 0.9);
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #f9fafb;
            padding: 18px 22px;              /* header lebih tinggi */
        }

        .card-notif .card-header .title-main {
            font-weight: 600;
            font-size: 1.1rem;
        }

        .card-notif .card-header small {
            font-size: 0.85rem;
        }

        .badge-unread-count {
            background: rgba(248, 250, 252, 0.15);
            border: 1px solid rgba(248, 250, 252, 0.3);
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.8rem;
        }

        .table {
            font-size: 0.95rem;              /* teks tabel sedikit lebih besar */
        }

        .table thead tr {
            background: #f8fafc;
        }

        .table thead th {
            padding-top: 14px;
            padding-bottom: 14px;
        }

        .table tbody tr td {
            padding-top: 12px;
            padding-bottom: 12px;
        }

        .table tbody tr.table-warning {
            background-color: #fff7ed !important;
        }

        .table tbody tr.table-warning td {
            border-bottom-color: #fed7aa;
        }

        .chip-status {
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .chip-unread {
            background: #fef3c7;
            color: #92400e;
        }

        .chip-read {
            background: #dcfce7;
            color: #166534;
        }

        .btn-glass {
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.5);
            background: rgba(248, 250, 252, 0.85);
            backdrop-filter: blur(6px);
            font-size: 0.9rem;
            padding: 7px 14px;
        }

        .btn-glass:hover {
            background: rgba(241, 245, 249, 0.98);
        }

        @media (max-width: 576px) {
            body {
                padding: 20px 8px;
            }
            .card-notif {
                border-radius: 16px;
            }
            .table {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>

<div class="page-wrapper">
    <!-- Header halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-title mb-1">Daftar Notifikasi</h3>
            <small class="text-muted page-subtitle">
                Semua notifikasi sistem Meetme yang masuk ke akun Anda.
            </small>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="dashboard.php" class="btn btn-light btn-sm btn-glass">
                <i class="bi bi-arrow-left-short"></i> Kembali
            </a>
            <a href="notifikasi.php?mark_all_read=1"
               class="btn btn-primary btn-sm"
               onclick="return confirm('Tandai semua notifikasi sebagai terbaca?');">
                <i class="bi bi-check2-circle"></i> Tandai Semua Terbaca
            </a>
        </div>
    </div>

    <!-- Card tabel notifikasi -->
    <div class="card card-notif">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <div class="title-main">Notifikasi Terbaru</div>
                <small class="text-white-50">
                    Klik "Tandai Semua Terbaca" untuk mengosongkan badge notifikasi.
                </small>
            </div>
            <span class="badge-unread-count">
                <i class="bi bi-bell-fill me-1"></i>
                <?= (int)$unreadCount; ?> belum terbaca
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 70px;">No</th>
                            <th>Pesan</th>
                            <th style="width: 150px;">Status</th>
                            <th style="width: 210px;">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                            <tr class="<?= $row['status'] === 'unread' ? 'table-warning' : ''; ?>">
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['pesan']); ?></td>
                                <td>
                                    <?php if ($row['status'] === 'unread'): ?>
                                        <span class="chip-status chip-unread">
                                            <i class="bi bi-dot"></i> Belum dibaca
                                        </span>
                                    <?php else: ?>
                                        <span class="chip-status chip-read">
                                            <i class="bi bi-check2"></i> Sudah dibaca
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                Belum ada notifikasi yang tercatat.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /card -->

</div><!-- /page-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
