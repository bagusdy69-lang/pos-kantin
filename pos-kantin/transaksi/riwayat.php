<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$query = mysqli_query($conn, "
    SELECT
        t.id,
        t.kode_transaksi,
        t.nomor_antrean,
        t.total,
        t.tanggal,
        u.nama AS nama_kasir
    FROM transactions t
    LEFT JOIN users u ON t.user_id = u.id
    ORDER BY t.id DESC
");

if (!$query) {
    die("Gagal mengambil riwayat: " . mysqli_error($conn));
}

function aman($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f1f5f9;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .panel {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #eff6ff;
        }

        .detail {
            background: #2563eb;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        @media(max-width: 650px) {
            body {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="panel header">
            <h2>Riwayat Transaksi</h2>

            <div>
                <a href="antrian.php">Antrean Pesanan</a>
                |
                <a href="../dashboard/index.php">Dashboard</a>
            </div>
        </div>

        <div class="panel">
            <h3>Semua Transaksi Penjualan</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nomor Antrean</th>
                            <th>Kode Transaksi</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Tanggal</th>
                            <th>Detail</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (mysqli_num_rows($query) === 0): ?>
                            <tr>
                                <td colspan="7" style="text-align:center">
                                    Belum ada riwayat transaksi.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($query)): ?>
                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= aman($row['nomor_antrean'] ?? '-') ?>
                                </td>

                                <td><?= aman($row['kode_transaksi']) ?></td>

                                <td><?= aman($row['nama_kasir'] ?? '-') ?></td>

                                <td>
                                    Rp <?= number_format($row['total'], 0, ',', '.') ?>
                                </td>

                                <td><?= aman($row['tanggal']) ?></td>

                                <td>
                                    <a class="detail" href="detail.php?id=<?= (int) $row['id'] ?>">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>

</html>