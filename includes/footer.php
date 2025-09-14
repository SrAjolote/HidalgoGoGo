<!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-xl font-semibold mb-4 text-hidalgo-orange">HidalGoGo</h3>
                    <p class="text-gray-300">Sistema de pedidos y delivery confiable en Michoacán.</p>
                </div>
                <div>
                    <h4 class="text-lg font-semibold mb-4">Enlaces</h4>
                    <ul class="space-y-2">
                        <li><a href="<?php echo SITE_URL; ?>/cliente.php" class="text-gray-300 hover:text-hidalgo-orange transition-colors">Hacer Pedido</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/index.php" class="text-gray-300 hover:text-hidalgo-orange transition-colors">Iniciar Sesión</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-semibold mb-4">Contacto</h4>
                    <p class="text-gray-300">Email: soporte@hidalgogo.store</p>
                    <p class="text-gray-300">Teléfono: +52 720 551 9256</p>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-8 text-center">
                <p class="text-gray-400">&copy; <?php echo date('Y'); ?> HidalGoGo. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript Files -->
    <script src="<?php echo SITE_URL; ?>/js/main.js"></script>
    <?php if (isset($include_geolocation) && $include_geolocation): ?>
    <script src="<?php echo SITE_URL; ?>/js/geolocalizacion.js"></script>
    <?php endif; ?>
    <?php if (isset($include_chat) && $include_chat): ?>
    <script src="<?php echo SITE_URL; ?>/js/chat.js"></script>
    <?php endif; ?>
</body>
</html>