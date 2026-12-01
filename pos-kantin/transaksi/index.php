<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

// Ambil daftar produk
$query = mysqli_query($conn, "
    SELECT id, kode_barang, nama_barang, harga_jual, stok
    FROM products
    WHERE stok > 0
    ORDER BY nama_barang ASC
");

if (!$query) {
    die("Gagal mengambil produk: " . mysqli_error($conn));
}

$produk = [];

while ($row = mysqli_fetch_assoc($query)) {
    $produk[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Penjualan</title>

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

        .header,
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
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        select,
        input,
        button {
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
        }

        select,
        input {
            width: 100%;
            margin: 8px 0 15px;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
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

        .hapus {
            background: #dc2626;
        }

        .total {
            text-align: right;
            font-size: 22px;
            font-weight: bold;
            margin-top: 20px;
        }

        .bayar {
            max-width: 350px;
            margin-left: auto;
        }

        @media (max-width: 650px) {
            body {
                padding: 12px;
            }

            .header {
                align-items: flex-start;
                gap: 10px;
                flex-direction: column;
            }

            table {
                font-size: 12px;
            }

            th,
            td {
                padding: 7px;
            }
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="header">
            <h2>Kasir POS Kantin</h2>
            <a href="../dashboard/index.php">Kembali ke Dashboard</a>
        </div>

        <div class="panel">
            <h3>Pilih Produk</h3>

            <label>Produk</label>
            <select id="produk">
                <option value="">-- Pilih Produk --</option>

                <?php foreach ($produk as $p): ?>
                    <option value="<?= $p['id'] ?>" data-nama="<?= htmlspecialchars($p['nama_barang'], ENT_QUOTES) ?>"
                        data-harga="<?= $p['harga_jual'] ?>" data-stok="<?= $p['stok'] ?>">
                        <?= htmlspecialchars($p['nama_barang']) ?>
                        - Rp <?= number_format($p['harga_jual'], 0, ',', '.') ?>
                        (Stok: <?= $p['stok'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Jumlah</label>
            <input type="number" id="jumlah" min="1" value="1">

            <button type="button" onclick="tambahProduk()">
                Tambahkan ke Keranjang
            </button>
        </div>

        <div class="panel">
            <h3>Keranjang Belanja</h3>

            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="keranjang">
                    <tr>
                        <td colspan="5" style="text-align:center">
                            Belum ada produk
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="total">
                Total: Rp <span id="total">0</span>
            </div>

            <div class="bayar">
                <label>Uang Dibayar</label>
                <input type="number" id="uang" min="0" value="0" oninput="hitungKembalian()">

                <p>
                    Kembalian: Rp <strong id="kembalian">0</strong>
                </p>

                <button type="button" onclick="prosesPembayaran()">
                    Proses Pembayaran
                </button>
            </div>
        </div>

    </div>

    <script>
        let keranjang = [];

        function rupiah(angka) {
            return Number(angka).toLocaleString('id-ID');
        }

        function tambahProduk() {
            const select = document.getElementById('produk');
            const option = select.options[select.selectedIndex];
            const jumlah = parseInt(document.getElementById('jumlah').value);

            if (!select.value) {
                alert('Silakan pilih produk.');
                return;
            }

            if (!jumlah || jumlah < 1) {
                alert('Jumlah produk tidak valid.');
                return;
            }

            const id = select.value;
            const stok = parseInt(option.dataset.stok);
            const harga = parseFloat(option.dataset.harga);

            const ada = keranjang.find(p => p.id === id);
            const jumlahBaru = jumlah + (ada ? ada.jumlah : 0);

            if (jumlahBaru > stok) {
                alert('Jumlah melebihi stok yang tersedia.');
                return;
            }

            if (ada) {
                ada.jumlah = jumlahBaru;
            } else {
                keranjang.push({
                    id: id,
                    nama: option.dataset.nama,
                    harga: harga,
                    jumlah: jumlah
                });
            }

            tampilkanKeranjang();
            select.value = '';
            document.getElementById('jumlah').value = 1;
        }

        function hapusProduk(index) {
            keranjang.splice(index, 1);
            tampilkanKeranjang();
        }

        function tampilkanKeranjang() {
            const tbody = document.getElementById('keranjang');
            tbody.innerHTML = '';

            if (keranjang.length === 0) {
                tbody.innerHTML = `
                <tr>
                    <td colspan="5" style="text-align:center">
                        Belum ada produk
                    </td>
                </tr>
            `;
            }

            keranjang.forEach((p, index) => {
                const subtotal = p.harga * p.jumlah;

                tbody.innerHTML += `
                <tr>
                    <td>${escapeHTML(p.nama)}</td>
                    <td>Rp ${rupiah(p.harga)}</td>
                    <td>${p.jumlah}</td>
                    <td>Rp ${rupiah(subtotal)}</td>
                    <td>
                        <button class="hapus"
                            onclick="hapusProduk(${index})">
                            Hapus
                        </button>
                    </td>
                </tr>
            `;
            });

            const total = keranjang.reduce(
                (sum, p) => sum + (p.harga * p.jumlah), 0
            );

            document.getElementById('total').textContent = rupiah(total);
            hitungKembalian();
        }

        function escapeHTML(teks) {
            return String(teks).replace(/[&<>"']/g, function (karakter) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[karakter];
            });
        }

        function hitungKembalian() {
            const total = keranjang.reduce(
                (sum, p) => sum + (p.harga * p.jumlah), 0
            );

            const uang = Number(document.getElementById('uang').value) || 0;
            const kembalian = Math.max(0, uang - total);

            document.getElementById('kembalian').textContent = rupiah(kembalian);
        }

        async function prosesPembayaran() {
            if (keranjang.length === 0) {
                alert("Keranjang masih kosong.");
                return;
            }

            const total = keranjang.reduce(
                (sum, p) => sum + (p.harga * p.jumlah), 0
            );

            const uang = Number(document.getElementById("uang").value) || 0;

            if (uang < total) {
                alert("Uang pembayaran kurang.");
                return;
            }

            if (!confirm("Yakin ingin memproses pembayaran?")) {
                return;
            }

            try {
                const response = await fetch("simpan.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        items: keranjang.map(p => ({
                            id: p.id,
                            jumlah: p.jumlah
                        })),
                        uang: uang
                    })
                });

                const hasil = await response.json();

                if (!response.ok || !hasil.success) {
                    alert(hasil.message || "Transaksi gagal.");
                    return;
                }

                alert(
                    "Transaksi berhasil!\n" +
                    "Kode: " + hasil.kode_transaksi + "\n" +
                    "Total: Rp " + rupiah(hasil.total) + "\n" +
                    "Kembalian: Rp " + rupiah(hasil.kembalian)
                );

                keranjang = [];
                document.getElementById("uang").value = 0;
                tampilkanKeranjang();

            } catch (error) {
                alert("Terjadi kesalahan: " + error.message);
            }
        }

    </script>

</body>

</html>