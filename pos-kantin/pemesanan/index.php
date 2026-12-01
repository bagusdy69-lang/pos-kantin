
<?php
require_once "../config/database.php";

// Ambil semua produk yang stoknya tersedia
$query = mysqli_query($conn, "
    SELECT
        p.id,
        p.kode_barang,
        p.nama_barang,
        p.gambar,
        p.harga_jual,
        p.stok,
        c.nama_kategori
    FROM products p
    LEFT JOIN categories c ON p.kategori_id = c.id
    WHERE p.stok > 0
    ORDER BY p.nama_barang ASC
");

// Kelompok menu
$menu = [
    'Makanan' => [],
    'Minuman' => [],
    'Snack' => [],
    'Lainnya' => []
];

// Masukkan produk ke kelompok sesuai nama kategori
while ($row = mysqli_fetch_assoc($query)) {

    $kategori = strtolower(trim($row['nama_kategori'] ?? ''));

    if (strpos($kategori, 'minum') !== false) {

        $menu['Minuman'][] = $row;

    } elseif (
        strpos($kategori, 'snack') !== false ||
        strpos($kategori, 'cemilan') !== false ||
        strpos($kategori, 'jajanan') !== false ||
        strpos($kategori, 'ringan') !== false
    ) {

        $menu['Snack'][] = $row;

    } elseif (strpos($kategori, 'makan') !== false) {

        $menu['Makanan'][] = $row;

    } else {

        $menu['Lainnya'][] = $row;

    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Kantin Sekolah</title>

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        header {
            background: #16a34a;
            color: white;
            padding: 30px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 8px;
        }

        header p {
            margin: 0;
        }

        .container {
            max-width: 1100px;
            margin: 25px auto;
            padding: 0 18px;
        }

        .menu-navigasi {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }

        .menu-navigasi a {
            padding: 12px 18px;
            background: white;
            color: #15803d;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .05);
        }

        .menu-navigasi a:hover {
            background: #dcfce7;
        }

        .keranjang-link {
            display: inline-block;
            margin-bottom: 25px;
            padding: 12px 18px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-weight: bold;
        }

        .keranjang-link:hover {
            background: #1d4ed8;
        }

        .kategori-section {
            margin-bottom: 40px;
            scroll-margin-top: 20px;
        }

        .kategori-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dcfce7;
        }

        .kategori-title h2 {
            margin: 0;
            color: #166534;
        }

        .jumlah-menu {
            background: #dcfce7;
            color: #166534;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
        }

        .menu-card {
            background: white;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .06);
            transition: .2s;
        }

        .menu-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, .1);
        }

        .menu-icon {
            background: #dcfce7;
            border-radius: 10px;
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 45px;
            margin-bottom: 15px;
            overflow: hidden;
        }

        .menu-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .menu-card h3 {
            margin: 0 0 8px;
        }

        .kategori {
            color: #777;
            font-size: 13px;
        }

        .harga {
            color: #16a34a;
            font-size: 19px;
            font-weight: bold;
            margin: 12px 0;
        }

        .stok {
            font-size: 13px;
            color: #666;
            margin-bottom: 12px;
        }

        .menu-card button {
            width: 100%;
            padding: 11px;
            background: #16a34a;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .menu-card button:hover {
            background: #15803d;
        }

        .kosong {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            color: #777;
            grid-column: 1 / -1;
        }

        .hubungi-penjual {
            display: inline-block;
            background: #25D366;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            margin: 10px 0 30px;
        }

        .hubungi-penjual:hover {
            background: #128C7E;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 13px;
        }

        @media (max-width: 480px) {
            .menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .menu-card {
                padding: 12px;
            }

            .menu-icon {
                height: 110px;
            }

            .menu-card h3 {
                font-size: 15px;
            }

            .menu-card button {
                font-size: 12px;
                padding: 10px 5px;
            }

            .menu-navigasi a {
                padding: 10px 12px;
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

    <header>
        <h1>Kantin Sekolah</h1>
        <p>Silakan pilih makanan, minuman, dan snack favoritmu!</p>
    </header>

    <div class="container">

        <a href="keranjang.php" class="keranjang-link">
            🛒 Lihat Keranjang
        </a>

        <div class="menu-navigasi">
            <a href="#makanan">🍛 Makanan</a>
            <a href="#minuman">🥤 Minuman</a>
            <a href="#snack">🍪 Snack</a>
        </div>

        <?php
        $ikonKategori = [
            'Makanan' => '🍛',
            'Minuman' => '🥤',
            'Snack' => '🍪',
            'Lainnya' => '🍽️'
        ];
        ?>

        <?php foreach ($menu as $namaKategori => $daftarProduk): ?>

            <?php if ($namaKategori === 'Lainnya'): ?>
                <?php $idKategori = 'lainnya'; ?>
            <?php else: ?>
                <?php $idKategori = strtolower($namaKategori); ?>
            <?php endif; ?>

            <section class="kategori-section" id="<?= $idKategori ?>">

                <div class="kategori-title">

                    <h2>
                        <?= $ikonKategori[$namaKategori] ?>
                        <?= htmlspecialchars($namaKategori) ?>
                    </h2>

                    <span class="jumlah-menu">
                        <?= count($daftarProduk) ?> Menu
                    </span>

                </div>

                <div class="menu-grid">

                    <?php if (count($daftarProduk) > 0): ?>

                        <?php foreach ($daftarProduk as $item): ?>

                            <?php
                            $pathGambar = "../uploads/produk/" . $item['gambar'];

                            $gambarAda = !empty($item['gambar']) &&
                                file_exists(
                                    __DIR__ . "/../uploads/produk/" . $item['gambar']
                                );
                            ?>

                            <div class="menu-card">

                                <div class="menu-icon">

                                    <?php if ($gambarAda): ?>

                                        <img
                                            src="<?= htmlspecialchars($pathGambar) ?>"
                                            alt="<?= htmlspecialchars($item['nama_barang']) ?>"
                                        >

                                    <?php else: ?>

                                        <?= $ikonKategori[$namaKategori] ?>

                                    <?php endif; ?>

                                </div>

                                <h3>
                                    <?= htmlspecialchars($item['nama_barang']) ?>
                                </h3>

                                <div class="kategori">
                                    <?= htmlspecialchars($item['nama_kategori'] ?? 'Tanpa Kategori') ?>
                                </div>

                                <div class="harga">
                                    Rp <?= number_format($item['harga_jual'], 0, ',', '.') ?>
                                </div>

                                <div class="stok">
                                    Stok tersedia: <?= (int) $item['stok'] ?>
                                </div>

                                <form action="keranjang.php" method="POST">

                                    <input
                                        type="hidden"
                                        name="produk_id"
                                        value="<?= (int) $item['id'] ?>"
                                    >

                                    <button type="submit">
                                        + Tambah ke Keranjang
                                    </button>

                                </form>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="kosong">
                            <h3>Belum ada <?= strtolower($namaKategori) ?></h3>
                            <p>Menu akan ditampilkan di sini jika sudah tersedia.</p>
                        </div>

                    <?php endif; ?>

                </div>

            </section>

        <?php endforeach; ?>

        <a
            href="https://wa.me/6285814509136"
            target="_blank"
            rel="noopener noreferrer"
            class="hubungi-penjual"
        >
            💬 Hubungi Penjual
        </a>

    </div>

    <footer>
        &copy; <?= date('Y') ?> Kantin Sekolah
    </footer>

</body>

</html>
