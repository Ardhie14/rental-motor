<?php
// Include configuration
require_once __DIR__ . '/../config/session.php';
?>
    
    <!-- Main Content -->
    <main class="main-content">
        <?php if (isset($page_title)): ?>
        <div class="page-header">
            <div class="container">
                <h2><?= $page_title; ?></h2>
                <?php if (isset($page_subtitle)): ?>
                    <p><?= $page_subtitle; ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="container">
            <!-- Page content will be inserted here -->
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-motorcycle"></i> Rental Motor</h3>
                    <p>Sistem manajemen penyewaan motor terintegrasi</p>
                    <p>Version 1.0.0</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="../index.php">Home</a></li>
                        <li><a href="../about.php">About</a></li>
                        <li><a href="../contact.php">Contact</a></li>
                        <li><a href="../privacy.php">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact Us</h4>
                    <p><i class="fas fa-phone"></i> (021) 1234-5678</p>
                    <p><i class="fas fa-envelope"></i> info@rentalmotor.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
                </div>
                
                <div class="footer-section">
                    <h4>Follow Us</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y'); ?> Rental Motor. All rights reserved.</p>
                <p>Developed with <i class="fas fa-heart" style="color: #d50000;"></i> for Final Project</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="../assets/js/script.js"></script>
    
    <!-- CSRF Token for AJAX -->
    <script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    // Auto-hide flash messages after 5 seconds
    $(document).ready(function() {
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
    });
    
    // Form validation helper
    function validateForm(formId) {
        const form = document.getElementById(formId);
        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
                input.style.borderColor = '#f44336';
                input.focus();
            } else {
                input.style.borderColor = '';
            }
        });
        
        return isValid;
    }
    
    // Confirm before action
    function confirmAction(message) {
        return confirm(message || 'Are you sure?');
    }
    </script>
    
    <!-- Page-specific scripts -->
    <?php if (isset($page_scripts)): ?>
        <?= $page_scripts; ?>
    <?php endif; ?>
    
    <!-- Analytics (optional) -->
    <script>
    // You can add Google Analytics or other tracking here
    </script>
</body>
</html>