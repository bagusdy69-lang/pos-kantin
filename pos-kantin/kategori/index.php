<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

$query = mysqli_query($conn, "SELECT * FROM categories ORDER BY id DESC");

if (!$query) {
    die("Gagal mengambil data kategori: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori - POS Kantin</title>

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

        .tambah {
            display: inline-block;
            background: #16a34a;
            color: white;
            padding: 9px 14px;
            border-radius: 5px;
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
    </style>
</head>

<body>

    <h2>Data Kategori</h2>
    <p>Daftar kategori produk POS Kantin</p>

    <p>
        <a href="../dashboard/index.php">Kembali ke Dashboard</a>
    </p>

    <p>
        <a href="tambah.php" class="tambah">+ Tambah Kategori</a>
    </p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Kategori</th>
                <th>Deskripsi</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php
            $no = 1;

            while ($kategori = mysqli_fetch_assoc($query)):
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($kategori['nama_kategori']) ?></td>
                    <td><?= htmlspecialchars($kategori['deskripsi'] ?? '') ?></td>

                    <td>
                        <a class="edit" href="edit.php?id=<?= (int) $kategori['id'] ?>">
                            Edit
                        </a>

                        <a class="hapus" href="hapus.php?id=<?= (int) $kategori['id'] ?>"
                            onclick="return confirm('Yakin ingin menghapus kategori ini?')">
                            Hapus
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>

            <?php if (mysqli_num_rows($query) === 0): ?>
                <tr>
                    <td colspan="4">Belum ada kategori.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>

</html>