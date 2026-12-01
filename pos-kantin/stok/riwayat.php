<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'owner') {
    die("Halaman ini hanya dapat diakses oleh owner.");
}

require_once "../config/database.php";

// Ambil semua laporan
$queryLaporan = mysqli_query($conn, "
    SELECT *
    FROM stock_reports
    ORDER BY tanggal DESC, id DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Laporan Stok</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .header h2 {
            color: #1e293b;
            margin-bottom: 8px;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            color: #2563eb;
            text-decoration: none;
        }

        .report {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px #00000010;
        }

        .report h3 {
            color: #1e40af;
            margin-bottom: 10px;
        }

        .report-info {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #eff6ff;
            color: #1e40af;
        }

        .empty {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            color: #64748b;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .report {
                overflow-x: auto;
            }

            table {
                min-width: 550px;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="header">
            <h2>Riwayat Laporan Stok Menipis</h2>
            <p>Daftar laporan stok yang dikirim oleh kasir.</p>

            <a href="../dashboard/index.php" class="back">
                ← Kembali ke Dashboard
            </a>
        </div>

        <?php if (mysqli_num_rows($queryLaporan) > 0): ?>

            <?php while ($laporan = mysqli_fetch_assoc($queryLaporan)): ?>

                <div class="report">

                    <h3>
                        Laporan #<?= (int) $laporan['id'] ?>
                    </h3>

                    <div class="report-info">
                        Kasir: <?= htmlspecialchars($laporan['nama_kasir']) ?><br>
                        Tanggal:
                        <?= date('d-m-Y H:i', strtotime($laporan['tanggal'])) ?><br>
                        Status:
                        <?= htmlspecialchars(ucfirst($laporan['status'])) ?>
                    </div>

                    <?php
                    $report_id = (int) $laporan['id'];

                    $stmtDetail = mysqli_prepare($conn, "
                    SELECT nama_produk, stok, stok_minimum
                    FROM stock_report_details
                    WHERE report_id = ?
                    ORDER BY nama_produk ASC
                ");

                    mysqli_stmt_bind_param($stmtDetail, "i", $report_id);
                    mysqli_stmt_execute($stmtDetail);

                    $detail = mysqli_stmt_get_result($stmtDetail);
                    ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Nama Produk</th>
                                <th>Stok Saat Ini</th>
                                <th>Stok Minimum</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php while ($produk = mysqli_fetch_assoc($detail)): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($produk['nama_produk']) ?>
                                    </td>
                                    <td><?= (int) $produk['stok'] ?></td>
                                    <td><?= (int) $produk['stok_minimum'] ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                Belum ada laporan stok dari kasir.
            </div>

        <?php endif; ?>

    </div>

</body>

</html>