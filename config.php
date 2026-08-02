<?php
// Konfigurasi database (MySQL).
const DB_HOST   = '127.0.0.1';
const DB_PORT   = '3306';
const DB_NAME   = 'rumahsakit_php';
const DB_USER   = 'root';
const DB_PASS   = 'tahusumedang';
// Beberapa instalasi MySQL lokal (mis. Homebrew dengan skip-networking) hanya
// mendengarkan pada unix socket, bukan TCP. Jika file socket ini ada maka
// socket yang dipakai; set '' untuk selalu memakai DB_HOST:DB_PORT.
const DB_SOCKET = '/tmp/mysql.sock';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = getenv('RSAPP_DSN');
        if ($dsn === false || $dsn === '') {
            if (DB_SOCKET !== '' && file_exists(DB_SOCKET)) {
                $dsn = 'mysql:unix_socket=' . DB_SOCKET . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            } else {
                $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            }
        }
        $user = getenv('RSAPP_DB_USER');
        $pass = getenv('RSAPP_DB_PASS');
        $user = ($user === false) ? DB_USER : $user;
        $pass = ($pass === false) ? DB_PASS : $pass;

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
