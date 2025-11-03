</div> <!-- End Content Area -->
        
        <!-- Footer -->
        <footer style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px 30px; margin-top: 50px;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <strong>&copy; <?php echo date('Y'); ?> <?php echo INSTITUTION; ?></strong><br>
                    <small><?php echo FACULTY; ?>, <?php echo CAMPUS; ?></small>
                </div>
                <div class="text-end">
                    <strong>SLIMS v1.0</strong><br>
                    <small>Science Laboratory Inventory Management System</small>
                </div>
            </div>
        </footer>
    </div> <!-- End Main Content -->
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <script>
        // Sidebar Toggle for Mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.getElementById('sidebarToggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !toggle?.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
        
        // Auto-hide alerts
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
        
        // Check for notifications periodically (every 5 minutes)
        setInterval(function() {
            $.get('check_notifications.php?ajax=1');
        }, 300000); // 5 minutes
    </script>
    
    <?php if (isset($extra_js)): ?>
        <?php echo $extra_js; ?>
    <?php endif; ?>
</body>
</html>
