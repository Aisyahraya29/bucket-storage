<?php
require_once __DIR__ . '/config/database.php';

// Memastikan permintaan berasal dari form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$bucketId = filter_input(INPUT_POST, 'bucket_id', FILTER_VALIDATE_INT);
$folderId = filter_input(INPUT_POST, 'folder_id', FILTER_VALIDATE_INT);

// Validasi bucket dan folder
if (!$bucketId || !$folderId) {
    die("Bucket atau folder tidak valid.");
}

// Memastikan folder benar-benar milik bucket yang dipilih
$checkFolder = $pdo->prepare("
    SELECT folders.id
    FROM folders
    WHERE folders.id = ? AND folders.bucket_id = ?
");
$checkFolder->execute([$folderId, $bucketId]);

if (!$checkFolder->fetch()) {
    die("Folder tidak ditemukan dalam bucket tersebut.");
}

// Memastikan file dipilih
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    die("File gagal diunggah. Silakan coba lagi.");
}

$file = $_FILES['file'];

// Batas ukuran file 5 MB
$maxSize = 5 * 1024 * 1024;

if ($file['size'] > $maxSize) {
    die("Ukuran file maksimal adalah 5 MB.");
}

// Daftar format yang diperbolehkan
$allowedTypes = [
    'pdf'  => 'application/pdf',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg'
];

// Mengambil ekstensi file
$originalName = basename($file['name']);
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

// Memeriksa ekstensi
if (!array_key_exists($extension, $allowedTypes)) {
    die("Format file tidak diperbolehkan.");
}

// Memeriksa tipe file sebenarnya
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

if ($mimeType !== $allowedTypes[$extension]) {
    die("Isi file tidak sesuai dengan format yang dipilih.");
}

// Membuat nama file penyimpanan yang unik
$storedName = bin2hex(random_bytes(16)) . '.' . $extension;

// Lokasi penyimpanan file
$uploadDir = __DIR__ . '/uploads/' . $bucketId . '/' . $folderId . '/';

// Membuat folder penyimpanan jika belum ada
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        die("Folder penyimpanan gagal dibuat.");
    }
}

$destination = $uploadDir . $storedName;

// Memindahkan file ke folder tujuan
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    die("File gagal disimpan ke server.");
}

// Menyimpan informasi file ke database
try {
    $relativePath = 'uploads/' . $bucketId . '/' . $folderId . '/' . $storedName;

    $stmt = $pdo->prepare("
        INSERT INTO files
        (bucket_id, folder_id, original_name, stored_name, file_path, file_type, file_size)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $bucketId,
        $folderId,
        $originalName,
        $storedName,
        $relativePath,
        $mimeType,
        $file['size']
    ]);

} catch (PDOException $e) {
    // Menghapus file fisik jika pencatatan database gagal
    if (file_exists($destination)) {
        unlink($destination);
    }

    die("File gagal dicatat ke database.");
}

// Kembali ke halaman bucket
header("Location: bucket.php?id=" . $bucketId . "&status=uploaded");
exit;
