<?php
require_once __DIR__ . '/config/database.php';

// Memastikan ID bucket dan folder tersedia
$bucketId = filter_input(INPUT_GET, 'bucket_id', FILTER_VALIDATE_INT);
$folderId = filter_input(INPUT_GET, 'folder_id', FILTER_VALIDATE_INT);

if (!$bucketId || !$folderId) {
    die("Bucket atau folder tidak valid.");
}

// Mengambil data folder sekaligus memastikan folder milik bucket tersebut
$stmt = $pdo->prepare("
    SELECT
        buckets.id AS bucket_id,
        buckets.bucket_name,
        folders.id AS folder_id,
        folders.folder_name
    FROM buckets
    INNER JOIN folders ON folders.bucket_id = buckets.id
    WHERE buckets.id = ? AND folders.id = ?
");

$stmt->execute([$bucketId, $folderId]);
$data = $stmt->fetch();

if (!$data) {
    die("Folder tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload File - Bucket Storage</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">

    <a href="bucket.php?id=<?= $data['bucket_id'] ?>" class="back-link">
        &larr; Kembali ke Bucket
    </a>

    <section class="add-bucket-form" style="margin-top: 25px;">
        <h2>Upload File</h2>

        <p>
            Bucket: <strong><?= htmlspecialchars($data['bucket_name']) ?></strong>
        </p>

        <p>
            Folder: <strong><?= htmlspecialchars($data['folder_name']) ?></strong>
        </p>

        <form
            action="upload_action.php"
            method="POST"
            enctype="multipart/form-data"
        >
            <input
                type="hidden"
                name="bucket_id"
                value="<?= $data['bucket_id'] ?>"
            >

            <input
                type="hidden"
                name="folder_id"
                value="<?= $data['folder_id'] ?>"
            >

            <label for="file">Pilih File</label>

            <input
                type="file"
                id="file"
                name="file"
                accept=".pdf,.docx,.xlsx,.jpg,.jpeg"
                required
            >

            <button type="submit">Upload File</button>
        </form>

        <p style="margin-top: 15px; font-size: 13px;">
            Format yang diperbolehkan: PDF, DOCX, XLSX, dan JPG.
        </p>
    </section>

</div>

</body>
</html>
