
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

// Filter tanggal
$tanggal_awal = $_GET['tanggal_awal'] ?? date('Y-m-d');
$tanggal_akhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Validasi format tanggal
$formatTanggal = '/^\d{4}-\d{2}-\d{2}$/';

if (
    !preg_match($formatTanggal, $tanggal_awal) ||
    !preg_match($formatTanggal, $tanggal_akhir) ||
    $tanggal_awal > $tanggal_akhir ||
    date('Y-m-d', strtotime($tanggal_awal)) !== $tanggal_awal ||
    date('Y-m-d', strtotime($tanggal_akhir)) !== $tanggal_akhir
) {
    die("Rentang tanggal tidak valid.");
}

// Ambil ringkasan transaksi kasir + pesanan siswa selesai
$stmtRingkasan = mysqli_prepare($conn, "
    SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total), 0) AS total_penjualan
    FROM (
        SELECT total, tanggal
        FROM transactions
        WHERE DATE(tanggal) BETWEEN ? AND ?
          AND status != 'dibatalkan'

        UNION ALL

        SELECT total, tanggal
        FROM student_orders
        WHERE DATE(tanggal) BETWEEN ? AND ?
          AND status = 'selesai'
    ) AS semua_transaksi
");

mysqli_stmt_bind_param(
    $stmtRingkasan,
    "ssss",
    $tanggal_awal,
    $tanggal_akhir,
    $tanggal_awal,
    $tanggal_akhir
);

mysqli_stmt_execute($stmtRingkasan);

$ringkasan = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtRingkasan)
);

mysqli_stmt_close($stmtRingkasan);

// Ambil daftar transaksi kasir + siswa selesai
$stmt = mysqli_prepare($conn, "
    SELECT *
    FROM (
        SELECT
            t.id,
            t.kode_transaksi AS kode,
            t.nomor_antrean,
            t.total,
            t.tanggal,
            u.nama AS nama_kasir,
            'Kasir' AS sumber
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE DATE(t.tanggal) BETWEEN ? AND ?
          AND t.status != 'dibatalkan'

        UNION ALL

        SELECT
            s.id,
            s.kode_pesanan AS kode,
            s.nomor_antrean,
            s.total,
            s.tanggal,
            CONCAT(s.nama_siswa, ' (', s.kelas, ')') AS nama_kasir,
            'Pesanan Siswa' AS sumber
        FROM student_orders s
        WHERE DATE(s.tanggal) BETWEEN ? AND ?
          AND s.status = 'selesai'
    ) AS laporan
    ORDER BY tanggal DESC
");

mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $tanggal_awal,
    $tanggal_akhir,
    $tanggal_awal,
    $tanggal_akhir
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// Format rupiah
function rupiah($angka)
{
    return "Rp " . number_format((float) $angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan</title>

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

        h2 {
            color: #1e293b;
        }

        .filter,
        .ringkasan,
        .tabel {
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
        }

        input {
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button,
        .kembali {
            padding: 11px 16px;
            border: none;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            cursor: pointer;
            background: #2563eb;
        }

        .kembali {
            background: #64748b;
        }

        .ringkasan {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .kartu {
            flex: 1;
            min-width: 200px;
            padding: 20px;
            background: #eff6ff;
            border-radius: 8px;
        }

        .kartu p {
            color: #64748b;
            margin: 0 0 10px;
        }

        .kartu h3 {
            margin: 0;
            color: #1e40af;
        }

        .tabel {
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
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #eff6ff;
        }

        .aksi {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .filter,
            .aksi {
                display: none;
            }

            .ringkasan,
            .tabel {
                box-shadow: none;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <h2>Laporan Penjualan</h2>

        <div class="aksi">
            <a href="../dashboard/index.php" class="kembali">Kembali</a>
            <button onclick="window.print()">Cetak Laporan</button>
        </div>

        <div class="filter">
            <form method="GET">

                <div>
                    <label>Tanggal Awal</label>
                    <input type="date" name="tanggal_awal"
                        value="<?= htmlspecialchars($tanggal_awal) ?>" required>
                </div>

                <div>
                    <label>Tanggal Akhir</label>
                    <input type="date" name="tanggal_akhir"
                        value="<?= htmlspecialchars($tanggal_akhir) ?>" required>
                </div>

                <button type="submit">Tampilkan</button>

            </form>
        </div>

        <div class="ringkasan">

            <div class="kartu">
                <p>Jumlah Transaksi</p>
                <h3>
                    <?= (int) $ringkasan['jumlah_transaksi'] ?>
                </h3>
            </div>

            <div class="kartu">
                <p>Total Penjualan</p>
                <h3>
                    <?= rupiah($ringkasan['total_penjualan']) ?>
                </h3>
            </div>

        </div>

        <div class="tabel">

            <h3>Daftar Transaksi</h3>

            <p>
                Periode:
                <?= htmlspecialchars($tanggal_awal) ?>
                sampai
                <?= htmlspecialchars($tanggal_akhir) ?>
            </p>

            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Sumber</th>
                        <th>Kode Transaksi</th>
                        <th>Nomor Antrean</th>
                        <th>Kasir / Siswa</th>
                        <th>Total</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['sumber']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['kode']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nomor_antrean'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_kasir'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= rupiah($row['total']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['tanggal']) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" style="text-align:center;">
                                Tidak ada transaksi pada periode ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</body>

</html>

<?php
mysqli_stmt_close($stmt);
?>
