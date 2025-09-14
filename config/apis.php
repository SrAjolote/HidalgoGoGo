<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'crear_pedido':
        crear_pedido_api();
        break;
    
    case 'validar_pedido':
        validar_pedido_api();
        break;
    
    case 'aceptar_pedido':
        aceptar_pedido_api();
        break;
    
    case 'completar_pedido':
        completar_pedido_api();
        break;
    
    case 'cancelar_pedido':
        cancelar_pedido_api();
        break;
    
    case 'enviar_mensaje':
        enviar_mensaje_api();
        break;
    
    case 'obtener_mensajes':
        obtener_mensajes_api();
        break;
    
    case 'obtener_pedidos':
        obtener_pedidos_api();
        break;
    
    case 'crear_repartidor':
        crear_repartidor_api();
        break;
    
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Acción no válida']);
        break;
}

function crear_pedido_api() {
    global $pdo;
    
    // Validar horarios de operación (zona horaria de México - Ciudad Hidalgo)
    date_default_timezone_set('America/Mexico_City');
    $dia_semana = date('N'); // 1=Lunes, 2=Martes, ..., 7=Domingo
    $hora_actual = date('H:i');
    
    $horarios_permitidos = [
        1 => ['16:00', '20:00'], // Lunes: 4pm a 8pm
        2 => ['08:00', '09:50'], // Martes: 8am a 9:50am
        3 => ['08:00', '09:50'], // Miércoles: 8am a 9:50am
        4 => ['08:00', '09:50'], // Jueves: 8am a 9:50am
        5 => ['08:00', '20:00'], // Viernes: 8am a 8pm
        6 => ['08:00', '20:00'], // Sábado: 8am a 8pm
        7 => null // Domingo: Cerrado
    ];
    
    // Verificar si es domingo (cerrado)
    if ($dia_semana == 7) {
        echo json_encode(['success' => false, 'message' => 'Los domingos no se aceptan pedidos. Horarios de atención: Lunes 4pm-8pm, Martes a Jueves 8am-9:50am, Viernes y Sábado 8am-8pm']);
        return;
    }
    
    // Verificar horarios permitidos para el día actual
    $horario_dia = $horarios_permitidos[$dia_semana];
    if ($horario_dia && ($hora_actual < $horario_dia[0] || $hora_actual > $horario_dia[1])) {
        $dias = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        $mensaje_horarios = "Fuera del horario de atención. Horarios: Lunes 4pm-8pm, Martes a Jueves 8am-9:50am, Viernes y Sábado 8am-8pm. Domingo cerrado.";
        echo json_encode(['success' => false, 'message' => $mensaje_horarios]);
        return;
    }
    
    $nombre_cliente = sanitize_input($_POST['nombre_cliente'] ?? '');
    $telefono_cliente = sanitize_input($_POST['telefono_cliente'] ?? '');
    $colonia = sanitize_input($_POST['colonia'] ?? '');
    $calle = sanitize_input($_POST['calle'] ?? '');
    $numero = sanitize_input($_POST['numero'] ?? '');
    $municipio = sanitize_input($_POST['municipio'] ?? '');
    $referencias = sanitize_input($_POST['referencias'] ?? '');
    $latitud_cliente = floatval($_POST['latitud'] ?? 0);
    $longitud_cliente = floatval($_POST['longitud'] ?? 0);
    $pedido_detalle = sanitize_input($_POST['pedido_detalle'] ?? '');
    $lugar_recogida = sanitize_input($_POST['lugar_recogida'] ?? '');
    $observaciones = sanitize_input($_POST['observaciones'] ?? '');
    $propina = floatval($_POST['propina'] ?? 0);
    
    // Crear dirección completa a partir de los campos individuales
    $direccion_cliente = "$calle $numero, $colonia, $municipio";
    if (!empty($referencias)) {
        $direccion_cliente .= " - $referencias";
    }
    
    if (empty($nombre_cliente) || empty($telefono_cliente) || empty($colonia) || empty($calle) || empty($numero) || empty($municipio) || empty($pedido_detalle) || empty($lugar_recogida)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos obligatorios deben ser completados']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO pedidos (nombre_cliente, telefono_cliente, direccion_cliente, latitud_cliente, longitud_cliente, pedido_detalle, lugar_recogida, observaciones, propina, estado, fecha_creacion) VALUES (:nombre_cliente, :telefono_cliente, :direccion_cliente, :latitud_cliente, :longitud_cliente, :pedido_detalle, :lugar_recogida, :observaciones, :propina, 'pendiente', NOW())");
        
        $stmt->bindParam(':nombre_cliente', $nombre_cliente);
        $stmt->bindParam(':telefono_cliente', $telefono_cliente);
        $stmt->bindParam(':direccion_cliente', $direccion_cliente);
        $stmt->bindParam(':latitud_cliente', $latitud_cliente);
        $stmt->bindParam(':longitud_cliente', $longitud_cliente);
        $stmt->bindParam(':pedido_detalle', $pedido_detalle);
        $stmt->bindParam(':lugar_recogida', $lugar_recogida);
        $stmt->bindParam(':observaciones', $observaciones);
        $stmt->bindParam(':propina', $propina);
        
        $stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Pedido creado exitosamente']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al crear el pedido']);
    }
}

