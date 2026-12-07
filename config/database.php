<?php
function getConnection()
{
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $db   = 'db_inventaris';

    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($host, $user, $pass, $db);

    if ($conn->connect_errno) {
        die('Koneksi database gagal. Pastikan MySQL berjalan dan database sudah dibuat.');
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}
