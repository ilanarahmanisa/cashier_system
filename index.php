<?php
require 'config/db.php';

// Query Data
$sql_pelanggan = "SELECT COUNT(*) as total FROM pelanggan";
$result_pelanggan = $conn->query($sql_pelanggan);
$total_pelanggan = ($result_pelanggan->num_rows > 0) ? $result_pelanggan->fetch_assoc()['total'] : 0;

$sql_belum_lunas = "SELECT COUNT(*) as total FROM pembayaran WHERE status_pembayaran = 'Menunggak'";
$result_belum_lunas = $conn->query($sql_belum_lunas);
$total_belum_lunas = ($result_belum_lunas->num_rows > 0) ? $result_belum_lunas->fetch_assoc()['total'] : 0;

$sql_lunas_bayar = "SELECT COUNT(*) as total FROM pembayaran WHERE status_pembayaran = 'Lunas'";
$result_lunas_bayar = $conn->query($sql_lunas_bayar);
$total_lunas_bayar = ($result_lunas_bayar->num_rows > 0) ? $result_lunas_bayar->fetch_assoc()['total'] : 0;

$sql_total_uang = "SELECT SUM(harga_bulanan) as total_uang FROM pelanggan";
$result_total_uang = $conn->query($sql_total_uang);
$uang1 = ($result_total_uang->num_rows > 0) ? $result_total_uang->fetch_assoc()['total_uang'] : 0;

$sql_total_uang_menunggak = "SELECT SUM(pelanggan.harga_bulanan) as total_uang 
                             FROM pelanggan 
                             JOIN pembayaran ON pelanggan.nik = pembayaran.nik
                             WHERE pembayaran.status_pembayaran = 'Menunggak'";
$result_total_uang_menunggak = $conn->query($sql_total_uang_menunggak);
$uang2 = ($result_total_uang_menunggak->num_rows > 0) ? $result_total_uang_menunggak->fetch_assoc()['total_uang'] : 0;

$sql_total_uang_lunas = "SELECT SUM(pelanggan.harga_bulanan) as total_uang 
                         FROM pelanggan 
                         JOIN pembayaran ON pelanggan.nik = pembayaran.nik
                         WHERE pembayaran.status_pembayaran = 'Lunas'";
$result_total_uang_lunas = $conn->query($sql_total_uang_lunas);
$uang3 = ($result_total_uang_lunas->num_rows > 0) ? $result_total_uang_lunas->fetch_assoc()['total_uang'] : 0;

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | Garuda WiFi</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body {
        margin: 0;
        font-family: 'Poppins', sans-serif;
        display: flex;
        background: linear-gradient(135deg, #cfe0fc, #e2ebf0);
        color: #333;
        min-height: 100vh;
    }

    /* === Sidebar === */
    .sidebar {
        width: 250px;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        background: linear-gradient(180deg, #1e3a8a, #2563eb);
        padding: 30px 20px;
        box-shadow: 3px 0 10px rgba(0, 0, 0, 0.15);
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .sidebar .brand img {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        margin-bottom: 10px;
    }

    .sidebar .brand h4 {
        color: #fff;
        font-weight: 700;
        margin-bottom: 30px;
    }

    .sidebar .nav-link {
        color: #e0e7ff;
        text-decoration: none;
        font-weight: 500;
        padding: 12px 15px;
        width: 100%;
        border-radius: 10px;
        text-align: left;
        transition: all 0.3s ease;
    }

    .sidebar .nav-link:hover {
        background: rgba(255, 255, 255, 0.2);
        color: #fff;
        transform: translateX(5px);
    }

    .sidebar .nav-link.active {
        background: rgba(255, 255, 255, 0.25);
        color: #fff;
        font-weight: 600;
        box-shadow: inset 0 0 8px rgba(255,255,255,0.3);
    }

    /* === Content === */
    .content {
        margin-left: 260px;
        padding: 40px;
        width: calc(100% - 260px);
    }

    .container-box {
        background: rgba(255, 255, 255, 0.6);
        backdrop-filter: blur(15px);
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }

    h1 {
        font-weight: 700;
        color: #1e3a8a;
        margin-bottom: 10px;
    }

    p {
        color: #555;
        font-size: 15px;
    }

    /* === Card Statistik === */
    .stats {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-top: 30px;
    }

    .card-box {
        flex: 1;
        min-width: 280px;
        background: linear-gradient(135deg, #60a5fa, #2563eb);
        border-radius: 20px;
        color: #fff;
        text-align: center;
        padding: 30px 20px;
        box-shadow: 0 8px 15px rgba(37,99,235,0.3);
        transition: 0.3s;
    }

    .card-box:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 20px rgba(37,99,235,0.4);
    }

    .card-box h3 {
        font-weight: 600;
    }

    .card-box.orange {
        background: linear-gradient(135deg, #ef436bff, #e97993ff);
        box-shadow: 0 8px 15px rgba(88, 4, 31, 0.3);
    }

    .card-box.green {
        background: linear-gradient(135deg, #10b981, #34d399);
        box-shadow: 0 8px 15px rgba(16,185,129,0.3);
    }

    footer {
        margin-top: 50px;
        text-align: center;
        font-size: 13px;
        color: #666;
    }
</style>
</head>
<body>

    <!-- ==== Sidebar ==== -->
    <div class="sidebar text-center">
        <div class="brand">
            <img src="looogo.png" alt="Logo Garuda WiFi">
            <h4>Garuda WiFi Admin</h4>
        </div>
        <nav class="nav flex-column">
            <a href="index.php" class="nav-link active">Dashboard</a>
            <a href="pelanggan.php" class="nav-link">Pelanggan</a>
            <a href="pemasangan.php" class="nav-link">Pemasangan</a>
            <a href="pembayaran.php" class="nav-link">Pembayaran</a>
            <a href="login.php" class="nav-link">Logout</a>
        </nav>
    </div>

    <!-- ==== Content ==== -->
    <div class="content">
        <div class="container-box">
            <h1>Dashboard Pendataan Pelanggan</h1>
            <p>Selamat datang di sistem Garuda WiFi. Kelola data pelanggan, pemasangan, dan pembayaran dengan mudah.</p>

            <div class="stats">
                <div class="card-box orange">
                    <h3>Pelanggan</h3>
                    <p><?php echo $total_pelanggan; ?> Orang</p>
                    <h5>Rp <?php echo number_format($uang1, 0, ',', '.'); ?></h5>
                </div>
                <div class="card-box">
                    <h3>Belum Bayar</h3>
                    <p><?php echo $total_belum_lunas; ?> Orang</p>
                    <h5>Rp <?php echo number_format($uang2, 0, ',', '.'); ?></h5>
                </div>
                <div class="card-box green">
                    <h3>Lunas Bayar</h3>
                    <p><?php echo $total_lunas_bayar; ?> Orang</p>
                    <h5>Rp <?php echo number_format($uang3, 0, ',', '.'); ?></h5>
                </div>
            </div>
        </div>

        <footer>
            © 2025 Garuda WiFi
        </footer>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
