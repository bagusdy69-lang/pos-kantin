<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Hanya Owner yang boleh mengelola pengguna
if (($_SESSION['role'] ?? '') !== 'owner') {
    die("Akses ditolak. Halaman ini hanya untuk Owner.");
}

require_once "../config/database.php";

// Ambil seluruh data pengguna
$query = mysqli_query($conn, "
    SELECT id, nama, username, role, created_at
    FROM users
    ORDER BY id DESC
");

if (!$query) {
    die("Gagal mengambil data pengguna: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna</title>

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

        .aksi {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .aksi a {
            padding: 11px 16px;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            background: #2563eb;
        }

        .aksi .kembali {
            background: #64748b;
        }

        .tabel {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #eff6ff;
        }

        .edit {
            color: #2563eb;
            text-decoration: none;
            margin-right: 10px;
        }

        .hapus {
            color: #dc2626;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="container">

        <h2>Data Pengguna</h2>

        <div class="aksi">
            <a href="../dashboard/index.php" class="kembali">
                Kembali
            </a>

            <a href="tambah.php">
                + Tambah Pengguna
            </a>
        </div>

        <div class="tabel">

            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($query) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($query)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['nama']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['username']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(ucfirst($row['role'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['created_at']) ?>
                                </td>

                                <td>
                                    <a class="edit" href="edit.php?id=<?= (int) $row['id'] ?>">
                                        Edit
                                    </a>

                                    <?php if ((int) $row['id'] !== (int) $_SESSION['user_id']): ?>
                                        <a class="hapus" href="hapus.php?id=<?= (int) $row['id'] ?>"
                                            onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" style="text-align:center;">
                                Belum ada data pengguna.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</body>

</html>