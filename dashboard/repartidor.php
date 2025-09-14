<?php
require_once '../config/functions.php';

// Verificar que sea repartidor
if (!is_delivery()) {
    redirect(SITE_URL . '/index.php');
}

$repartidor_id = $_SESSION['user_id'];

// Obtener pedidos del repartidor
$pedidos_disponibles = obtener_pedidos('validado');
$pedidos_asignados = obtener_pedidos_repartidor($repartidor_id, ['aceptado', 'en_camino']);
$pedidos_completados = obtener_pedidos_repartidor($repartidor_id, ['completado']);

$page_title = 'Dashboard Repartidor';
$include_geolocation = true;
$include_chat = true;
include '../includes/header.php';
include '../includes/nav.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="container mx-auto px-4">
        <!-- Header del dashboard -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Dashboard Repartidor</h1>
            <p class="text-gray-600">Gestiona tus entregas y mantente en contacto con los clientes</p>
        </div>

        <!-- Estado de ubicación -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <div id="location-status" class="w-4 h-4 bg-red-500 rounded-full"></div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Estado de Ubicación</h3>
                        <p id="location-text" class="text-sm text-gray-600">Obteniendo ubicación...</p>
                    </div>
                </div>
                <button id="toggle-location" class="btn-secondary">
                    Activar Ubicación
                </button>
            </div>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Pedidos Disponibles</p>
                        <p class="text-3xl font-bold text-hidalgo-blue"><?php echo count($pedidos_disponibles); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clipboard-list text-hidalgo-blue text-xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">En Proceso</p>
                        <p class="text-3xl font-bold text-hidalgo-orange"><?php echo count($pedidos_asignados); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-hidalgo-orange text-xl"></i>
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
                        <i class="fas fa-check-circle text-hidalgo-green text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Pedidos principales -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Pedidos en proceso -->
                <?php if (!empty($pedidos_asignados)): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                        <div class="p-6 border-b border-gray-200">
                            <h2 class="text-xl font-semibold text-gray-900">Mis Pedidos en Proceso</h2>
                        </div>
                        
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php foreach ($pedidos_asignados as $pedido): ?>
                                    <div class="border border-orange-200 rounded-lg p-4 bg-orange-50">
                                        <div class="flex items-start justify-between">
                                            <div class="flex-1">
                                                <div class="flex items-center space-x-3 mb-2">
                                                    <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></h3>
                                                    <span class="status-<?php echo $pedido['estado']; ?>"><?php echo ucfirst($pedido['estado']); ?></span>
                                                </div>
                                                
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600 mb-3">
                                                    <div>
                                                        <p><strong>Teléfono:</strong> 
                                                            <a href="tel:<?php echo $pedido['telefono_cliente']; ?>" class="text-hidalgo-blue hover:underline">
                                                                <?php echo htmlspecialchars($pedido['telefono_cliente']); ?>
                                                            </a>
                                                        </p>
                                                        <p><strong>Lugar de recogida:</strong> <?php echo htmlspecialchars($pedido['lugar_recogida']); ?></p>
                                                    </div>
                                                    <div>
                                                        <p><strong>Propina:</strong> $<?php echo number_format($pedido['propina'], 2); ?></p>
                                                        <p><strong>Comisión:</strong> $<?php echo number_format(calcular_comision_repartidor($pedido['propina']), 2); ?></p>
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <p class="text-sm text-gray-600"><strong>Pedido:</strong></p>
                                                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['pedido_detalle']); ?></p>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <p class="text-sm text-gray-600"><strong>Dirección de entrega:</strong></p>
                                                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['direccion_cliente']); ?></p>
                                                </div>
                                            </div>
                                            
                                            <div class="ml-4 flex flex-col space-y-2">
                                                <button
                                                    onclick="abrirChat(<?php echo $pedido['id']; ?>, '<?php echo htmlspecialchars($pedido['nombre_cliente']); ?>')"
                                                    class="btn-secondary text-sm px-4 py-2"
                                                >
                                                    Chat
                                                </button>
                                                
                                                <button
                                                    onclick="abrirMapa('<?php echo htmlspecialchars($pedido['direccion_cliente']); ?>')"
                                                    class="btn-outline text-sm px-4 py-2"
                                                >
                                                    Mapa
                                                </button>
                                                
                                                <button
                                                    data-action="completar_pedido"
                                                    data-data='{"pedido_id": <?php echo $pedido['id']; ?>}'
                                                    data-confirm="¿Confirmas que has completado esta entrega?"
                                                    data-reload="true"
                                                    class="btn-primary text-sm px-4 py-2"
                                                >
                                                    Completar
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Pedidos disponibles -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-semibold text-gray-900">Pedidos Disponibles</h2>
                            <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                <?php echo count($pedidos_disponibles); ?> disponibles
                            </span>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($pedidos_disponibles)): ?>
                            <div class="text-center py-8">
                                <div class="w-16 h-16 bg-gray-100 rounded-full mx-auto mb-4 flex items-center justify-center">
                                    <div class="w-8 h-8 border-2 border-gray-400 rounded-sm"></div>
                                </div>
                                <p class="text-gray-500">No hay pedidos disponibles en este momento</p>
                                <p class="text-sm text-gray-400 mt-1">Los nuevos pedidos aparecerán aquí automáticamente</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($pedidos_disponibles as $pedido): ?>
                                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                        <div class="flex items-start justify-between">
                                            <div class="flex-1">
                                                <div class="flex items-center space-x-3 mb-2">
                                                    <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></h3>
                                                    <span class="status-validado"><?php echo ucfirst($pedido['estado']); ?></span>
                                                </div>
                                                
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600 mb-3">
                                                    <div>
                                                        <p><strong>Lugar de recogida:</strong> <?php echo htmlspecialchars($pedido['lugar_recogida']); ?></p>
                                                        <p><strong>Distancia aprox:</strong> <span id="distance-<?php echo $pedido['id']; ?>">Calculando...</span></p>
                                                    </div>
                                                    <div>
                                                        <p><strong>Propina:</strong> $<?php echo number_format($pedido['propina'], 2); ?></p>
                                                        <p><strong>Tu comisión:</strong> $<?php echo number_format(calcular_comision_repartidor($pedido['propina']), 2); ?></p>
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <p class="text-sm text-gray-600"><strong>Pedido:</strong></p>
                                                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['pedido_detalle']); ?></p>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <p class="text-sm text-gray-600"><strong>Dirección de entrega:</strong></p>
                                                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($pedido['direccion_cliente']); ?></p>
                                                </div>
                                            </div>
                                            
                                            <div class="ml-4 flex flex-col space-y-2">
                                                <button
                                                    data-action="aceptar_pedido"
                                                    data-data='{"pedido_id": <?php echo $pedido['id']; ?>, "repartidor_id": <?php echo $repartidor_id; ?>}'
                                                    data-reload="true"
                                                    class="btn-primary text-sm px-4 py-2"
                                                >
                                                    Aceptar
                                                </button>
                                                
                                                <button
                                                    onclick="abrirMapa('<?php echo htmlspecialchars($pedido['direccion_cliente']); ?>')"
                                                    class="btn-outline text-sm px-4 py-2"
                                                >
                                                    Ver Mapa
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <script>
                                    // Calcular distancia para este pedido
                                    if (navigator.geolocation) {
                                        navigator.geolocation.getCurrentPosition(function(position) {
                                            const destino = '<?php echo htmlspecialchars($pedido['direccion_cliente']); ?>';
                                            HidalgoGeo.calcularDistancia(
                                                position.coords.latitude,
                                                position.coords.longitude,
                                                destino
                                            ).then(function(distancia) {
                                                document.getElementById('distance-<?php echo $pedido['id']; ?>').textContent = distancia.toFixed(1) + ' km';
                                            }).catch(function() {
                                                document.getElementById('distance-<?php echo $pedido['id']; ?>').textContent = 'No disponible';
                                            });
                                        });
                                    }
                                    </script>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Panel lateral -->
            <div class="space-y-6">
                <!-- Resumen de ganancias -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Ganancias de Hoy</h3>
                    </div>
                    
                    <div class="p-6">
                        <?php
                        $ganancias_hoy = 0;
                        foreach ($pedidos_completados as $pedido) {
                            $ganancias_hoy += calcular_comision_repartidor($pedido['propina']);
                        }
                        ?>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-hidalgo-green mb-2">$<?php echo number_format($ganancias_hoy, 2); ?></p>
                            <p class="text-sm text-gray-600"><?php echo count($pedidos_completados); ?> entregas completadas</p>
                        </div>
                        
                        <?php if (!empty($pedidos_completados)): ?>
                            <div class="mt-4 space-y-2">
                                <h4 class="text-sm font-medium text-gray-700">Últimas entregas:</h4>
                                <?php foreach (array_slice($pedidos_completados, -3) as $pedido): ?>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600"><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></span>
                                        <span class="font-medium text-hidalgo-green">$<?php echo number_format(calcular_comision_repartidor($pedido['propina']), 2); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Estado del repartidor -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Mi Estado</h3>
                    </div>
                    
                    <div class="p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Estado:</span>
                            <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                Disponible
                            </span>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Pedidos activos:</span>
                            <span class="font-medium"><?php echo count($pedidos_asignados); ?></span>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Completados hoy:</span>
                            <span class="font-medium"><?php echo count($pedidos_completados); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Acciones rápidas -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Acciones Rápidas</h3>
                    </div>
                    
                    <div class="p-6 space-y-3">
                        <button onclick="actualizarUbicacion()" class="w-full btn-secondary">
                            Actualizar Ubicación
                        </button>
                        
                        <button onclick="verHistorial()" class="w-full btn-outline">
                            Ver Historial
                        </button>
                        
                        <button onclick="reportarProblema()" class="w-full text-center px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 transition-colors">
                            Reportar Problema
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Chat -->
<div id="chat-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
            <div class="p-4 border-b border-gray-200 flex items-center justify-between">
                <h3 id="chat-title" class="text-lg font-semibold text-gray-900">Chat con Cliente</h3>
                <button onclick="cerrarChat()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <div id="chat-messages" class="h-80 overflow-y-auto p-4 space-y-3">
                <!-- Los mensajes se cargarán aquí -->
            </div>
            
            <div class="p-4 border-t border-gray-200">
                <div class="flex space-x-2">
                    <input
                        type="text"
                        id="chat-input"
                        placeholder="Escribe tu mensaje..."
                        class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-hidalgo-blue focus:border-transparent"
                        maxlength="500"
                    >
                    <button onclick="enviarMensaje()" class="btn-primary px-4 py-2">
                        Enviar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentChatPedidoId = null;
