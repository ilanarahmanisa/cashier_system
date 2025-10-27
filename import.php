<?php
// Konfigurasi database
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'dashboard_wifi';

// Membuat koneksi
$conn = new mysqli($host, $user, $password, $dbname);

// Periksa koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
        $fileTmpPath = $_FILES['file']['tmp_name'];

        // Cek apakah file dapat dibuka
        if (($handle = fopen($fileTmpPath, "r")) !== false) {
            // Lewati header (opsional, sesuai file CSV Anda)
            fgetcsv($handle);

            // Query untuk memasukkan data
            $query = "INSERT INTO pelanggan (nik, nama, hp, alamat, paket_wifi, harga_bulanan) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);

            if (!$stmt) {
                die("Query preparation error: " . $conn->error);
            }

            $rowCount = 0;

            while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                $nik = $data[0];
                $nama = $data[1];
                $hp = $data[2];
                $alamat = $data[3];
                $paket_wifi = $data[4];
                $harga_bulanan = $data[5];

                // Bind parameter
                $stmt->bind_param("sssssd", $nik, $nama, $hp, $alamat, $paket_wifi, $harga_bulanan);

                // Eksekusi query
                if ($stmt->execute()) {
                    $rowCount++;
                }
            }

            fclose($handle);
            $stmt->close();
            $successMessage = "Data berhasil diimpor! Sebanyak $rowCount baris data ditambahkan.";
        } else {
            $successMessage = "Gagal membuka file.";
        }
    } else {
        $successMessage = "Harap unggah file CSV yang valid.";
    }
}

// Tutup koneksi
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Pelanggan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            width: auto;
            height: auto;
        }
        .header {
            background-color: #00bcd4;
            color: white;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
        }
        .button {
            background-color: #00bcd4;
            color: white;
            padding: 10px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            border-radius: 5px;
            margin: 15px 0;
            cursor: pointer;
        }
        .button:hover {
            background-color: #0097a7;
        }
        .alert-success {
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">Import Pelanggan</div>
        <p>Untuk mengimpor pelanggan, unduh terlebih dahulu template format CSV-nya:</p>
        <a href="https://drive.usercontent.google.com/u/0/uc?id=1LYgg1XQLhA5T1PFM1xlbPygae2XMf10R&export=download" class="button">DOWNLOAD FILE CSV</a>
        <p>Pastikan formatnya telah terbentuk dengan benar.</p>

        <?php if ($successMessage): ?>
            <div class="alert alert-success" role="alert">
                <?= htmlspecialchars($successMessage) ?>
            </div>
        <?php endif; ?>

        <form action="import.php" method="POST" enctype="multipart/form-data">
            <label for="file">Pilih CSV File</label><br>
            <input type="file" id="file" name="file" class="form-control mt-2" required>
            <button type="submit" class="btn btn-primary mt-3">Submit</button>
        </form>
        <br>
        <a class="btn btn-dark" href="pelanggan.php" role="button">Kembali</a>
    </div>
</body>
</html>
