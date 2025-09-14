<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'u331441487_hidalgo');
define('DB_USER', 'u331441487_hidalgo');
define('DB_PASS', '2415691611+David');

// Configuración general
define('SITE_URL', 'https://hidalgogo.store');
define('SITE_NAME', 'HidalGoGo - Sistema de Pedidos');

// Configuración de sesiones
session_start();

// Conexión a la base de datos
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Configuración de zona horaria
date_default_timezone_set('America/Mexico_City');

// Configuración de comisiones
define('COMISION_BASE', 15); // Pesos mexicanos
define('COMISION_POR_KM', 5); // Pesos por kilómetro
define('COMISION_REPARTIDOR', 0.80); // 80% de comisión para el repartidor
?>