let chatInterval = null;

// Inicializar geolocalización
document.addEventListener('DOMContentLoaded', function() {
    HidalgoGeo.inicializar();
    
    // Verificar ubicación cada 5 segundos
    setInterval(function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    document.getElementById('location-status').className = 'w-4 h-4 bg-green-500 rounded-full';
                    document.getElementById('location-text').textContent = 'Ubicación activa';
                    document.getElementById('toggle-location').textContent = 'Ubicación Activa';
                    document.getElementById('toggle-location').disabled = true;
                },
                function() {
                    document.getElementById('location-status').className = 'w-4 h-4 bg-red-500 rounded-full';
                    document.getElementById('location-text').textContent = 'Ubicación desactivada';
                    document.getElementById('toggle-location').textContent = 'Activar Ubicación';
                    document.getElementById('toggle-location').disabled = false;
                }
            );
        }
    }, 5000);
    
    // Auto-refresh cada 30 segundos
    setInterval(function() {
        if (document.visibilityState === 'visible' && !currentChatPedidoId) {
            window.location.reload();
        }
    }, 30000);
});

// Funciones de ubicación
function actualizarUbicacion() {
    HidalgoGeo.obtenerUbicacion().then(function(coords) {
        HidalgoApp.showNotification('Ubicación actualizada correctamente', 'success');
    }).catch(function(error) {
        HidalgoApp.showNotification('Error al obtener la ubicación: ' + error, 'error');
    });
}

