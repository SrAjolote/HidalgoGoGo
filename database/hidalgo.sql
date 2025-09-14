-- Base de datos para el sistema Hidalgo
-- Creado para gestionar pedidos de delivery con repartidores

CREATE DATABASE IF NOT EXISTS u331441487_hidalgo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE u331441487_hidalgo;

-- Tabla de usuarios (administradores y repartidores)
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'repartidor') NOT NULL DEFAULT 'repartidor',
    telefono VARCHAR(20),
    tipo_transporte ENUM('bici', 'moto') NULL,
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_rol (rol),
    INDEX idx_activo (activo),
    INDEX idx_tipo_transporte (tipo_transporte)
);

-- Tabla de pedidos
CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Información del cliente
    nombre_cliente VARCHAR(100) NOT NULL,
    telefono_cliente VARCHAR(20) NOT NULL,
    direccion_cliente TEXT NOT NULL,
    
    -- Información del pedido
    lugar_recogida VARCHAR(255) NOT NULL,
    pedido_detalle TEXT NOT NULL,
    propina DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    observaciones TEXT,
    
    -- Estado y asignación
    estado ENUM('pendiente', 'validado', 'aceptado', 'en_camino', 'completado', 'cancelado') NOT NULL DEFAULT 'pendiente',
    repartidor_id INT NULL,
    motivo_cancelacion TEXT NULL,
    
    -- Geolocalización
    latitud_cliente DECIMAL(10, 8) NULL,
    longitud_cliente DECIMAL(11, 8) NULL,
    latitud_recogida DECIMAL(10, 8) NULL,
    longitud_recogida DECIMAL(11, 8) NULL,
    
    -- Timestamps
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_validacion TIMESTAMP NULL,
    fecha_aceptacion TIMESTAMP NULL,
    fecha_completado TIMESTAMP NULL,
    fecha_cancelacion TIMESTAMP NULL,
    
    FOREIGN KEY (repartidor_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    
    INDEX idx_estado (estado),
    INDEX idx_repartidor (repartidor_id),
    INDEX idx_fecha_creacion (fecha_creacion),
    INDEX idx_cliente_telefono (telefono_cliente),
    INDEX idx_ubicacion_cliente (latitud_cliente, longitud_cliente)
);

-- Tabla de mensajes del chat
CREATE TABLE mensajes_chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    tipo_usuario ENUM('cliente', 'repartidor') NOT NULL,
    mensaje TEXT NOT NULL,
    fecha_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    leido BOOLEAN DEFAULT FALSE,
    
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    
    INDEX idx_pedido (pedido_id),
    INDEX idx_fecha_envio (fecha_envio),
    INDEX idx_tipo_usuario (tipo_usuario),
    INDEX idx_leido (leido)
);

-- Tabla de ubicaciones de repartidores (para tracking en tiempo real)
CREATE TABLE ubicaciones_repartidores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    repartidor_id INT NOT NULL,
    latitud DECIMAL(10, 8) NOT NULL,
    longitud DECIMAL(11, 8) NOT NULL,
    precision_metros INT DEFAULT NULL,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (repartidor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    
    INDEX idx_repartidor (repartidor_id),
    INDEX idx_fecha_actualizacion (fecha_actualizacion),
    INDEX idx_ubicacion (latitud, longitud)
);

-- Tabla de configuración del sistema
CREATE TABLE configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(100) UNIQUE NOT NULL,
    valor TEXT NOT NULL,
    descripcion TEXT,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_clave (clave)
);

-- Tabla de logs del sistema
CREATE TABLE logs_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    accion VARCHAR(100) NOT NULL,
    descripcion TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    
    INDEX idx_usuario (usuario_id),
    INDEX idx_accion (accion),
    INDEX idx_fecha_creacion (fecha_creacion)
);

-- Insertar datos por defecto

