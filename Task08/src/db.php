<?php
declare(strict_types=1);

function getPdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $path = __DIR__ . '/../data/sto.db';
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}
