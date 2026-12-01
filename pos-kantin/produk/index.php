<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

// Ambil semua produk
$query = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");

if (!$query) {
    die("Gagal mengambil data produk: " . mysqli_error($conn));
}

// Hitung produk yang stoknya menipis
$queryMenipis = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM products
    WHERE stok <= stok_minimum
");

if (!$queryMenipis) {
    die("Gagal menghitung stok: " . mysqli_error($conn));
}

$totalMenipis = mysqli_fetch_assoc($queryMenipis)['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Produk - POS Kantin</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        h2 {
            color: #1e293b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #2563eb;
            color: white;
        }

        a {
            text-decoration: none;
        }

        .edit {
            background: #f59e0b;
            color: white;
            padding: 7px 12px;
            border-radius: 5px;
        }

        .hapus {
            background: #dc2626;
            color: white;
            padding: 7px 12px;
            border-radius: 5px;
        }

        .tambah {
            background: #16a34a;
            color: white;
            padding: 9px 14px;
            border-radius: 5px;
        }

        .peringatan {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .aman {
            background: #dcfce7;
            color: #166534;
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 13px;
        }

        .menipis {
            background: #fee2e2;
            color: #991b1b;
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: bold;
        }

        .tabel-container {
            overflow-x: auto;
        }

        @media (max-width: 700px) {
            body {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

    <h2>Data Produk</h2>
    <p>Daftar produk POS Kantin</p>

    <p><a href="../dashboard/index.php">Kembali ke Dashboard</a></p>

    <?php if ($totalMenipis > 0): ?>
        <div class="peringatan">
            <strong>Perhatian!</strong>
            Ada <?= (int) $totalMenipis ?> produk yang stoknya menipis.
            Segera lakukan penambahan stok.
        </div>
    <?php else: ?>
        <div class="peringatan" style="background:#dcfce7;color:#166534;">
            <strong>Bagus!</strong>
            Semua produk memiliki stok yang aman.
        </div>
    <?php endif; ?>

    <p>
        <a href="tambah.php" class="tambah">+ Tambah Produk</a>

        <a href="riwayat_stok.php" class="tambah">
            Riwayat Stok
        </a>
    </p>

    <div class="tabel-container">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Stok Minimum</th>
                    <th>Status Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php
                $no = 1;

                while ($produk = mysqli_fetch_assoc($query)):
                    $stokMenipis = $produk['stok'] <= $produk['stok_minimum'];
                    ?>

                    <tr>
                        <td><?= $no++ ?></td>

                        <td><?= htmlspecialchars($produk['kode_barang']) ?></td>

                        <td><?= htmlspecialchars($produk['nama_barang']) ?></td>

                        <td>
                            Rp <?= number_format($produk['harga_beli'], 0, ',', '.') ?>
                        </td>

                        <td>
                            Rp <?= number_format($produk['harga_jual'], 0, ',', '.') ?>
                        </td>

                        <td><?= (int) $produk['stok'] ?></td>

                        <td><?= (int) $produk['stok_minimum'] ?></td>

                        <td>
                            <?php if ($stokMenipis): ?>
                                <span class="menipis">Stok Menipis</span>
                            <?php else: ?>
                                <span class="aman">Aman</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a class="edit" href="edit.php?id=<?= (int) $produk['id'] ?>">
                                Edit
                            </a>

                            <a class="hapus" href="hapus.php?id=<?= (int) $produk['id'] ?>"
                                onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                Hapus
                            </a>
                        </td>
                    </tr>

                <?php endwhile; ?>

                <?php if (mysqli_num_rows($query) === 0): ?>
                    <tr>
                        <td colspan="9">Belum ada data produk.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>

</html>