<?php
require 'config/db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        function getHargaBulanan($paket_wifi) {
            switch ($paket_wifi) {
                case '10Mbps': return 100000;
                case '15Mbps': return 150000;
                case '20Mbps': return 200000;
                case '25Mbps': return 250000;
                default: return 0;
            }
        }

        if ($action === 'tambah') {
            $nik = $_POST['nik'];
            $nama = $_POST['nama'];
            $hp = $_POST['hp'];
            $alamat = $_POST['alamat'];
            $paket_wifi = $_POST['paket_wifi'];
            $harga_bulanan = getHargaBulanan($paket_wifi);

            $sql = "INSERT INTO pelanggan (nik, nama, hp, alamat, paket_wifi, harga_bulanan) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssd", $nik, $nama, $hp, $alamat, $paket_wifi, $harga_bulanan);
            $message = $stmt->execute() ? "✅ Pelanggan berhasil ditambahkan!" : "❌ Gagal menambahkan pelanggan: " . $stmt->error;
        } elseif ($action === 'hapus') {
            $nik = $_POST['nik'];

            $stmt1 = $conn->prepare("DELETE FROM pembayaran WHERE nik = ?");
            $stmt1->bind_param("s", $nik);
            $stmt1->execute();

            $stmt1 = $conn->prepare("DELETE FROM pemasangan WHERE nik = ?");
            $stmt1->bind_param("s", $nik);
            $stmt1->execute();

            $stmt2 = $conn->prepare("DELETE FROM pelanggan WHERE nik = ?");
            $stmt2->bind_param("s", $nik);
            $stmt2->execute();

            $message = "🗑️ Pelanggan berhasil dihapus!";
            $stmt1->close();
            $stmt2->close();
        } elseif ($action === 'edit') {
            $nik = $_POST['nik'];
            $nama = $_POST['nama'];
            $hp = $_POST['hp'];
            $alamat = $_POST['alamat'];
            $paket_wifi = $_POST['paket_wifi'];
            $harga_bulanan = getHargaBulanan($paket_wifi);

            $sql = "UPDATE pelanggan SET nama=?, hp=?, alamat=?, paket_wifi=?, harga_bulanan=? WHERE nik=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssds", $nama, $hp, $alamat, $paket_wifi, $harga_bulanan, $nik);
            $message = $stmt->execute() ? "✅ Data pelanggan diperbarui!" : "❌ Gagal memperbarui: " . $stmt->error;
        }
    }
}

// === PAGINATION & SORTING ===
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$sort_order = isset($_GET['sort']) ? $_GET['sort'] : 'ASC';
$order_sql = ($sort_order == 'DESC') ? 'DESC' : 'ASC';

$total_rows = $conn->query("SELECT COUNT(*) AS total FROM pelanggan")->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT * FROM pelanggan ORDER BY nama $order_sql LIMIT $limit OFFSET $offset";
$pelanggan = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Pelanggan | Garuda WiFi Admin</title>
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

/* === Buttons === */
.btn-primary,
.btn-import,
.btn-sort {
    background: linear-gradient(to right, #1e3c72, #2a5298);
    border: none;
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    color: white;
}

.btn-primary:hover,
.btn-import:hover,
.btn-sort:hover {
    transform: scale(1.05);
    box-shadow: 0 0 10px rgba(30, 60, 114, 0.4);
}

.btn-import {
    margin-left: 10px;
}

/* Table */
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

/* Dropdown Sort */
.sort-container {
    margin-left: auto;
}
.sort-container select {
    border-radius: 10px;
    border: 2px solid #1e3c72;
    color: #1e3c72;
    padding: 6px 10px;
    font-weight: 500;
}
</style>
</head>
<body>

<!-- === Sidebar === -->
<div class="sidebar">
    <img src="looogo.png" alt="Logo Garuda WiFi">
    <h4>Garuda WiFi Admin</h4>
    <a href="index.php">Dashboard</a>
    <a href="pelanggan.php" class="active">Pelanggan</a>
    <a href="pemasangan.php">Pemasangan</a>
    <a href="pembayaran.php">Pembayaran</a>
</div>

<!-- === Main Content === -->
<div class="content">
    <div class="container">
        <h1>Data Pelanggan</h1>

        <?php if ($message): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="d-flex mb-3 align-items-center">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">+ Tambah Pelanggan</button>
            <a href="import_pelanggan.php" class="btn btn-import">Import Data</a>

            <div class="sort-container ms-auto">
                <form method="GET">
                    <label for="sort">Urutkan :</label>
                    <select name="sort" id="sort" onchange="this.form.submit()">
                        <option value="ASC" <?= $sort_order == 'ASC' ? 'selected' : '' ?>>Nama A - Z</option>
                        <option value="DESC" <?= $sort_order == 'DESC' ? 'selected' : '' ?>>Nama Z - A</option>
                    </select>
                </form>
            </div>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>NIK</th>
                    <th>Nama</th>
                    <th>No Hp</th>
                    <th>Alamat</th>
                    <th>Paket WiFi</th>
                    <th>Harga Bulanan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $pelanggan->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nik']) ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['hp']) ?></td>
                        <td><?= htmlspecialchars($row['alamat']) ?></td>
                        <td><?= htmlspecialchars($row['paket_wifi']) ?></td>
                        <td>Rp<?= number_format($row['harga_bulanan'], 0, ',', '.') ?></td>
                        <td>
                            <button class="btn btn-warning btn-sm" 
                                data-bs-toggle="modal" 
                                data-bs-target="#editModal" 
                                data-nik="<?= $row['nik'] ?>"
                                data-nama="<?= $row['nama'] ?>"
                                data-hp="<?= $row['hp'] ?>"
                                data-alamat="<?= $row['alamat'] ?>"
                                data-paket="<?= $row['paket_wifi'] ?>">Edit</button>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="nik" value="<?= htmlspecialchars($row['nik']) ?>">
                                <button type="submit" name="action" value="hapus" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <nav>
            <ul class="pagination justify-content-center">
                <?php for ($i=1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&sort=<?= $sort_order ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Pelanggan Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">NIK</label>
          <input type="text" name="nik" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Nomor HP</label>
          <input type="text" name="hp" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Paket WiFi</label>
          <select name="paket_wifi" class="form-select" required>
            <option value="">-- Pilih Paket --</option>
            <option value="10Mbps">10 Mbps</option>
            <option value="15Mbps">15 Mbps</option>
            <option value="20Mbps">20 Mbps</option>
            <option value="25Mbps">25 Mbps</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="action" value="tambah" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Pelanggan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="nik" id="editNik">
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama" id="editNama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Nomor HP</label>
          <input type="text" name="hp" id="editHp" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" id="editAlamat" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Paket WiFi</label>
          <select name="paket_wifi" id="editPaket_wifi" class="form-select" required>
            <option value="10Mbps">10 Mbps</option>
            <option value="15Mbps">15 Mbps</option>
            <option value="20Mbps">20 Mbps</option>
            <option value="25Mbps">25 Mbps</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="action" value="edit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
const editModal = document.getElementById('editModal')
editModal.addEventListener('show.bs.modal', event => {
  const button = event.relatedTarget
  document.getElementById('editNik').value = button.getAttribute('data-nik')
  document.getElementById('editNama').value = button.getAttribute('data-nama')
  document.getElementById('editHp').value = button.getAttribute('data-hp')
  document.getElementById('editAlamat').value = button.getAttribute('data-alamat')
  document.getElementById('editPaket_wifi').value = button.getAttribute('data-paket')
})
</script>
</body>
</html>
