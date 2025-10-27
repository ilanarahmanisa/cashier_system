<?php
require 'config/db.php';

$message = ''; // Inisialisasi pesan

// === 1. Buat tagihan otomatis setiap tanggal 1 === //
$currentMonth = date('F Y'); // Contoh: "Oktober 2025"

// Ambil semua pelanggan
$pelanggan = $conn->query("SELECT nik, nama, paket_wifi FROM pelanggan");
while ($row = $pelanggan->fetch_assoc()) {
    $nik = $row['nik'];
    $paket = $row['paket_wifi'];

    // Cek apakah sudah ada data pembayaran untuk bulan ini
    $check = $conn->prepare("SELECT * FROM pembayaran WHERE nik = ? AND bulan_dibayarkan = ?");
    $check->bind_param("ss", $nik, $currentMonth);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows == 0) {
        // Jika belum ada tagihan bulan ini, tambahkan
        $harga = 0;
        switch ($paket) {
            case '10Mbps': $harga = 100000; break;
            case '15Mbps': $harga = 150000; break;
            case '20Mbps': $harga = 200000; break;
            case '25Mbps': $harga = 250000; break;
        }

        $status = 'Belum Membayar';
        $insert = $conn->prepare("INSERT INTO pembayaran (nik, status_pembayaran, tunggakan, bulan_dibayarkan) VALUES (?, ?, ?, ?)");
        $insert->bind_param("ssis", $nik, $status, $harga, $currentMonth);
        $insert->execute();
    }
}

// === 2. Proses tindakan form === //
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $nik = $_POST['nik'];

        if ($_POST['action'] == 'bayar') {
            $bulan = $_POST['bulan'];
            $sql = "UPDATE pembayaran SET status_pembayaran='Lunas', tunggakan=0 WHERE nik=? AND bulan_dibayarkan=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $nik, $bulan);
            if ($stmt->execute()) {
                $message = "✅ Pembayaran berhasil dikonfirmasi.";
            } else {
                $message = "❌ Gagal melakukan pembayaran.";
            }
        } elseif ($_POST['action'] == 'penagihan') {
            $sql = "UPDATE pembayaran SET status_pembayaran='Sedang Dalam Penagihan' WHERE nik=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $nik);
            $message = $stmt->execute() ? "📩 Status diubah menjadi Penagihan." : "❌ Gagal memperbarui.";
        } elseif ($_POST['action'] == 'pencabutan') {
            $sql = "UPDATE pembayaran SET status_pembayaran='Sedang Dalam Proses Pencabutan' WHERE nik=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $nik);
            $message = $stmt->execute() ? "⚠️ Status diubah menjadi Pencabutan." : "❌ Gagal memperbarui.";
        }
    }
}

// === 3. Pagination & Fetch Data === //
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$total_rows = $conn->query("SELECT COUNT(*) AS total FROM pelanggan")->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$pembayaran = $conn->query("SELECT p.nik, p.nama, p.paket_wifi, pb.status_pembayaran, pb.tunggakan, pb.bulan_dibayarkan 
                            FROM pelanggan p 
                            LEFT JOIN pembayaran pb ON p.nik = pb.nik
                            ORDER BY pb.bulan_dibayarkan DESC
                            LIMIT $limit OFFSET $offset");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Status Pembayaran | Garuda WiFi Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #e2ebf0, #cfd9df);
    display: flex;
}

/* Sidebar */
.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: linear-gradient(180deg, #1e3c72, #2a5298);
    box-shadow: 2px 0 10px rgba(0,0,0,0.2);
    display: flex;
    flex-direction: column;
    align-items: center;
    padding-top: 30px;
    color: white;
}
.sidebar img {
    width: 100px; height: 100px;
    border-radius: 50%;
    object-fit: cover;
    margin-bottom: 10px;
    border: 3px solid rgba(255,255,255,0.5);
}
.sidebar h4 {
    font-weight: 600;
    color: #fff;
    margin-bottom: 25px;
}
.sidebar a {
    width: 85%;
    color: #ffffff;
    text-decoration: none;
    padding: 12px 15px;
    margin: 5px 0;
    border-radius: 10px;
    text-align: left;
    font-size: 15px;
    font-weight: 500;
    transition: 0.3s;
}
.sidebar a:hover, .sidebar a.active {
    background: rgba(255,255,255,0.2);
    transform: translateX(5px);
}