-- Insertar usuario administrador por defecto
INSERT INTO usuarios (nombre, email, password, rol, telefono) VALUES 
('Administrador', 'admin@hidalgo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '555-ADMIN');
-- Contraseña: password

-- Insertar usuario AdminDavid
INSERT INTO usuarios (nombre, email, password, rol, telefono) VALUES 
('AdminDavid', 'admindavid@hidalgo.com', '$2y$10$sLW0dguaUUbGaoK8fJam8OiWEJKAEB7XP4d9/fUUXISRJCC/8iGFu', 'admin', '555-DAVID');
-- Contraseña: 2415691611+

-- Insertar repartidor de ejemplo
INSERT INTO usuarios (nombre, email, password, rol, telefono) VALUES 
('Juan Pérez', 'repartidor@hidalgo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'repartidor', '555-0123');
-- Contraseña: password

-- Insertar configuraciones por defecto
INSERT INTO configuracion (clave, valor, descripcion) VALUES 
('comision_repartidor', '0.80', 'Porcentaje de comisión que recibe el repartidor (80%)'),
('radio_servicio_km', '10', 'Radio de servicio en kilómetros'),
('tiempo_expiracion_pedido', '30', 'Tiempo en minutos para que expire un pedido sin aceptar'),
('propina_minima', '1.00', 'Propina mínima requerida'),
('propina_maxima', '50.00', 'Propina máxima permitida'),
('telefono_soporte', '+52 720 551 9256', 'Teléfono de soporte al cliente'),
('email_soporte', 'soporte@hidalgogo.store', 'Email de soporte al cliente'),
('nombre_empresa', 'Hidalgo Delivery', 'Nombre de la empresa'),
('direccion_empresa', 'Calle Principal 123, Ciudad', 'Dirección de la empresa');

-- Insertar algunos pedidos de ejemplo
INSERT INTO pedidos (nombre_cliente, telefono_cliente, direccion_cliente, lugar_recogida, pedido_detalle, propina, observaciones, estado) VALUES 
('María García', '555-1234', 'Av. Libertador 456, Apt 3B', 'McDonald\'s Centro', '2 Big Mac, 1 McFlurry de Oreo, 2 Coca Cola medianas', 5.00, 'Sin cebolla en las hamburguesas', 'pendiente'),
('Carlos López', '555-5678', 'Calle 8 #45-67, Casa azul', 'KFC Plaza Norte', '1 Bucket familiar, 2 gaseosas grandes, papas grandes', 8.00, 'Tocar timbre 2 veces', 'pendiente'),
('Ana Rodríguez', '555-9012', 'Carrera 15 #23-45, Torre B, Piso 8', 'Subway Mall', '1 Sub italiano 30cm, 1 Sub pollo teriyaki 15cm, 2 galletas', 3.50, NULL, 'validado');

-- Insertar algunos mensajes de chat de ejemplo
INSERT INTO mensajes_chat (pedido_id, tipo_usuario, mensaje) VALUES 
(3, 'cliente', '¿Ya saliste por mi pedido?'),
(3, 'repartidor', 'Sí, ya estoy en camino. Llego en 15 minutos aproximadamente.'),
(3, 'cliente', 'Perfecto, gracias!');

-- Crear vistas útiles

-- Vista de pedidos con información del repartidor
CREATE VIEW vista_pedidos_completa AS
SELECT 
    p.*,
    u.nombre as nombre_repartidor,
    u.telefono as telefono_repartidor,
    u.email as email_repartidor
FROM pedidos p
LEFT JOIN usuarios u ON p.repartidor_id = u.id;

-- Vista de estadísticas diarias
CREATE VIEW vista_estadisticas_diarias AS
SELECT 
    DATE(fecha_creacion) as fecha,
    COUNT(*) as total_pedidos,
    COUNT(CASE WHEN estado = 'completado' THEN 1 END) as pedidos_completados,
    COUNT(CASE WHEN estado = 'cancelado' THEN 1 END) as pedidos_cancelados,
    AVG(propina) as propina_promedio,
    SUM(CASE WHEN estado = 'completado' THEN propina * 0.80 ELSE 0 END) as total_comisiones
FROM pedidos
GROUP BY DATE(fecha_creacion)
ORDER BY fecha DESC;

-- Vista de repartidores con estadísticas
CREATE VIEW vista_repartidores_estadisticas AS
SELECT 
    u.id,
    u.nombre,
    u.email,
    u.telefono,
    u.activo,
    COUNT(p.id) as total_pedidos,
    COUNT(CASE WHEN p.estado = 'completado' THEN 1 END) as pedidos_completados,
    AVG(CASE WHEN p.estado = 'completado' THEN p.propina END) as propina_promedio,
    SUM(CASE WHEN p.estado = 'completado' THEN p.propina * 0.80 ELSE 0 END) as total_ganado
FROM usuarios u
LEFT JOIN pedidos p ON u.id = p.repartidor_id
WHERE u.rol = 'repartidor'
GROUP BY u.id, u.nombre, u.email, u.telefono, u.activo;

-- Procedimientos almacenados

DELIMITER //

-- Procedimiento para asignar pedido a repartidor
CREATE PROCEDURE AsignarPedidoRepartidor(
    IN p_pedido_id INT,
    IN p_repartidor_id INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- Verificar que el pedido esté en estado 'validado'
    IF (SELECT estado FROM pedidos WHERE id = p_pedido_id) != 'validado' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pedido no está en estado validado';
    END IF;
    
    -- Verificar que el repartidor exista y esté activo
    IF (SELECT COUNT(*) FROM usuarios WHERE id = p_repartidor_id AND rol = 'repartidor' AND activo = TRUE) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Repartidor no válido o inactivo';
    END IF;
    
    -- Asignar el pedido
    UPDATE pedidos 
    SET repartidor_id = p_repartidor_id, 
        estado = 'aceptado',
        fecha_aceptacion = CURRENT_TIMESTAMP
    WHERE id = p_pedido_id;
    
    -- Registrar en logs
    INSERT INTO logs_sistema (usuario_id, accion, descripcion) 
    VALUES (p_repartidor_id, 'PEDIDO_ACEPTADO', CONCAT('Pedido #', p_pedido_id, ' aceptado'));
    
    COMMIT;
END //

-- Procedimiento para completar pedido
CREATE PROCEDURE CompletarPedido(
    IN p_pedido_id INT,
    IN p_repartidor_id INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- Verificar que el pedido pertenezca al repartidor y esté en estado correcto
    IF (SELECT COUNT(*) FROM pedidos WHERE id = p_pedido_id AND repartidor_id = p_repartidor_id AND estado IN ('aceptado', 'en_camino')) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tienes permisos para completar este pedido';
    END IF;
    
    -- Completar el pedido
    UPDATE pedidos 
    SET estado = 'completado',
        fecha_completado = CURRENT_TIMESTAMP
    WHERE id = p_pedido_id;
    
    -- Registrar en logs
    INSERT INTO logs_sistema (usuario_id, accion, descripcion) 
    VALUES (p_repartidor_id, 'PEDIDO_COMPLETADO', CONCAT('Pedido #', p_pedido_id, ' completado'));
    
    COMMIT;
END //

-- Procedimiento para cancelar pedido
CREATE PROCEDURE CancelarPedido(
    IN p_pedido_id INT,
    IN p_usuario_id INT,
    IN p_motivo TEXT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- Verificar que el pedido se pueda cancelar
    IF (SELECT estado FROM pedidos WHERE id = p_pedido_id) IN ('completado', 'cancelado') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede cancelar un pedido completado o ya cancelado';
    END IF;
    
    -- Cancelar el pedido
    UPDATE pedidos 
    SET estado = 'cancelado',
        motivo_cancelacion = p_motivo,
        fecha_cancelacion = CURRENT_TIMESTAMP
    WHERE id = p_pedido_id;
    
    -- Registrar en logs
    INSERT INTO logs_sistema (usuario_id, accion, descripcion) 
    VALUES (p_usuario_id, 'PEDIDO_CANCELADO', CONCAT('Pedido #', p_pedido_id, ' cancelado: ', p_motivo));
    
    COMMIT;
END //

DELIMITER ;

-- Triggers

-- Trigger para actualizar fecha de modificación en pedidos
DELIMITER //
CREATE TRIGGER tr_pedidos_update_timestamp
    BEFORE UPDATE ON pedidos
    FOR EACH ROW
BEGIN
    -- Actualizar timestamps según el estado
    IF NEW.estado = 'validado' AND OLD.estado = 'pendiente' THEN
        SET NEW.fecha_validacion = CURRENT_TIMESTAMP;
    ELSEIF NEW.estado = 'aceptado' AND OLD.estado = 'validado' THEN
        SET NEW.fecha_aceptacion = CURRENT_TIMESTAMP;
    ELSEIF NEW.estado = 'completado' AND OLD.estado IN ('aceptado', 'en_camino') THEN
        SET NEW.fecha_completado = CURRENT_TIMESTAMP;
    ELSEIF NEW.estado = 'cancelado' AND OLD.estado != 'cancelado' THEN
        SET NEW.fecha_cancelacion = CURRENT_TIMESTAMP;
    END IF;
END //
DELIMITER ;

-- Índices adicionales para optimización
CREATE INDEX idx_pedidos_estado_fecha ON pedidos(estado, fecha_creacion);
CREATE INDEX idx_mensajes_pedido_fecha ON mensajes_chat(pedido_id, fecha_envio);
CREATE INDEX idx_ubicaciones_repartidor_fecha ON ubicaciones_repartidores(repartidor_id, fecha_actualizacion);

-- Comentarios en las tablas
ALTER TABLE usuarios COMMENT = 'Tabla de usuarios del sistema (administradores y repartidores)';
ALTER TABLE pedidos COMMENT = 'Tabla principal de pedidos con toda la información de entregas';
ALTER TABLE mensajes_chat COMMENT = 'Mensajes del chat entre clientes y repartidores';
ALTER TABLE ubicaciones_repartidores COMMENT = 'Ubicaciones en tiempo real de los repartidores';
ALTER TABLE configuracion COMMENT = 'Configuraciones del sistema';
ALTER TABLE logs_sistema COMMENT = 'Logs de acciones del sistema para auditoría';

-- Mostrar información de la base de datos creada
SELECT 'Base de datos Hidalgo creada exitosamente' AS mensaje;
SELECT TABLE_NAME, TABLE_COMMENT FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'hidalgo';
SELECT COUNT(*) AS total_usuarios FROM usuarios;
SELECT COUNT(*) AS total_pedidos FROM pedidos;
SELECT COUNT(*) AS total_configuraciones FROM configuracion;