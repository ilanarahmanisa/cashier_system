<?php
require 'config/db.php';

$message = ''; // Inisialisasi pesan

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $nik = $_POST['nik'];
        $status = $_POST['status'];

        $sql = "UPDATE pemasangan SET status = ? WHERE nik = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $status, $nik);

        if ($stmt->execute()) {
            $message = "✅ Status pemasangan berhasil diperbarui!";
        } else {
            $message = "❌ Gagal memperbarui status: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Cek data pelanggan yang belum ada di tabel pemasangan
$sql_missing = "INSERT INTO pemasangan (nik, status)
    SELECT p.nik, 'Belum Dipasang'
    FROM pelanggan p
    LEFT JOIN pemasangan ps ON p.nik = ps.nik
    WHERE ps.nik IS NULL";
$conn->query($sql_missing);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$result = $conn->query("SELECT COUNT(*) AS total FROM pelanggan");
$total_rows = $result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$pemasangan = $conn->query("SELECT p.nik, p.nama, ps.status 
    FROM pelanggan p 
    LEFT JOIN pemasangan ps ON p.nik = ps.nik
    LIMIT $limit OFFSET $offset");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Status Pemasangan | Garuda WiFi Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #e2ebf0, #cfd9df);
    display: flex;
}

/* === Sidebar === */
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
    width: 100px;
    height: 100px;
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

/* === Content === */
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
    <a href="pemasangan.php" class="active">Pemasangan</a>
    <a href="pembayaran.php">Pembayaran</a>
    
</div>

<!-- Content -->
<div class="content">
    <h1>Status Pemasangan</h1>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="container">
        <table class="table table-bordered text-center">
            <thead>
                <tr>
                    <th>NIK</th>
                    <th>Nama</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $pemasangan->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nik']) ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['status'] ?? 'Belum Dipasang') ?></td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="nik" value="<?= htmlspecialchars($row['nik']) ?>">
                                <select name="status" class="form-select" required>
                                    <option value="Belum Dipasang" <?= ($row['status'] ?? '') === 'Belum Dipasang' ? 'selected' : '' ?>>Belum Dipasang</option>
                                    <option value="Sudah Terpasang" <?= ($row['status'] ?? '') === 'Sudah Terpasang' ? 'selected' : '' ?>>Sudah Terpasang</option>
                                    <option value="Berhenti" <?= ($row['status'] ?? '') === 'Berhenti' ? 'selected' : '' ?>>Berhenti</option>
                                </select>
                                <button type="submit" name="action" value="update_status" class="btn btn-primary btn-sm mt-2">Update</button>
                            </form>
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

        <a class="btn btn-secondary mt-3" href="index.php">⬅ Kembali</a>
    </div>
</div>
</body>
</html>