function validar_pedido_api() {
    if (!is_admin()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }
    
    global $pdo;
    
    $pedido_id = intval($_POST['pedido_id'] ?? 0);
    
    if ($pedido_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de pedido inválido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'validado' WHERE id = :id");
        $stmt->bindParam(':id', $pedido_id);
        $stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Pedido validado exitosamente']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al validar el pedido']);
    }
}

function aceptar_pedido_api() {
    if (!is_repartidor()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }
    
    global $pdo;
    
    $pedido_id = intval($_POST['pedido_id'] ?? 0);
    $repartidor_id = $_SESSION['user_id'];
    
    if ($pedido_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de pedido inválido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'aceptado', repartidor_id = :repartidor_id, fecha_aceptacion = NOW() WHERE id = :id AND estado = 'validado'");
        $stmt->bindParam(':id', $pedido_id);
        $stmt->bindParam(':repartidor_id', $repartidor_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Pedido aceptado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'El pedido ya no está disponible']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al aceptar el pedido']);
    }
}

function completar_pedido_api() {
    if (!is_repartidor()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }
    
    global $pdo;
    
    $pedido_id = intval($_POST['pedido_id'] ?? 0);
    $repartidor_id = $_SESSION['user_id'];
    
    if ($pedido_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de pedido inválido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'completado', fecha_completado = NOW() WHERE id = :id AND repartidor_id = :repartidor_id");
        $stmt->bindParam(':id', $pedido_id);
        $stmt->bindParam(':repartidor_id', $repartidor_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Pedido completado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No se pudo completar el pedido']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al completar el pedido']);
    }
}

function cancelar_pedido_api() {
    global $pdo;
    
    $pedido_id = intval($_POST['pedido_id'] ?? 0);
    $motivo = sanitize_input($_POST['motivo'] ?? '');
    
    if ($pedido_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de pedido inválido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'cancelado', motivo_cancelacion = :motivo, fecha_cancelacion = NOW() WHERE id = :id");
        $stmt->bindParam(':id', $pedido_id);
        $stmt->bindParam(':motivo', $motivo);
        $stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Pedido cancelado exitosamente']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al cancelar el pedido']);
    }
}

function enviar_mensaje_api() {
    if (!is_repartidor()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }
    
    $mensaje = sanitize_input($_POST['mensaje'] ?? '');
    $remitente_id = $_SESSION['user_id'];
    
    if (empty($mensaje)) {
        echo json_encode(['success' => false, 'message' => 'El mensaje no puede estar vacío']);
        return;
    }
    
    if (enviar_mensaje($remitente_id, $mensaje)) {
        echo json_encode(['success' => true, 'message' => 'Mensaje enviado']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al enviar mensaje']);
    }
}

function obtener_mensajes_api() {
    if (!is_repartidor()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }
    
    $mensajes = obtener_mensajes_chat();
    echo json_encode(['success' => true, 'mensajes' => $mensajes]);
}

function obtener_pedidos_api() {
    if (!is_logged_in()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }
    
    $estado = $_POST['estado'] ?? null;
    $pedidos = obtener_pedidos($estado);
    
    echo json_encode(['success' => true, 'pedidos' => $pedidos]);
}

function crear_repartidor_api() {
    if (!is_admin()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        return;
    }
    
    $nombre = sanitize_input($_POST['nombre'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $telefono = sanitize_input($_POST['telefono'] ?? '');
    $tipo_transporte = sanitize_input($_POST['tipo_transporte'] ?? '');
    
    if (empty($nombre) || empty($email) || empty($password) || empty($tipo_transporte)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
        return;
    }
    
    if (!in_array($tipo_transporte, ['bici', 'moto'])) {
        echo json_encode(['success' => false, 'message' => 'Tipo de transporte inválido']);
        return;
    }
    
    try {
        if (crear_usuario($nombre, $email, $password, 'repartidor', $telefono, $tipo_transporte)) {
            echo json_encode(['success' => true, 'message' => 'Repartidor creado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al crear repartidor']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error de conexión: ' . $e->getMessage()]);
    }
}
?>