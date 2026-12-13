<?php
/**
 * Footer Template
 * HRMS - Human Resource Management System
 */

// Prevent direct access
if (!defined('HRMS_INIT')) {
    die('Direct access not permitted');
}
?>
                </div>
            </main>
            
            <!-- Footer -->
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-6">
                            <span class="text-muted small">&copy; <?= date('Y') ?> <?= e(get_app_setting('organization_company_name', COMPANY_NAME)) ?>. All rights reserved.</span>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <span class="text-muted small">Version 1.0.0</span>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>
    
    <!-- Overlay for mobile sidebar -->
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    
    <!-- Custom JS -->
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    
    <!-- Page-specific scripts -->
    <?php if (isset($pageScripts)): ?>
        <?php foreach ($pageScripts as $script): ?>
            <?php $scriptPath = __DIR__ . '/../assets/js/' . $script . '.js'; ?>
            <script src="<?= APP_URL ?>/assets/js/<?= e($script) ?>.js?v=<?= file_exists($scriptPath) ? filemtime($scriptPath) : time() ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
