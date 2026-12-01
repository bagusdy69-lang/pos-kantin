<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$query = mysqli_query($conn, "
    SELECT
        sm.id,
        sm.jenis,
        sm.jumlah,
        sm.keterangan,
        sm.tanggal,
        p.kode_barang,
        p.nama_barang,
        u.nama AS nama_pengguna
    FROM stock_movements sm
    INNER JOIN products p ON sm.produk_id = p.id
    LEFT JOIN users u ON sm.user_id = u.id
    ORDER BY sm.tanggal DESC, sm.id DESC
");

if (!$query) {
    die("Gagal mengambil riwayat stok: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Stok - POS Kantin</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }

        h2 {
            color: #1e293b;
        }

        .kembali {
            display: inline-block;
            margin: 15px 0;
            color: #2563eb;
            text-decoration: none;
        }

        .tabel-container {
            overflow-x: auto;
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

        .penjualan {
            color: #dc2626;
            font-weight: bold;
        }

        .masuk {
            color: #16a34a;
            font-weight: bold;
        }

        .kosong {
            text-align: center;
            padding: 20px;
        }

        @media (max-width: 700px) {
            body {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

    <h2>Riwayat Perubahan Stok</h2>
    <p>Daftar aktivitas perubahan stok produk.</p>

    <a class="kembali" href="index.php">
        &larr; Kembali ke Data Produk
    </a>

    <div class="tabel-container">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Kode Produk</th>
                    <th>Nama Produk</th>
                    <th>Jenis Perubahan</th>
                    <th>Jumlah</th>
                    <th>Pengguna</th>
                    <th>Keterangan</th>
                </tr>
            </thead>

            <tbody>
                <?php if (mysqli_num_rows($query) > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($query)): ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= date('d-m-Y H:i', strtotime($row['tanggal'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['kode_barang']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['nama_barang']) ?>
                            </td>

                            <td>
                                <?php
                                $jenis = strtolower($row['jenis']);
                                $class = ($jenis === 'penjualan') ? 'penjualan' : 'masuk';
                                ?>
                                <span class="<?= $class ?>">
                                    <?= htmlspecialchars(ucfirst($row['jenis'])) ?>
                                </span>
                            </td>

                            <td><?= (int) $row['jumlah'] ?></td>

                            <td>
                                <?= htmlspecialchars($row['nama_pengguna'] ?? 'Tidak diketahui') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['keterangan'] ?? '-') ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="kosong">
                            Belum ada riwayat perubahan stok.
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>

</html>