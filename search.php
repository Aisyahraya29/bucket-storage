<?php
require_once __DIR__ . '/config/database.php';

$keyword = trim($_GET['keyword'] ?? '');
$results = [];

if ($keyword !== '') {
    $searchTerm = '%' . $keyword . '%';

    $stmt = $pdo->prepare("
        SELECT
            files.*,
            buckets.bucket_name,
            folders.folder_name
        FROM files
        INNER JOIN buckets
            ON files.bucket_id = buckets.id
        LEFT JOIN folders
            ON files.folder_id = folders.id
        WHERE files.original_name LIKE ?
        ORDER BY files.uploaded_at DESC
    ");

    $stmt->execute([$searchTerm]);
    $results = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencarian File - Bucket Storage</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">

    <a href="index.php" class="back-link">
        &larr; Kembali ke Dashboard
    </a>

    <section class="add-bucket-form" style="margin-top: 25px;">
        <h2>Pencarian File</h2>

        <p>Cari dokumen berdasarkan nama file.</p>

        <form action="search.php" method="GET">
            <input
                type="text"
                name="keyword"
                placeholder="Masukkan nama file..."
                value="<?= htmlspecialchars($keyword) ?>"
                required
            >

            <button type="submit">Cari File</button>
        </form>
    </section>

    <?php if ($keyword !== ''): ?>

        <section class="add-bucket-form">

            <h3>Hasil Pencarian</h3>

            <p>
                Kata kunci:
                <strong><?= htmlspecialchars($keyword) ?></strong>
            </p>

            <p>
                Ditemukan <?= count($results) ?> file.
            </p>

            <?php if (count($results) > 0): ?>

                <?php foreach ($results as $file): ?>

                    <div class="file-item">

                        <div>
                            <strong>
                                <?= htmlspecialchars($file['original_name']) ?>
                            </strong>

                            <small>
                                Bucket:
                                <?= htmlspecialchars($file['bucket_name']) ?>
                            </small>

                            <small>
                                Folder:
                                <?= htmlspecialchars($file['folder_name'] ?? '-') ?>
                            </small>

                            <small>
                                Ukuran:
                                <?= number_format($file['file_size'] / 1024, 2) ?> KB
                            </small>
                        </div>

                        <a
                            href="<?= htmlspecialchars($file['file_path']) ?>"
                            target="_blank"
                            class="manage-button"
                        >
                            Lihat File
                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty-files">
                    File tidak ditemukan. Coba kata kunci lain.
                </p>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</div>

</body>
</html>
