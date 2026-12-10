<?php
require_once __DIR__ . '/config/database.php';

// Memastikan ID bucket tersedia
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Bucket tidak ditemukan.");
}

$bucketId = (int) $_GET['id'];

// Mengambil informasi bucket
$bucketStmt = $pdo->prepare(
    "SELECT * FROM buckets WHERE id = ?"
);
$bucketStmt->execute([$bucketId]);
$bucket = $bucketStmt->fetch();

if (!$bucket) {
    die("Bucket tidak ditemukan.");
}

// Mengambil folder yang berada di dalam bucket
$folderStmt = $pdo->prepare(
    "SELECT * FROM folders WHERE bucket_id = ? ORDER BY folder_name ASC"
);
$folderStmt->execute([$bucketId]);
$folders = $folderStmt->fetchAll();

// Mengambil daftar file dari setiap folder
foreach ($folders as &$folder) {
    $fileStmt = $pdo->prepare("
        SELECT *
        FROM files
        WHERE folder_id = ?
        ORDER BY uploaded_at DESC
    ");

    $fileStmt->execute([$folder['id']]);
    $folder['files'] = $fileStmt->fetchAll();

    $folder['total_files'] = count($folder['files']);
}
unset($folder);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($bucket['bucket_name']) ?> - Bucket Storage</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>Bucket Storage</h2>
    <p class="sidebar-subtitle">Cloud Storage System</p>

    <a href="index.php">Dashboard</a>
    <a href="index.php" class="active">All Buckets</a>
    <a href="#">File Manager</a>
</div>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1><?= htmlspecialchars($bucket['bucket_name']) ?></h1>
            <p>
                <?= htmlspecialchars($bucket['description'] ?? '') ?>
            </p>
        </div>

        <div class="user-info">Administrator</div>
    </header>

    <section class="welcome">
        <h2>Isi Bucket</h2>

        <p>
            Berikut adalah daftar folder yang tersimpan
            di dalam <?= htmlspecialchars($bucket['bucket_name']) ?>.
        </p>
    </section>

    <section class="section-heading">
        <div>
            <h2>Daftar Folder</h2>
            <p><?= count($folders) ?> folder tersedia.</p>
        </div>
    </section>

    <!-- FORM TAMBAH FOLDER BARU -->
    <section class="add-bucket-form">
        <h3>Tambah Folder Baru</h3>

        <form action="bucket_action.php" method="POST">

            <input type="hidden" name="action" value="add_folder">

            <input
                type="hidden"
                name="bucket_id"
                value="<?= $bucket['id'] ?>"
            >

            <input
                type="text"
                name="folder_name"
                placeholder="Contoh: Dokumen_Baru"
                required
            >

            <button type="submit">+ Tambah Folder</button>

        </form>
    </section>

    <!-- DAFTAR FOLDER -->
    <section class="bucket-grid">

        <?php if (count($folders) > 0): ?>

            <?php foreach ($folders as $folder): ?>

                <div class="bucket-card">

                    <div class="bucket-icon">📁</div>

                    <h3>
                        <?= htmlspecialchars($folder['folder_name']) ?>
                    </h3>

                    <p>Folder penyimpanan dokumen.</p>

                    <!-- JUMLAH FILE -->
                    <div class="bucket-stats">
                        <span>
                            <?= $folder['total_files'] ?> File
                        </span>
                    </div>

                    <!-- DAFTAR FILE DALAM FOLDER -->
                    <div class="file-list">

                        <?php if (count($folder['files']) > 0): ?>

                            <?php foreach ($folder['files'] as $file): ?>

                                <div class="file-item">

                                    <div>
                                        <strong>
                                            <?= htmlspecialchars($file['original_name']) ?>
                                        </strong>

                                        <small>
                                            <?= number_format($file['file_size'] / 1024, 2) ?> KB
                                        </small>
                                    </div>

                                    <!-- TOMBOL LIHAT DAN HAPUS FILE -->
                                    <div class="file-actions">

                                        <a
                                            href="<?= htmlspecialchars($file['file_path']) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="manage-button"
                                        >
                                            Lihat File
                                        </a>

                                        <form
                                            action="delete_file.php"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus file ini?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="file_id"
                                                value="<?= $file['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="bucket_id"
                                                value="<?= $bucket['id'] ?>"
                                            >

                                            <button type="submit" class="delete-button">
                                                Hapus
                                            </button>
                                        </form>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p class="empty-files">
                                Belum ada file.
                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- TOMBOL UPLOAD FILE -->
                    <a
                        href="upload.php?bucket_id=<?= $bucket['id'] ?>&folder_id=<?= $folder['id'] ?>"
                        class="manage-button"
                    >
                        Upload File
                    </a>

                    <!-- FORM HAPUS FOLDER -->
                    <form
                        action="bucket_action.php"
                        method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus folder ini?')"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="delete_folder"
                        >

                        <input
                            type="hidden"
                            name="folder_id"
                            value="<?= $folder['id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="bucket_id"
                            value="<?= $bucket['id'] ?>"
                        >

                        <button type="submit" class="delete-button">
                            Hapus Folder
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-message">
                Belum ada folder di dalam bucket ini.
            </p>

        <?php endif; ?>

    </section>

    <p style="margin-top: 25px;">
        <a href="index.php" class="back-link">
            ← Kembali ke Dashboard
        </a>
    </p>

</main>

</body>
</html>
