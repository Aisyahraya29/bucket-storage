<?php
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$fileId = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);
$bucketId = filter_input(INPUT_POST, 'bucket_id', FILTER_VALIDATE_INT);

if (!$fileId || !$bucketId) {
    die("Data file tidak valid.");
}

// Ambil data file dari database
$stmt = $pdo->prepare("
    SELECT * FROM files
    WHERE id = ? AND bucket_id = ?
");

$stmt->execute([$fileId, $bucketId]);
$file = $stmt->fetch();

if (!$file) {
    die("File tidak ditemukan.");
}

// Hapus file fisik
$filePath = __DIR__ . '/' . $file['file_path'];

if (is_file($filePath)) {
    unlink($filePath);
}

// Hapus catatan file dari database
$deleteStmt = $pdo->prepare("
    DELETE FROM files
    WHERE id = ? AND bucket_id = ?
");

$deleteStmt->execute([$fileId, $bucketId]);

header("Location: bucket.php?id=" . $bucketId . "&status=file_deleted");
exit;
