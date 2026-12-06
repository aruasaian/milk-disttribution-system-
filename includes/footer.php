        </main>
        <footer class="app-footer">
            <div>&copy; <?php echo date('Y'); ?> <?php echo e($coopName ?? 'Green Valley Dairy Cooperative'); ?>. All rights reserved.</div>
            <div class="footer-right">Milk Collection Management System <span class="footer-version">v1.0</span></div>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?php echo e(app_base_url()); ?>/assets/js/script.js"></script>
</body>
</html>
