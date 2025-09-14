<?php
if (!is_logged_in()) {
    redirect(SITE_URL . '/index.php');
}
?>

<nav class="bg-white shadow-lg border-b border-gray-200">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <!-- Logo -->
            <div class="flex items-center space-x-2">
                <img src="<?php echo SITE_URL; ?>/logo.png" alt="HidalGoGo Logo" class="w-8 h-8 rounded-lg object-cover">
                <span class="text-xl font-bold text-gray-800">HidalGoGo</span>
            </div>

            <!-- Navigation Links -->
            <div class="hidden md:flex items-center space-x-6">
                <?php if (is_admin()): ?>
                    <a href="<?php echo SITE_URL; ?>/dashboard/admin.php" class="flex items-center space-x-2 text-gray-600 hover:text-hidalgo-orange transition-colors">
                        <i class="fas fa-tachometer-alt text-lg"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/pedidos/lista_pedidos.php" class="flex items-center space-x-2 text-gray-600 hover:text-hidalgo-orange transition-colors">
                        <i class="fas fa-clipboard-list text-lg"></i>
                        <span>Pedidos</span>
                    </a>
                <?php elseif (is_repartidor()): ?>
                    <a href="<?php echo SITE_URL; ?>/dashboard/repartidor.php" class="flex items-center space-x-2 text-gray-600 hover:text-hidalgo-orange transition-colors">
                        <i class="fas fa-tachometer-alt text-lg"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/chat/chat.php" class="flex items-center space-x-2 text-gray-600 hover:text-hidalgo-orange transition-colors">
                        <i class="fas fa-comments text-lg"></i>
                        <span>Chat</span>
                        <span id="unread-messages" class="hidden bg-red-500 text-white text-xs rounded-full px-2 py-1">0</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- User Menu -->
            <div class="flex items-center space-x-4">
                <div class="hidden md:flex items-center space-x-2">
                    <div class="w-8 h-8 bg-gray-300 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-gray-600"></i>
                    </div>
                    <span class="text-gray-700"><?php echo $_SESSION['user_name']; ?></span>
                    <span class="text-xs bg-hidalgo-orange text-white px-2 py-1 rounded-full">
                        <?php echo ucfirst($_SESSION['user_type']); ?>
                    </span>
                </div>
                
                <!-- Logout Button -->
                <button onclick="logout()" class="flex items-center space-x-2 text-gray-600 hover:text-red-600 transition-colors">
                    <i class="fas fa-sign-out-alt text-lg"></i>
                    <span class="hidden md:inline">Salir</span>
                </button>
            </div>

            <!-- Mobile Menu Button -->
            <button id="mobile-menu-btn" class="md:hidden flex items-center space-x-1 text-gray-600">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden pb-4 border-t border-gray-200 mt-4 pt-4">
            <?php if (is_admin()): ?>
                <a href="<?php echo SITE_URL; ?>/dashboard/admin.php" class="block py-2 text-gray-600 hover:text-hidalgo-orange transition-colors">Dashboard</a>
                <a href="<?php echo SITE_URL; ?>/pedidos/lista_pedidos.php" class="block py-2 text-gray-600 hover:text-hidalgo-orange transition-colors">Pedidos</a>
            <?php elseif (is_repartidor()): ?>
                <a href="<?php echo SITE_URL; ?>/dashboard/repartidor.php" class="block py-2 text-gray-600 hover:text-hidalgo-orange transition-colors">Dashboard</a>
                <a href="<?php echo SITE_URL; ?>/chat/chat.php" class="block py-2 text-gray-600 hover:text-hidalgo-orange transition-colors">Chat</a>
            <?php endif; ?>
            <div class="flex items-center space-x-2 py-2">
                <div class="w-6 h-6 bg-gray-300 rounded-full flex items-center justify-center">
                    <div class="w-3 h-3 bg-gray-600 rounded-full"></div>
                </div>
                <span class="text-gray-700"><?php echo $_SESSION['user_name']; ?></span>
                <span class="text-xs bg-hidalgo-orange text-white px-2 py-1 rounded-full">
                    <?php echo ucfirst($_SESSION['user_type']); ?>
                </span>
            </div>
        </div>
    </div>
</nav>

<script>
// Mobile menu toggle
document.getElementById('mobile-menu-btn').addEventListener('click', function() {
    const mobileMenu = document.getElementById('mobile-menu');
    mobileMenu.classList.toggle('hidden');
});

// Logout function
function logout() {
    if (confirm('¿Estás seguro de que quieres cerrar sesión?')) {
        window.location.href = '<?php echo SITE_URL; ?>/config/logout.php';
    }
}
</script>