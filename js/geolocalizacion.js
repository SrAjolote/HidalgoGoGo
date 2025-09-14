// Funciones de geolocalización para Hidalgo

// Variables globales para geolocalización
let userLocation = null;
let watchId = null;

// Opciones de geolocalización
const geoOptions = {
    enableHighAccuracy: true,
    timeout: 10000,
    maximumAge: 300000 // 5 minutos
};

// Inicializar geolocalización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    initializeGeolocation();
});

// Inicializar geolocalización
function initializeGeolocation() {
    if (!navigator.geolocation) {
        showNotification('Tu navegador no soporta geolocalización', 'warning');
        return;
    }
    
    // Configurar botones de geolocalización
    const geoButtons = document.querySelectorAll('[data-get-location]');
    geoButtons.forEach(button => {
        button.addEventListener('click', getCurrentLocation);
    });
    
    // Auto-obtener ubicación si hay campos de coordenadas
    const latField = document.getElementById('latitud');
        const lngField = document.getElementById('longitud');
    
    if (latField && lngField && !latField.value && !lngField.value) {
        getCurrentLocation();
    }
}

// Obtener ubicación actual
function getCurrentLocation(event = null) {
    if (event) {
        event.preventDefault();
    }
    
    const button = event ? event.target : null;
    
    // Mostrar loading en el botón
    if (button) {
        button.disabled = true;
        button.textContent = 'Obteniendo ubicación...';
    }
    
    showNotification('Obteniendo tu ubicación...', 'info', 3000);
    
    navigator.geolocation.getCurrentPosition(
        onLocationSuccess,
        onLocationError,
        geoOptions
    );
}

// Éxito al obtener ubicación
function onLocationSuccess(position) {
    const lat = position.coords.latitude;
    const lng = position.coords.longitude;
    const accuracy = position.coords.accuracy;
    
    userLocation = { lat, lng, accuracy };
    
    // Actualizar campos de coordenadas
    updateLocationFields(lat, lng);
    
    // Obtener dirección aproximada
    reverseGeocode(lat, lng);
    
    // Restaurar botón
    restoreLocationButton();
    
    showNotification(`Ubicación obtenida (precisión: ${Math.round(accuracy)}m)`, 'success');
    
    // Disparar evento personalizado
    document.dispatchEvent(new CustomEvent('locationObtained', {
        detail: { lat, lng, accuracy }
    }));
}

// Error al obtener ubicación
function onLocationError(error) {
    let message = 'Error al obtener ubicación';
    
    switch (error.code) {
        case error.PERMISSION_DENIED:
            message = 'Permiso de ubicación denegado. Por favor, habilita la geolocalización.';
            break;
        case error.POSITION_UNAVAILABLE:
            message = 'Información de ubicación no disponible.';
            break;
        case error.TIMEOUT:
            message = 'Tiempo de espera agotado al obtener ubicación.';
            break;
    }
    
    showNotification(message, 'error');
    restoreLocationButton();
    
    console.error('Error de geolocalización:', error);
}

// Actualizar campos de coordenadas
function updateLocationFields(lat, lng) {
    const latField = document.getElementById('latitud');
        const lngField = document.getElementById('longitud');
    
    if (latField) latField.value = lat;
    if (lngField) lngField.value = lng;
    
    // Actualizar campos ocultos si existen
    const hiddenLatField = document.querySelector('input[name="latitud"]');
        const hiddenLngField = document.querySelector('input[name="longitud"]');
    
    if (hiddenLatField) hiddenLatField.value = lat;
    if (hiddenLngField) hiddenLngField.value = lng;
}

// Restaurar botón de ubicación
function restoreLocationButton() {
    const geoButtons = document.querySelectorAll('[data-get-location]');
    geoButtons.forEach(button => {
        button.disabled = false;
        button.textContent = button.dataset.originalText || 'Obtener ubicación';
    });
}

// Geocodificación inversa (obtener dirección desde coordenadas)
function reverseGeocode(lat, lng) {
    // Nota: En un entorno de producción, usarías una API real como Google Maps
    // Por ahora, simulamos la respuesta
    const addressField = document.getElementById('direccion_cliente');
    
    if (addressField && !addressField.value) {
        // Simular dirección aproximada
        const approximateAddress = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
        addressField.value = approximateAddress;
        
        // En producción, usarías algo como:
        /*
        fetch(`https://maps.googleapis.com/maps/api/geocode/json?latlng=${lat},${lng}&key=YOUR_API_KEY`)
        .then(response => response.json())
        .then(data => {
            if (data.results && data.results.length > 0) {
                addressField.value = data.results[0].formatted_address;
            }
        })
        .catch(error => {
            console.error('Error en geocodificación inversa:', error);
        });
        */
    }
}

