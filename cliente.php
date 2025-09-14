<?php
require_once 'config/functions.php';

$page_title = 'HidalGoGo - Hacer Pedido';
$include_geolocation = true;
include 'includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Header del cliente -->
    <header class="bg-white shadow-sm border-b border-gray-200">
        <div class="container mx-auto px-4 py-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <img src="<?php echo SITE_URL; ?>/logo.png" alt="HidalGoGo Logo" class="w-10 h-10 rounded-lg object-cover">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">HidalGoGo</h1>
                        <p class="text-sm text-gray-600">Delivery rápido y confiable</p>
                    </div>
                </div>
                <a href="<?php echo SITE_URL; ?>/index.php" class="text-hidalgo-orange hover:text-orange-600 font-medium">
                    Iniciar Sesión
                </a>
            </div>
        </div>
    </header>

    <!-- Contenido principal -->
    <main class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <!-- Título y descripción -->
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Haz tu Pedido</h2>
                <p class="text-gray-600">Completa el formulario y un repartidor se encargará de tu pedido</p>
            </div>

            <!-- Horarios de atención -->
            <div class="bg-gradient-to-r from-hidalgo-orange to-orange-600 rounded-xl p-6 mb-8 text-white">
                <div class="flex items-center mb-4">
                    <i class="fas fa-clock text-2xl mr-3"></i>
                    <h3 class="text-xl font-semibold">Horarios de Atención</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="font-medium">Lunes:</span>
                            <span>4:00 PM - 8:00 PM</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium">Martes - Jueves:</span>
                            <span>8:00 AM - 9:50 AM</span>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="font-medium">Viernes - Sábado:</span>
                            <span>8:00 AM - 8:00 PM</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-red-200">Domingo:</span>
                            <span class="text-red-200">Cerrado</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulario de pedido -->
            <div class="bg-white rounded-xl shadow-lg p-6 md:p-8">
                <form id="pedido-form" data-ajax="true" data-reset="true" class="space-y-6">
                    <input type="hidden" name="action" value="crear_pedido">
                    <input type="hidden" id="latitud" name="latitud">
                <input type="hidden" id="longitud" name="longitud">

                    <!-- Información personal -->
                    <div class="border-b border-gray-200 pb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <div class="w-6 h-6 bg-hidalgo-blue rounded-full mr-3 flex items-center justify-center">
                                <i class="fas fa-user text-white text-sm"></i>
                            </div>
                            Información Personal
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="nombre_cliente" class="form-label">Nombre Completo *</label>
                                <input
                                    type="text"
                                    id="nombre_cliente"
                                    name="nombre_cliente"
                                    required
                                    class="form-input"
                                    placeholder="Tu nombre completo"
                                >
                            </div>
                            
                            <div>
                                <label for="telefono_cliente" class="form-label">Teléfono *</label>
                                <input
                                    type="tel"
                                    id="telefono_cliente"
                                    name="telefono_cliente"
                                    required
                                    class="form-input"
                                    placeholder="10 dígitos"
                                    maxlength="10"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Ubicación -->
                    <div class="border-b border-gray-200 pb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <div class="w-6 h-6 bg-hidalgo-green rounded-full mr-3 flex items-center justify-center">
                                <i class="fas fa-map-marker-alt text-white text-sm"></i>
                            </div>
                            Ubicación de Entrega
                        </h3>
                        
                        <!-- Campos ocultos para coordenadas -->
                        <input type="hidden" id="latitud" name="latitud" value="">
                        <input type="hidden" id="longitud" name="longitud" value="">
                        
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="colonia" class="form-label">Colonia *</label>
                                    <input
                                        type="text"
                                        id="colonia"
                                        name="colonia"
                                        required
                                        class="form-input"
                                        placeholder="Nombre de la colonia"
                                    >
                                </div>
                                
                                <div>
                                    <label for="calle" class="form-label">Calle *</label>
                                    <input
                                        type="text"
                                        id="calle"
                                        name="calle"
                                        required
                                        class="form-input"
                                        placeholder="Nombre de la calle"
                                    >
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="numero" class="form-label">Número *</label>
                                    <input
                                        type="text"
                                        id="numero"
                                        name="numero"
                                        required
                                        class="form-input"
                                        placeholder="Número exterior/interior"
                                    >
                                </div>
                                
                                <div>
                                    <label for="municipio" class="form-label">Municipio *</label>
                                    <select
                                        id="municipio"
                                        name="municipio"
                                        required
                                        class="form-input"
                                    >
                                        <option value="">Seleccionar municipio</option>
                                        <option value="Aporo">Aporo</option>
                                        <option value="Ciudad Hidalgo">Ciudad Hidalgo</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div>
                                <label for="referencias" class="form-label">Referencias (opcional)</label>
                                <textarea
                                    id="referencias"
                                    name="referencias"
                                    rows="2"
                                    class="form-input"
                                    placeholder="Referencias adicionales para encontrar tu ubicación..."
                                ></textarea>
                            </div>
                            
                            <div class="flex items-center space-x-4">
                                <button
                                    type="button"
                                    id="btn-google-maps"
                                    class="btn-secondary flex items-center space-x-2"
                                >
                                    <i class="fab fa-google text-white"></i>
                                    <span>Añadir ubicación con Google Maps</span>
                                </button>
                                
                                <div id="location-status" class="text-sm text-gray-600"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Detalles del pedido -->
                    <div class="border-b border-gray-200 pb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <div class="w-6 h-6 bg-hidalgo-yellow rounded-full mr-3 flex items-center justify-center">
                                <i class="fas fa-shopping-bag text-gray-800 text-sm"></i>
                            </div>
                            Detalles del Pedido
                        </h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label for="lugar_recogida" class="form-label">Lugar de Recogida *</label>
                                <input
                                    type="text"
                                    id="lugar_recogida"
                                    name="lugar_recogida"
                                    required
                                    class="form-input"
                                    placeholder="Restaurante, tienda, farmacia..."
                                >
                            </div>
                            
                            <div>
                                <label for="pedido_detalle" class="form-label">Descripción del Pedido *</label>
                                <textarea
                                    id="pedido_detalle"
                                    name="pedido_detalle"
                                    required
                                    rows="4"
                                    class="form-input"
                                    placeholder="Describe detalladamente qué necesitas que recojan..."
                                ></textarea>
                            </div>
                            
                            <div>
                                <label for="observaciones" class="form-label">Observaciones Adicionales</label>
                                <textarea
                                    id="observaciones"
                                    name="observaciones"
                                    rows="3"
                                    class="form-input"
                                    placeholder="Instrucciones especiales, alergias, preferencias..."
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Propina -->
                    <div class="pb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <div class="w-6 h-6 bg-hidalgo-orange rounded-full mr-3 flex items-center justify-center">
                                <i class="fas fa-hand-holding-usd text-white text-sm"></i>
                            </div>
                            Propina (Opcional)
                        </h3>
                        
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                <button type="button" class="propina-btn" data-amount="0">Sin propina</button>
                                <button type="button" class="propina-btn" data-amount="10">$10</button>
                                <button type="button" class="propina-btn" data-amount="20">$20</button>
                                <button type="button" class="propina-btn" data-amount="30">$30</button>
                            </div>
                            
                            <div>
                                <label for="propina" class="form-label">Cantidad personalizada</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-gray-500">$</span>
                                    </div>
                                    <input
                                        type="number"
                                        id="propina"
                                        name="propina"
                                        min="0"
                                        step="5"
                                        class="form-input pl-8"
                                        placeholder="0"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>



                    <!-- Botón de envío -->
                    <div class="pt-6">
                        <button
                            type="submit"
                            class="w-full btn-primary text-lg py-4 rounded-lg transition-all duration-300 hover:shadow-lg"
                        >
                            Enviar Pedido
                        </button>
                        
                        <p class="text-xs text-gray-500 text-center mt-3">
                            Al enviar tu pedido, aceptas nuestros términos de servicio.
                            Un administrador validará tu pedido antes de asignarlo a un repartidor.
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Información adicional -->
    <section class="bg-white py-12 mt-12">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto">
                <h3 class="text-2xl font-bold text-center text-gray-900 mb-8">¿Cómo funciona?</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="text-center">
                        <div class="w-16 h-16 bg-hidalgo-orange rounded-full mx-auto mb-4 flex items-center justify-center">
                            <div class="w-8 h-8 bg-white rounded-lg flex items-center justify-center">
                                <div class="w-4 h-4 bg-hidalgo-orange rounded-sm"></div>
                            </div>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2">1. Haz tu pedido</h4>
                        <p class="text-gray-600">Completa el formulario con todos los detalles de lo que necesitas</p>
                    </div>
                    
                    <div class="text-center">
                        <div class="w-16 h-16 bg-hidalgo-green rounded-full mx-auto mb-4 flex items-center justify-center">
                            <div class="w-8 h-8 bg-white rounded-lg flex items-center justify-center">
                                <div class="w-4 h-4 bg-hidalgo-green rounded-sm"></div>
                            </div>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2">2. Validación</h4>
                        <p class="text-gray-600">Nuestro equipo valida tu pedido y lo asigna a un repartidor</p>
                    </div>
                    
                    <div class="text-center">
                        <div class="w-16 h-16 bg-hidalgo-blue rounded-full mx-auto mb-4 flex items-center justify-center">
                            <div class="w-8 h-8 bg-white rounded-lg flex items-center justify-center">
                                <div class="w-4 h-4 bg-hidalgo-blue rounded-sm"></div>
                            </div>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2">3. Entrega</h4>
                        <p class="text-gray-600">El repartidor recoge y entrega tu pedido en la ubicación indicada</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
