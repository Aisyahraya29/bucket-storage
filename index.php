
<?php
require_once __DIR__ . '/config/database.php';

// Mengambil semua bucket dari database
$stmt = $pdo->query("SELECT * FROM buckets ORDER BY id ASC");
$buckets = $stmt->fetchAll();

// Menghitung jumlah folder dan file pada setiap bucket
foreach ($buckets as &$bucket) {
    $folderStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM folders WHERE bucket_id = ?"
    );
    $folderStmt->execute([$bucket['id']]);
    $bucket['total_folders'] = $folderStmt->fetchColumn();

    $fileStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM files WHERE bucket_id = ?"
    );
    $fileStmt->execute([$bucket['id']]);
    $bucket['total_files'] = $fileStmt->fetchColumn();
}
unset($bucket);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bucket Storage - Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>Bucket Storage</h2>
    <p class="sidebar-subtitle">Cloud Storage System</p>

    <a href="index.php" class="active">Dashboard</a>
    <a href="#">All Buckets</a>
    <a href="#">File Manager</a>
</div>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1>Dashboard</h1>
            <p>Kelola penyimpanan dokumen institusi pendidikan.</p>
        </div>

        <div class="user-info">Administrator</div>
    </header>

    <section class="welcome">
        <h2>Selamat Datang di Bucket Storage</h2>

        <p>
            Simpan, kelola, dan temukan dokumen akademik
            dalam satu tempat.
        </p>
    </section>

    <!-- JUDUL DAFTAR BUCKET DAN TOMBOL PENCARIAN -->
    <section class="section-heading">
        <div>
            <h2>Daftar Bucket</h2>
            <p>Daftar tempat penyimpanan dokumen.</p>
        </div>

        <!-- TOMBOL PENCARIAN FILE -->
        <a href="search.php" class="manage-button">
            Cari File
        </a>
    </section>

    <!-- FORM TAMBAH BUCKET BARU -->
    <section class="add-bucket-form">
        <h3>Tambah Bucket Baru</h3>

        <form action="bucket_action.php" method="POST">

            <input type="hidden" name="action" value="add">

            <input
                type="text"
                name="bucket_name"
                placeholder="Contoh: bucket-perpustakaan"
                required
            >

            <input
                type="text"
                name="description"
                placeholder="Deskripsi bucket"
            >

            <button type="submit">+ Tambah Bucket</button>

        </form>
    </section>

    <!-- DAFTAR BUCKET -->
    <section class="bucket-grid">

        <?php if (count($buckets) > 0): ?>

            <?php foreach ($buckets as $bucket): ?>

                <div class="bucket-card">

                    <div class="bucket-icon">▣</div>

                    <h3>
                        <?= htmlspecialchars($bucket['bucket_name']) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars(
                            $bucket['description'] ?? 'Penyimpanan dokumen'
                        ) ?>
                    </p>

                    <div class="bucket-stats">
                        <span>
                            <?= $bucket['total_folders'] ?> Folder
                        </span>

                        <span>
                            <?= $bucket['total_files'] ?> File
                        </span>
                    </div>

                    <!-- TOMBOL KELOLA BUCKET -->
                    <a
                        href="bucket.php?id=<?= $bucket['id'] ?>"
                        class="manage-button"
                    >
                        Kelola Bucket
                    </a>

                    <!-- FORM HAPUS BUCKET -->
                    <form
                        action="bucket_action.php"
                        method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus bucket ini beserta seluruh folder dan catatan filenya?')"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="delete"
                        >

                        <input
                            type="hidden"
                            name="bucket_id"
                            value="<?= $bucket['id'] ?>"
                        >

                        <button type="submit" class="delete-button">
                            Hapus Bucket
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-message">
                Belum ada bucket. Nantinya bucket akan ditambahkan di sini.
            </p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
