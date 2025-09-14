<?php
require_once '../config/functions.php';

// Verificar que sea administrador
if (!is_admin()) {
    redirect(SITE_URL . '/index.php');
}

// Obtener estadísticas
$pedidos_pendientes = obtener_pedidos('pendiente');
$pedidos_validados = obtener_pedidos('validado');
$pedidos_aceptados = obtener_pedidos('aceptado');
$pedidos_completados = obtener_pedidos('completado');
$repartidores = obtener_repartidores();

$page_title = 'Dashboard Administrador';
include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="container mx-auto px-4">
        <!-- Header del dashboard -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Dashboard Administrador</h1>
            <p class="text-gray-600">Gestiona pedidos, repartidores y supervisa las operaciones</p>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Pedidos Pendientes</p>
                        <p class="text-3xl font-bold text-hidalgo-yellow"><?php echo count($pedidos_pendientes); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-hidalgo-yellow text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Pedidos Validados</p>
                        <p class="text-3xl font-bold text-hidalgo-blue"><?php echo count($pedidos_validados); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-hidalgo-blue text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">En Proceso</p>
                        <p class="text-3xl font-bold text-hidalgo-orange"><?php echo count($pedidos_aceptados); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-truck text-hidalgo-orange text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Completados Hoy</p>
                        <p class="text-3xl font-bold text-hidalgo-green"><?php echo count($pedidos_completados); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-double text-hidalgo-green text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Pedidos pendientes de validación -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-semibold text-gray-900">Pedidos Pendientes de Validación</h2>
                            <span class="bg-yellow-100 text-yellow-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                <?php echo count($pedidos_pendientes); ?> pendientes
                            </span>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($pedidos_pendientes)): ?>
                            <div class="text-center py-8">
                                <div class="w-16 h-16 bg-gray-100 rounded-full mx-auto mb-4 flex items-center justify-center">
                                    <i class="fas fa-inbox text-gray-400 text-2xl"></i>
                                </div>
                                <p class="text-gray-500">No hay pedidos pendientes de validación</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($pedidos_pendientes as $pedido): ?>
                                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                        <div class="flex items-start justify-between">
                                            <div class="flex-1">
                                                <div class="flex items-center space-x-3 mb-2">
                                                    <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></h3>
                                                    <span class="status-pendiente"><?php echo ucfirst($pedido['estado']); ?></span>
                                                </div>
                                                
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                                                    <div>
                                                        <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($pedido['telefono_cliente']); ?></p>
                                                        <p><strong>Lugar de recogida:</strong> <?php echo htmlspecialchars($pedido['lugar_recogida']); ?></p>
                                                    </div>
                                                    <div>
                                                        <p><strong>Fecha:</strong> <?php echo formatear_fecha($pedido['fecha_creacion']); ?></p>
                                                        <p><strong>Propina:</strong> $<?php echo number_format($pedido['propina'], 2); ?></p>
                                                    </div>
                                                </div>
                                                
                                                <div class="mt-3">
                                                    <p class="text-sm text-gray-600"><strong>Pedido:</strong></p>
                                                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['pedido_detalle']); ?></p>
                                                </div>
                                                
                                                <div class="mt-2">
                                                    <p class="text-sm text-gray-600"><strong>Dirección:</strong></p>
                                                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['direccion_cliente']); ?></p>
                                                </div>
                                                
                                                <?php if ($pedido['observaciones']): ?>
                                                    <div class="mt-2">
                                                        <p class="text-sm text-gray-600"><strong>Observaciones:</strong></p>
                                                        <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['observaciones']); ?></p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="ml-4 flex flex-col space-y-2">
                                                <button
                                                    data-action="validar_pedido"
                                                    data-data='{"pedido_id": <?php echo $pedido['id']; ?>}'
                                                    data-reload="true"
                                                    class="btn-secondary text-sm px-4 py-2"
                                                >
                                                    Validar
                                                </button>
                                                
                                                <button
                                                    data-action="cancelar_pedido"
                                                    data-data='{"pedido_id": <?php echo $pedido['id']; ?>, "motivo": "Cancelado por administrador"}'
                                                    data-confirm="¿Estás seguro de cancelar este pedido?"
                                                    data-reload="true"
                                                    class="text-red-600 hover:text-red-800 text-sm px-4 py-2 border border-red-300 rounded hover:bg-red-50 transition-colors"
                                                >
                                                    Cancelar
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

            <!-- Panel lateral -->
            <div class="space-y-6">
                <!-- Crear repartidor -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Crear Repartidor</h3>
                    </div>
                    
                    <div class="p-6">
                        <form id="crear-repartidor-form" data-ajax="true" data-reload="true" class="space-y-4">
                            <input type="hidden" name="action" value="crear_repartidor">
                            
                            <div>
                                <label for="nombre" class="form-label">Nombre Completo</label>
                                <input type="text" id="nombre" name="nombre" required class="form-input">
                            </div>
                            
                            <div>
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" required class="form-input">
                            </div>
                            
                            <div>
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" id="password" name="password" required class="form-input" minlength="6">
                            </div>
                            
                            <div>
                                <label for="telefono" class="form-label">Teléfono</label>
                                <input type="tel" id="telefono" name="telefono" class="form-input">
                            </div>
                            
                            <div>
                                <label for="tipo_transporte" class="form-label">Tipo de Transporte</label>
                                <select id="tipo_transporte" name="tipo_transporte" required class="form-input">
                                    <option value="">Seleccionar...</option>
                                    <option value="bici">🚲 Bicicleta</option>
                                    <option value="moto">🏍️ Motocicleta</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="w-full btn-primary">
                                Crear Repartidor
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Lista de repartidores -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Repartidores Activos</h3>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($repartidores)): ?>
                            <p class="text-gray-500 text-center py-4">No hay repartidores registrados</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($repartidores as $repartidor): ?>
                                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                        <div>
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($repartidor['nombre']); ?></p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($repartidor['email']); ?></p>
                                            <?php if ($repartidor['telefono']): ?>
                                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($repartidor['telefono']); ?></p>
                                            <?php endif; ?>
                                            <?php if ($repartidor['tipo_transporte']): ?>
                                                <p class="text-sm text-blue-600 font-medium flex items-center">
                                                    <?php if ($repartidor['tipo_transporte'] === 'bici'): ?>
                                                        <i class="fas fa-bicycle mr-2"></i> Bicicleta
                                                    <?php else: ?>
                                                        <i class="fas fa-motorcycle mr-2"></i> Motocicleta
                                                    <?php endif; ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Acciones rápidas -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Acciones Rápidas</h3>
                    </div>
                    
                    <div class="p-6 space-y-3">
                        <a href="<?php echo SITE_URL; ?>/pedidos/lista_pedidos.php" class="block w-full btn-outline text-center">
                            Ver Todos los Pedidos
                        </a>
                        
                        <button onclick="exportarReporte()" class="w-full btn-secondary">
                            Exportar Reporte
                        </button>
                        
                        <a href="<?php echo SITE_URL; ?>/cliente.php" target="_blank" class="block w-full text-center px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            Vista de Cliente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh cada 30 segundos
setInterval(function() {
    if (document.visibilityState === 'visible') {
        window.location.reload();
    }
}, 30000);

// Función para exportar reporte
function exportarReporte() {
    const data = [
        ['Fecha', 'Cliente', 'Estado', 'Repartidor', 'Propina'],
        // Aquí agregarías los datos reales
    ];
    
    HidalgoApp.downloadCSV(data, `reporte_pedidos_${new Date().toISOString().split('T')[0]}.csv`);
    HidalgoApp.showNotification('Reporte exportado exitosamente', 'success');
}

// Validación del formulario de repartidor
document.getElementById('crear-repartidor-form').addEventListener('submit', function(event) {
    const password = document.getElementById('password').value;
    
    if (password.length < 6) {
        event.preventDefault();
        HidalgoApp.showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
        return;
    }
});
</script>

<?php include '../includes/footer.php'; ?>