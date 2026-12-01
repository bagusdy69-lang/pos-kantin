<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$nama = $_SESSION['nama'] ?? 'Pengguna';

// Tanggal awal dan akhir laporan
$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-01');
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');

// Validasi tanggal
if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai) ||
    $tanggal_mulai > $tanggal_selesai
) {
    die("Rentang tanggal tidak valid.");
}

// Ambil ringkasan stok
$stmt = mysqli_prepare($conn, "
    SELECT
        COALESCE(SUM(CASE
            WHEN jenis = 'masuk' THEN jumlah
            ELSE 0
        END), 0) AS total_masuk,

        COALESCE(SUM(CASE
            WHEN jenis IN ('keluar', 'penjualan') THEN jumlah
            ELSE 0
        END), 0) AS total_keluar

    FROM stock_movements
    WHERE DATE(tanggal) BETWEEN ? AND ?
");

mysqli_stmt_bind_param($stmt, "ss", $tanggal_mulai, $tanggal_selesai);
mysqli_stmt_execute($stmt);

$ringkasan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Ambil riwayat stok
$stmt = mysqli_prepare($conn, "
    SELECT
        sm.*,
        p.kode_barang,
        p.nama_barang,
        u.nama AS nama_pengguna
    FROM stock_movements sm
    LEFT JOIN products p ON sm.produk_id = p.id
    LEFT JOIN users u ON sm.user_id = u.id
    WHERE DATE(sm.tanggal) BETWEEN ? AND ?
    ORDER BY sm.tanggal DESC, sm.id DESC
");

mysqli_stmt_bind_param($stmt, "ss", $tanggal_mulai, $tanggal_selesai);
mysqli_stmt_execute($stmt);

$riwayat = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Stok</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        h2 {
            margin-bottom: 5px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .filter form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: end;
        }

        .filter label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .filter input {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            padding: 11px 18px;
            border: none;
            background: #2563eb;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, .05);
        }

        .card h3 {
            margin: 0 0 12px;
            color: #666;
            font-size: 15px;
        }

        .number {
            font-size: 28px;
            font-weight: bold;
        }

        .masuk {
            color: #16a34a;
        }

        .keluar {
            color: #dc2626;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            min-width: 750px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f8fafc;
        }

        .badge {
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-masuk {
            background: #dcfce7;
            color: #15803d;
        }

        .badge-keluar,
        .badge-penjualan {
            background: #fee2e2;
            color: #b91c1c;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .summary {
                grid-template-columns: 1fr;
            }
        }

        @media print {

            .filter,
            .back {
                display: none;
            }

            body {
                background: white;
            }

            .card,
            .table-box {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <a href="index.php" class="back">← Kembali ke Laporan</a>

        <h2>Laporan Stok Masuk dan Keluar</h2>
        <p class="subtitle">
            Laporan pergerakan stok produk
        </p>

        <div class="filter">
            <form method="GET">

                <div>
                    <label>Tanggal Mulai</label>
                    <input type="date" name="mulai" value="<?= htmlspecialchars($tanggal_mulai) ?>" required>
                </div>

                <div>
                    <label>Tanggal Selesai</label>
                    <input type="date" name="selesai" value="<?= htmlspecialchars($tanggal_selesai) ?>" required>
                </div>

                <button type="submit">Tampilkan</button>
                <button type="button" onclick="window.print()">
                    Cetak Laporan
                </button>

            </form>
        </div>

        <div class="summary">

            <div class="card">
                <h3>Total Stok Masuk</h3>
                <div class="number masuk">
                    <?= number_format((int) $ringkasan['total_masuk'], 0, ',', '.') ?>
                </div>
            </div>

            <div class="card">
                <h3>Total Stok Keluar</h3>
                <div class="number keluar">
                    <?= number_format((int) $ringkasan['total_keluar'], 0, ',', '.') ?>
                </div>
            </div>

        </div>

        <div class="table-box">

            <h3>Riwayat Pergerakan Stok</h3>

            <p>
                Periode:
                <?= date('d-m-Y', strtotime($tanggal_mulai)) ?>
                sampai
                <?= date('d-m-Y', strtotime($tanggal_selesai)) ?>
            </p>

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kode Produk</th>
                        <th>Nama Produk</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                        <th>Pengguna</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($riwayat) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($row['tanggal'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['kode_barang'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_barang'] ?? '-') ?>
                                </td>

                                <td>
                                    <span class="badge badge-<?= htmlspecialchars($row['jenis']) ?>">
                                        <?= htmlspecialchars(ucfirst($row['jenis'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= number_format((int) $row['jumlah'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['keterangan'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_pengguna'] ?? '-') ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" style="text-align:center;">
                                Tidak ada riwayat stok pada periode ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</body>

</html>