.propina-btn {
    @apply px-4 py-2 border-2 border-gray-300 rounded-lg text-gray-700 hover:border-hidalgo-orange hover:text-hidalgo-orange transition-colors duration-300 cursor-pointer;
}

.propina-btn.active {
    @apply border-hidalgo-orange bg-hidalgo-orange text-white;
}
</style>

<script>
// Configurar botones de propina
document.addEventListener('DOMContentLoaded', function() {
    const propinaBtns = document.querySelectorAll('.propina-btn');
    const propinaInput = document.getElementById('propina');
    
    propinaBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remover clase active de todos los botones
            propinaBtns.forEach(b => b.classList.remove('active'));
            
            // Agregar clase active al botón clickeado
            this.classList.add('active');
            
            // Actualizar input
            propinaInput.value = this.dataset.amount;
        });
    });
    
    // Limpiar selección cuando se escribe manualmente
    propinaInput.addEventListener('input', function() {
        propinaBtns.forEach(b => b.classList.remove('active'));
    });
    
    // Formatear teléfono
    const telefonoInput = document.getElementById('telefono_cliente');
    telefonoInput.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        if (value.length > 10) {
            value = value.substring(0, 10);
        }
        this.value = value;
    });
});

// Funcionalidad del botón de Google Maps
document.getElementById('btn-google-maps').addEventListener('click', function() {
    const button = this;
    const statusDiv = document.getElementById('location-status');
    
    // Cambiar estado del botón
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Obteniendo ubicación...</span>';
    statusDiv.innerHTML = '<span class="text-blue-600">Obteniendo ubicación...</span>';
    
    // Obtener ubicación usando geolocalización del navegador
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const accuracy = position.coords.accuracy;
                
                // Guardar coordenadas en campos ocultos
                document.getElementById('latitud').value = lat;
                document.getElementById('longitud').value = lng;
                
                // Actualizar estado
                button.disabled = false;
                button.innerHTML = '<i class="fab fa-google text-white"></i> <span>Ubicación obtenida ✓</span>';
                button.classList.remove('btn-secondary');
                button.classList.add('btn-primary');
                
                statusDiv.innerHTML = `
                    <span class="text-green-600 font-medium">✓ Ubicación obtenida</span>
                    <span class="text-gray-500">(precisión: ${Math.round(accuracy)}m)</span>
                `;
                
                // Usar geocodificación inversa para obtener dirección aproximada
                if (window.google && window.google.maps) {
                    const geocoder = new google.maps.Geocoder();
                    const latlng = { lat: lat, lng: lng };
                    
                    geocoder.geocode({ location: latlng }, function(results, status) {
                        if (status === 'OK' && results[0]) {
                            const addressComponents = results[0].address_components;
                            
                            // Intentar llenar campos automáticamente
                            addressComponents.forEach(component => {
                                const types = component.types;
                                
                                if (types.includes('route')) {
                                    document.getElementById('calle').value = component.long_name;
                                }
                                if (types.includes('street_number')) {
                                    document.getElementById('numero').value = component.long_name;
                                }
                                if (types.includes('sublocality') || types.includes('neighborhood')) {
                                    document.getElementById('colonia').value = component.long_name;
                                }
                            });
                        }
                    });
                }
            },
            function(error) {
                // Error al obtener ubicación
                button.disabled = false;
                button.innerHTML = '<i class="fab fa-google text-white"></i> <span>Añadir ubicación con Google Maps</span>';
                
                let errorMessage = 'Error al obtener ubicación';
                switch(error.code) {
                    case error.PERMISSION_DENIED:
                        errorMessage = 'Permiso de ubicación denegado';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        errorMessage = 'Ubicación no disponible';
                        break;
                    case error.TIMEOUT:
                        errorMessage = 'Tiempo de espera agotado';
                        break;
                }
                
                statusDiv.innerHTML = `<span class="text-red-600">${errorMessage}</span>`;
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 60000
            }
        );
    } else {
        button.disabled = false;
        button.innerHTML = '<i class="fab fa-google text-white"></i> <span>Añadir ubicación con Google Maps</span>';
        statusDiv.innerHTML = '<span class="text-red-600">Geolocalización no soportada</span>';
    }
});

// Escuchar evento de ubicación obtenida
document.addEventListener('locationObtained', function(event) {
    const { lat, lng, accuracy } = event.detail;
    
    document.getElementById('location-status').innerHTML = `
        <span class="text-green-600 font-medium">✓ Ubicación obtenida</span>
        <span class="text-gray-500">(precisión: ${Math.round(accuracy)}m)</span>
    `;
    
    // Información de ubicación obtenida correctamente
});
</script>

<?php include 'includes/footer.php'; ?>