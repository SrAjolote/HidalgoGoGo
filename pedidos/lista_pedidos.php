<?php
require_once '../config/functions.php';

// Verificar que sea administrador
if (!is_admin()) {
    redirect(SITE_URL . '/index.php');
}

// Obtener filtros
$filtro_estado = isset($_GET['estado']) ? sanitize_input($_GET['estado']) : '';
$filtro_fecha = isset($_GET['fecha']) ? sanitize_input($_GET['fecha']) : '';
$filtro_repartidor = isset($_GET['repartidor']) ? sanitize_input($_GET['repartidor']) : '';
$busqueda = isset($_GET['busqueda']) ? sanitize_input($_GET['busqueda']) : '';

// Construir consulta con filtros
$where_conditions = [];
$params = [];

if ($filtro_estado) {
    $where_conditions[] = "estado = ?";
    $params[] = $filtro_estado;
}

if ($filtro_fecha) {
    $where_conditions[] = "DATE(fecha_creacion) = ?";
    $params[] = $filtro_fecha;
}

if ($filtro_repartidor) {
    $where_conditions[] = "repartidor_id = ?";
    $params[] = $filtro_repartidor;
}

if ($busqueda) {
    $where_conditions[] = "(nombre_cliente LIKE ? OR telefono_cliente LIKE ? OR direccion_cliente LIKE ?)";
    $search_term = "%{$busqueda}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

try {
    $stmt = $pdo->prepare("
        SELECT p.*, u.nombre as nombre_repartidor 
        FROM pedidos p 
        LEFT JOIN usuarios u ON p.repartidor_id = u.id 
        {$where_clause} 
        ORDER BY p.fecha_creacion DESC
    ");
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll();
    
    // Obtener repartidores para el filtro
    $stmt_repartidores = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor' ORDER BY nombre");
    $stmt_repartidores->execute();
    $repartidores = $stmt_repartidores->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error al obtener pedidos: " . $e->getMessage());
    $pedidos = [];
    $repartidores = [];
}

$page_title = 'Lista de Pedidos';
include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Lista de Pedidos</h1>
                    <p class="text-gray-600">Gestiona y supervisa todos los pedidos del sistema</p>
                </div>
                <a href="<?php echo SITE_URL; ?>/dashboard/admin.php" class="btn-secondary">
                    Volver al Dashboard
                </a>
            </div>
        </div>

        <!-- Filtros y búsqueda -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <form method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Búsqueda -->
                    <div>
                        <label for="busqueda" class="form-label">Buscar</label>
                        <input
                            type="text"
                            id="busqueda"
                            name="busqueda"
                            value="<?php echo htmlspecialchars($busqueda); ?>"
                            placeholder="Nombre, teléfono o dirección..."
                            class="form-input"
                        >
                    </div>
                    
                    <!-- Estado -->
                    <div>
                        <label for="estado" class="form-label">Estado</label>
                        <select id="estado" name="estado" class="form-input">
                            <option value="">Todos los estados</option>
                            <option value="pendiente" <?php echo $filtro_estado === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="validado" <?php echo $filtro_estado === 'validado' ? 'selected' : ''; ?>>Validado</option>
                            <option value="aceptado" <?php echo $filtro_estado === 'aceptado' ? 'selected' : ''; ?>>Aceptado</option>
                            <option value="en_camino" <?php echo $filtro_estado === 'en_camino' ? 'selected' : ''; ?>>En Camino</option>
                            <option value="completado" <?php echo $filtro_estado === 'completado' ? 'selected' : ''; ?>>Completado</option>
                            <option value="cancelado" <?php echo $filtro_estado === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </div>
                    
                    <!-- Fecha -->
                    <div>
                        <label for="fecha" class="form-label">Fecha</label>
                        <input
                            type="date"
                            id="fecha"
                            name="fecha"
                            value="<?php echo htmlspecialchars($filtro_fecha); ?>"
                            class="form-input"
                        >
                    </div>
                    
                    <!-- Repartidor -->
                    <div>
                        <label for="repartidor" class="form-label">Repartidor</label>
                        <select id="repartidor" name="repartidor" class="form-input">
                            <option value="">Todos los repartidores</option>
                            <?php foreach ($repartidores as $repartidor): ?>
                                <option value="<?php echo $repartidor['id']; ?>" <?php echo $filtro_repartidor == $repartidor['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($repartidor['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <button type="submit" class="btn-primary">
                        Aplicar Filtros
                    </button>
                    
                    <a href="<?php echo SITE_URL; ?>/pedidos/lista_pedidos.php" class="btn-outline">
                        Limpiar Filtros
                    </a>
                    
                    <button type="button" onclick="exportarPedidos()" class="btn-secondary">
                        Exportar CSV
                    </button>
                </div>
            </form>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4 mb-8">
            <?php
            $estados_count = [];
            foreach ($pedidos as $pedido) {
                $estado = $pedido['estado'];
                $estados_count[$estado] = ($estados_count[$estado] ?? 0) + 1;
            }
            
            $estados_info = [
                'pendiente' => ['label' => 'Pendientes', 'color' => 'yellow'],
                'validado' => ['label' => 'Validados', 'color' => 'blue'],
                'aceptado' => ['label' => 'Aceptados', 'color' => 'orange'],
                'en_camino' => ['label' => 'En Camino', 'color' => 'purple'],
                'completado' => ['label' => 'Completados', 'color' => 'green'],
                'cancelado' => ['label' => 'Cancelados', 'color' => 'red']
            ];
            ?>
            
            <?php foreach ($estados_info as $estado => $info): ?>
                <div class="bg-white rounded-lg shadow-sm p-4 border border-gray-200">
                    <div class="text-center">
                        <p class="text-2xl font-bold text-hidalgo-<?php echo $info['color']; ?>">
                            <?php echo $estados_count[$estado] ?? 0; ?>
                        </p>
                        <p class="text-sm text-gray-600"><?php echo $info['label']; ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Lista de pedidos -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-gray-900">Pedidos</h2>
                    <span class="text-sm text-gray-600">
                        Mostrando <?php echo count($pedidos); ?> pedidos
                    </span>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <?php if (empty($pedidos)): ?>
                    <div class="text-center py-12">
                        <div class="w-16 h-16 bg-gray-100 rounded-full mx-auto mb-4 flex items-center justify-center">
                            <i class="fas fa-clipboard-list text-gray-400 text-2xl"></i>
                        </div>
                        <p class="text-gray-500 text-lg mb-2">No se encontraron pedidos</p>
                        <p class="text-gray-400">Intenta ajustar los filtros de búsqueda</p>
                    </div>
                <?php else: ?>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pedido</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Repartidor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Propina</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($pedidos as $pedido): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($pedido['nombre_cliente']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo htmlspecialchars($pedido['telefono_cliente']); ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900 max-w-xs truncate" title="<?php echo htmlspecialchars($pedido['pedido_detalle']); ?>">
                                            <?php echo htmlspecialchars($pedido['pedido_detalle']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500 max-w-xs truncate" title="<?php echo htmlspecialchars($pedido['direccion_cliente']); ?>">
                                            <?php echo htmlspecialchars($pedido['direccion_cliente']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="status-<?php echo $pedido['estado']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $pedido['estado'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $pedido['nombre_repartidor'] ? htmlspecialchars($pedido['nombre_repartidor']) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        $<?php echo number_format($pedido['propina'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo formatear_fecha($pedido['fecha_creacion']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <button
                                                onclick="verDetalle(<?php echo $pedido['id']; ?>)"
                                                class="text-hidalgo-blue hover:text-hidalgo-blue-dark"
                                            >
                                                Ver
                                            </button>
                                            
                                            <?php if ($pedido['estado'] === 'pendiente'): ?>
                                                <button
                                                    data-action="validar_pedido"
                                                    data-data='{"pedido_id": <?php echo $pedido['id']; ?>}'
                                                    data-reload="true"
                                                    class="text-green-600 hover:text-green-900"
                                                >
                                                    Validar
                                                </button>
                                            <?php endif; ?>
                                            
                                            <?php if (in_array($pedido['estado'], ['pendiente', 'validado'])): ?>
                                                <button
                                                    data-action="cancelar_pedido"
                                                    data-data='{"pedido_id": <?php echo $pedido['id']; ?>, "motivo": "Cancelado por administrador"}'
                                                    data-confirm="¿Estás seguro de cancelar este pedido?"
                                                    data-reload="true"
                                                    class="text-red-600 hover:text-red-900"
                                                >
                                                    Cancelar
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal de detalle del pedido -->
<div id="detalle-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-screen overflow-y-auto">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900">Detalle del Pedido</h3>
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
function verDetalle(pedidoId) {
    // Buscar el pedido en los datos actuales
    const pedidos = <?php echo json_encode($pedidos); ?>;
    const pedido = pedidos.find(p => p.id == pedidoId);
    
    if (!pedido) {
        HidalgoApp.showNotification('Pedido no encontrado', 'error');
        return;
    }
    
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
                        <p><strong>Propina:</strong> $${parseFloat(pedido.propina).toFixed(2)}</p>
                        ${pedido.nombre_repartidor ? `<p><strong>Repartidor:</strong> ${HidalgoApp.escapeHtml(pedido.nombre_repartidor)}</p>` : ''}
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
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-800">${HidalgoApp.escapeHtml(pedido.observaciones)}</p>
                    </div>
                </div>
            ` : ''}
            
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <button onclick="cerrarDetalle()" class="btn-outline">
                    Cerrar
                </button>
                
                ${pedido.estado === 'pendiente' ? `
                    <button
                        data-action="validar_pedido"
                        data-data='{"pedido_id": ${pedido.id}}'
                        data-reload="true"
                        class="btn-primary"
                        onclick="cerrarDetalle()"
                    >
                        Validar Pedido
                    </button>
                ` : ''}
            </div>
        </div>
    `;
    
    document.getElementById('detalle-content').innerHTML = content;
    document.getElementById('detalle-modal').classList.remove('hidden');
    
    // Reinicializar event listeners para los botones de acción
    HidalgoApp.initializeActionButtons();
}

function cerrarDetalle() {
    document.getElementById('detalle-modal').classList.add('hidden');
}

function exportarPedidos() {
    const pedidos = <?php echo json_encode($pedidos); ?>;
    
    const data = [
        ['ID', 'Cliente', 'Teléfono', 'Estado', 'Repartidor', 'Propina', 'Fecha', 'Pedido', 'Dirección']
    ];
    
    pedidos.forEach(pedido => {
        data.push([
            pedido.id,
            pedido.nombre_cliente,
            pedido.telefono_cliente,
            pedido.estado,
            pedido.nombre_repartidor || '',
            pedido.propina,
            pedido.fecha_creacion,
            pedido.pedido_detalle,
            pedido.direccion_cliente
        ]);
    });
    
    const filename = `pedidos_${new Date().toISOString().split('T')[0]}.csv`;
    HidalgoApp.downloadCSV(data, filename);
    HidalgoApp.showNotification('Archivo CSV descargado exitosamente', 'success');
}

// Cerrar modal con Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarDetalle();
    }
});
</script>

<?php include '../includes/footer.php'; ?>