document.getElementById('toggle-location').addEventListener('click', function() {
    actualizarUbicacion();
});

// Funciones de chat
function abrirChat(pedidoId, nombreCliente) {
    currentChatPedidoId = pedidoId;
    document.getElementById('chat-title').textContent = `Chat con ${nombreCliente}`;
    document.getElementById('chat-modal').classList.remove('hidden');
    
    // Cargar mensajes
    cargarMensajes();
    
    // Iniciar polling de mensajes
    chatInterval = setInterval(cargarMensajes, 3000);
    
    // Focus en el input
    document.getElementById('chat-input').focus();
}

function cerrarChat() {
    currentChatPedidoId = null;
    document.getElementById('chat-modal').classList.add('hidden');
    
    if (chatInterval) {
        clearInterval(chatInterval);
        chatInterval = null;
    }
}

function cargarMensajes() {
    if (!currentChatPedidoId) return;
    
    fetch('../config/apis.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': HidalgoApp.csrfToken
        },
        body: JSON.stringify({
            action: 'obtener_mensajes',
            pedido_id: currentChatPedidoId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarMensajes(data.mensajes);
        }
    })
    .catch(error => console.error('Error al cargar mensajes:', error));
}

function mostrarMensajes(mensajes) {
    const container = document.getElementById('chat-messages');
    container.innerHTML = '';
    
    mensajes.forEach(mensaje => {
        const div = document.createElement('div');
        div.className = `flex ${mensaje.tipo_usuario === 'repartidor' ? 'justify-end' : 'justify-start'}`;
        
        div.innerHTML = `
            <div class="max-w-xs lg:max-w-md px-4 py-2 rounded-lg ${
                mensaje.tipo_usuario === 'repartidor' 
                    ? 'bg-hidalgo-blue text-white' 
                    : 'bg-gray-200 text-gray-900'
            }">
                <p class="text-sm">${HidalgoApp.escapeHtml(mensaje.mensaje)}</p>
                <p class="text-xs mt-1 opacity-75">${HidalgoApp.formatTime(mensaje.fecha_envio)}</p>
            </div>
        `;
        
        container.appendChild(div);
    });
    
    // Scroll al final
    container.scrollTop = container.scrollHeight;
}

