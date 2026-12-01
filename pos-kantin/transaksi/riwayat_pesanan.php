<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$query = mysqli_query($conn, "
    SELECT *
    FROM student_orders
    WHERE status IN ('selesai', 'dibatalkan')
    ORDER BY tanggal DESC, id DESC
");

function rupiah($angka)
{
    return "Rp " . number_format((float) $angka, 0, ',', '.');
}

function labelStatus($status)
{
    $label = [
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];

    return $label[$status] ?? ucfirst($status);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan Siswa</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h2 {
            margin-bottom: 5px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .pesanan {
            background: white;
            padding: 20px;
            margin-bottom: 18px;
            border-radius: 10px;
            box-shadow: 0 2px 7px rgba(0, 0, 0, .05);
        }

        .header-pesanan {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
        }

        .kode {
            font-weight: bold;
            color: #2563eb;
        }

        .status {
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: bold;
        }

        .status.selesai {
            background: #dcfce7;
            color: #15803d;
        }

        .status.dibatalkan {
            background: #fee2e2;
            color: #b91c1c;
        }

        .info {
            line-height: 1.8;
            margin: 15px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f8fafc;
        }

        .total {
            font-size: 18px;
            font-weight: bold;
            text-align: right;
            margin-top: 15px;
        }

        .kosong {
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
        }

        .kembali {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
        }

        .detail-scroll {
            overflow-x: auto;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .pesanan {
                padding: 14px;
            }

            table {
                min-width: 500px;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <a href="pesanan_siswa.php" class="kembali">
            ← Kembali ke Pesanan Siswa
        </a>

        <h2>Riwayat Pesanan Siswa</h2>
        <p class="subtitle">Daftar pesanan yang sudah selesai atau dibatalkan</p>

        <?php if (mysqli_num_rows($query) > 0): ?>

            <?php while ($order = mysqli_fetch_assoc($query)): ?>

                <div class="pesanan">

                    <div class="header-pesanan">
                        <div>
                            <div class="kode">
                                <?= htmlspecialchars($order['kode_pesanan']) ?>
                            </div>

                            <small>
                                <?= date('d-m-Y H:i', strtotime($order['tanggal'])) ?>
                            </small>
                        </div>

                        <span class="status <?= htmlspecialchars($order['status']) ?>">
                            <?= htmlspecialchars(labelStatus($order['status'])) ?>
                        </span>
                    </div>

                    <div class="info">
                        <strong>Nama:</strong>
                        <?= htmlspecialchars($order['nama_siswa']) ?>
                        <br>

                        <strong>Kelas:</strong>
                        <?= htmlspecialchars($order['kelas']) ?>
                    </div>

                    <h4>Daftar Pesanan</h4>

                    <div class="detail-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $stmt_detail = mysqli_prepare($conn, "
                                SELECT *
                                FROM student_order_details
                                WHERE pesanan_id = ?
                            ");

                                mysqli_stmt_bind_param($stmt_detail, "i", $order['id']);
                                mysqli_stmt_execute($stmt_detail);
                                $details = mysqli_stmt_get_result($stmt_detail);
                                ?>

                                <?php while ($detail = mysqli_fetch_assoc($details)): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($detail['nama_produk']) ?></td>
                                        <td><?= rupiah($detail['harga']) ?></td>
                                        <td><?= (int) $detail['jumlah'] ?></td>
                                        <td><?= rupiah($detail['subtotal']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="total">
                        Total: <?= rupiah($order['total']) ?>
                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="kosong">
                <h3>Belum Ada Riwayat Pesanan</h3>
                <p>Pesanan yang selesai atau dibatalkan akan muncul di sini.</p>
            </div>

        <?php endif; ?>

    </div>

</body>

</html>