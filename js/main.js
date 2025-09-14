// Funciones principales de HidalGoGo

// Variables globales
const SITE_URL = window.location.origin + '/hidalgo';
let isLoading = false;

// Inicialización cuando el DOM está listo
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

// Función de inicialización
function initializeApp() {
    // Configurar CSRF token si existe
    setupCSRF();
    
    // Configurar formularios
    setupForms();
    
    // Configurar notificaciones
    setupNotifications();
    
    // Configurar botones de acción
    setupActionButtons();
    
    // Configurar validación de horarios en cliente.php
    if (window.location.pathname.includes('cliente.php')) {
        setupScheduleValidation();
    }
    
    // Configurar auto-refresh para dashboards
    if (window.location.pathname.includes('dashboard')) {
        setupAutoRefresh();
    }
}

// Configurar CSRF token
function setupCSRF() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        // Agregar token a todas las peticiones AJAX
        const originalFetch = window.fetch;
        window.fetch = function(url, options = {}) {
            if (options.method && options.method.toUpperCase() !== 'GET') {
                options.headers = options.headers || {};
                options.headers['X-CSRF-Token'] = csrfToken.getAttribute('content');
            }
            return originalFetch(url, options);
        };
    }
}

// Configurar formularios
function setupForms() {
    const forms = document.querySelectorAll('form[data-ajax="true"]');
    forms.forEach(form => {
        form.addEventListener('submit', handleAjaxForm);
    });
    
    // Validación en tiempo real
    const inputs = document.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        input.addEventListener('blur', validateField);
        input.addEventListener('input', clearFieldError);
    });
}

// Manejar formularios AJAX
function handleAjaxForm(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    const submitButton = form.querySelector('button[type="submit"]');
    
    // Validar formulario
    if (!validateForm(form)) {
        return;
    }
    
    // Mostrar loading
    showLoading();
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Procesando...';
    }
    
    // Enviar petición
    fetch(form.action || `${SITE_URL}/config/apis.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showNotification(data.message, 'success');
            
            // Resetear formulario si es necesario
            if (form.dataset.reset === 'true') {
                form.reset();
            }
            
            // Redirigir si es necesario
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500);
            }
            
            // Recargar datos si es necesario
            if (form.dataset.reload === 'true') {
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            }
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Error de conexión. Inténtalo de nuevo.', 'error');
        console.error('Error:', error);
    })
    .finally(() => {
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = submitButton.dataset.originalText || 'Enviar';
        }
    });
}

// Validar formulario completo
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    
    inputs.forEach(input => {
        if (!validateField({ target: input })) {
            isValid = false;
        }
    });
    
    return isValid;
}

// Validar campo individual
function validateField(event) {
    const field = event.target;
    const value = field.value.trim();
    let isValid = true;
    let errorMessage = '';
    
    // Limpiar errores previos
    clearFieldError(event);
    
    // Validar campo requerido
    if (field.hasAttribute('required') && !value) {
        errorMessage = 'Este campo es obligatorio';
        isValid = false;
    }
    
    // Validar email
    if (field.type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            errorMessage = 'Ingresa un email válido';
            isValid = false;
        }
    }
    
    // Validar teléfono
    if (field.type === 'tel' && value) {
        const phoneRegex = /^[0-9]{10}$/;
        if (!phoneRegex.test(value.replace(/\D/g, ''))) {
            errorMessage = 'Ingresa un teléfono válido (10 dígitos)';
            isValid = false;
        }
    }
    
    // Validar longitud mínima
    if (field.hasAttribute('minlength') && value.length < parseInt(field.getAttribute('minlength'))) {
        errorMessage = `Mínimo ${field.getAttribute('minlength')} caracteres`;
        isValid = false;
    }
    
    // Mostrar error si existe
    if (!isValid) {
        showFieldError(field, errorMessage);
    }
    
    return isValid;
}

// Mostrar error en campo
function showFieldError(field, message) {
    field.classList.add('border-red-500');
    
    let errorElement = field.parentNode.querySelector('.field-error');
    if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.className = 'field-error text-red-500 text-sm mt-1';
        field.parentNode.appendChild(errorElement);
    }
    
    errorElement.textContent = message;
}

// Limpiar error en campo
function clearFieldError(event) {
    const field = event.target;
    field.classList.remove('border-red-500');
    
    const errorElement = field.parentNode.querySelector('.field-error');
    if (errorElement) {
        errorElement.remove();
    }
}

// Configurar notificaciones
function setupNotifications() {
    // Crear contenedor si no existe
    if (!document.getElementById('toast-container')) {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'fixed top-4 right-4 z-50 space-y-2';
        document.body.appendChild(container);
    }
}

// Mostrar notificación
function showNotification(message, type = 'info', duration = 5000) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    
    let bgColor = 'bg-blue-500';
    let icon = '<i class="fas fa-info-circle"></i>';
    
    switch (type) {
        case 'success':
            bgColor = 'bg-green-500';
            icon = '<i class="fas fa-check-circle"></i>';
            break;
        case 'error':
            bgColor = 'bg-red-500';
            icon = '<i class="fas fa-exclamation-circle"></i>';
            break;
        case 'warning':
            bgColor = 'bg-yellow-500';
            icon = '<i class="fas fa-exclamation-triangle"></i>';
            break;
    }
    
    toast.className = `${bgColor} text-white px-6 py-4 rounded-lg shadow-lg max-w-sm fade-in`;
    toast.innerHTML = `
        <div class="flex items-center space-x-3">
            <span class="text-lg">${icon}</span>
            <span class="flex-1">${message}</span>
            <button onclick="this.parentElement.parentElement.remove()" class="text-white hover:text-gray-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    container.appendChild(toast);
    
    // Auto-remove después del tiempo especificado
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, duration);
}

