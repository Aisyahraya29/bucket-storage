<?php

$databaseUrl = getenv("DATABASE_URL");

try {
    if ($databaseUrl) {
        // Koneksi database cloud EthioDeploy
        $db = parse_url($databaseUrl);

        $host = $db["host"];
        $port = $db["port"] ?? 3306;
        $dbname = ltrim($db["path"], "/");
        $username = urldecode($db["user"]);
        $password = urldecode($db["pass"]);

        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

        $pdo = new PDO($dsn, $username, $password);

    } else {
        // Koneksi database lokal Laragon
        $pdo = new PDO(
            "mysql:host=localhost;dbname=bucket_storage;charset=utf8mb4",
            "root",
            ""
        );
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Koneksi database gagal.");
}
