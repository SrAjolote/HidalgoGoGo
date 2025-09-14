<?php
require_once 'config/functions.php';

// Redirigir si ya está logueado
if (is_logged_in()) {
    if (is_admin()) {
        redirect(SITE_URL . '/dashboard/admin.php');
    } elseif (is_repartidor()) {
        redirect(SITE_URL . '/dashboard/repartidor.php');
    }
}

$error_message = '';

// Procesar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error_message = 'Por favor, completa todos los campos.';
    } else {
        if (autenticar_usuario($email, $password)) {
            if (is_admin()) {
                redirect(SITE_URL . '/dashboard/admin.php');
            } elseif (is_repartidor()) {
                redirect(SITE_URL . '/dashboard/repartidor.php');
            }
        } else {
            $error_message = 'Credenciales incorrectas.';
        }
    }
}

$page_title = 'Iniciar Sesión';
include 'includes/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-hidalgo-orange to-orange-600 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Logo y título -->
        <div class="text-center">
            <div class="mx-auto h-20 w-20 bg-white rounded-full flex items-center justify-center shadow-lg">
                <div class="h-12 w-12 bg-hidalgo-orange rounded-lg flex items-center justify-center">
                    <div class="h-6 w-6 bg-white rounded-sm"></div>
                </div>
            </div>
            <h2 class="mt-6 text-3xl font-bold text-white">Hidalgo</h2>
            <p class="mt-2 text-sm text-orange-100">Sistema de Pedidos y Delivery</p>
        </div>

        <!-- Formulario de login -->
        <div class="bg-white rounded-xl shadow-2xl p-8">
            <div class="mb-6">
                <h3 class="text-2xl font-semibold text-gray-900 text-center">Iniciar Sesión</h3>
                <p class="text-gray-600 text-center mt-2">Acceso para administradores y repartidores</p>
            </div>

            <?php if ($error_message): ?>
                <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    <div class="flex items-center">
                        <div class="w-5 h-5 border-2 border-red-500 rounded-full mr-3 flex items-center justify-center">
                            <div class="w-2 h-2 bg-red-500 rounded-full"></div>
                        </div>
                        <?php echo $error_message; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        Correo Electrónico
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-envelope text-gray-400"></i>
                        </div>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            required
                            class="form-input pl-10"
                            placeholder="tu@email.com"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        >
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        Contraseña
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-gray-400"></i>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            class="form-input pl-10"
                            placeholder="••••••••"
                        >
                    </div>
                </div>

                <div>
                    <button
                        type="submit"
                        class="w-full btn-primary text-lg py-3 rounded-lg transition-all duration-300 hover:shadow-lg"
                    >
                        Iniciar Sesión
                    </button>
                </div>
            </form>

            <!-- Enlaces adicionales -->
            <div class="mt-6 text-center">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">o</span>
                    </div>
                </div>
                
                <div class="mt-4">
                    <a
                        href="<?php echo SITE_URL; ?>/cliente.php"
                        class="inline-flex items-center justify-center w-full px-4 py-2 border border-hidalgo-orange text-hidalgo-orange rounded-lg hover:bg-hidalgo-orange hover:text-white transition-colors duration-300"
                    >
                        <div class="w-5 h-5 border-2 border-current rounded mr-2"></div>
                        Hacer un Pedido como Cliente
                    </a>
                </div>
            </div>
        </div>

        <!-- Información adicional -->
        <div class="text-center text-orange-100">
            <p class="text-sm">
                ¿Eres cliente? 
                <a href="<?php echo SITE_URL; ?>/cliente.php" class="font-medium text-white hover:text-orange-200 underline">
                    Haz tu pedido aquí
                </a>
            </p>
        </div>
    </div>
</div>

<!-- Información del sistema -->
<div class="fixed bottom-4 left-4 bg-white bg-opacity-90 rounded-lg p-3 shadow-lg max-w-xs">
    <h4 class="font-semibold text-gray-800 text-sm mb-2">Cuentas de prueba:</h4>
    <div class="text-xs text-gray-600 space-y-1">
        <div>
            <strong>Admin:</strong> admin@hidalgo.com / admin123
        </div>
        <div>
            <strong>Repartidor:</strong> repartidor@hidalgo.com / rep123
        </div>
    </div>
</div>

<script>
// Animaciones de entrada
document.addEventListener('DOMContentLoaded', function() {
    const elements = document.querySelectorAll('.fade-in');
    elements.forEach((el, index) => {
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.6s ease';
            
            setTimeout(() => {
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, 100);
        }, index * 100);
    });
    
    // Focus en el primer input
    const emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.focus();
    }
});

// Validación en tiempo real
document.getElementById('email').addEventListener('input', function() {
    const email = this.value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (email && !emailRegex.test(email)) {
        this.classList.add('border-red-500');
    } else {
        this.classList.remove('border-red-500');
    }
});

document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    
    if (password && password.length < 6) {
        this.classList.add('border-yellow-500');
    } else {
        this.classList.remove('border-yellow-500');
    }
});
</script>

<?php include 'includes/footer.php'; ?>