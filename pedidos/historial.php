<?php
require_once '../config/functions.php';

// Verificar que sea repartidor
if (!is_delivery()) {
    redirect(SITE_URL . '/index.php');
}

$repartidor_id = $_SESSION['user_id'];

// Obtener filtros
$filtro_fecha_inicio = isset($_GET['fecha_inicio']) ? sanitize_input($_GET['fecha_inicio']) : '';
$filtro_fecha_fin = isset($_GET['fecha_fin']) ? sanitize_input($_GET['fecha_fin']) : '';
$filtro_estado = isset($_GET['estado']) ? sanitize_input($_GET['estado']) : '';

// Construir consulta con filtros
$where_conditions = ["repartidor_id = ?"];
$params = [$repartidor_id];

if ($filtro_fecha_inicio) {
    $where_conditions[] = "DATE(fecha_creacion) >= ?";
    $params[] = $filtro_fecha_inicio;
}

if ($filtro_fecha_fin) {
    $where_conditions[] = "DATE(fecha_creacion) <= ?";
    $params[] = $filtro_fecha_fin;
}

if ($filtro_estado) {
    $where_conditions[] = "estado = ?";
    $params[] = $filtro_estado;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

try {
    $stmt = $pdo->prepare("
        SELECT * FROM pedidos 
        {$where_clause} 
        ORDER BY fecha_creacion DESC
    ");
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll();
    
    // Calcular estadísticas
    $total_entregas = 0;
    $total_ganancias = 0;
    $entregas_completadas = 0;
    
    foreach ($pedidos as $pedido) {
        if ($pedido['estado'] === 'completado') {
            $entregas_completadas++;
            $total_ganancias += calcular_comision_repartidor($pedido['propina']);
        }
        $total_entregas++;
    }
    
} catch (PDOException $e) {
    error_log("Error al obtener historial: " . $e->getMessage());
    $pedidos = [];
    $total_entregas = 0;
    $total_ganancias = 0;
    $entregas_completadas = 0;
}

$page_title = 'Historial de Pedidos';
include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Mi Historial de Entregas</h1>
                    <p class="text-gray-600">Revisa tus entregas pasadas y ganancias</p>
                </div>
                <a href="<?php echo SITE_URL; ?>/dashboard/repartidor.php" class="btn-secondary">
                    Volver al Dashboard
                </a>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total de Entregas</p>
                        <p class="text-3xl font-bold text-hidalgo-blue"><?php echo $total_entregas; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-hidalgo-blue" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Entregas Completadas</p>
                        <p class="text-3xl font-bold text-hidalgo-green"><?php echo $entregas_completadas; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-hidalgo-green" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Ganado</p>
                        <p class="text-3xl font-bold text-hidalgo-green">$<?php echo number_format($total_ganancias, 2); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-hidalgo-green" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <form method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Fecha inicio -->
                    <div>
                        <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                        <input
                            type="date"
                            id="fecha_inicio"
                            name="fecha_inicio"
                            value="<?php echo htmlspecialchars($filtro_fecha_inicio); ?>"
                            class="form-input"
                        >
                    </div>
                    
                    <!-- Fecha fin -->
                    <div>
                        <label for="fecha_fin" class="form-label">Fecha Fin</label>
                        <input
                            type="date"
                            id="fecha_fin"
                            name="fecha_fin"
                            value="<?php echo htmlspecialchars($filtro_fecha_fin); ?>"
                            class="form-input"
                        >
                    </div>
                    
                    <!-- Estado -->
                    <div>
                        <label for="estado" class="form-label">Estado</label>
                        <select id="estado" name="estado" class="form-input">
                            <option value="">Todos los estados</option>
                            <option value="aceptado" <?php echo $filtro_estado === 'aceptado' ? 'selected' : ''; ?>>Aceptado</option>
                            <option value="en_camino" <?php echo $filtro_estado === 'en_camino' ? 'selected' : ''; ?>>En Camino</option>
                            <option value="completado" <?php echo $filtro_estado === 'completado' ? 'selected' : ''; ?>>Completado</option>
                            <option value="cancelado" <?php echo $filtro_estado === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <button type="submit" class="btn-primary">
                        Aplicar Filtros
                    </button>
                    
                    <a href="<?php echo SITE_URL; ?>/pedidos/historial.php" class="btn-outline">
                        Limpiar Filtros
                    </a>
                    
                    <button type="button" onclick="exportarHistorial()" class="btn-secondary">
                        Exportar PDF
                    </button>
                </div>
            </form>
        </div>

        <!-- Lista de pedidos -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-gray-900">Historial de Pedidos</h2>
                    <span class="text-sm text-gray-600">
                        Mostrando <?php echo count($pedidos); ?> pedidos
                    </span>
                </div>
            </div>
            
            <div class="p-6">
                <?php if (empty($pedidos)): ?>
                    <div class="text-center py-12">
                        <div class="w-16 h-16 bg-gray-100 rounded-full mx-auto mb-4 flex items-center justify-center">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <p class="text-gray-500 text-lg mb-2">No tienes entregas en este período</p>
                        <p class="text-gray-400">Intenta ajustar los filtros de fecha</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($pedidos as $pedido): ?>
                            <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-3 mb-3">
                                            <h3 class="text-lg font-semibold text-gray-900">
                                                <?php echo htmlspecialchars($pedido['nombre_cliente']); ?>
                                            </h3>
                                            <span class="status-<?php echo $pedido['estado']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $pedido['estado'])); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div class="space-y-2">
                                                <div class="flex items-center text-sm text-gray-600">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                                    </svg>
                                                    <span><?php echo htmlspecialchars($pedido['telefono_cliente']); ?></span>
                                                </div>
                                                
                                                <div class="flex items-start text-sm text-gray-600">
                                                    <svg class="w-4 h-4 mr-2 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    </svg>
                                                    <span><?php echo htmlspecialchars($pedido['direccion_cliente']); ?></span>
                                                </div>
                                                
                                                <div class="flex items-center text-sm text-gray-600">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                    <span><?php echo formatear_fecha($pedido['fecha_creacion']); ?></span>
                                                </div>
                                            </div>
                                            
                                            <div class="space-y-2">
                                                <div class="flex items-center justify-between text-sm">
                                                    <span class="text-gray-600">Propina del cliente:</span>
                                                    <span class="font-medium text-gray-900">$<?php echo number_format($pedido['propina'], 2); ?></span>
                                                </div>
                                                
                                                <div class="flex items-center justify-between text-sm">
                                                    <span class="text-gray-600">Tu comisión:</span>
                                                    <span class="font-semibold text-hidalgo-green">$<?php echo number_format(calcular_comision($pedido['propina']), 2); ?></span>
                                                </div>
                                                
                                                <div class="flex items-center text-sm text-gray-600">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    </svg>
                                                    <span><?php echo htmlspecialchars($pedido['lugar_recogida']); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-4">
                                            <h4 class="text-sm font-medium text-gray-700 mb-2">Detalle del pedido:</h4>
                                            <div class="bg-gray-50 rounded-lg p-3">
                                                <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['pedido_detalle']); ?></p>
                                            </div>
                                        </div>
                                        
                                        <?php if ($pedido['observaciones']): ?>
                                            <div class="mt-3">
                                                <h4 class="text-sm font-medium text-gray-700 mb-2">Observaciones:</h4>
                                                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                                                    <p class="text-sm text-yellow-800"><?php echo htmlspecialchars($pedido['observaciones']); ?></p>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="ml-6 flex flex-col items-end space-y-2">
                                        <?php if ($pedido['estado'] === 'completado'): ?>
                                            <div class="text-right">
                                                <p class="text-sm text-gray-600">Ganancia</p>
                                                <p class="text-xl font-bold text-hidalgo-green">
                                                    $<?php echo number_format(calcular_comision($pedido['propina']), 2); ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <button
                                            onclick="verDetalleCompleto(<?php echo $pedido['id']; ?>)"
                                            class="text-hidalgo-blue hover:text-hidalgo-blue-dark text-sm font-medium"
                                        >
                                            Ver Detalle Completo
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal de detalle completo -->
<div id="detalle-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-screen overflow-y-auto">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900">Detalle Completo del Pedido</h3>
                <button onclick="cerrarDetalle()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <div id="detalle-content" class="p-6">
                <!-- El contenido se cargará aquí -->
            </div>
        </div>
    </div>
</div>

<script>
function verDetalleCompleto(pedidoId) {
    const pedidos = <?php echo json_encode($pedidos); ?>;
    const pedido = pedidos.find(p => p.id == pedidoId);
    
    if (!pedido) {
        HidalgoApp.showNotification('Pedido no encontrado', 'error');
        return;
    }
    
    const comision = <?php echo COMISION_REPARTIDOR; ?> * parseFloat(pedido.propina);
    
    const content = `
        <div class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h4 class="font-semibold text-gray-900 mb-3">Información del Cliente</h4>
                    <div class="space-y-2 text-sm">
                        <p><strong>Nombre:</strong> ${HidalgoApp.escapeHtml(pedido.nombre_cliente)}</p>
                        <p><strong>Teléfono:</strong> <a href="tel:${pedido.telefono_cliente}" class="text-hidalgo-blue hover:underline">${HidalgoApp.escapeHtml(pedido.telefono_cliente)}</a></p>
                        <p><strong>Dirección:</strong> ${HidalgoApp.escapeHtml(pedido.direccion_cliente)}</p>
                    </div>
                </div>
                
                <div>
                    <h4 class="font-semibold text-gray-900 mb-3">Información del Pedido</h4>
                    <div class="space-y-2 text-sm">
                        <p><strong>Estado:</strong> <span class="status-${pedido.estado}">${pedido.estado.charAt(0).toUpperCase() + pedido.estado.slice(1).replace('_', ' ')}</span></p>
                        <p><strong>Fecha:</strong> ${HidalgoApp.formatDateTime(pedido.fecha_creacion)}</p>
                        <p><strong>Lugar de recogida:</strong> ${HidalgoApp.escapeHtml(pedido.lugar_recogida)}</p>
                    </div>
                </div>
            </div>
            
            <div>
                <h4 class="font-semibold text-gray-900 mb-3">Detalle del Pedido</h4>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-800">${HidalgoApp.escapeHtml(pedido.pedido_detalle)}</p>
                </div>
            </div>
            
            ${pedido.observaciones ? `
                <div>
                    <h4 class="font-semibold text-gray-900 mb-3">Observaciones</h4>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-sm text-yellow-800">${HidalgoApp.escapeHtml(pedido.observaciones)}</p>
                    </div>
                </div>
            ` : ''}
            
            <div>
                <h4 class="font-semibold text-gray-900 mb-3">Información Financiera</h4>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-gray-600">Propina del cliente:</p>
                            <p class="text-lg font-semibold text-gray-900">$${parseFloat(pedido.propina).toFixed(2)}</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Tu comisión (${(<?php echo COMISION_REPARTIDOR; ?> * 100).toFixed(0)}%):</p>
                            <p class="text-lg font-semibold text-hidalgo-green">$${comision.toFixed(2)}</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <button onclick="cerrarDetalle()" class="btn-outline">
                    Cerrar
                </button>
                
                <button onclick="abrirMapa('${HidalgoApp.escapeHtml(pedido.direccion_cliente)}')" class="btn-secondary">
                    Ver en Mapa
                </button>
            </div>
        </div>
    `;
    
    document.getElementById('detalle-content').innerHTML = content;
    document.getElementById('detalle-modal').classList.remove('hidden');
}

function cerrarDetalle() {
    document.getElementById('detalle-modal').classList.add('hidden');
}

function abrirMapa(direccion) {
    const url = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(direccion)}`;
    window.open(url, '_blank');
}

function exportarHistorial() {
    const pedidos = <?php echo json_encode($pedidos); ?>;
    
    // Crear contenido del reporte
    let contenido = `
        <div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;">
            <h1 style="color: #1f2937; text-align: center; margin-bottom: 30px;">Historial de Entregas</h1>
            
            <div style="background: #f9fafb; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                <h2 style="color: #374151; margin-bottom: 15px;">Resumen</h2>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: bold; color: #3b82f6;"><?php echo $total_entregas; ?></div>
                        <div style="color: #6b7280; font-size: 14px;">Total Entregas</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: bold; color: #10b981;"><?php echo $entregas_completadas; ?></div>
                        <div style="color: #6b7280; font-size: 14px;">Completadas</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: bold; color: #10b981;">$<?php echo number_format($total_ganancias, 2); ?></div>
                        <div style="color: #6b7280; font-size: 14px;">Total Ganado</div>
                    </div>
                </div>
            </div>
            
            <h2 style="color: #374151; margin-bottom: 20px;">Detalle de Entregas</h2>
    `;
    
    pedidos.forEach(pedido => {
        const comision = <?php echo COMISION_REPARTIDOR; ?> * parseFloat(pedido.propina);
        const fecha = new Date(pedido.fecha_creacion).toLocaleDateString('es-ES');
        
        contenido += `
            <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                    <div>
                        <h3 style="color: #1f2937; margin: 0 0 5px 0;">${HidalgoApp.escapeHtml(pedido.nombre_cliente)}</h3>
                        <div style="color: #6b7280; font-size: 14px;">${fecha}</div>
                    </div>
                    <div style="text-align: right;">
                        <div style="background: ${pedido.estado === 'completado' ? '#dcfce7' : '#fef3c7'}; color: ${pedido.estado === 'completado' ? '#166534' : '#92400e'}; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500;">
                            ${pedido.estado.charAt(0).toUpperCase() + pedido.estado.slice(1).replace('_', ' ')}
                        </div>
                    </div>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <div style="color: #374151; font-weight: 500; margin-bottom: 5px;">Pedido:</div>
                    <div style="color: #6b7280; font-size: 14px;">${HidalgoApp.escapeHtml(pedido.pedido_detalle)}</div>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; font-size: 14px;">
                    <div>
                        <div style="color: #6b7280;">Dirección:</div>
                        <div style="color: #374151;">${HidalgoApp.escapeHtml(pedido.direccion_cliente)}</div>
                    </div>
                    <div>
                        <div style="color: #6b7280;">Ganancia:</div>
                        <div style="color: #10b981; font-weight: 600;">$${comision.toFixed(2)}</div>
                    </div>
                </div>
            </div>
        `;
    });
    
    contenido += '</div>';
    
    // Crear ventana para imprimir
    const ventana = window.open('', '_blank');
    ventana.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Historial de Entregas</title>
            <meta charset="utf-8">
        </head>
        <body>
            ${contenido}
            <script>
                window.onload = function() {
                    window.print();
                    window.onafterprint = function() {
                        window.close();
                    };
                };
            </script>
        </body>
        </html>
    `);
    ventana.document.close();
}

// Cerrar modal con Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarDetalle();
    }
});
</script>

<?php include '../includes/footer.php'; ?>