/* Content */
.content {
    margin-left: 260px;
    width: calc(100% - 260px);
    padding: 35px;
}
.container {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    padding: 30px;
}
h1 {
    color: #1e3c72;
    font-weight: 700;
    border-bottom: 3px solid #2a5298;
    padding-bottom: 10px;
    margin-bottom: 25px;
}
.btn-primary {
    background: linear-gradient(to right, #1e3c72, #2a5298);
    border: none;
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.btn-primary:hover {
    transform: scale(1.05);
}
table th {
    background: linear-gradient(135deg, #1e3c72, #2a5298);
    color: white;
    text-align: center;
}
table td {
    text-align: center;
    vertical-align: middle;
}
.status-belum { color: red; font-weight: bold; }
.status-lunas { color: green; font-weight: bold; }
.status-penagihan { color: orange; font-weight: bold; }
.status-pencabutan { color: darkred; font-weight: bold; }

/* Pagination */
.pagination .page-link {
    color: #1e3c72;
}
.pagination .page-item.active .page-link {
    background-color: #1e3c72;
    border-color: #1e3c72;
    color: white;
}
</style>
</head>

<body>
<!-- Sidebar -->
<div class="sidebar">
    <img src="looogo.png" alt="Logo">
    <h4>Garuda WiFi Admin</h4>
    <a href="index.php">Dashboard</a>
    <a href="pelanggan.php">Pelanggan</a>
    <a href="pemasangan.php">Pemasangan</a>
    <a href="pembayaran.php" class="active">Pembayaran</a>
</div>

<!-- Content -->
<div class="content">
    <h1>Status Pembayaran</h1>
    <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="container">
        <table class="table table-bordered text-center">
            <thead>
                <tr>
                    <th>NIK</th>
                    <th>Nama</th>
                    <th>Paket WiFi</th>
                    <th>Status</th>
                    <th>Tunggakan</th>
                    <th>Bulan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $pembayaran->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['nik']) ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['paket_wifi']) ?></td>
                    <td class="<?php
                        switch ($row['status_pembayaran']) {
                            case 'Lunas': echo 'status-lunas'; break;
                            case 'Belum Membayar': echo 'status-belum'; break;
                            case 'Sedang Dalam Penagihan': echo 'status-penagihan'; break;
                            case 'Sedang Dalam Proses Pencabutan': echo 'status-pencabutan'; break;
                        }
                    ?>"><?= htmlspecialchars($row['status_pembayaran']) ?></td>
                    <td>Rp<?= number_format($row['tunggakan'], 0, ',', '.') ?></td>
                    <td><?= htmlspecialchars($row['bulan_dibayarkan']) ?></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="nik" value="<?= htmlspecialchars($row['nik']) ?>">
                            <input type="hidden" name="bulan" value="<?= htmlspecialchars($row['bulan_dibayarkan']) ?>">
                            <button type="submit" name="action" value="bayar" class="btn btn-success btn-sm">Bayar</button>
                            <button type="submit" name="action" value="penagihan" class="btn btn-warning btn-sm">Penagihan</button>
                            <button type="submit" name="action" value="pencabutan" class="btn btn-danger btn-sm">Pencabutan</button>
                        </form>
                        <?php if ($row['status_pembayaran'] == 'Lunas'): ?>
                            <br><a href="invoice.php?nik=<?= urlencode($row['nik']) ?>&bulan=<?= urlencode($row['bulan_dibayarkan']) ?>"
                               target="_blank" class="btn btn-primary btn-sm mt-2">Cetak Invoice</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <nav>
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $page == 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page == $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