// Configurar botones de acción
function setupActionButtons() {
    // Botones de confirmación
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            const message = this.dataset.confirm;
            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });
    
    // Botones de acción AJAX
    const ajaxButtons = document.querySelectorAll('[data-action]');
    ajaxButtons.forEach(button => {
        button.addEventListener('click', handleAjaxAction);
    });
}

// Manejar acciones AJAX
function handleAjaxAction(event) {
    event.preventDefault();
    
    const button = event.target;
    const action = button.dataset.action;
    const data = JSON.parse(button.dataset.data || '{}');
    
    // Confirmación si es necesaria
    if (button.dataset.confirm && !confirm(button.dataset.confirm)) {
        return;
    }
    
    // Mostrar loading
    showLoading();
    button.disabled = true;
    
    // Preparar datos
    const formData = new FormData();
    formData.append('action', action);
    
    Object.keys(data).forEach(key => {
        formData.append(key, data[key]);
    });
    
    // Enviar petición
    fetch(`${SITE_URL}/config/apis.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            showNotification(data.message, 'success');
            
            // Recargar página si es necesario
            if (button.dataset.reload === 'true') {
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            }
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showNotification('Error de conexión. Inténtalo de nuevo.', 'error');
        console.error('Error:', error);
    })
    .finally(() => {
        button.disabled = false;
    });
}

// Configurar validación de horarios
function setupScheduleValidation() {
    // Validar horarios cada minuto
    checkScheduleStatus();
    setInterval(checkScheduleStatus, 60000);
    
    // Validar antes de enviar formulario
    const form = document.getElementById('pedido-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!isWithinOperatingHours()) {
                e.preventDefault();
                showNotification(getScheduleMessage(), 'error', 8000);
            }
        });
    }
}

function checkScheduleStatus() {
    const statusElement = document.getElementById('schedule-status');
    if (!statusElement) {
        // Crear elemento de estado si no existe
        createScheduleStatusElement();
        return;
    }
    
    const isOpen = isWithinOperatingHours();
    const message = getScheduleMessage();
    
    statusElement.innerHTML = `
        <div class="flex items-center space-x-2">
            <div class="w-3 h-3 rounded-full ${isOpen ? 'bg-green-400' : 'bg-red-400'} animate-pulse"></div>
            <span class="font-medium">${isOpen ? 'Abierto' : 'Cerrado'}</span>
            <span class="text-sm opacity-75">- ${message}</span>
        </div>
    `;
    
    // Desactivar/activar formulario según horario
    toggleFormAvailability(isOpen);
}

function toggleFormAvailability(isOpen) {
    const form = document.getElementById('pedido-form');
    const submitButton = form?.querySelector('button[type="submit"]');
    const inputs = form?.querySelectorAll('input, textarea, select');
    
    if (!form) return;
    
    if (isOpen) {
        // Activar formulario
        form.classList.remove('opacity-50', 'pointer-events-none');
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = 'Enviar Pedido';
            submitButton.classList.remove('bg-gray-400', 'cursor-not-allowed');
            submitButton.classList.add('bg-hidalgo-orange', 'hover:bg-orange-600');
        }
        inputs?.forEach(input => {
            input.disabled = false;
        });
    } else {
        // Desactivar formulario
        form.classList.add('opacity-50', 'pointer-events-none');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Servicio Cerrado';
            submitButton.classList.remove('bg-hidalgo-orange', 'hover:bg-orange-600');
            submitButton.classList.add('bg-gray-400', 'cursor-not-allowed');
        }
        inputs?.forEach(input => {
            input.disabled = true;
        });
    }
}

function createScheduleStatusElement() {
    const scheduleCard = document.querySelector('.bg-gradient-to-r.from-hidalgo-orange');
    if (scheduleCard) {
        const statusDiv = document.createElement('div');
        statusDiv.id = 'schedule-status';
        statusDiv.className = 'mt-4 p-3 bg-white bg-opacity-20 rounded-lg';
        scheduleCard.appendChild(statusDiv);
        checkScheduleStatus();
    }
}

function isWithinOperatingHours() {
    // Usar zona horaria de México (Ciudad Hidalgo)
    const now = new Date();
    const mexicoTime = new Date(now.toLocaleString("en-US", {timeZone: "America/Mexico_City"}));
    const dayOfWeek = mexicoTime.getDay(); // 0=Domingo, 1=Lunes, ..., 6=Sábado
    const currentTime = mexicoTime.getHours() * 100 + mexicoTime.getMinutes();
    
    const schedules = {
        0: null, // Domingo - Cerrado
        1: [1600, 2000], // Lunes: 4pm-8pm
        2: [800, 950],   // Martes: 8am-9:50am
        3: [800, 950],   // Miércoles: 8am-9:50am
        4: [800, 950],   // Jueves: 8am-9:50am
        5: [800, 2000],  // Viernes: 8am-8pm
        6: [800, 2000]   // Sábado: 8am-8pm
    };
    
    const todaySchedule = schedules[dayOfWeek];
    
    if (!todaySchedule) {
        return false; // Domingo cerrado
    }
    
    return currentTime >= todaySchedule[0] && currentTime <= todaySchedule[1];
}

function getScheduleMessage() {
    const now = new Date();
    const mexicoTime = new Date(now.toLocaleString("en-US", {timeZone: "America/Mexico_City"}));
    const dayOfWeek = mexicoTime.getDay();
    const currentTime = mexicoTime.getHours() * 100 + mexicoTime.getMinutes();
    
    const schedules = {
        0: null,
        1: [1600, 2000],
        2: [800, 950],
        3: [800, 950],
        4: [800, 950],
        5: [800, 2000],
        6: [800, 2000]
    };
    
    const days = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    
    if (dayOfWeek === 0) {
        return 'Cerrado los domingos. Próxima apertura: Lunes 4:00 PM';
    }
    
    const todaySchedule = schedules[dayOfWeek];
    const isOpen = currentTime >= todaySchedule[0] && currentTime <= todaySchedule[1];
    
    if (isOpen) {
        const closeHour = Math.floor(todaySchedule[1] / 100);
        const closeMin = todaySchedule[1] % 100;
        const closeTime = `${closeHour}:${closeMin.toString().padStart(2, '0')}`;
        return `Abierto hasta las ${closeTime}`;
    } else {
        // Encontrar próxima apertura
        let nextDay = dayOfWeek;
        let nextSchedule = null;
        
        for (let i = 1; i <= 7; i++) {
            nextDay = (dayOfWeek + i) % 7;
            if (nextDay === 0) continue; // Saltar domingo
            
            nextSchedule = schedules[nextDay];
            if (nextSchedule) {
                const openHour = Math.floor(nextSchedule[0] / 100);
                const openMin = nextSchedule[0] % 100;
                const openTime = `${openHour}:${openMin.toString().padStart(2, '0')}`;
                
                if (i === 1 && currentTime < nextSchedule[0]) {
                    return `Abre hoy a las ${openTime}`;
                } else {
                    return `Próxima apertura: ${days[nextDay]} ${openTime}`;
                }
            }
        }
        
        return 'Horarios: Lun 4PM-8PM, Mar-Jue 8AM-9:50AM, Vie-Sáb 8AM-8PM';
    }
}

// Configurar auto-refresh
function setupAutoRefresh() {
    const refreshInterval = 30000; // 30 segundos
    
    setInterval(() => {
        if (!isLoading && document.visibilityState === 'visible') {
            refreshDashboardData();
        }
    }, refreshInterval);
}

// Refrescar datos del dashboard
function refreshDashboardData() {
    const refreshElements = document.querySelectorAll('[data-auto-refresh]');
    
    refreshElements.forEach(element => {
        const url = element.dataset.refreshUrl;
        if (url) {
            fetch(url)
            .then(response => response.text())
            .then(html => {
                element.innerHTML = html;
            })
            .catch(error => {
                console.error('Error refreshing data:', error);
            });
        }
    });
}

// Mostrar loading
function showLoading() {
    isLoading = true;
    const loading = document.getElementById('loading');
    if (loading) {
        loading.classList.remove('hidden');
    }
}

// Ocultar loading
function hideLoading() {
    isLoading = false;
    const loading = document.getElementById('loading');
    if (loading) {
        loading.classList.add('hidden');
    }
}

// Función para formatear números como moneda
function formatCurrency(amount) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    }).format(amount);
}

// Función para formatear fechas
function formatDate(dateString) {
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('es-MX', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }).format(date);
}

// Función para copiar al portapapeles
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copiado al portapapeles', 'success');
    }).catch(() => {
        showNotification('Error al copiar', 'error');
    });
}

// Función para descargar datos como CSV
function downloadCSV(data, filename) {
    const csv = convertToCSV(data);
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    
    window.URL.revokeObjectURL(url);
}

// Convertir datos a CSV
function convertToCSV(data) {
    if (!data.length) return '';
    
    const headers = Object.keys(data[0]);
    const csvContent = [
        headers.join(','),
        ...data.map(row => headers.map(header => `"${row[header] || ''}"`).join(','))
    ].join('\n');
    
    return csvContent;
}

// Exportar funciones para uso global
window.HidalGoGoApp = {
    showNotification,
    showLoading,
    hideLoading,
    formatCurrency,
    formatDate,
    copyToClipboard,
    downloadCSV
};