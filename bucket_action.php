<?php
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $bucketName = trim($_POST['bucket_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($bucketName === '') {
        die("Nama bucket wajib diisi.");
    }

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO buckets (bucket_name, description)
             VALUES (?, ?)"
        );
        $stmt->execute([$bucketName, $description]);

        header('Location: index.php?status=added');
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            die("Nama bucket sudah digunakan. Gunakan nama lain.");
        }

        die("Gagal menambahkan bucket.");
    }
}

if ($action === 'delete') {
    $bucketId = filter_input(INPUT_POST, 'bucket_id', FILTER_VALIDATE_INT);

    if (!$bucketId) {
        die("ID bucket tidak valid.");
    }

    $stmt = $pdo->prepare("DELETE FROM buckets WHERE id = ?");
    $stmt->execute([$bucketId]);

    header('Location: index.php?status=deleted');
    exit;
}

// Menambahkan folder baru
if ($action === 'add_folder') {
    $bucketId = filter_input(INPUT_POST, 'bucket_id', FILTER_VALIDATE_INT);
    $folderName = trim($_POST['folder_name'] ?? '');

    if (!$bucketId || $folderName === '') {
        die("Data folder tidak valid.");
    }

    // Pastikan bucket tersedia
    $checkBucket = $pdo->prepare(
        "SELECT id FROM buckets WHERE id = ?"
    );
    $checkBucket->execute([$bucketId]);

    if (!$checkBucket->fetch()) {
        die("Bucket tidak ditemukan.");
    }

    // Cek apakah nama folder sudah digunakan dalam bucket tersebut
    $checkFolder = $pdo->prepare(
        "SELECT id FROM folders WHERE bucket_id = ? AND folder_name = ?"
    );
    $checkFolder->execute([$bucketId, $folderName]);

    if ($checkFolder->fetch()) {
        die("Nama folder sudah ada di bucket ini.");
    }

    $stmt = $pdo->prepare(
        "INSERT INTO folders (bucket_id, folder_name)
         VALUES (?, ?)"
    );
    $stmt->execute([$bucketId, $folderName]);

    header("Location: bucket.php?id=" . $bucketId . "&status=folder_added");
    exit;
}


// Menghapus folder
if ($action === 'delete_folder') {
    $folderId = filter_input(INPUT_POST, 'folder_id', FILTER_VALIDATE_INT);
    $bucketId = filter_input(INPUT_POST, 'bucket_id', FILTER_VALIDATE_INT);

    if (!$folderId || !$bucketId) {
        die("Data folder tidak valid.");
    }

    // Periksa apakah folder memiliki file
    $checkFiles = $pdo->prepare(
        "SELECT COUNT(*) FROM files WHERE folder_id = ?"
    );
    $checkFiles->execute([$folderId]);

    if ($checkFiles->fetchColumn() > 0) {
        die("Folder tidak bisa dihapus karena masih memiliki file.");
    }

    $stmt = $pdo->prepare(
        "DELETE FROM folders WHERE id = ? AND bucket_id = ?"
    );
    $stmt->execute([$folderId, $bucketId]);

    header("Location: bucket.php?id=" . $bucketId . "&status=folder_deleted");
    exit;
}

header('Location: index.php');
exit;