// Calcular distancia usando fórmula de Haversine
function calculateDistance(lat1, lng1, lat2, lng2) {
    const R = 6371; // Radio de la Tierra en kilómetros
    
    const dLat = toRadians(lat2 - lat1);
    const dLng = toRadians(lng2 - lng1);
    
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) *
              Math.sin(dLng / 2) * Math.sin(dLng / 2);
    
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    
    return R * c; // Distancia en kilómetros
}

// Convertir grados a radianes
function toRadians(degrees) {
    return degrees * (Math.PI / 180);
}

// Calcular comisión basada en distancia
function calculateCommission(distance) {
    const baseCommission = 15; // Pesos mexicanos
    const perKmRate = 5; // Pesos por kilómetro
    
    return baseCommission + (distance * perKmRate);
}

// Obtener distancia entre dos puntos y mostrar información
function showDistanceInfo(lat1, lng1, lat2, lng2, targetElement = null) {
    const distance = calculateDistance(lat1, lng1, lat2, lng2);
    const commission = calculateCommission(distance);
    
    const info = {
        distance: distance.toFixed(2),
        commission: commission.toFixed(2)
    };
    
    if (targetElement) {
        targetElement.innerHTML = `
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h4 class="font-semibold text-blue-800 mb-2">Información de distancia</h4>
                <p class="text-blue-700">Distancia: <span class="font-semibold">${info.distance} km</span></p>
                <p class="text-blue-700">Comisión estimada: <span class="font-semibold">$${info.commission} MXN</span></p>
            </div>
        `;
    }
    
    return info;
}

// Iniciar seguimiento de ubicación
function startLocationTracking() {
    if (!navigator.geolocation) {
        showNotification('Geolocalización no disponible', 'error');
        return;
    }
    
    if (watchId) {
        stopLocationTracking();
    }
    
    watchId = navigator.geolocation.watchPosition(
        onLocationUpdate,
        onLocationError,
        {
            ...geoOptions,
            enableHighAccuracy: true
        }
    );
    
    showNotification('Seguimiento de ubicación iniciado', 'success');
}

// Detener seguimiento de ubicación
function stopLocationTracking() {
    if (watchId) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
        showNotification('Seguimiento de ubicación detenido', 'info');
    }
}

// Actualización de ubicación durante seguimiento
function onLocationUpdate(position) {
    const lat = position.coords.latitude;
    const lng = position.coords.longitude;
    
    userLocation = {
        lat,
        lng,
        accuracy: position.coords.accuracy,
        timestamp: position.timestamp
    };
    
    // Disparar evento de actualización
    document.dispatchEvent(new CustomEvent('locationUpdated', {
        detail: userLocation
    }));
}

// Validar si las coordenadas están dentro de un área de servicio
function isWithinServiceArea(lat, lng, serviceAreas = []) {
    if (!serviceAreas.length) {
        return true; // Si no hay áreas definidas, permitir todo
    }
    
    return serviceAreas.some(area => {
        const distance = calculateDistance(lat, lng, area.lat, area.lng);
        return distance <= area.radius;
    });
}

// Obtener ubicación desde dirección (geocodificación)
function geocodeAddress(address, callback) {
    // En producción, usarías una API real
    // Por ahora, simulamos la respuesta
    
    showNotification('Buscando coordenadas de la dirección...', 'info');
    
    // Simular delay de API
    setTimeout(() => {
        // Coordenadas simuladas para Morelia, Michoacán
        const mockResult = {
            lat: 19.7069 + (Math.random() - 0.5) * 0.1,
            lng: -101.1955 + (Math.random() - 0.5) * 0.1,
            formatted_address: address
        };
        
        if (callback) {
            callback(mockResult);
        }
        
        showNotification('Coordenadas encontradas', 'success');
    }, 1000);
    
    // En producción:
    /*
    fetch(`https://maps.googleapis.com/maps/api/geocode/json?address=${encodeURIComponent(address)}&key=YOUR_API_KEY`)
    .then(response => response.json())
    .then(data => {
        if (data.results && data.results.length > 0) {
            const result = data.results[0];
            const location = result.geometry.location;
            
            if (callback) {
                callback({
                    lat: location.lat,
                    lng: location.lng,
                    formatted_address: result.formatted_address
                });
            }
        } else {
            showNotification('No se encontraron coordenadas para esta dirección', 'warning');
        }
    })
    .catch(error => {
        console.error('Error en geocodificación:', error);
        showNotification('Error al buscar coordenadas', 'error');
    });
    */
}

// Exportar funciones para uso global
window.GeoLocation = {
    getCurrentLocation,
    calculateDistance,
    calculateCommission,
    showDistanceInfo,
    startLocationTracking,
    stopLocationTracking,
    isWithinServiceArea,
    geocodeAddress,
    userLocation: () => userLocation
};