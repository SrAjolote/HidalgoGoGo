<?php
require_once 'config.php';

// Función para sanitizar datos de entrada
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para verificar si el usuario está logueado
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

// Función para verificar si es administrador
function is_admin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Función para verificar si es repartidor
function is_repartidor() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'repartidor';
}

// Alias para compatibilidad
function is_delivery() {
    return is_repartidor();
}

// Función para redirigir
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Función para calcular distancia usando fórmula de Haversine
function calcular_distancia($lat1, $lon1, $lat2, $lon2) {
    $radio_tierra = 6371; // Radio de la Tierra en kilómetros
    
    $dlat = deg2rad($lat2 - $lat1);
    $dlon = deg2rad($lon2 - $lon1);
    
    $a = sin($dlat/2) * sin($dlat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dlon/2) * sin($dlon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $radio_tierra * $c;
}

// Función para calcular comisión por distancia
function calcular_comision($distancia_km) {
    return COMISION_BASE + ($distancia_km * COMISION_POR_KM);
}

// Función para calcular comisión del repartidor basada en propina
function calcular_comision_repartidor($propina) {
    return $propina * COMISION_REPARTIDOR;
}

// Función para obtener todos los pedidos
function obtener_pedidos($estado = null) {
    global $pdo;
    
    $sql = "SELECT p.*, r.nombre as repartidor_nombre FROM pedidos p 
            LEFT JOIN usuarios r ON p.repartidor_id = r.id";
    
    if ($estado) {
        $sql .= " WHERE p.estado = :estado";
    }
    
    $sql .= " ORDER BY p.fecha_creacion DESC";
    
    $stmt = $pdo->prepare($sql);
    
    if ($estado) {
        $stmt->bindParam(':estado', $estado);
    }
    
    $stmt->execute();
    return $stmt->fetchAll();
}

// Función para obtener pedidos de un repartidor específico
function obtener_pedidos_repartidor($repartidor_id, $estados = null) {
    global $pdo;
    
    $sql = "SELECT p.*, r.nombre as repartidor_nombre FROM pedidos p 
            LEFT JOIN usuarios r ON p.repartidor_id = r.id 
            WHERE p.repartidor_id = :repartidor_id";
    
    if ($estados && is_array($estados)) {
        $placeholders = str_repeat('?,', count($estados) - 1) . '?';
        $sql .= " AND p.estado IN ($placeholders)";
    }
    
    $sql .= " ORDER BY p.fecha_creacion DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':repartidor_id', $repartidor_id);
    
    if ($estados && is_array($estados)) {
        foreach ($estados as $index => $estado) {
            $stmt->bindValue($index + 2, $estado);
        }
    }
    
    $stmt->execute();
    return $stmt->fetchAll();
}

// Función para obtener pedido por ID
function obtener_pedido($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT p.*, r.nombre as repartidor_nombre FROM pedidos p 
                          LEFT JOIN usuarios r ON p.repartidor_id = r.id 
                          WHERE p.id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    return $stmt->fetch();
}

// Función para obtener repartidores
function obtener_repartidores() {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE rol = 'repartidor' ORDER BY nombre");
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// Función para crear usuario
function crear_usuario($nombre, $email, $password, $rol, $telefono = null, $tipo_transporte = null) {
    global $pdo;
    
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol, telefono, tipo_transporte, fecha_creacion) 
                          VALUES (:nombre, :email, :password, :rol, :telefono, :tipo_transporte, NOW())");
    
    $stmt->bindParam(':nombre', $nombre);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $password_hash);
    $stmt->bindParam(':rol', $rol);
    $stmt->bindParam(':telefono', $telefono);
    $stmt->bindParam(':tipo_transporte', $tipo_transporte);
    
    return $stmt->execute();
}

// Función para autenticar usuario
function autenticar_usuario($email, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    $usuario = $stmt->fetch();
    
    if ($usuario && password_verify($password, $usuario['password'])) {
        $_SESSION['user_id'] = $usuario['id'];
        $_SESSION['user_type'] = $usuario['rol'];
        $_SESSION['user_name'] = $usuario['nombre'];
        return true;
    }
    
    return false;
}

// Función para cerrar sesión
function logout() {
    session_destroy();
    redirect(SITE_URL . '/index.php');
}

// Función para formatear fecha
function formatear_fecha($fecha) {
    return date('d/m/Y H:i', strtotime($fecha));
}

// Función para obtener mensajes del chat
function obtener_mensajes_chat($limit = 50) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT m.*, u.nombre as remitente_nombre 
                          FROM mensajes m 
                          JOIN usuarios u ON m.remitente_id = u.id 
                          ORDER BY m.timestamp DESC 
                          LIMIT :limit");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return array_reverse($stmt->fetchAll());
}

// Función para enviar mensaje
function enviar_mensaje($remitente_id, $mensaje) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO mensajes (remitente_id, mensaje, timestamp) 
                          VALUES (:remitente_id, :mensaje, NOW())");
    $stmt->bindParam(':remitente_id', $remitente_id);
    $stmt->bindParam(':mensaje', $mensaje);
    
    return $stmt->execute();
}
?>