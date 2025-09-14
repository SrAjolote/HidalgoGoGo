// Sistema de chat para repartidores de Hidalgo

// Variables globales del chat
let chatInterval = null;
let lastMessageId = 0;
let isTyping = false;
let typingTimeout = null;
let unreadCount = 0;

// Configuración del chat
const CHAT_CONFIG = {
    refreshInterval: 3000, // 3 segundos
    typingTimeout: 2000, // 2 segundos
    maxMessages: 100,
    autoScroll: true
};

// Inicializar chat cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    initializeChat();
});

// Inicializar sistema de chat
function initializeChat() {
    const chatContainer = document.getElementById('chat-container');
    if (!chatContainer) return;
    
    // Configurar formulario de envío
    setupChatForm();
    
    // Cargar mensajes iniciales
    loadMessages();
    
    // Iniciar polling para nuevos mensajes
    startChatPolling();
    
    // Configurar eventos de teclado
    setupKeyboardEvents();
    
    // Configurar auto-scroll
    setupAutoScroll();
    
    // Marcar mensajes como leídos cuando la ventana está visible
    document.addEventListener('visibilitychange', handleVisibilityChange);
}

// Configurar formulario de chat
function setupChatForm() {
    const chatForm = document.getElementById('chat-form');
    const messageInput = document.getElementById('message-input');
    
    if (!chatForm || !messageInput) return;
    
    chatForm.addEventListener('submit', function(event) {
        event.preventDefault();
        sendMessage();
    });
    
    // Detectar cuando el usuario está escribiendo
    messageInput.addEventListener('input', handleTyping);
    messageInput.addEventListener('keydown', handleKeyDown);
}

// Configurar eventos de teclado
function setupKeyboardEvents() {
    const messageInput = document.getElementById('message-input');
    if (!messageInput) return;
    
    messageInput.addEventListener('keydown', function(event) {
        // Enviar con Ctrl+Enter
        if (event.ctrlKey && event.key === 'Enter') {
            event.preventDefault();
            sendMessage();
        }
    });
}

// Configurar auto-scroll
function setupAutoScroll() {
    const chatMessages = document.getElementById('chat-messages');
    if (!chatMessages) return;
    
    // Scroll al final cuando se cargan nuevos mensajes
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                if (CHAT_CONFIG.autoScroll) {
                    scrollToBottom();
                }
            }
        });
    });
    
    observer.observe(chatMessages, {
        childList: true,
        subtree: true
    });
}

// Enviar mensaje
function sendMessage() {
    const messageInput = document.getElementById('message-input');
    const sendButton = document.getElementById('send-button');
    
    if (!messageInput || !messageInput.value.trim()) {
        return;
    }
    
    const message = messageInput.value.trim();
    
    // Deshabilitar input y botón
    messageInput.disabled = true;
    if (sendButton) {
        sendButton.disabled = true;
        sendButton.textContent = 'Enviando...';
    }
    
    // Preparar datos
    const formData = new FormData();
    formData.append('action', 'enviar_mensaje');
    formData.append('mensaje', message);
    
    // Enviar mensaje
    fetch(`${SITE_URL}/config/apis.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageInput.value = '';
            loadMessages(); // Recargar mensajes
        } else {
            showNotification(data.message || 'Error al enviar mensaje', 'error');
        }
    })
    .catch(error => {
        console.error('Error enviando mensaje:', error);
        showNotification('Error de conexión al enviar mensaje', 'error');
    })
    .finally(() => {
        // Rehabilitar input y botón
        messageInput.disabled = false;
        messageInput.focus();
        
        if (sendButton) {
            sendButton.disabled = false;
            sendButton.textContent = 'Enviar';
        }
    });
}

// Cargar mensajes del chat
function loadMessages() {
    const formData = new FormData();
    formData.append('action', 'obtener_mensajes');
    
    fetch(`${SITE_URL}/config/apis.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayMessages(data.mensajes);
            updateUnreadCount(data.mensajes);
        }
    })
    .catch(error => {
        console.error('Error cargando mensajes:', error);
    });
}

// Mostrar mensajes en el chat
function displayMessages(messages) {
    const chatMessages = document.getElementById('chat-messages');
    if (!chatMessages) return;
    
    // Limpiar mensajes existentes
    chatMessages.innerHTML = '';
    
    if (!messages || messages.length === 0) {
        chatMessages.innerHTML = `
            <div class="text-center text-gray-500 py-8">
                <div class="w-16 h-16 mx-auto mb-4 bg-gray-200 rounded-full flex items-center justify-center">
                    <div class="w-8 h-8 border-2 border-gray-400 rounded-full"></div>
                </div>
                <p>No hay mensajes aún. ¡Sé el primero en escribir!</p>
            </div>
        `;
        return;
    }
    
    // Mostrar cada mensaje
    messages.forEach(message => {
        const messageElement = createMessageElement(message);
        chatMessages.appendChild(messageElement);
    });
    
    // Actualizar último ID de mensaje
    if (messages.length > 0) {
        lastMessageId = Math.max(...messages.map(m => parseInt(m.id)));
    }
    
    // Scroll al final
    scrollToBottom();
}

