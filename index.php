<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Barang.php';
require_once __DIR__ . '/controllers/BarangController.php';

$conn = getConnection();
$model = new Barang($conn);
$controller = new BarangController($model);
$data = $controller->handleRequest();

require __DIR__ . '/views/index.php';
