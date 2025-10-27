<?php
require 'config/db.php';

if (isset($_GET['nik'])) {
    $nik = $_GET['nik'];
} else {
    die("Invalid request.");
}

// Ambil data pelanggan dan pembayaran
$sql = "SELECT p.nama, p.paket_wifi, p.hp, pb.tunggakan, pb.bulan_dibayarkan
        FROM pelanggan p
        JOIN pembayaran pb ON p.nik = pb.nik
        WHERE p.nik = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $nik);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Data tidak ditemukan.");
}

// Menentukan harga bulanan berdasarkan paket WiFi
$harga_bulanan = 0;
switch ($data['paket_wifi']) {
    case '10Mbps':
        $harga_bulanan = 100000;
        break;
    case '15Mbps':
        $harga_bulanan = 150000;
        break;
    case '20Mbps':
        $harga_bulanan = 200000;
        break;
    case '25Mbps':
        $harga_bulanan = 250000;
        break;
    default:
        $harga_bulanan = 0;
        break;
}
$nomor_wa = htmlspecialchars($data['hp']);
$link_wa = "https://wa.me/$nomor_wa";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Pembayaran</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #e2ebf0, #cfd9df);
            margin: 0;
            padding: 20px;
        }
        .invoice {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            padding: 30px 40px;
            max-width: 650px;
            margin: auto;
            animation: fadeIn 0.8s ease-in-out;
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 3px solid #1e3c72;
            padding-bottom: 10px;
        }
        .header h1 {
            color: #1e3c72;
            font-size: 28px;
            font-weight: 700;
        }
        .header p {
            color: #555;
            font-size: 14px;
        }
        .details p {
            font-size: 16px;
            color: #333;
            margin: 8px 0;
        }
        .button {
            display: inline-block;
            background: linear-gradient(90deg, #1e3c72, #2a5298);
            color: #fff;
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s ease;
        }
        .button:hover {
            background: linear-gradient(90deg, #2a5298, #1e3c72);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(30, 60, 114, 0.4);
        }
        .footer {
            text-align: center;
            font-size: 13px;
            color: #888;
            margin-top: 25px;
        }
        .btn-container {
            margin-top: 25px;
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        button {
            border: none;
            background: linear-gradient(90deg, #1e3c72, #2a5298);
            color: white;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        button:hover {
            transform: scale(1.05);
            background: linear-gradient(90deg, #2a5298, #1e3c72);
        }
        button a {
            color: white;
            text-decoration: none;
        }
        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(-20px);}
            to {opacity: 1; transform: translateY(0);}
        }

        /* Mode cetak */
        @media print {
            .button, .btn-container { display: none; }
            body { background: white; }
            .invoice { box-shadow: none; border: none; }
        }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="header">
            <h1>Invoice Pembayaran</h1>
            <p>GARUDA COMPUTER - Internet Service Provider</p>
        </div>
        <div class="details">
            <p><strong>Nama:</strong> <?= htmlspecialchars($data['nama']) ?></p>
            <p><strong>Paket WiFi:</strong> <?= htmlspecialchars($data['paket_wifi']) ?></p>
            <p><strong>Bulan Dibayarkan:</strong> <?= htmlspecialchars($data['bulan_dibayarkan']) ?></p>
            <p><strong>Total Dibayarkan:</strong> Rp<?= number_format($harga_bulanan, 0, ',', '.') ?></p>
            <p><strong>Status:</strong> LUNAS</p>
        </div>

        <p>Terima kasih telah melakukan pembayaran tepat waktu.  
        Silakan hubungi admin kami melalui WhatsApp.</p>

        <div class="btn-container">
            <a href="<?= $link_wa ?>" target="_blank" class="button">Hubungi via WhatsApp</a>
            <button onclick="window.print()">Cetak Invoice</button>
            <button><a href="pembayaran.php">Kembali</a></button>
        </div>

        <div class="footer">
            <p>&copy; 2025 GARUDA WiFi — All Rights Reserved</p>
        </div>
    </div>
</body>
</html>