// Crear elemento de mensaje
function createMessageElement(message) {
    const messageDiv = document.createElement('div');
    const isOwnMessage = message.remitente_id == getCurrentUserId();
    
    messageDiv.className = `message ${isOwnMessage ? 'own' : 'other'} mb-4 fade-in`;
    
    const timestamp = formatMessageTime(message.timestamp);
    
    messageDiv.innerHTML = `
        <div class="flex ${isOwnMessage ? 'justify-end' : 'justify-start'}">
            <div class="max-w-xs lg:max-w-md px-4 py-2 rounded-lg ${
                isOwnMessage 
                    ? 'bg-hidalgo-orange text-white' 
                    : 'bg-white border border-gray-200'
            }">
                ${!isOwnMessage ? `<div class="font-semibold text-sm text-gray-600 mb-1">${message.remitente_nombre}</div>` : ''}
                <div class="text-sm">${escapeHtml(message.mensaje)}</div>
                <div class="text-xs mt-1 opacity-75">${timestamp}</div>
            </div>
        </div>
    `;
    
    return messageDiv;
}

// Formatear tiempo del mensaje
function formatMessageTime(timestamp) {
    const date = new Date(timestamp);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) {
        return 'Ahora';
    } else if (diffMins < 60) {
        return `${diffMins}m`;
    } else if (diffHours < 24) {
        return `${diffHours}h`;
    } else if (diffDays < 7) {
        return `${diffDays}d`;
    } else {
        return date.toLocaleDateString('es-MX', {
            month: 'short',
            day: 'numeric'
        });
    }
}

// Escapar HTML para prevenir XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Scroll al final del chat
function scrollToBottom() {
    const chatMessages = document.getElementById('chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
}

// Iniciar polling para nuevos mensajes
function startChatPolling() {
    if (chatInterval) {
        clearInterval(chatInterval);
    }
    
    chatInterval = setInterval(() => {
        if (document.visibilityState === 'visible') {
            loadMessages();
        }
    }, CHAT_CONFIG.refreshInterval);
}

// Detener polling
function stopChatPolling() {
    if (chatInterval) {
        clearInterval(chatInterval);
        chatInterval = null;
    }
}

// Manejar cuando el usuario está escribiendo
function handleTyping() {
    if (!isTyping) {
        isTyping = true;
        // Aquí podrías enviar una notificación de "está escribiendo"
    }
    
    // Resetear timeout
    if (typingTimeout) {
        clearTimeout(typingTimeout);
    }
    
    typingTimeout = setTimeout(() => {
        isTyping = false;
    }, CHAT_CONFIG.typingTimeout);
}

// Manejar teclas especiales
function handleKeyDown(event) {
    // Enviar con Enter (sin Ctrl)
    if (event.key === 'Enter' && !event.shiftKey && !event.ctrlKey) {
        event.preventDefault();
        sendMessage();
    }
}

// Actualizar contador de mensajes no leídos
function updateUnreadCount(messages) {
    if (!messages || document.visibilityState === 'visible') {
        unreadCount = 0;
    } else {
        // Contar mensajes nuevos (esto es una simplificación)
        const newMessages = messages.filter(m => parseInt(m.id) > lastMessageId);
        unreadCount += newMessages.length;
    }
    
    // Actualizar UI
    const unreadBadge = document.getElementById('unread-messages');
    if (unreadBadge) {
        if (unreadCount > 0) {
            unreadBadge.textContent = unreadCount;
            unreadBadge.classList.remove('hidden');
        } else {
            unreadBadge.classList.add('hidden');
        }
    }
    
    // Actualizar título de la página
    updatePageTitle();
}

// Actualizar título de la página con contador
function updatePageTitle() {
    const originalTitle = document.title.replace(/^\(\d+\) /, '');
    
    if (unreadCount > 0) {
        document.title = `(${unreadCount}) ${originalTitle}`;
    } else {
        document.title = originalTitle;
    }
}

// Manejar cambios de visibilidad de la página
function handleVisibilityChange() {
    if (document.visibilityState === 'visible') {
        // Marcar mensajes como leídos
        unreadCount = 0;
        updateUnreadCount([]);
        
        // Reanudar polling
        startChatPolling();
    } else {
        // Pausar polling cuando no está visible
        stopChatPolling();
    }
}

// Obtener ID del usuario actual
function getCurrentUserId() {
    // Esta función debería obtener el ID del usuario de la sesión
    // Por ahora, usamos un atributo data en el body o similar
    const userIdElement = document.querySelector('[data-user-id]');
    return userIdElement ? userIdElement.dataset.userId : null;
}

// Limpiar chat (solo para administradores)
function clearChat() {
    if (!confirm('¿Estás seguro de que quieres limpiar todo el chat? Esta acción no se puede deshacer.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'limpiar_chat');
    
    fetch(`${SITE_URL}/config/apis.php`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Chat limpiado exitosamente', 'success');
            loadMessages();
        } else {
            showNotification(data.message || 'Error al limpiar chat', 'error');
        }
    })
    .catch(error => {
        console.error('Error limpiando chat:', error);
        showNotification('Error de conexión', 'error');
    });
}

// Exportar funciones para uso global
window.ChatSystem = {
    sendMessage,
    loadMessages,
    clearChat,
    startChatPolling,
    stopChatPolling,
    scrollToBottom
};

// Limpiar al salir de la página
window.addEventListener('beforeunload', function() {
    stopChatPolling();
});