function enviarMensaje() {
    const input = document.getElementById('chat-input');
    const mensaje = input.value.trim();
    
    if (!mensaje || !currentChatPedidoId) return;
    
    fetch('../config/apis.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': HidalgoApp.csrfToken
        },
        body: JSON.stringify({
            action: 'enviar_mensaje',
            pedido_id: currentChatPedidoId,
            mensaje: mensaje,
            tipo_usuario: 'repartidor'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            input.value = '';
            cargarMensajes();
        } else {
            HidalgoApp.showNotification('Error al enviar mensaje', 'error');
        }
    })
    .catch(error => {
        console.error('Error al enviar mensaje:', error);
        HidalgoApp.showNotification('Error al enviar mensaje', 'error');
    });
}

// Enter para enviar mensaje
document.getElementById('chat-input').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        enviarMensaje();
    }
});

// Otras funciones
function abrirMapa(direccion) {
    const url = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(direccion)}`;
    window.open(url, '_blank');
}

function verHistorial() {
    window.location.href = '../pedidos/historial.php';
}

function reportarProblema() {
    const problema = prompt('Describe el problema que estás experimentando:');
    if (problema) {
        // Aquí podrías enviar el reporte al servidor
        HidalgoApp.showNotification('Problema reportado. Te contactaremos pronto.', 'success');
    }
}
</script>

<?php include '../includes/footer.php'; ?>