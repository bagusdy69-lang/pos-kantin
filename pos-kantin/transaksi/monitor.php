<?php
require_once "../config/database.php";

// Ambil transaksi kasir yang siap diambil
$queryKasir = mysqli_query($conn, "
    SELECT
        nomor_antrean,
        'Kasir' AS sumber,
        tanggal
    FROM transactions
    WHERE status = 'siap_diambil'
    AND nomor_antrean IS NOT NULL
");

// Ambil pesanan siswa yang siap diambil
$querySiswa = mysqli_query($conn, "
    SELECT
        nomor_antrean,
        'Pesanan Siswa' AS sumber,
        tanggal
    FROM student_orders
    WHERE status = 'siap_diambil'
    AND nomor_antrean IS NOT NULL
");

$antrean = [];

while ($row = mysqli_fetch_assoc($queryKasir)) {
    $antrean[] = $row;
}

while ($row = mysqli_fetch_assoc($querySiswa)) {
    $antrean[] = $row;
}

// Urutkan berdasarkan waktu
usort($antrean, function ($a, $b) {
    return strtotime($a['tanggal']) <=> strtotime($b['tanggal']);
});
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="refresh" content="5">

    <title>Monitor Antrean Kantin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #101827;
            color: white;
            text-align: center;
        }

        h1 {
            font-size: 38px;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #b8c3d6;
            margin-bottom: 35px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .antrean {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .card {
            background: #1e293b;
            padding: 30px 15px;
            border-radius: 18px;
            border: 2px solid #334155;
        }

        .nomor {
            font-size: 48px;
            font-weight: bold;
            color: #4ade80;
            margin: 15px 0;
        }

        .sumber {
            color: #cbd5e1;
            font-size: 16px;
        }

        .status {
            display: inline-block;
            background: #166534;
            color: #bbf7d0;
            padding: 9px 18px;
            border-radius: 20px;
            margin-top: 15px;
            font-weight: bold;
        }

        .kosong {
            background: #1e293b;
            padding: 50px 20px;
            border-radius: 18px;
            color: #cbd5e1;
            font-size: 22px;
        }

        .footer {
            margin-top: 40px;
            color: #94a3b8;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            h1 {
                font-size: 27px;
            }

            .nomor {
                font-size: 40px;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <h1>ANTREAN KANTIN</h1>

        <p class="subtitle">
            Silakan ambil pesanan jika nomor antrean Anda sudah muncul.
        </p>

        <?php if (count($antrean) > 0): ?>

            <div class="antrean">

                <?php foreach ($antrean as $item): ?>

                    <div class="card">

                        <div class="sumber">
                            <?= htmlspecialchars($item['sumber']) ?>
                        </div>

                        <div class="nomor">
                            <?= htmlspecialchars($item['nomor_antrean']) ?>
                        </div>

                        <div class="status">
                            SIAP DIAMBIL
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="kosong">
                Belum ada pesanan yang siap diambil.
            </div>

        <?php endif; ?>

        <div class="footer">
            Monitor diperbarui otomatis setiap 5 detik.
        </div>

    </div>

</body>

</html>